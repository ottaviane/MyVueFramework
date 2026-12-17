"""Test di confine HTTP; dispositivi sostituiti con dati di test espliciti."""

import asyncio
import json
import os
import subprocess
import sys

import pytest

from agent import main
from agent.config import LOCAL_ORIGINS, PORT
from agent.security import canonical_origin
from asgi_helpers import call, headers, multipart


@pytest.mark.parametrize('origin,expected', [
    (None, 200), (f'http://127.0.0.1:{PORT}', 200), (f'http://localhost:{PORT}', 200),
    ('https://untrusted.example', 403), ('http://localhost:8000', 403),
    ('null', 403), ('', 403), ('*', 403),
    (f'http://localhost:{PORT}/', 403), (f'http://localhost:{PORT}?', 403),
    (f'http://localhost:{PORT}#', 403), (f'http://localhost:{PORT}.evil.example', 403),
    (f'http://localhost:{PORT},https://untrusted.example', 403),
    (f' http://localhost:{PORT}', 403), ('http://user:password@localhost', 403),
    ('http://localhost:999999', 403), ('http://LOCALHOST:18765', 403),
    ('http://localhost:018765', 403), ('file://localhost', 403),
])
def test_origin_policy(monkeypatch, origin, expected):
    monkeypatch.setattr(main, 'inspect_token', lambda: {'present': False, 'tokens': []})

    async def scenario():
        app = main.create_app()
        async with app.router.lifespan_context(app):
            raw = headers(*([] if origin is None else [(b'origin', origin.encode())]), authenticated=True)
            response = await call(app, '/api/token', headers=raw)
            assert response.status == expected
    asyncio.run(scenario())


@pytest.mark.parametrize('host,expected', [
    (f'127.0.0.1:{PORT}', 200), (f'localhost:{PORT}', 200), (f'LOCALHOST:{PORT}', 200),
    ('evil.example:18765', 400), ('127.0.0.1.evil.example:18765', 400),
    ('localhost.:18765', 400), ('127.0.0.1:8000', 400), ('localhost', 400),
    ('localhost:018765', 400), ('localhost:18765,evil.example', 400),
    ('user@localhost:18765', 400), ('[::1]:18765', 400), ('', 400),
])
def test_host_policy(monkeypatch, host, expected):
    monkeypatch.setattr(main, 'inspect_token', lambda: {'present': False, 'tokens': []})

    async def scenario():
        app = main.create_app()
        async with app.router.lifespan_context(app):
            result = await call(app, headers=[(b'host', host.encode()), (b'x-forwarded-host', b'localhost:18765')])
            assert result.status == expected
    asyncio.run(scenario())


@pytest.mark.parametrize('raw,expected', [
    ([], 400),
    (headers((b'host', b'localhost:18765')), 400),
    (headers((b'origin', b'null'), (b'origin', b'http://localhost:18765')), 403),
    (headers((b'origin', b'\xff')), 403),
    (headers((b'x-firmaagent-key', b'\xff')), 401),
    (headers((b'x-firmaagent-key', main.KEY.encode()), authenticated=True), 401),
])
def test_missing_duplicate_and_anomalous_headers(raw, expected):
    async def scenario():
        app = main.create_app()
        async with app.router.lifespan_context(app):
            response = await call(app, '/api/token', headers=raw)
            assert response.status == expected
    asyncio.run(scenario())


@pytest.mark.parametrize('origin,method,requested_headers,expected', [
    (f'http://127.0.0.1:{PORT}', 'POST', 'content-type,x-firmaagent-key', 200),
    (f'http://localhost:{PORT}', 'POST', 'x-firmaagent-key', 200),
    ('https://untrusted.example', 'POST', 'x-firmaagent-key', 403),
    ('null', 'POST', 'x-firmaagent-key', 403),
    (f'http://localhost:{PORT}', 'DELETE', 'x-firmaagent-key', 400),
    (f'http://localhost:{PORT}', 'POST', 'x-untrusted-header', 400),
])
def test_cors_preflight(origin, method, requested_headers, expected):
    async def scenario():
        app = main.create_app()
        async with app.router.lifespan_context(app):
            response = await call(app, '/api/sign', method='OPTIONS', headers=headers(
                (b'origin', origin.encode()),
                (b'access-control-request-method', method.encode()),
                (b'access-control-request-headers', requested_headers.encode())))
            assert response.status == expected
            if expected == 200:
                assert response.headers['access-control-allow-origin'] == origin
                assert '*' not in response.headers['access-control-allow-methods']
                assert '*' not in response.headers['access-control-allow-headers']
                assert 'access-control-allow-credentials' not in response.headers
            if expected == 403:
                assert 'access-control-allow-origin' not in response.headers
    asyncio.run(scenario())


def test_cors_does_not_replace_authentication():
    async def scenario():
        app = main.create_app()
        async with app.router.lifespan_context(app):
            origin = f'http://localhost:{PORT}'
            response = await call(app, '/api/sign', method='POST',
                                  headers=headers((b'origin', origin.encode())), body=b'invalid multipart')
            assert response.status == 401
            assert response.headers['access-control-allow-origin'] == origin
    asyncio.run(scenario())


