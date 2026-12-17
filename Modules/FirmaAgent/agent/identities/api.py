"""Contratti protetti e locali; sessioni e PIN limitati alla singola operazione."""
import threading
from typing import Literal
from fastapi import APIRouter, HTTPException, Request
from fastapi.responses import JSONResponse
from pydantic import BaseModel, ConfigDict, SecretStr
from .diagnostics import IdentityError, diagnostic


class Strict(BaseModel):
    model_config = ConfigDict(extra='forbid', strict=True)


class Context(Strict):
    device_id: str


class Authentication(Strict):
    pin: SecretStr | None = None
    protected_path: bool = False
    allow_final_try: bool = False


class Verification(Authentication):
    certificate_id: str
    key_id: str
    purpose: Literal['VERIFY_KEY_ASSOCIATION']


class Selection(Strict):
    certificate_id: str
    key_id: str


class Validation(Authentication):
    purpose: Literal['VERIFY_KEY_ASSOCIATION'] | None = None


def router(operation):
    api = APIRouter()
    def response(data): return JSONResponse(data, headers={'Cache-Control': 'no-store'})
    def error(exc):
        code = 404 if exc.code in ('CERTIFICATE_NOT_FOUND', 'CONTEXT_INVALID') else 409 if exc.code in ('DEVICE_UNAVAILABLE', 'DEVICE_REMOVED', 'MIDDLEWARE_CHANGED', 'ASSOCIATION_AMBIGUOUS') else 400
        return JSONResponse(diagnostic(exc.code), status_code=code, headers={'Cache-Control': 'no-store'})
    async def perform(req, method, *args, **kwargs):
        cancel = threading.Event()
        snapshot = req.app.state.monitor.snapshot()
        manager = req.app.state.identities
        def run(): return getattr(manager, method)(snapshot, *args, cancel=cancel, **kwargs)
        try: return response(await operation(req, run))
        finally: cancel.set(); kwargs.pop('pin', None)
    def credentials(body):
        return {'pin': body.pin.get_secret_value() if body.pin else None,
                'protected_path': body.protected_path, 'allow_final_try': body.allow_final_try}

    @api.post('/api/identity-contexts')
    async def create(body: Context, req: Request):
        return await perform(req, 'create', body.device_id)

    @api.get('/api/devices/{device_id}/certificates')
    async def enumerate_device(device_id: str, req: Request):
        return await perform(req, 'create', device_id)

    @api.get('/api/identity-contexts/{context_id}')
    async def context(context_id: str, req: Request):
        try: return response(req.app.state.identities.read(req.app.state.monitor.snapshot(), context_id))
        except IdentityError as exc: return error(exc)

    @api.get('/api/identity-contexts/{context_id}/certificates/{certificate_id}')
    async def certificate(context_id: str, certificate_id: str, req: Request):
        try:
            record = req.app.state.identities.certificate(req.app.state.monitor.snapshot(), context_id, certificate_id)
            if record is None: raise IdentityError('CERTIFICATE_NOT_FOUND')
            return response(record)
        except IdentityError as exc: return error(exc)

    @api.post('/api/identity-contexts/{context_id}/authenticate')
    async def authenticate(context_id: str, body: Authentication, req: Request):
        return await perform(req, 'operate', context_id, 'authenticate', **credentials(body))

    @api.post('/api/identity-contexts/{context_id}/verify-key')
    async def verify_key(context_id: str, body: Verification, req: Request):
        return await perform(req, 'operate', context_id, 'challenge', certificate_id=body.certificate_id,
                             key_id=body.key_id, purpose=body.purpose, **credentials(body))

    @api.post('/api/identity-contexts/{context_id}/select')
    async def select(context_id: str, body: Selection, req: Request):
        return await perform(req, 'select', context_id, body.certificate_id, body.key_id)

    @api.post('/api/identity-contexts/{context_id}/validate')
    async def validate(context_id: str, body: Validation, req: Request):
        return await perform(req, 'validate', context_id, purpose=body.purpose, **credentials(body))

    @api.post('/api/identity-contexts/{context_id}/close')
    async def close(context_id: str, req: Request):
        return await perform(req, 'forget', context_id)

    @api.get('/api/identity-contexts/{context_id}/diagnostics')
    async def diagnostics(context_id: str, req: Request):
        try:
            state = req.app.state.identities.read(req.app.state.monitor.snapshot(), context_id)
            return response({key: value for key, value in state.items() if key not in ('certificates', 'selection')} | {
                'certificates': [{'id': item['id'], 'temporal_validity': item['temporal_validity'],
                    'association_state': item['key_association']['state'], 'signing_eligibility': item['signing_eligibility'],
                    'diagnostics': item['diagnostics']} for item in state['certificates']]})
        except IdentityError as exc: return error(exc)

    return api
