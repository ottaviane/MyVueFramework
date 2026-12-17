"""Storage/isolamento simulati; integrazione SoftHSM separata e opt-in."""
import importlib.util
import json
import os
from pathlib import Path
import subprocess
import sys

import pytest
from agent.middleware.inspection import fingerprint
from agent.middleware import registry as registry_module
from test_middleware_registry import elf

SCRIPT = Path(__file__).parent / 'lab' / 'softhsm' / 'lab.py'
spec = importlib.util.spec_from_file_location('firmaagent_lab', SCRIPT)
lab_module = importlib.util.module_from_spec(spec); spec.loader.exec_module(lab_module)
Lab, LabError = lab_module.Lab, lab_module.LabError


@pytest.fixture
def isolated(tmp_path, monkeypatch):
    module = elf(tmp_path / 'libsofthsm2.so')
    monkeypatch.setattr(registry_module, 'trusted_path', lambda *args, **kwargs: None)
    monkeypatch.setattr(lab_module, 'prerequisites', lambda module_path=None: {
        'ok': True, 'module': str(module), 'fingerprint': fingerprint(module)})
    lab = Lab(tmp_path / 'lab')
    lab.init()
    return lab, module


def test_missing_component_has_controlled_diagnostic(tmp_path):
    result = lab_module.prerequisites(tmp_path / 'absent.so')
    assert result['code'] == 'SOFTHSM_MISSING' and not result['ok']
    assert not result['system_install_performed']


def test_init_is_idempotent_private_and_does_not_save_pins(isolated):
    lab, module = isolated
    first = lab.load()
    assert not lab.init()['created'] and lab.load()['id'] == first['id']
    profile = registry_module.Registry(lab.root / 'profile')
    approved = [e for e in profile.entries() if e['approval']]
    assert len(approved) == 1 and approved[0]['path'] == str(module)
    assert all(not e['enabled'] for e in profile.entries() if e['id'] != approved[0]['id'])
    for path in lab.root.rglob('*'):
        assert path.stat().st_mode & 0o077 == 0
        if path.suffix == '.json':
            def check_keys(value):
                if isinstance(value, dict):
                    assert not set(value) & {'pin', 'user_pin', 'so_pin', 'password', 'secret'}
                    for nested in value.values(): check_keys(nested)
                elif isinstance(value, list):
                    for nested in value: check_keys(nested)
            check_keys(json.loads(path.read_text()))


def test_changed_module_is_never_reapproved_implicitly(isolated):
    lab, module = isolated
    module.write_bytes(module.read_bytes() + b'changed')
    with pytest.raises(LabError, match='cambiati'): lab.init()


@pytest.mark.parametrize('attack', ['symlink', 'foreign_file', 'foreign_config'])
def test_clean_refuses_unrecognized_resources_and_preserves_outside(isolated, tmp_path, attack):
    lab, module = isolated
    outside = tmp_path / 'outside'; outside.mkdir(); (outside / 'canary').write_text('KEEP')
    if attack == 'symlink': (lab.root / 'tokens' / 'escape').symlink_to(outside, target_is_directory=True)
    elif attack == 'foreign_file': (lab.root / 'unrelated.txt').write_text('KEEP')
    else: (lab.root / 'softhsm2.conf').write_text(f'directories.tokendir = {outside}\n')
    with pytest.raises((LabError, OSError)): lab.clean()
    assert (outside / 'canary').read_text() == 'KEEP' and lab.root.exists()


def test_clean_only_removes_generated_root_and_is_idempotent(isolated, tmp_path):
    lab, module = isolated
    outside = tmp_path / 'canary'; outside.write_text('KEEP')
    assert lab.clean()['removed'] and not lab.root.exists()
    assert not lab.clean()['removed'] and outside.read_text() == 'KEEP'


def test_environment_overrides_operational_settings(isolated, monkeypatch):
    lab, module = isolated
    monkeypatch.setenv('SOFTHSM2_CONF', '/etc/softhsm/softhsm2.conf')
    monkeypatch.setenv('FIRMAAGENT_CONFIG_DIR', '/operational')
    monkeypatch.setenv('FIRMAAGENT_PKCS11', '/real/device.so')
    env = lab.environment()
    assert env['SOFTHSM2_CONF'] == str(lab.root / 'softhsm2.conf')
    assert env['FIRMAAGENT_CONFIG_DIR'] == str(lab.root / 'profile')
    assert env['FIRMAAGENT_PKCS11'] == '' and env['FIRMAAGENT_PCSC'] == '0'
    assert os.environ['FIRMAAGENT_CONFIG_DIR'] == '/operational'


