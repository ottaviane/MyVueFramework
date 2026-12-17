"""Polling coalescente: soltanto worker libero, snapshot e backoff per provider."""
import asyncio
from copy import deepcopy
from datetime import datetime, timezone
import time

from ..device_worker import DeviceBusy
from .backend import Backend
from .diagnostics import diagnostic, safe_diagnostic
from ..middleware.diagnostics import diagnostic as middleware_diagnostic
from .history import History
from .model import DeviceRegistry


class Monitor:
    def __init__(self, worker, *, backend=None, history=None, enabled=True, interval=5, timeout=5, pcsc=True):
        if not 1 <= interval <= 3600 or not .1 <= timeout <= 60:
            raise ValueError('Configurazione monitor non valida')
        self.worker = worker
        self.backend = backend or Backend()
        self.history = history or History()
        self.registry = DeviceRegistry(self.history)
        self.enabled, self.interval, self.timeout, self.pcsc_enabled = enabled, interval, timeout, pcsc
        self._loop = self._active = None
        self._closing = False
        self._last_attempt = -float('inf')
        self._retry = {}
        self._snapshot = {'middlewares': [], 'readers': [], 'slots': [], 'devices': [], 'truncated': False}
        self.generation = 0
        self.updated_at = None
        self.state = 'WAITING' if enabled else 'DISABLED'
        self.last_reason = 'NOT_UPDATED'
        self.diagnostics = {'pcsc': diagnostic('PCSC_DISABLED' if not pcsc else 'NOT_UPDATED'), 'middlewares': {}}
        self.providers = {'detected': 0, 'eligible': 0, 'operational': 0, 'disabled': 0,
                          'unauthorized': 0, 'failed': 0, 'deferred': 0}
        self.stats = {'started': 0, 'coalesced': 0, 'busy': 0, 'throttled': 0}

    def start(self):
        if self.enabled and self._loop is None:
            self._loop = asyncio.create_task(self._poll())

    async def _poll(self):
        while True:
            await asyncio.sleep(self.interval)
            self.request_refresh()

    def request_refresh(self):
        if self._closing:
            return {'accepted': False, 'reason': 'STOPPED', **self.status()}
        if self._active is not None and not self._active.done():
            self.stats['coalesced'] += 1
            return {'accepted': False, 'reason': 'COALESCED', **self.status()}
        if self.worker.busy:
            self.stats['busy'] += 1
            self.last_reason = 'BUSY'
            return {'accepted': False, 'reason': 'BUSY', **self.status()}
        if time.monotonic() - self._last_attempt < 1:
            self.stats['throttled'] += 1
            return {'accepted': False, 'reason': 'THROTTLED', **self.status()}
        self._last_attempt = time.monotonic()
        self.stats['started'] += 1
        self.state = 'UPDATING'
        self._active = asyncio.create_task(self._scan())
        return {'accepted': True, 'reason': 'STARTED', **self.status()}

    async def update_wait(self):
        accepted = self.request_refresh()
        if self._active is not None and not self._active.done():
            await asyncio.shield(self._active)
        return accepted

    async def _scan(self):
        now = lambda: datetime.now(timezone.utc).isoformat()
        faults, deferred = [], []
        counts = dict.fromkeys(self.providers, 0)
        try:
            if self.history.namespace is None:
                await asyncio.to_thread(self.history.load)
            entries = await asyncio.to_thread(self.backend.plan)
            self.registry.configure(entries, now())
            pcsc_result = diagnostic('PCSC_DISABLED')
            if self.pcsc_enabled and time.monotonic() < self._retry.get('@pcsc', (0, 0))[0]:
                pcsc_result = diagnostic('BACKOFF')
            elif self.pcsc_enabled:
                try:
                    pcsc_result = await self.worker.run(self.backend.readers, self.timeout, idle_only=True)
                except DeviceBusy:
                    pcsc_result = diagnostic('BUSY')
                if pcsc_result.get('ok'):
                    self._retry.pop('@pcsc', None)
                elif pcsc_result.get('code') != 'BUSY':
                    count = min(self._retry.get('@pcsc', (0, 0))[1] + 1, 8)
                    self._retry['@pcsc'] = (time.monotonic() + min(300, self.interval * 2**count), count)
            if self.pcsc_enabled and not pcsc_result.get('ok', False):
                (deferred if pcsc_result.get('code') == 'BUSY' else faults).append(pcsc_result['code'])
            self.diagnostics['middlewares'] = {}
            self.diagnostics['pcsc'] = safe_diagnostic(pcsc_result)
            self.registry.apply_readers(pcsc_result, now())
            reader_busy = any(r.get('busy') for r in pcsc_result.get('readers', []))
            for entry in entries:
                mid = entry['id']
                counts['detected'] += 1
                excluded = None
                if not entry['enabled']:
                    counts['disabled'] += 1
                    result = middleware_diagnostic('DISABLED')
                    excluded = 'DISABLED'
                elif not entry['authorized'] and not entry.get('approval'):
                    counts['unauthorized'] += 1
                    result = entry['diagnostic']
                    excluded = 'UNAUTHORIZED'
                elif not entry['authorized']:
                    result = entry['diagnostic']
                elif time.monotonic() < self._retry.get(mid, (0, 0))[0]:
                    result = diagnostic('BACKOFF')
                elif reader_busy:
                    result = diagnostic('BUSY')
                else:
                    try:
                        result = await self.worker.run(self.backend.scan, entry, self.timeout, idle_only=True)
                    except DeviceBusy:
                        result = diagnostic('BUSY')
                    except Exception:
                        result = diagnostic('MONITOR_ERROR')
                    if result.get('ok'):
                        self._retry.pop(mid, None)
                    elif result.get('code') != 'BUSY':
                        count = min(self._retry.get(mid, (0, 0))[1] + 1, 8)
                        self._retry[mid] = (time.monotonic() + min(300, self.interval * 2**count), count)
                self.diagnostics['middlewares'][mid] = safe_diagnostic(result)
                self.registry.apply(mid, result, now())
                if excluded:
                    self.registry.middlewares[mid]['state'] = excluded
                    self._retry.pop(mid, None)
                else:
                    counts['eligible'] += 1
                    if result.get('ok') and result.get('complete', True) and all(
                            slot.get('error') is None for slot in result.get('slots', [])):
                        counts['operational'] += 1
                    elif result.get('code') == 'BUSY':
                        counts['deferred'] += 1
                        deferred.append('BUSY')
                    else:
                        counts['failed'] += 1
                        faults.append(result['code'] if not result.get('ok') else 'TRUNCATED' if not result['complete'] else 'TOKEN_UNREADABLE')
                await asyncio.sleep(0)  # Lascia priorità alle richieste già in attesa.
            self.providers = counts
            if faults:
                self.last_reason = faults[0]
            elif deferred:
                self.last_reason = 'BUSY'
            elif not entries:
                self.last_reason = 'NO_MIDDLEWARE'
            elif not counts['eligible']:
                self.last_reason = 'NO_AUTHORIZED_MIDDLEWARE'
            else:
                self.last_reason = 'OK'
            self._snapshot = self.registry.snapshot()
            self.generation += 1
            self.updated_at = now()
            await asyncio.to_thread(self.history.commit)
            self.state = 'DEGRADED' if faults else 'DEFERRED' if deferred else 'IDLE'
        except asyncio.CancelledError:
            raise
        except Exception:
            # Un errore del piano/configurazione non conferma alcuna rimozione.
            for mid in self.registry.middlewares:
                self.registry.provider_error(mid, diagnostic('MONITOR_ERROR'), now())
            self.registry.apply_readers(diagnostic('MONITOR_ERROR'), now())
            self._snapshot = self.registry.snapshot()
            self.generation += 1
            self.updated_at = now()
            self.last_reason = 'MONITOR_ERROR'
            self.state = 'DEGRADED'
        finally:
            if self._closing:
                self.state = 'STOPPED'

    def status(self):
        return {'enabled': self.enabled, 'state': self.state, 'updating': bool(self._active and not self._active.done()),
                'interval': self.interval, 'timeout': self.timeout, 'pcsc_enabled': self.pcsc_enabled,
                'generation': self.generation, 'updated_at': self.updated_at, 'last_reason': self.last_reason,
                'stats': dict(self.stats), 'providers': dict(self.providers)}

    def snapshot(self):
        return {'generation': self.generation, 'updated_at': self.updated_at,
                'monitor_state': self.state, **deepcopy(self._snapshot)}

    async def stop(self):
        self._closing = True
        tasks = [task for task in (self._loop, self._active) if task is not None]
        for task in tasks:
            task.cancel()
        await asyncio.gather(*tasks, return_exceptions=True)
        self.state = 'STOPPED'
