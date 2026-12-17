"""Integrazione nativa 4B: token software, HTTP reale, nessun dispositivo fisico."""
from concurrent.futures import ThreadPoolExecutor
from contextlib import contextmanager
import json
from pathlib import Path
import secrets
import socket
import subprocess
import sys
import time
from urllib.error import HTTPError, URLError
from urllib.request import build_opener, ProxyHandler, Request

import pytest
from test_softhsm_lab import Lab, lab_module
from agent.middleware.registry import Registry


@contextmanager
def service(lab):
    with socket.socket() as sock:
        sock.bind(('127.0.0.1', 0)); port = sock.getsockname()[1]
    env = lab.environment(port); env['FIRMAAGENT_DEVICE_MONITOR'] = '0'
    base = f'http://127.0.0.1:{port}'; http = build_opener(ProxyHandler({})); key = None
    def call(path, body=None, *, auth=True):
        headers = {'X-FirmaAgent-Key': key} if auth and key else {}
        raw = None
        if body is not None: headers['Content-Type'] = 'application/json'; raw = json.dumps(body).encode()
        req = Request(base + path, headers=headers, data=raw)
        try: reply = http.open(req, timeout=60)
        except HTTPError as exc: reply = exc
        with reply: return reply.status, json.loads(reply.read())
    process = subprocess.Popen([sys.executable, 'run.py'], cwd=lab_module.PROJECT, env=env,
                                stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    try:
        deadline = time.monotonic() + 15
        while time.monotonic() < deadline:
            assert process.poll() is None
            try:
                code, session = call('/api/session-key', auth=False)
                if code == 200: key = session['key']; break
            except (URLError, OSError): pass
            time.sleep(.05)
        assert key
        assert call('/api/device-monitor/refresh', {})[0] == 202
        while time.monotonic() < deadline:
            _, status = call('/api/device-monitor')
            if status['generation'] and not status['updating']: break
            time.sleep(.05)
        assert status['last_reason'] == 'OK'
        yield call, base
    finally:
        process.terminate(); process.wait(timeout=15)


@pytest.mark.softhsm
def test_real_identity_lifecycle_and_adversarial_objects(tmp_path):
    if not lab_module.prerequisites()['ok']: pytest.skip('SoftHSM2 assente: nessuna prova nativa')
    lab = Lab(tmp_path / 'lab')
    user_pin, so_pin = secrets.token_hex(8), secrets.token_hex(8)
    canary = tmp_path / 'outside'; canary.write_text('KEEP')
    try:
        lab.init(); lab.native('tokens', user_pin=user_pin, so_pin=so_pin)
        lab.native('material', user_pin=user_pin)
        fixtures = lab.native('identity-fixtures', user_pin=user_pin)
        assert lab.native('identity-fixtures', user_pin=user_pin) == fixtures
        with service(lab) as (call, base):
            devices = call('/api/devices')[1]['devices']
            a = next(d for d in devices if d['token_label'].endswith(' A'))
            b = next(d for d in devices if d['token_label'].endswith(' B'))
            assert call('/api/devices/' + a['id'] + '/certificates', auth=False)[0] == 401
            code, public = call('/api/devices/' + a['id'] + '/certificates')
            assert code == 200, public
            assert '90' not in [r['cka_id'] for r in public['certificates']]
            ctx = public['context_id']; root = '/api/identity-contexts/' + ctx
            assert any(r['key_association']['state'] == 'AUTH_REQUIRED' for r in public['certificates'])
            code, authenticated = call(root + '/authenticate', {'pin': user_pin})
            assert code == 200, authenticated
            assert authenticated['session_open'] is False
            records = {r['cka_id']: r for r in authenticated['certificates']}
            assert records['10']['public_key_algorithm'] == 'RSA' and records['10']['key_size'] == 2048
            assert records['20']['public_key_algorithm'] == 'EC' and records['20']['curve'] == 'secp256r1'
            assert records['10']['label'] == records['11']['label'] and records['10']['id'] != records['11']['id']
            assert records['12']['temporal_validity'] == 'EXPIRED' and not records['12']['signing_eligibility']['technical']
            assert records['13']['temporal_validity'] == 'NOT_YET_VALID' and not records['13']['signing_eligibility']['technical']
            assert records['30']['key_association']['state'] == 'NOT_FOUND'
            assert records['40']['key_association']['state'] == 'AMBIGUOUS'
            assert records['51']['key_association']['state'] == 'VERIFIED_PUBLIC_ATTRIBUTES'
            assert records['51']['key_association']['candidates'][0]['cka_id'] == '50'
            assert records['60']['key_association']['state'] == 'FAILED'
            assert records['70']['key_association']['state'] == 'UNUSABLE'
            assert records['93']['key_association']['state'] == 'INCOMPATIBLE'
            assert records['90']['access'] == 'AUTHENTICATED'
            assert records['91']['instances'] == 2 and records['91']['key_association']['state'] == 'AMBIGUOUS'
            if not fixtures['skipped']:
                assert records['80']['malformed'] and not records['80']['signing_eligibility']['technical']
            assert all(r['trust_status'] == 'NOT_VERIFIED' and r['revocation_status'] == 'NOT_CHECKED' for r in records.values())
            def selection(record): return {'certificate_id': record['id'], 'key_id': record['key_association']['candidates'][0]['id']}
            for identifier in ('12', '13', '40', '60', '70', '91', '93'):
                assert call(root + '/select', selection(records[identifier]))[0] == 400
            ec = records['20']
            code, verified = call(root + '/verify-key', {**selection(ec), 'pin': user_pin, 'purpose': 'VERIFY_KEY_ASSOCIATION'})
            assert code == 200, verified
            ec = next(r for r in verified['certificates'] if r['cka_id'] == '20')
            assert ec['key_association']['state'] == 'VERIFIED_CHALLENGE'
            assert call(root + '/select', selection(ec))[0] == 200
            code, validated = call(root + '/validate', {'pin': user_pin, 'purpose': 'VERIFY_KEY_ASSOCIATION'})
            assert code == 200 and validated['valid'], validated
            # Nuovo contesto pubblico: prova effettiva di logout/chiusura tra operazioni.
            _, second_public = call('/api/devices/' + a['id'] + '/certificates')
            assert '90' not in [r['cka_id'] for r in second_public['certificates']]
            _, cb = call('/api/devices/' + b['id'] + '/certificates')
            root_b = '/api/identity-contexts/' + cb['context_id']
            code, auth_b = call(root_b + '/authenticate', {'pin': user_pin}); assert code == 200, auth_b
            rb = next(r for r in auth_b['certificates'] if r['cka_id'] == '10')
            with ThreadPoolExecutor(max_workers=2) as pool:
                first = pool.submit(call, root + '/select', selection(records['10']))
                second = pool.submit(call, root_b + '/select', selection(rb))
                sa, sb = first.result(), second.result()
            assert sa[0] == sb[0] == 200
            assert sa[1]['device_id'] == a['id'] and sb[1]['device_id'] == b['id']
            assert sa[1]['id'] != sb[1]['id']
            assert call(root + '/validate', {'pin': user_pin})[1]['valid']
            # Un solo PIN errato sul token di TEST: nessun retry; contesto invalidato.
            wrong_root = '/api/identity-contexts/' + second_public['context_id']
            code, failure = call(wrong_root + '/authenticate', {'pin': 'wrong-test-only'})
            assert code == 400 and failure['code'] == 'PIN_INCORRECT', failure
            assert call(wrong_root)[0] == 404
            assert call(root_b + '/authenticate', {'pin': user_pin})[0] == 200
            assert all(k['attributes']['sensitive'] and not k['attributes']['extractable'] for k in records['10']['key_association']['candidates'])
            _, negative = call('/api/devices/' + a['id'] + '/certificates')
            negative_root = '/api/identity-contexts/' + negative['context_id']
            _, negative = call(negative_root + '/authenticate', {'pin': user_pin})
            wrong_ec = next(r for r in negative['certificates'] if r['cka_id'] == '96')
            code, failure = call(negative_root + '/verify-key', {**selection(wrong_ec), 'pin': user_pin, 'purpose': 'VERIFY_KEY_ASSOCIATION'})
            assert code == 400 and failure['code'] == 'MATCH_FAILED', failure
            assert call(negative_root)[0] == 404
            registry = Registry(lab.root / 'profile'); registry.revoke(lab.module_id(lab.load()))
            code, failure = call(root + '/select', selection(records['10']))
            assert code == 400 and failure['code'] == 'MIDDLEWARE_UNAUTHORIZED', failure
            assert call(root)[0] == 404
            assert call(root_b + '/close', {})[0] == 200
            assert call(root_b)[0] == 404
    finally:
        user_pin = so_pin = None
        lab.clean()
    assert canary.read_text() == 'KEEP' and not lab.root.exists()
    (tmp_path / 'report.json').write_text(json.dumps({'fixtures': fixtures,
        'public_certificate_records': len(public['certificates']), 'authenticated_certificate_records': len(records),
        'rsa_and_ec': True, 'private_certificate_hidden_after_logout': True,
        'association_states': {key: value['key_association']['state'] for key,value in records.items()},
        'negative_association_before_challenge': wrong_ec['key_association']['state'],
        'ambiguous_and_incompatible_denied': True, 'challenge_positive_and_negative': True,
        'concurrent_contexts_isolated': True, 'wrong_pin_no_retry': True, 'revocation_denied': True,
        'cleanup_canary_untouched': True}, indent=2))
