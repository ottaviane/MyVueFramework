"""Unità e simulazioni 4B: policy X.509, associazione, contesti e sessioni."""
import asyncio
from contextlib import contextmanager
from copy import deepcopy
from datetime import datetime, timedelta, timezone
import json
from types import SimpleNamespace
import threading

import pytest
from cryptography import x509
from cryptography.hazmat.primitives import hashes
from cryptography.hazmat.primitives.asymmetric import rsa
from cryptography.x509.oid import NameOID, ExtendedKeyUsageOID, ObjectIdentifier
from cryptography.hazmat.primitives.serialization import Encoding
from agent.identities.x509 import analyze, eligibility
from agent.identities.association import associate
from agent.identities.diagnostics import IdentityError, exception_code, diagnostic
from agent.identities.manager import IdentityManager
from agent.identities.native import opened


@pytest.fixture(scope='module')
def signer_key(): return rsa.generate_private_key(public_exponent=65537, key_size=2048)


def der(key, *, ca=False, before=-1, after=1, usage=True, eku=None, qc=False, encryption=False, signing=True):
    now = datetime.now(timezone.utc)
    name = x509.Name([x509.NameAttribute(NameOID.COMMON_NAME, 'TEST ONLY'), x509.NameAttribute(NameOID.GIVEN_NAME, 'Test'), x509.NameAttribute(NameOID.SURNAME, 'Fittizio')])
    builder = (x509.CertificateBuilder().subject_name(name).issuer_name(name).public_key(key.public_key())
               .serial_number(1).not_valid_before(now + timedelta(days=before)).not_valid_after(now + timedelta(days=after))
               .add_extension(x509.BasicConstraints(ca=ca, path_length=None), True))
    if usage: builder = builder.add_extension(x509.KeyUsage(signing, False, encryption, encryption, False, ca, ca, False, False), True)
    if eku: builder = builder.add_extension(x509.ExtendedKeyUsage(eku), False)
    if qc:
        builder = builder.add_extension(x509.CertificatePolicies([x509.PolicyInformation(ObjectIdentifier('1.3.6.1.4.1.55555.1'), None)]), False)
        builder = builder.add_extension(x509.UnrecognizedExtension(ObjectIdentifier('1.3.6.1.5.5.7.1.3'), b'\x30\x0a\x30\x08\x06\x06\x2b\x06\x01\x04\x01\x01'), False)
    return builder.sign(key, hashes.SHA256()).public_bytes(Encoding.DER)


@pytest.mark.parametrize('options,category,validity,allowed', [({}, 'SIGNING', 'VALID', True),
    ({'ca': True}, 'CA', 'VALID', False), ({'before': -5, 'after': -1}, 'SIGNING', 'EXPIRED', False),
    ({'before': 1, 'after': 5}, 'SIGNING', 'NOT_YET_VALID', False), ({'usage': False}, 'UNKNOWN', 'VALID', False),
    ({'eku': [ExtendedKeyUsageOID.CLIENT_AUTH]}, 'AUTHENTICATION', 'VALID', False),
    ({'encryption': True}, 'MULTIPURPOSE', 'VALID', True),
    ({'signing': False, 'encryption': True}, 'ENCRYPTION', 'VALID', False)])
def test_x509_separates_usage_validity_and_trust(signer_key, options, category, validity, allowed):
    record = analyze(der(signer_key, **options))
    assert record['category'] == category and record['temporal_validity'] == validity
    decision = eligibility(record, {'state': 'VERIFIED_PUBLIC_ATTRIBUTES'})
    assert decision['technical'] == allowed and not decision['production_ready']
    assert record['trust_status'] == 'NOT_VERIFIED' and record['revocation_status'] == 'NOT_CHECKED'
    assert record['given_name'] == 'Test' and record['surname'] == 'Fittizio'


def test_qc_and_policies_are_declarations_never_qualification(signer_key):
    record = analyze(der(signer_key, qc=True))
    assert record['certificate_policies'] == ['1.3.6.1.4.1.55555.1']
    assert record['qc_statements']['present'] and not record['qc_statements']['qualified_verified']
    assert record['qualification_status'] == 'NOT_VERIFIED'


