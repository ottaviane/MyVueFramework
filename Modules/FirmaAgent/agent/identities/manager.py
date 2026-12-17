"""Registro in RAM, contesti separati a scadenza, nessun PIN o sessione conservata."""
from copy import deepcopy
from datetime import datetime, timezone
import threading
import time
import uuid

from .probe import Backend
from .diagnostics import IdentityError, diagnostic
from .x509 import temporal, eligibility


class IdentityManager:
    def __init__(self, *, backend=None, lifetime=300, maximum=128):
        self.backend = backend or Backend()
        self.lifetime, self.maximum = lifetime, maximum
        self._lock = threading.RLock()
        self._contexts = {}
        self._namespace = uuid.uuid4()

    @staticmethod
    def device(snapshot, identifier):
        value = next((d for d in snapshot['devices'] if d['id'] == identifier), None)
        if (not value or value['present'] is not True or value['stale'] or value['state'] != 'AVAILABLE'
                or (datetime.now(timezone.utc) - datetime.fromisoformat(value['last_seen'])).total_seconds() > 60):
            raise IdentityError('DEVICE_UNAVAILABLE')
        return deepcopy(value)

    def _context(self, snapshot, identifier):
        now = time.monotonic()
        with self._lock:
            for key in list(self._contexts):
                if now >= self._contexts[key]['expires']: del self._contexts[key]
            ctx = self._contexts.get(identifier)
            if not ctx: raise IdentityError('CONTEXT_INVALID')
            try:
                device = self.device(snapshot, ctx['device']['id'])
                if any(device.get(k) != ctx['device'].get(k) for k in ('middleware_id', 'slot_id', 'observation_id', 'token_label', 'manufacturer', 'model', 'serial', 'serial_encoding')):
                    raise IdentityError('CONTEXT_INVALID')
            except IdentityError:
                self._contexts.pop(identifier, None); raise
            return ctx

    def _records(self, ctx, result):
        values = {}
        for original in result['records']:
            record = deepcopy(original)
            cid = 'identity-' + uuid.uuid5(self._namespace, ctx['device']['id'] + ':' +
                    str(ctx['device'].get('observation_id')) + ':' + record['object_id']).hex
            record.update(id=cid, middleware_id=ctx['device']['middleware_id'], device_id=ctx['device']['id'], slot_id=ctx['device']['slot_id'])
            values[cid] = record
        ctx.update(records=values, complete=result['complete'], module_fingerprint=result['module_fingerprint'],
                   authenticated_observation=result['authenticated'], login_required=result['login_required'],
                   protected_authentication_path=result['protected_authentication_path'], pin_count_low=result['pin_count_low'],
                   selected=None, observed_at=datetime.now(timezone.utc).isoformat())

    @staticmethod
    def _cancelled(cancel):
        if cancel is not None and cancel.is_set(): raise IdentityError('CONTEXT_INVALID')

    def create(self, snapshot, device_id, *, cancel=None):
        device = self.device(snapshot, device_id)
        with self._lock:
            for identifier in list(self._contexts):
                if self._contexts[identifier]['expires'] <= time.monotonic(): del self._contexts[identifier]
            if len(self._contexts) >= self.maximum: raise IdentityError('CONTEXT_LIMIT')
        result = self.backend.run(device)
        self._cancelled(cancel)
        identifier = 'context-' + uuid.uuid4().hex
        ctx = {'id': identifier, 'device': device, 'expires': time.monotonic() + self.lifetime}
        self._records(ctx, result)
        with self._lock: self._contexts[identifier] = ctx
        return self.read(snapshot, identifier)

    def read(self, snapshot, identifier):
        with self._lock:
            ctx = self._context(snapshot, identifier)
            records = []
            for original in ctx['records'].values():
                record = {k: deepcopy(v) for k, v in original.items() if k not in ('object_id', 'public_key_fingerprint')}
                record['temporal_validity'] = temporal(record)
                record['signing_eligibility'] = eligibility(record, record['key_association'])
                if not ctx['complete']:
                    record['signing_eligibility'] = {'technical': False, 'status': 'DENIED', 'reasons': ['INVENTORY_TRUNCATED'], 'production_ready': False}
                records.append(record)
            if ctx['selected'] and not any(r['id'] == ctx['selected']['certificate_id'] and r['signing_eligibility']['technical'] for r in records):
                ctx['selected'] = None
            return {'context_id': identifier, 'device_id': ctx['device']['id'],
                    'middleware_id': ctx['device']['middleware_id'], 'expires_in': max(0, int(ctx['expires'] - time.monotonic())),
                    'complete': ctx['complete'], 'authenticated_observation': ctx['authenticated_observation'],
                    'session_open': None if ctx.get('operation_in_progress') else False,
                    'session_retained': False, 'operation_in_progress': ctx.get('operation_in_progress', False),
                    'enumeration_scope': 'AUTHENTICATED' if ctx['authenticated_observation'] else 'PUBLIC',
                    'private_inventory_complete': ctx['complete'] and ctx['authenticated_observation'], 'login_required': ctx['login_required'],
                    'protected_authentication_path': ctx['protected_authentication_path'], 'pin_count_low': ctx['pin_count_low'],
                    'observed_at': ctx['observed_at'], 'certificates': sorted(records, key=lambda r: r['id']),
                    'selection': deepcopy(ctx['selected']), 'diagnostics': [diagnostic('OK' if ctx['complete'] else 'INVENTORY_TRUNCATED')]}

    def certificate(self, snapshot, identifier, certificate_id):
        return next((r for r in self.read(snapshot, identifier)['certificates'] if r['id'] == certificate_id), None)

    def operate(self, snapshot, identifier, operation, *, certificate_id=None, key_id=None, cancel=None, **credentials):
        ctx = self._context(snapshot, identifier)
        with self._lock: ctx.update(operation_in_progress=True, selected=None)
        try:
            options = dict(credentials)
            if operation in ('challenge', 'validate'):
                record = ctx['records'].get(certificate_id)
                if not record: raise IdentityError('CERTIFICATE_NOT_FOUND')
                options.update(certificate_object_id=record['object_id'], key_id=key_id)
            result = self.backend.run(ctx['device'], operation, module_fingerprint=ctx['module_fingerprint'], **options)
            self._cancelled(cancel)
            with self._lock:
                self._records(ctx, result)
                ctx['operation_in_progress'] = False
            return self.read(snapshot, identifier)
        except Exception:
            with self._lock: self._contexts.pop(identifier, None)
            raise
        finally:
            with self._lock: ctx['operation_in_progress'] = False
            credentials.pop('pin', None)
            if 'options' in locals(): options.pop('pin', None)

    def select(self, snapshot, identifier, certificate_id, key_id, *, cancel=None):
        ctx = self._context(snapshot, identifier)
        try:
            self.backend.binding(ctx['device']['middleware_id'], ctx['module_fingerprint'])
        except Exception:
            with self._lock: self._contexts.pop(identifier, None)
            raise
        with self._lock:
            ctx = self._context(snapshot, identifier)
            record = ctx['records'].get(certificate_id)
            if not record: raise IdentityError('CERTIFICATE_NOT_FOUND')
            eligible = eligibility(record, record['key_association'])
            if not ctx['complete']: raise IdentityError('INVENTORY_TRUNCATED')
            if not eligible['technical']: raise IdentityError(eligible['reasons'][0])
            candidates = record['key_association']['candidates']
            if len(candidates) != 1 or candidates[0]['id'] != key_id: raise IdentityError('ASSOCIATION_AMBIGUOUS')
            self._cancelled(cancel)
            ctx['selected'] = {'id': 'selection-' + uuid.uuid4().hex, 'middleware_id': ctx['device']['middleware_id'],
                'device_id': ctx['device']['id'], 'certificate_id': certificate_id, 'key_id': key_id,
                'fingerprint_sha256': record['fingerprint_sha256'], 'requires_revalidation': True,
                'document_signing_implemented': False}
            return deepcopy(ctx['selected'])

    def validate(self, snapshot, identifier, *, cancel=None, **credentials):
        ctx = self._context(snapshot, identifier)
        selected = deepcopy(ctx['selected'])
        if not selected: raise IdentityError('SELECTION_REQUIRED')
        result = self.operate(snapshot, identifier, 'validate', certificate_id=selected['certificate_id'], key_id=selected['key_id'], cancel=cancel, **credentials)
        with self._lock:
            self._context(snapshot, identifier)['selected'] = selected
        # La sessione è già chiusa: questa rivalidazione non è una capability di firma.
        return {'valid': True, 'session_open': False, 'requires_revalidation_at_signing': True,
                'selection': selected, 'context_id': result['context_id']}

    def expire(self):
        with self._lock:
            expired = [key for key, ctx in self._contexts.items() if ctx['expires'] <= time.monotonic()]
            for key in expired: del self._contexts[key]
            return len(expired)

    def forget(self, snapshot, identifier, *, cancel=None):
        with self._lock: self._contexts.pop(identifier, None)
        return {'closed': True}

    def close(self):
        with self._lock: self._contexts.clear()
