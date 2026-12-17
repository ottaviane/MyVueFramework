"""Confine HTTP locale e cancellazione: backend simulato, HTTP/worker reali."""
import asyncio
import json
import threading

import pytest
from agent import main
from agent.config import LOCAL_ORIGINS
from agent.identities.manager import IdentityManager
from agent.device_worker import DeviceBusy
from asgi_helpers import call, headers
from test_identities import manager, signer_key, snapshot

ROUTES = [('/api/identity-contexts', 'POST'), ('/api/devices/device-a/certificates','GET'),
    ('/api/identity-contexts/context-a','GET'), ('/api/identity-contexts/context-a/authenticate','POST'),
    ('/api/identity-contexts/context-a/verify-key','POST'), ('/api/identity-contexts/context-a/select','POST'),
    ('/api/identity-contexts/context-a/validate','POST'), ('/api/identity-contexts/context-a/close','POST'),
    ('/api/identity-contexts/context-a/diagnostics','GET'),
    ('/api/identity-contexts/context-a/certificates/identity-a','GET')]


@pytest.mark.parametrize('path,method', ROUTES)
@pytest.mark.parametrize('key', [None,b'wrong'])
def test_identity_endpoints_require_key_before_parsing(path, method, key):
    async def scenario():
        raw = headers() + ([(b'x-firmaagent-key', key)] if key else [])
        result = await call(main.create_app(), path, method=method, headers=raw, body=b'not JSON')
        assert result.status == 401
    asyncio.run(scenario())


@pytest.mark.parametrize('path,method', ROUTES + [('/api/certificates','POST'),('/api/sign','POST')])
def test_even_whitelisted_external_origin_cannot_authenticate_or_read_context(monkeypatch, path, method):
    external = 'https://mfw.example'
    monkeypatch.setattr(main,'ALLOWED_ORIGINS',sorted(LOCAL_ORIGINS | {external}))
    async def scenario():
        result = await call(main.create_app(), path, method=method,
            headers=headers((b'origin',external.encode()), authenticated=True), body=b'{"pin":"TEST SECRET"}')
        assert result.status == 403 and b'TEST SECRET' not in result.body
        preflight = await call(main.create_app(), path, method='OPTIONS', headers=headers(
            (b'origin',external.encode()),(b'access-control-request-method',method.encode())))
        assert preflight.status == 403
    asyncio.run(scenario())


@pytest.mark.parametrize('extra', [(b'referer',b'https://mfw.example/'), (b'sec-fetch-site',b'cross-site')])
def test_native_bootstrap_does_not_override_external_request_context(extra):
    async def scenario():
        assert (await call(main.create_app(), '/api/identity-contexts', method='POST',
                           headers=headers(extra,authenticated=True),body=b'{}')).status == 403
    asyncio.run(scenario())


def test_pin_validation_errors_do_not_echo_secret_and_legacy_no_longer_tries_all_tokens(monkeypatch):
    async def scenario():
        app = main.create_app()
        async with app.router.lifespan_context(app):
            value = {'pin': 'TEST-DO-NOT-ECHO','extra': 'not permitted'}
            result = await call(app,'/api/identity-contexts/context-a/authenticate',method='POST',
                                headers=headers((b'content-type',b'application/json'),authenticated=True),body=json.dumps(value).encode())
            assert result.status == 422 and b'TEST-DO-NOT-ECHO' not in result.body
            result = await call(app,'/api/certificates',method='POST',
                                headers=headers((b'content-type',b'application/json'),authenticated=True),body=b'{"pin":"TEST"}')
            assert result.status == 400 and result.json()['code'] == 'SELECTION_REQUIRED'
    asyncio.run(scenario())


def test_cancelled_authentication_keeps_worker_until_native_cleanup(manager, monkeypatch):
    monkeypatch.setattr(main,'IdentityManager',lambda:manager)
    monkeypatch.setattr(main,'inspect_token',lambda:{'present':False,'tokens':[]})
    async def scenario():
        app = main.create_app()
        async with app.router.lifespan_context(app):
            app.state.monitor._snapshot = {**app.state.monitor._snapshot,**snapshot()}
            context = manager.create(snapshot(),'device-a')['context_id']
            manager.backend.closed.clear(); manager.backend.block=True
            disconnected=asyncio.Event()
            operation=asyncio.create_task(call(app,'/api/identity-contexts/'+context+'/authenticate',method='POST',
                headers=headers((b'content-type',b'application/json'),authenticated=True),body=b'{"pin":"TEST ONLY"}',disconnect=disconnected))
            try:
                assert await asyncio.to_thread(manager.backend.started.wait,2)
                cached = manager.read(snapshot(),context)
                assert cached['operation_in_progress'] and cached['session_open'] is None and not cached['session_retained']
                assert (await asyncio.wait_for(call(app),1)).status == 200
                disconnected.set()
                assert (await operation).status == 499
                assert app.state.devices.busy and not manager.backend.closed.is_set()
                with pytest.raises(DeviceBusy): app.state.devices.submit(lambda:None,idle_only=True)
            finally: manager.backend.release.set()
        assert manager.backend.closed.is_set() and not manager._contexts
    asyncio.run(scenario())


def test_diagnostics_minimize_personal_data(manager, monkeypatch):
    monkeypatch.setattr(main,'IdentityManager',lambda:manager)
    async def scenario():
        app=main.create_app()
        async with app.router.lifespan_context(app):
            app.state.monitor._snapshot={**app.state.monitor._snapshot,**snapshot()}
            context=manager.create(snapshot(),'device-a')['context_id']
            result=await call(app,'/api/identity-contexts/'+context+'/diagnostics',headers=headers(authenticated=True))
            assert result.status==200
            body=result.json()
            assert body['certificates'] and all('subject' not in r and 'label' not in r and 'serial_number' not in r for r in body['certificates'])
    asyncio.run(scenario())


def test_last_attempt_authorization_requires_a_real_boolean():
    async def scenario():
        result=await call(main.create_app(),'/api/identity-contexts/context-a/authenticate',method='POST',
            headers=headers((b'content-type',b'application/json'),authenticated=True),
            body=b'{"pin":"TEST SECRET","allow_final_try":"true"}')
        assert result.status==422 and b'TEST SECRET' not in result.body
    asyncio.run(scenario())