@pytest.mark.parametrize('data', [b'', b'not DER', b'\x30\x02\x01\x00', b'Z' * (128*1024+1)])
def test_malformed_certificate_is_denied(data):
    record = analyze(data)
    assert record['malformed'] and not eligibility(record, {'state': 'VERIFIED_CHALLENGE'})['technical']


def key(**changes):
    result = {'id': 'key-1', 'cka_id': '10', 'label': 'DUPLICATE', 'instances': 1,
              'public_key_fingerprint': 'public', 'attributes': {'class': 'PRIVATE_KEY', 'key_type': 'RSA',
              'sign': True, 'private': True, 'sensitive': True, 'extractable': False}}
    result.update(changes); return result


@pytest.mark.parametrize('keys,authenticated,complete,expected', [([], False, True, 'AUTH_REQUIRED'),
    ([], True, True, 'NOT_FOUND'), ([key()], True, True, 'VERIFIED_PUBLIC_ATTRIBUTES'),
    ([key(cka_id='11')], True, True, 'VERIFIED_PUBLIC_ATTRIBUTES'),
    ([key(), key(id='key-2')], True, True, 'AMBIGUOUS'), ([key(instances=2)], True, True, 'AMBIGUOUS'),
    ([key(public_key_fingerprint=None)], True, True, 'FOUND'),
    ([key(public_key_fingerprint='different')], True, True, 'FAILED'),
    ([key()], True, False, 'NOT_VERIFIABLE')])
def test_association_uses_cryptography_and_never_first_key(keys, authenticated, complete, expected):
    record = {'cka_id': '10', 'public_key_fingerprint': 'public', 'public_key_algorithm': 'RSA'}
    result = associate(record, keys, authenticated=authenticated, login_required=True, complete=complete)
    assert result['state'] == expected


@pytest.mark.parametrize('attribute,value,state', [('sign', False, 'UNUSABLE'), ('sign', None, 'UNUSABLE'),
    ('sensitive', None, 'UNUSABLE'), ('extractable', True, 'UNUSABLE'), ('private', False, 'UNUSABLE'),
    ('key_type', 'EC', 'INCOMPATIBLE'), ('class', None, 'INCOMPATIBLE')])
def test_unavailable_or_incompatible_key_attributes_block_use(attribute, value, state):
    candidate = key(); candidate['attributes'][attribute] = value
    assert associate({'cka_id': '10', 'public_key_algorithm': 'RSA', 'public_key_fingerprint': 'public'},
                     [candidate], authenticated=True, login_required=True)['state'] == state


def snapshot():
    return {'devices': [{'id': 'device-a', 'middleware_id': 'mid-a', 'slot_id': 1, 'present': True,
        'stale': False, 'state': 'AVAILABLE', 'last_seen': datetime.now(timezone.utc).isoformat(),
        'observation_id': 'observation-a', 'token_label': 'TEST', 'manufacturer': 'TEST', 'model': 'RSA',
        'serial': '1', 'serial_encoding': 'text'}]}


class Backend:
    def __init__(self, record):
        self.record = record; self.revoked = False; self.calls = 0
        self.started, self.release, self.closed = threading.Event(), threading.Event(), threading.Event()
        self.block = False
    def binding(self, middleware, expected):
        if self.revoked: raise IdentityError('MIDDLEWARE_UNAUTHORIZED')
    def run(self, device, operation='public', **options):
        self.calls += 1
        try:
            if self.block and operation != 'public':
                self.started.set(); self.release.wait(3)
            if options.get('pin') == 'wrong': raise IdentityError('PIN_INCORRECT')
            record = deepcopy(self.record)
            record['key_association'] = {'state': 'AUTH_REQUIRED', 'candidates': []} if operation == 'public' else {
                'state': 'VERIFIED_PUBLIC_ATTRIBUTES', 'candidates': [key()]}
            return {'records': [record], 'complete': True, 'module_fingerprint': {'sha256': 'x'},
                    'authenticated': operation != 'public', 'login_required': True,
                    'protected_authentication_path': False, 'pin_count_low': False}
        finally: self.closed.set()


@pytest.fixture
def manager(signer_key):
    record = {**analyze(der(signer_key)), 'object_id': 'cert-x', 'cka_id': '10', 'label': 'TEST',
              'instances': 1, 'access': 'PUBLIC', 'public_key_fingerprint': 'public'}
    return IdentityManager(backend=Backend(record))