def test_foreign_root_is_not_adopted_or_deleted(tmp_path):
    path = tmp_path / 'foreign'; path.mkdir(mode=0o700)
    (path / 'canary').write_text('KEEP')
    lab = Lab(path)
    for command in (lab.init, lab.clean):
        with pytest.raises((LabError, OSError)): command()
    assert (path / 'canary').read_text() == 'KEEP'


def test_active_lab_blocks_native_mutation_and_cleanup(isolated):
    lab, module = isolated
    with lab.lock():
        with pytest.raises(LabError, match='occupato'): lab.clean()
        with pytest.raises(LabError, match='occupato'): lab.native('tokens', user_pin='synthetic-only', so_pin='other-synthetic')
    assert lab.root.exists()


def test_lab_rejects_runtime_or_historical_roots():
    for value in (lab_module.PROJECT / 'untracked-lab', lab_module.PROJECT.parent / '0.1' / 'lab'):
        with pytest.raises(LabError): Lab(value)


def real_http_inventory(lab):
    import socket, time
    from urllib.error import URLError
    from test_baseline import request
    with socket.socket() as sock:
        sock.bind(('127.0.0.1', 0)); port = sock.getsockname()[1]
    env = lab.environment(port)
    env['FIRMAAGENT_DEVICE_MONITOR'] = '0'
    with subprocess.Popen([sys.executable, 'run.py'], cwd=lab_module.PROJECT, env=env,
                          stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL) as process:
        try:
            base = f'http://127.0.0.1:{port}'
            deadline = time.monotonic() + 15
            while True:
                assert process.poll() is None
                try:
                    code, session = request(base, '/api/session-key')
                    if code == 200: break
                except (URLError, OSError): pass
                assert time.monotonic() < deadline
                time.sleep(.05)
            assert request(base, '/api/devices')[0] == 401
            auth = {'X-FirmaAgent-Key': session['key']}
            assert request(base, '/api/device-monitor/refresh', method='POST', headers=auth)[0] == 202
            while True:
                _, state = request(base, '/api/device-monitor', headers=auth)
                if state['generation'] and not state['updating']: break
                assert time.monotonic() < deadline
                time.sleep(.05)
            assert state['state'] == 'IDLE' and state['last_reason'] == 'OK'
            _, inventory = request(base, '/api/devices', headers=auth)
            ours = [d for d in inventory['devices'] if d['token_label'].startswith('FIRMAAGENT TEST ')]
            assert len(ours) == 2 and all(d['category'] == 'SOFTWARE_TOKEN' for d in ours)
            assert request(base, '/api/status')[1]['token']['tokens'] == []
        finally:
            process.terminate(); process.wait(timeout=15)


