"""API/CLI reali, snapshot hardware simulati. Nessun PIN o firma hardware."""
import asyncio
import json
import os
import subprocess
import sys

import pytest
from agent import main
from agent.config import PORT
from agent.devices.cli import base_url
from asgi_helpers import call, headers
from test_baseline import running_agent, ROOT

ROUTES = [('/api/middleware/slots', 'GET'), ('/api/devices', 'GET'),
          ('/api/devices/device-test', 'GET'), ('/api/device-monitor', 'GET'),
          ('/api/device-monitor/refresh', 'POST'), ('/api/device-monitor/diagnostics', 'GET')]


@pytest.mark.parametrize('path,method', ROUTES)
@pytest.mark.parametrize('key', [None, b'wrong'])
def test_new_api_requires_key_before_body(path, method, key):
    async def scenario():
        supplied = headers() + ([(b'x-firmaagent-key', key)] if key else [])
        response = await call(main.create_app(), path, method=method, headers=supplied, body=b'bad')
        assert response.status == 401
    asyncio.run(scenario())


def test_authorized_api_contract_and_public_privacy(tmp_path, monkeypatch):
    from agent.devices.monitor import Monitor
    from agent.devices.history import History
    from test_devices_monitor import Backend
    monkeypatch.setattr(main, 'Monitor', lambda worker, **kwargs: Monitor(worker, backend=Backend(),
                        history=History(tmp_path / 'profile'), enabled=False))
    monkeypatch.setattr(main, 'inspect_token', lambda: {'present': True,
                      'tokens': [{'serial': 'private-hardware-number', 'label': 'private-label'}]})
    async def scenario():
        app = main.create_app()
        async with app.router.lifespan_context(app):
            public = await call(app)
            assert public.json()['token'] == {'present': True, 'tokens': []}
            assert b'private' not in public.body
            refresh = await call(app, '/api/device-monitor/refresh', method='POST', headers=headers(authenticated=True))
            assert refresh.status == 202
            await app.state.monitor._active
            data = await call(app, '/api/devices', headers=headers(authenticated=True))
            assert data.status == 200 and data.headers['cache-control'] == 'no-store'
            device = data.json()['devices'][0]
            response = await call(app, '/api/devices/' + device['id'], headers=headers(authenticated=True))
            assert response.json() == device
            for path, method in ROUTES:
                response = await call(app, path, method=method, headers=headers(authenticated=True))
                assert response.status == (404 if 'device-test' in path else 202 if method == 'POST' else 200)
                assert str(tmp_path).encode() not in response.body
            assert (await call(app, '/api/devices', headers=headers((b'origin', b'https://evil.invalid'), authenticated=True))).status == 403
            assert (await call(app, '/api/devices', headers=[(b'host', b'evil.invalid'), (b'x-firmaagent-key', main.KEY.encode())])).status == 400
    asyncio.run(scenario())


@pytest.mark.parametrize('value', ['https://localhost:18765', 'http://remote:18765',
    'http://localhost:18765/', 'http://user@localhost:18765', 'http://127.0.0.1:18765?x=1',
    'http://localhost', 'http://localhost:999999'])
def test_cli_refuses_nonlocal_or_ambiguous_urls(value):
    with pytest.raises(ValueError): base_url(value)


def test_cli_consults_running_service_without_secondary_native_scan():
    env = os.environ.copy()
    env['PYTHONDONTWRITEBYTECODE'] = '1'
    with running_agent(ROOT) as url:
        for command in ('devices', 'slots', 'monitor', 'diagnostics'):
            result = subprocess.run([sys.executable, '-m', 'agent.middleware', command, '--url', url],
                                    env=env, capture_output=True, text=True, timeout=5)
            assert result.returncode == 0, result.stdout
            assert isinstance(json.loads(result.stdout), dict)
            assert '"key"' not in result.stdout
        result = subprocess.run([sys.executable, '-m', 'agent.middleware', 'refresh', '--url', url, '--wait'],
                                env=env, capture_output=True, text=True, timeout=30)
        assert result.returncode in (0, 1)  # discovery can include non-approved installed providers
        assert json.loads(result.stdout)['generation'] >= 1