def authenticated(manager, snap):
    ctx = manager.create(snap, snap['devices'][0]['id'])['context_id']
    state = manager.operate(snap, ctx, 'authenticate', pin='synthetic-secret-do-not-log')
    return ctx, state['certificates'][0]


def test_contexts_are_isolated_and_never_contain_pin(manager):
    snap = snapshot(); first, cert = authenticated(manager, snap); second, cert2 = authenticated(manager, snap)
    a = manager.select(snap, first, cert['id'], 'key-1')
    b = manager.select(snap, second, cert2['id'], 'key-1')
    assert a['id'] != b['id'] and manager.read(snap, first)['selection'] == a
    assert manager.read(snap, second)['selection'] == b
    assert 'synthetic-secret-do-not-log' not in repr(manager._contexts)
    assert manager.validate(snap, first, pin='synthetic')['valid']
    assert manager.read(snap, first)['selection'] == a
    manager.forget(snap, first)
    with pytest.raises(IdentityError): manager.read(snap, first)
    assert manager.read(snap, second)['selection'] == b


@pytest.mark.parametrize('change', ['removed', 'stale', 'replacement', 'observation', 'expiry', 'revoke'])
def test_selection_invalidation(manager, change):
    snap = snapshot(); ctx, cert = authenticated(manager, snap)
    manager.select(snap, ctx, cert['id'], 'key-1')
    if change == 'removed': snap['devices'][0]['present'] = False
    if change == 'stale': snap['devices'][0]['stale'] = True
    if change == 'replacement': snap['devices'][0]['serial'] = '2'
    if change == 'observation': snap['devices'][0]['observation_id'] = 'new'
    if change == 'expiry': manager._contexts[ctx]['expires'] = 0
    if change == 'revoke': manager.backend.revoked = True
    with pytest.raises(IdentityError): manager.select(snap, ctx, cert['id'], 'key-1')
    with pytest.raises(IdentityError): manager.read(snap, ctx)


def test_auth_failure_and_cancellation_drop_context_without_retries(manager):
    snap = snapshot(); ctx, cert = authenticated(manager, snap)
    calls = manager.backend.calls
    with pytest.raises(IdentityError, match='PIN errato'): manager.operate(snap, ctx, 'authenticate', pin='wrong')
    assert manager.backend.calls == calls + 1
    with pytest.raises(IdentityError): manager.read(snap, ctx)
    cancelled = threading.Event(); cancelled.set()
    with pytest.raises(IdentityError): manager.create(snap, 'device-a', cancel=cancelled)
    assert not manager._contexts


@pytest.mark.parametrize('flag,code', [('USER_PIN_LOCKED', 'PIN_LOCKED'), ('USER_PIN_FINAL_TRY', 'PIN_LAST_TRY')])
def test_pin_status_prevents_implicit_attempts(flag, code):
    from pkcs11 import TokenFlag
    calls = []
    token = SimpleNamespace(flags=getattr(TokenFlag, flag) | TokenFlag.LOGIN_REQUIRED, open=lambda **kwargs: calls.append(kwargs))
    with pytest.raises(IdentityError) as failure:
        with opened(token, {'operation': 'authenticate', 'pin': 'TEST'}): pass
    assert failure.value.code == code and calls == []


def test_protected_path_is_simulated_and_closes_session():
    from pkcs11 import TokenFlag, PROTECTED_AUTH
    events = []
    @contextmanager
    def open_session(**options):
        assert options['user_pin'] is PROTECTED_AUTH
        events.append('open')
        try: yield object()
        finally: events.append('close')
    token = SimpleNamespace(flags=TokenFlag.LOGIN_REQUIRED | TokenFlag.PROTECTED_AUTHENTICATION_PATH, open=open_session)
    request = {'operation': 'authenticate', 'protected_path': True}
    with pytest.raises(RuntimeError):
        with opened(token, request): raise RuntimeError('simulated removal')
    assert events == ['open', 'close'] and 'pin' not in request


@pytest.mark.parametrize('name,code', [('PinIncorrect','PIN_INCORRECT'), ('PinLocked','PIN_LOCKED'),
    ('DeviceRemoved','DEVICE_REMOVED'), ('SessionHandleInvalid','SESSION_INVALID'), ('UserAlreadyLoggedIn','SESSION_INVALID')])