def test_explicit_external_origin_still_cannot_obtain_key(monkeypatch):
    external = 'https://mfw.example'
    monkeypatch.setattr(main, 'ALLOWED_ORIGINS', sorted(LOCAL_ORIGINS | {external}))
    monkeypatch.setattr(main, 'inspect_token', lambda: {'present': False, 'tokens': []})

    async def scenario():
        app = main.create_app()
        async with app.router.lifespan_context(app):
            auth = headers((b'origin', external.encode()), authenticated=True)
            assert (await call(app, '/api/token', headers=auth)).status == 200
            response = await call(app, '/api/token', headers=headers((b'origin', external.encode())))
            assert response.status == 401
            assert response.headers['access-control-allow-origin'] == external
            assert (await call(app, '/api/session-key', headers=auth)).status == 403
            assert (await call(app, headers=[(b'host', b'mfw.example:18765'),
                                             (b'origin', external.encode())])).status == 400
    asyncio.run(scenario())


@pytest.mark.parametrize('origin', [None, f'http://127.0.0.1:{PORT}', f'http://localhost:{PORT}'])
def test_local_session_key_and_no_store(origin):
    async def scenario():
        app = main.create_app()
        async with app.router.lifespan_context(app):
            extra = [(b'referer', f'http://localhost:{PORT}/'.encode())]
            if origin is not None:
                extra.append((b'origin', origin.encode()))
            response = await call(app, '/api/session-key', headers=headers(*extra))
            assert response.status == 200
            assert response.headers['cache-control'] == 'no-store'
            assert response.json()['key'] == main.KEY
    asyncio.run(scenario())


@pytest.mark.parametrize('extra', [
    [(b'referer', b'https://untrusted.example/')],
    [(b'referer', b'http://localhost:18765/'), (b'referer', b'http://localhost:18765/')],
])
def test_session_key_rejects_bad_referer(extra):
    async def scenario():
        app = main.create_app()
        async with app.router.lifespan_context(app):
            assert (await call(app, '/api/session-key', headers=headers(*extra))).status == 403
    asyncio.run(scenario())


@pytest.mark.parametrize('configured', ['*', 'null', 'https://mfw.example/',
                                      'https://user:password@mfw.example', 'https://mfw.example,'])
def test_invalid_configuration_fails_closed(configured):
    env = os.environ.copy()
    env.update(FIRMAAGENT_ORIGINS=configured, PYTHONDONTWRITEBYTECODE='1')
    result = subprocess.run([sys.executable, '-c', 'import agent.config'], env=env,
                            capture_output=True, text=True, timeout=5)
    assert result.returncode != 0
    assert 'FIRMAAGENT_ORIGINS deve contenere' in result.stderr
    assert 'password@' not in result.stderr


def test_configuration_keeps_local_origins():
    env = os.environ.copy()
    env.update(FIRMAAGENT_ORIGINS='https://mfw.example', FIRMAAGENT_PORT='19001', PYTHONDONTWRITEBYTECODE='1')
    code = 'from agent.config import ALLOWED_ORIGINS,ALLOWED_HOSTS; import json; print(json.dumps([ALLOWED_ORIGINS,ALLOWED_HOSTS]))'
    result = subprocess.check_output([sys.executable, '-c', code], env=env, text=True, timeout=5)
    origins, hosts = json.loads(result)
    assert set(origins) == {'http://127.0.0.1:19001', 'http://localhost:19001', 'https://mfw.example'}
    assert set(hosts) == {'127.0.0.1:19001', 'localhost:19001'}


def test_validation_errors_do_not_echo_inputs():
    async def scenario():
        app = main.create_app()
        async with app.router.lifespan_context(app):
            body, content_type = multipart(pin='sensitive-test-pin', page='sensitive-invalid-value')
            response = await call(app, '/api/sign', method='POST', headers=headers(content_type, authenticated=True), body=body)
            assert response.status == 422
            assert response.json() == {'detail': 'Richiesta non valida'}
            assert b'sensitive' not in response.body
    asyncio.run(scenario())


def test_status_does_not_expose_middleware_exception(monkeypatch):
    def failure():
        raise RuntimeError('/private/path sensitive-test-pin')
    monkeypatch.setattr(main, 'inspect_token', failure)

    async def scenario():
        app = main.create_app()
        async with app.router.lifespan_context(app):
            response = await call(app)
            assert response.status == 200
            assert b'private' not in response.body and b'sensitive' not in response.body
    asyncio.run(scenario())


def test_certificate_failure_does_not_echo_pin(monkeypatch):
    def failure(pin):
        raise RuntimeError(pin + ' /private/middleware/path')
    monkeypatch.setattr(main, 'certificates', failure)

    async def scenario():
        app = main.create_app()
        async with app.router.lifespan_context(app):
            response = await call(app, '/api/certificates', method='POST',
                headers=headers((b'content-type', b'application/json'), authenticated=True),
                body=b'{"pin":"sensitive-test-pin"}')
            assert response.status == 400
            assert b'sensitive' not in response.body and b'private' not in response.body
    asyncio.run(scenario())


def test_malformed_sign_requires_auth_before_validation():
    async def scenario():
        app = main.create_app()
        async with app.router.lifespan_context(app):
            assert (await call(app, '/api/sign', method='POST')).status == 401
            response = await call(app, '/api/sign', method='POST', headers=headers(authenticated=True))
            assert response.status == 422
            assert response.json() == {'detail': 'Richiesta non valida'}
    asyncio.run(scenario())
