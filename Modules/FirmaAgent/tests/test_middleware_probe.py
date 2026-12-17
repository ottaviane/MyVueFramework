"""Sonde native reali su librerie C sintetiche; nessun dispositivo/PIN."""
import os
from pathlib import Path
import shutil
import subprocess
import sys

import pytest

from agent.middleware.inspection import fingerprint
from agent.middleware.probe import verify
from agent.middleware.registry import Registry


@pytest.fixture
def compile_library(tmp_path):
    compiler = shutil.which('cc')
    if sys.platform != 'linux' or compiler is None:
        pytest.skip('Collaudo nativo sintetico richiede Linux e compilatore C già installato')
    def build(source, name='fixture', extra=()):
        cfile, library = tmp_path / (name + '.c'), tmp_path / ('lib' + name + '.so')
        cfile.write_text(source)
        subprocess.run([compiler, '-shared', '-fPIC', str(cfile), '-o', str(library), *extra], check=True,
                       capture_output=True, timeout=15)
        return library
    return build


def test_non_pkcs11_library_is_reported(compile_library):
    path = compile_library('int fixture(void) { return 1; }')
    assert verify(path, fingerprint(path))['code'] == 'NOT_PKCS11'


def test_native_stdout_cannot_spoof_probe_result(compile_library):
    path = compile_library('#include <stdio.h>\n__attribute__((constructor)) static void init(void) { puts("{\\\"code\\\":\\\"INITIALIZED\\\"}"); }')
    assert verify(path, fingerprint(path))['code'] == 'NOT_PKCS11'


def test_native_initialization_timeout_is_controlled(compile_library):
    path = compile_library('#include <unistd.h>\n__attribute__((constructor)) static void init(void) { sleep(30); }')
    result = verify(path, fingerprint(path), timeout=.5)
    assert result['code'] == 'INIT_TIMEOUT' and result['ok'] is False


def test_native_crash_does_not_stop_parent(compile_library):
    path = compile_library('#include <stdlib.h>\n__attribute__((constructor)) static void init(void) { abort(); }')
    result = verify(path, fingerprint(path))
    assert result['code'] == 'PROBE_CRASH' and result['exit_code'] != 0
    assert verify(path, {**fingerprint(path), 'sha256': '0' * 64})['code'] == 'CHANGED'


def test_pkcs11_initialization_error_is_distinct(compile_library):
    path = compile_library('unsigned long C_GetFunctionList(void **result) { return 5; }')
    assert verify(path, fingerprint(path))['code'] == 'INIT_ERROR'


def test_missing_native_dependency_is_distinct(compile_library, tmp_path):
    helper = compile_library('int dep(void) { return 1; }', name='phase2dep')
    path = compile_library('extern int dep(void); unsigned long C_GetFunctionList(void **r) { return dep(); }',
        extra=('-L' + str(tmp_path), '-lphase2dep', '-Wl,-rpath,' + str(tmp_path)))
    helper.unlink()
    assert verify(path, fingerprint(path))['code'] == 'DEPENDENCY_MISSING'


def test_real_installed_opensc_initializes_without_login(tmp_path):
    registry = Registry(tmp_path / 'real-profile')
    choices = [e for e in registry.entries() if e['family'] == 'opensc']
    if not choices:
        pytest.skip('OpenSC non installato o directory non attestabili in questo ambiente')
    entry = choices[0]
    registry.authorize(entry['id'], fingerprint(entry['path'])['sha256'])
    result = registry.check(entry['id'])
    assert result['code'] in ('NO_DEVICES', 'INITIALIZED'), result
    assert result['ok'] is True and result['vendor'] == 'OpenSC Project'
    # Questa verifica non apre sessioni, non usa PIN e non firma.


def test_real_opensc_is_compatible_with_phase1_worker(tmp_path):
    import json
    registry = Registry(tmp_path / 'real-worker-profile')
    entries = [e for e in registry.entries() if e['family'] == 'opensc']
    if not entries:
        pytest.skip('OpenSC non installato o directory non attestabili')
    env = os.environ.copy()
    env.update(FIRMAAGENT_PKCS11=entries[0]['path'], FIRMAAGENT_CONFIG_DIR=str(registry.store.directory),
               PYTHONDONTWRITEBYTECODE='1')
    script = '''
import asyncio,json
from agent.device_worker import DeviceWorker
from agent.token import inspect_token
async def test():
    worker=DeviceWorker()
    try:
        result=await worker.run(inspect_token)
        print(json.dumps({"present":result["present"],"error":result.get("error"),"tokens_count":len(result["tokens"])}))
    finally:
        await asyncio.to_thread(worker.close)
asyncio.run(test())
'''
    result = subprocess.run([sys.executable, '-c', script], env=env, capture_output=True, text=True, timeout=15)
    assert result.returncode == 0
    data = json.loads(result.stdout.splitlines()[-1])
    assert data['error'] is None
    assert type(data['present']) is bool and type(data['tokens_count']) is int


@pytest.mark.parametrize('failure', ['crash', 'timeout'])
def test_native_probe_failure_leaves_http_agent_responsive(compile_library, monkeypatch, failure):
    import asyncio
    import threading
    from agent import main
    from agent.middleware import runtime
    from asgi_helpers import call, sign
    source = ('#include <stdlib.h>\n__attribute__((constructor)) static void init(void) { abort(); }'
              if failure == 'crash' else
              '#include <unistd.h>\n__attribute__((constructor)) static void init(void) { sleep(30); }')
    path = compile_library(source)
    identity = fingerprint(path)
    started = threading.Event()
    entry = {'id': 'synthetic', 'path': str(path), 'approval': identity}
    # Solo registry/consenso sono simulati; sonda, codice C, worker e API reali.
    class FixtureRegistry:
        def select(self, legacy=None):
            return entry
        def check(self, identifier):
            started.set()
            result = verify(path, identity, timeout=.5)
            assert result['code'] == ('PROBE_CRASH' if failure == 'crash' else 'INIT_TIMEOUT')
            return result
    monkeypatch.setattr(runtime, 'Registry', FixtureRegistry)
    monkeypatch.setattr(runtime, '_loaded', None)
    monkeypatch.setattr(main, 'inspect_token', lambda: {'present': False, 'tokens': []})

    async def scenario():
        app = main.create_app()
        async with app.router.lifespan_context(app):
            operation = asyncio.create_task(sign(app))
            assert await asyncio.to_thread(started.wait, 3)
            assert (await asyncio.wait_for(call(app), 1)).status == 200
            assert (await operation).status == 400
            assert (await call(app)).status == 200
    asyncio.run(scenario())
    assert runtime._loaded is None


def test_native_fifo_result_cannot_block_parent(compile_library):
    import json
    source = '#include <sys/stat.h>\n#include <unistd.h>\n__attribute__((constructor)) static void init(void) { mkfifo("result.json",0600); _exit(0); }'
    path = compile_library(source)
    env = os.environ.copy()
    env['PYTHONDONTWRITEBYTECODE'] = '1'
    script = ('import json;from agent.middleware.probe import verify;'
              'from agent.middleware.inspection import fingerprint;'
              f'print(json.dumps(verify({str(path)!r},fingerprint({str(path)!r}))))')
    result = subprocess.run([sys.executable, '-c', script], env=env, capture_output=True, text=True, timeout=3)
    assert result.returncode == 0
    assert json.loads(result.stdout)['code'] == 'PROBE_PROTOCOL_ERROR'