def test_native_errors_are_sanitized(name, code):
    import pkcs11
    assert exception_code(getattr(pkcs11,name)('do not expose')) == code


def test_multiple_middleware_bindings_are_independent(manager):
    snap = snapshot(); other = deepcopy(snap['devices'][0]); other.update(id='device-b',middleware_id='mid-b',slot_id=2)
    snap['devices'].append(other)
    a, cert_a = authenticated(manager,snap)
    b = manager.create(snap,'device-b')['context_id']
    cert_b = manager.operate(snap,b,'authenticate',pin='TEST')['certificates'][0]
    assert cert_a['id'] != cert_b['id']
    assert manager.select(snap,a,cert_a['id'],'key-1')['middleware_id'] == 'mid-a'
    assert manager.select(snap,b,cert_b['id'],'key-1')['middleware_id'] == 'mid-b'


def test_certificate_expiry_invalidates_selection_and_context_limit_is_bounded(manager):
    snap = snapshot(); ctx, record = authenticated(manager,snap)
    manager.select(snap,ctx,record['id'],'key-1')
    manager._contexts[ctx]['records'][record['id']]['not_after'] = (datetime.now(timezone.utc)-timedelta(days=1)).isoformat()
    assert manager.read(snap,ctx)['selection'] is None
    manager.maximum=1
    with pytest.raises(IdentityError) as failure: manager.create(snap,'device-a')
    assert failure.value.code == 'CONTEXT_LIMIT'


def test_cli_getpass_is_local_and_no_secret_is_returned(monkeypatch):
    import io,os
    from agent.identities import cli
    from types import SimpleNamespace
    captured=[]
    class Response:
        def __init__(self,value): self.value=value
        def __enter__(self): return self
        def __exit__(self,*args): pass
        def read(self,size): return json.dumps(self.value).encode()
    class HTTP:
        def open(self,req,timeout):
            if req.full_url.endswith('/api/session-key'): return Response({'key':'test-session-key'})
            if req.data is None: return Response({'login_required':True})
            value=json.loads(req.data); assert value['pin']=='test-pin-never-log'
            captured.append(value.copy()); return Response({'authenticated_observation':True,'session_open':False})
    before=dict(os.environ)
    monkeypatch.setattr(cli,'build_opener',lambda *args:HTTP())
    monkeypatch.setattr(cli.sys,'stdin',SimpleNamespace(isatty=lambda:True))
    monkeypatch.setattr(cli.getpass,'getpass',lambda prompt:'test-pin-never-log')
    result,code=cli.execute(SimpleNamespace(command='identity-auth',context_id='context-a',url='http://127.0.0.1:18765',protected_path=False,allow_final_try=False))
    assert code==0 and captured and 'test-pin-never-log' not in json.dumps(result)
    assert dict(os.environ)==before


def test_unknown_private_attribute_is_never_assumed_public(signer_key):
    from agent.identities.native import certificates
    from pkcs11 import Attribute as A
    certificate = der(signer_key)
    class Object:
        def __getitem__(self, attr):
            if attr == A.VALUE: return certificate
            if attr == A.PRIVATE: raise RuntimeError('unsupported')
            if attr == A.ID: return b'\x01'
            return 'TEST'
    session = SimpleNamespace(get_objects=lambda attrs: iter([Object()]))
    records, complete = certificates(session,False)
    assert records == [] and complete
    records, complete = certificates(session,True)
    assert records[0]['access'] == 'UNKNOWN'


def test_login_is_not_requested_when_token_does_not_require_it():
    calls=[]
    @contextmanager
    def open_session(**options):
        calls.append(options); yield object()
    token=SimpleNamespace(flags=0,open=open_session)
    with opened(token,{'operation':'authenticate'}) as (session,authenticated):
        assert not authenticated
    assert calls==[{}]


def test_expired_personal_metadata_is_purged_without_a_new_request(manager):
    snap=snapshot(); ctx, record=authenticated(manager,snap)
    manager._contexts[ctx]['expires']=0
    assert manager.expire()==1 and not manager._contexts
    assert manager.expire()==0