@pytest.mark.softhsm
def test_real_softhsm_crypto_inventory_and_clean(tmp_path):
    check = lab_module.prerequisites()
    if not check['ok']: pytest.skip('SoftHSM2 non installato: integrazione reale non eseguita')
    lab = Lab(tmp_path / 'lab')
    outside = tmp_path / 'canary'; outside.write_text('KEEP')
    try:
        assert lab.init()['created']
        assert not lab.init()['created']
        # PIN generati esclusivamente per test; mai salvati, stampati o negli argv.
        import secrets
        pins = {'user_pin': secrets.token_hex(8), 'so_pin': secrets.token_hex(8)}
        assert lab.native('tokens', **pins)['tokens_created'] == 2
        assert lab.native('tokens', **pins)['tokens_created'] == 0
        result = lab.native('material', user_pin=pins['user_pin'])
        again = lab.native('material', user_pin=pins['user_pin'])
        assert result == again
        assert len(result['tokens']) == 2
        assert all(not k['extractable'] and all(k[name] for name in ('sensitive', 'local', 'always_sensitive', 'never_extractable', 'challenge_verified')) for t in result['tokens'] for k in t['keys'])
        certs = result['tokens'][0]['certificates'] + result['tokens'][1]['certificates']
        assert any(not c['has_private_key'] for c in certs)
        assert sum(c['label'] == 'FIRMAAGENT TEST DUPLICATE' for c in certs) == 4
        from datetime import datetime, timezone
        now = datetime.now(timezone.utc)
        assert any(datetime.fromisoformat(c['not_after']) < now for c in certs)
        assert any(datetime.fromisoformat(c['not_before']) > now for c in certs)
        assert lab.native('status')['initialized_tokens'] == 2
        cli = subprocess.run([sys.executable, '-m', 'agent.middleware', 'devices', '--offline'],
                             env=lab.environment(), cwd=lab_module.PROJECT, capture_output=True, text=True, timeout=30)
        assert cli.returncode == 0, cli.stdout
        devices = json.loads(cli.stdout)['devices']
        ours = [d for d in devices if d['token_label'].startswith('FIRMAAGENT TEST ')]
        assert len(ours) == 2 and all(d['category'] == 'SOFTWARE_TOKEN' for d in ours)
        assert not any(d['physical_identity_confirmed'] for d in devices)
        real_http_inventory(lab)
        # Revoca reale: il worker deve fallire prima del caricamento operativo.
        registry = registry_module.Registry(lab.root / 'profile')
        registry.revoke(lab.module_id(lab.load()))
        with pytest.raises(LabError): lab.native('status')
    finally:
        pins = None
        lab.clean()
    assert outside.read_text() == 'KEEP' and not lab.root.exists()


@pytest.mark.parametrize('mode', ['valid', 'expired', 'future'])
def test_test_certificate_format_and_ca_signature_without_softhsm(isolated, monkeypatch, mode):
    """Criptografia reale in memoria, adattatore PKCS#11 simulato: non è HSM reale."""
    from cryptography import x509
    from cryptography.hazmat.primitives import hashes, serialization
    from cryptography.hazmat.primitives.asymmetric import padding, rsa
    from datetime import datetime, timezone
    lab, module = isolated
    monkeypatch.syspath_prepend(str(SCRIPT.parent))
    worker_spec = importlib.util.spec_from_file_location('fixture_lab_worker', SCRIPT.with_name('_worker.py'))
    worker = importlib.util.module_from_spec(worker_spec); worker_spec.loader.exec_module(worker)
    ca_key = rsa.generate_private_key(public_exponent=65537, key_size=2048)
    public = ca_key.public_key().public_bytes(serialization.Encoding.DER, serialization.PublicFormat.SubjectPublicKeyInfo)
    class MockPKCS11Private:
        def sign(self, value, *, mechanism):
            from pkcs11 import Mechanism
            assert mechanism == Mechanism.SHA256_RSA_PKCS
            return ca_key.sign(value, padding.PKCS1v15(), hashes.SHA256())
    der = worker.certificate(public, MockPKCS11Private(), data=lab.load(), identifier=b'fixture',
                             common_name='FIRMAAGENT TEST ONLY', mode=mode)
    certificate = x509.load_der_x509_certificate(der)
    ca_key.public_key().verify(certificate.signature, certificate.tbs_certificate_bytes,
                               padding.PKCS1v15(), certificate.signature_hash_algorithm)
    now = datetime.now(timezone.utc)
    assert (certificate.not_valid_after_utc < now) == (mode == 'expired')
    assert (certificate.not_valid_before_utc > now) == (mode == 'future')
    assert b'PRIVATE KEY' not in der


def test_unsafe_ancestor_is_rejected_without_leaving_partial_root(tmp_path, monkeypatch):
    if os.name == 'nt': pytest.skip('Permessi POSIX; ACL Windows da collaudare')
    module = elf(tmp_path / 'libsofthsm2.so')
    monkeypatch.setattr(lab_module, 'prerequisites', lambda module_path=None: {
        'ok': True, 'module': str(module), 'fingerprint': fingerprint(module)})
    parent = tmp_path / 'unsafe-parent'; parent.mkdir(mode=0o777); parent.chmod(0o777)
    lab = Lab(parent / 'lab')
    from agent.middleware.diagnostics import MiddlewareError
    with pytest.raises(MiddlewareError) as failure: lab.init()
    assert failure.value.code == 'PATH_UNTRUSTED' and not lab.root.exists()
