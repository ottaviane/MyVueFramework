"""Client locale del monitor: usa lo snapshot del servizio, mai polling nativo parallelo."""
import asyncio
import json
import time
from urllib.error import URLError
from urllib.request import build_opener, ProxyHandler, Request
from urllib.parse import urlsplit

from .diagnostics import diagnostic

PATHS = {'slots': '/api/middleware/slots', 'devices': '/api/devices',
         'device': '/api/devices/', 'monitor': '/api/device-monitor',
         'refresh': '/api/device-monitor/refresh', 'diagnostics': '/api/device-monitor/diagnostics'}


def base_url(value):
    try:
        parsed = urlsplit(value)
        if (parsed.scheme != 'http' or parsed.hostname not in ('127.0.0.1', 'localhost')
                or parsed.username is not None or parsed.password is not None
                or parsed.path or parsed.query or parsed.fragment or not parsed.port
                or value != f'http://{parsed.hostname}:{parsed.port}'):
            raise ValueError
        return value
    except ValueError:
        raise ValueError('URL locale non valida') from None


def online(args):
    base = base_url(args.url)
    http = build_opener(ProxyHandler({}))
    def call(path, *, key=None, post=False):
        headers = {'X-FirmaAgent-Key': key} if key else {}
        req = Request(base + path, headers=headers, data=b'' if post else None)
        with http.open(req, timeout=3) as response:
            return json.loads(response.read(4 * 1024 * 1024))
    try:
        key = call('/api/session-key')['key']
        path = PATHS[args.command]
        if args.command == 'device':
            if not args.id.startswith('device-') or not args.id[7:].isalnum() or len(args.id) > 50:
                raise ValueError('ID non valido')
            path += args.id
        result = call(path, key=key, post=args.command == 'refresh')
        if args.command == 'refresh' and args.wait:
            target = result['generation'] + 1
            # Una richiesta rifiutata BUSY/THROTTLED non crea lavoro da attendere.
            if not result['accepted'] and result['reason'] != 'COALESCED':
                return result, 1
            deadline = time.monotonic() + args.timeout
            while time.monotonic() < deadline:
                state = call(PATHS['monitor'], key=key)
                if state['generation'] >= target and not state['updating']:
                    return state, 0 if state['last_reason'] in ('OK', 'NO_MIDDLEWARE', 'NO_AUTHORIZED_MIDDLEWARE') else 1
                time.sleep(.2)
            return diagnostic('NOT_UPDATED'), 1
        return result, 0
    except (URLError, OSError, KeyError, json.JSONDecodeError):
        return diagnostic('SERVICE_UNAVAILABLE'), 2


async def offline(args):
    from ..device_worker import DeviceWorker
    from .backend import Backend
    from .history import History
    from .monitor import Monitor
    worker = DeviceWorker()
    monitor = Monitor(worker, backend=Backend(args.config_dir), history=History(args.config_dir), enabled=False)
    try:
        await monitor.update_wait()
        if args.command == 'diagnostics':
            result = {'monitor': monitor.status(), 'diagnostics': monitor.diagnostics}
        else:
            result = monitor.snapshot()
            if args.command == 'slots':
                result.pop('devices')
            else:
                result = {k: v for k, v in result.items() if k not in ('middlewares', 'readers', 'slots')}
        return {'offline': True, **result}, 0 if monitor.state != 'DEGRADED' else 1
    finally:
        await monitor.stop()
        await asyncio.to_thread(worker.close)


def execute(args):
    if args.offline:
        return asyncio.run(offline(args))
    if args.config_dir:
        raise ValueError('--config-dir richiede --offline per il rilevamento')
    if not .1 <= args.timeout <= 3600:
        raise ValueError('Timeout non valido')
    return online(args)
