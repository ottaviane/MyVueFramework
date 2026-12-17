"""Operazioni crittografiche soltanto nel processo dedicato del laboratorio."""
import ctypes
from datetime import datetime, timedelta
import hashlib
import json
from pathlib import Path
import sys

sys.dont_write_bytecode = True
sys.path.insert(0, str(Path(__file__).resolve().parents[3]))
sys.path.insert(0, str(Path(__file__).resolve().parent))
from lab import Lab, LabError, pins_valid, write
from agent.middleware.diagnostics import MiddlewareError


def labels(data):
    prefix = 'FIRMAAGENT TEST ' + data['id'][:8]
    return [prefix + ' A', prefix + ' B']


def library(lab, data):
    from agent.middleware import runtime
    from agent.middleware.inspection import fingerprint
    from agent.middleware.registry import Registry
    if fingerprint(data['module']) != data['fingerprint']: raise LabError('LAB_CHANGED')
    selected = Registry().select()
    if selected['id'] != lab.module_id(data): raise LabError('LAB_UNSAFE')
    result = runtime.load_library()
    if (str(result.manufacturer_id).strip() != 'SoftHSM'
            or str(result.library_description).strip() not in ('Implementation of PKCS11', 'Implementation of PKCS11+FIPS')):
        raise LabError('LAB_UNSAFE')
    return result


def token_map(lib, data):
    from pkcs11 import TokenFlag
    result = {}
    for token in lib.get_tokens():
        if token.flags & TokenFlag.TOKEN_INITIALIZED:
            if token.label not in labels(data) or token.label in result: raise LabError('LAB_UNSAFE')
            result[token.label] = token
    return result


def create_tokens(lib, data, pins):
    from pkcs11 import TokenFlag
    pins_valid(pins.get('user_pin'), pins.get('so_pin'))
    native = ctypes.CDLL(data['module'])
    init = native.C_InitToken
    init.argtypes = [ctypes.c_ulong, ctypes.c_char_p, ctypes.c_ulong, ctypes.c_char_p]
    init.restype = ctypes.c_ulong
    made = 0
    for label in labels(data):
        tokens = token_map(lib, data)
        if label not in tokens:
            free = [s for s in lib.get_slots(token_present=False) if not s.get_token().flags & TokenFlag.TOKEN_INITIALIZED]
            if len(free) != 1: raise LabError('LAB_UNSAFE')
            so = pins['so_pin'].encode()
            if init(free[0].slot_id, so, len(so), label.encode().ljust(32, b' ')): raise LabError('LAB_NATIVE_ERROR')
            lib.reinitialize()
            made += 1
        token = token_map(lib, data)[label]
        if not token.flags & TokenFlag.USER_PIN_INITIALIZED:
            with token.open(rw=True, so_pin=pins['so_pin']) as session: session.init_pin(pins['user_pin'])
        else:
            # Un init ripetuto verifica il PIN senza duplicare o reimpostare il token.
            with token.open(user_pin=pins['user_pin']): pass
    return {'ok': True, 'code': 'OK', 'tokens_created': made, 'initialized_tokens': len(token_map(lib, data))}


def find(session, cls, identifier):
    from pkcs11 import Attribute as A
    values = list(session.get_objects({A.CLASS: cls, A.ID: identifier, A.TOKEN: True}))
    if len(values) > 1: raise LabError('LAB_UNSAFE')
    return values[0] if values else None


def keypair(session, identifier, label, *, ec=False, store=True):
    from pkcs11 import Attribute as A, ObjectClass as O, KeyType, MechanismFlag
    from pkcs11.util.ec import encode_named_curve_parameters
    pub, priv = find(session, O.PUBLIC_KEY, identifier), find(session, O.PRIVATE_KEY, identifier)
    if bool(pub) != bool(priv): raise LabError('LAB_UNSAFE')
    if pub: return pub, priv
    kwargs = dict(id=identifier, label=label, store=store, capabilities=MechanismFlag.SIGN | MechanismFlag.VERIFY,
                  private_template={A.SENSITIVE: True, A.EXTRACTABLE: False, A.PRIVATE: True})
    if ec:
        params = session.create_domain_parameters(KeyType.EC, {A.EC_PARAMS: encode_named_curve_parameters('secp256r1')}, local=True)
        return params.generate_keypair(**kwargs)
    return session.generate_keypair(KeyType.RSA, 2048, **kwargs)


def public_der(pub):
    from pkcs11 import Attribute as A, KeyType
    from pkcs11.util.ec import encode_ec_public_key
    from cryptography.hazmat.primitives import serialization
    from cryptography.hazmat.primitives.asymmetric import rsa
    if pub[A.KEY_TYPE] == KeyType.EC: return encode_ec_public_key(pub)
    key = rsa.RSAPublicNumbers(int.from_bytes(pub[A.PUBLIC_EXPONENT], 'big'), int.from_bytes(pub[A.MODULUS], 'big')).public_key()
    return key.public_bytes(serialization.Encoding.DER, serialization.PublicFormat.SubjectPublicKeyInfo)


def name(common_name):
    from asn1crypto import x509
    return x509.Name.build({'common_name': common_name, 'organization_name': 'FIRMAAGENT TEST ONLY - NO REAL IDENTITY'})


def certificate(pub_der, ca_private, *, data, identifier, common_name, mode='valid', ca=False):
    from asn1crypto import x509, keys
    from pkcs11 import Mechanism
    anchor = datetime.fromisoformat(data['created_at']).replace(microsecond=0)
    before, after = {'valid': (-1, 365), 'expired': (-90, -1), 'future': (30, 365)}[mode]
    subject = name(common_name)
    algorithm = {'algorithm': 'sha256_rsa'}
    extensions = [{'extn_id': 'basic_constraints', 'critical': True, 'extn_value': {'ca': ca}},
                  {'extn_id': 'key_usage', 'critical': True,
                   'extn_value': {'key_cert_sign', 'crl_sign'} if ca else {'digital_signature'}}]
    tbs = x509.TbsCertificate({'version': 'v3',
        'serial_number': int.from_bytes(hashlib.sha256((data['id'] + identifier.hex()).encode()).digest()[:19], 'big') or 1,
        'signature': algorithm, 'issuer': name('FIRMAAGENT TEST ONLY CA ' + data['id'][:8]), 'subject': subject,
        'validity': {'not_before': {'general_time': anchor + timedelta(days=before)},
                     'not_after': {'general_time': anchor + timedelta(days=after)}},
        'subject_public_key_info': keys.PublicKeyInfo.load(pub_der), 'extensions': extensions})
    signature = ca_private.sign(tbs.dump(), mechanism=Mechanism.SHA256_RSA_PKCS)
    return x509.Certificate({'tbs_certificate': tbs, 'signature_algorithm': algorithm, 'signature_value': signature}).dump()


def put_certificate(session, identifier, label, der):
    from pkcs11 import Attribute as A, ObjectClass as O
    from pkcs11.util.x509 import decode_x509_certificate
    old = find(session, O.CERTIFICATE, identifier)
    if old:
        if old[A.VALUE] != der: raise LabError('LAB_CHANGED')
    else:
        session.create_object({**decode_x509_certificate(der), A.ID: identifier, A.LABEL: label,
                               A.TOKEN: True, A.PRIVATE: False})


def generate(lab, lib, data, pins):
    from pkcs11 import Attribute as A, ObjectClass as O, Mechanism, TokenFlag
    from asn1crypto import pem
    pins_valid(pins.get('user_pin'))
    tokens = token_map(lib, data)
    if set(tokens) != set(labels(data)): raise LabError('LAB_NOT_INITIALIZED')
    with tokens[labels(data)[0]].open(rw=True, user_pin=pins['user_pin']) as first:
        ca_pub, ca_priv = keypair(first, b'\x01', 'FIRMAAGENT TEST ONLY CA')
        ca_der = certificate(public_der(ca_pub), ca_priv, data=data, identifier=b'\x01',
                             common_name='FIRMAAGENT TEST ONLY CA ' + data['id'][:8], ca=True)
        put_certificate(first, b'\x01', 'FIRMAAGENT TEST ONLY CA', ca_der)
        write(lab.root / 'artifacts' / 'test-ca.pem', pem.armor('CERTIFICATE', ca_der))
        # La CA rimane nel token A; la sessione A resta aperta per firmare i certificati di B.
        for index, token_label in enumerate(labels(data)):
            if index == 0:
                _populate(lab, lib, first, ca_priv, data, 'a', first_token=True)
            else:
                with tokens[token_label].open(rw=True, user_pin=pins['user_pin']) as second:
                    _populate(lab, lib, second, ca_priv, data, 'b', first_token=False)
    return verify(lab, lib, data, pins)


def _populate(lab, lib, session, ca_priv, data, prefix, *, first_token):
    from pkcs11 import Attribute as A, ObjectClass as O, Mechanism
    from asn1crypto import pem
    cases = [(b'\x10', 'FIRMAAGENT TEST DUPLICATE', 'valid', False),
             (b'\x11', 'FIRMAAGENT TEST DUPLICATE', 'valid', False)]
    if first_token:
        cases += [(b'\x12', 'FIRMAAGENT TEST EXPIRED', 'expired', False),
                  (b'\x13', 'FIRMAAGENT TEST FUTURE', 'future', False)]
        # La capacità EC è verificata dal chiamante via meccanismi di ogni slot.
        if all(Mechanism.EC_KEY_PAIR_GEN in s.get_mechanisms() for s in lib.get_slots()):
            cases.append((b'\x20', 'FIRMAAGENT TEST EC', 'valid', True))
    for identifier, label, mode, is_ec in cases:
        pub, priv = keypair(session, identifier, label, ec=is_ec)
        der = certificate(public_der(pub), ca_priv, data=data, identifier=prefix.encode() + identifier,
                          common_name=label + ' ' + prefix + identifier.hex(), mode=mode)
        put_certificate(session, identifier, label, der)
        write(lab.root / 'artifacts' / (prefix + '-' + identifier.hex() + '.pem'), pem.armor('CERTIFICATE', der))
    if first_token:
        orphan = find(session, O.CERTIFICATE, b'\x30')
        if not orphan:
            public, private = keypair(session, b'\x30', 'FIRMAAGENT TEST ORPHAN TEMP', store=False)
            der = certificate(public_der(public), ca_priv, data=data, identifier=b'orphan', common_name='FIRMAAGENT TEST ORPHAN')
            put_certificate(session, b'\x30', 'FIRMAAGENT TEST ORPHAN', der)
        else: der = orphan[A.VALUE]
        write(lab.root / 'artifacts' / 'a-orphan.pem', pem.armor('CERTIFICATE', der))


def verify(lab, lib, data, pins):
    from pkcs11 import Attribute as A, ObjectClass as O, KeyType, Mechanism
    from cryptography import x509
    from cryptography.hazmat.primitives import hashes, serialization
    from cryptography.hazmat.primitives.asymmetric import rsa, ec, padding, utils
    pins_valid(pins.get('user_pin'))
    ca = x509.load_pem_x509_certificate((lab.root / 'artifacts' / 'test-ca.pem').read_bytes())
    result = []
    for label, token in sorted(token_map(lib, data).items()):
        with token.open(user_pin=pins['user_pin']) as session:
            certificates = list(session.get_objects({A.CLASS: O.CERTIFICATE, A.TOKEN: True}))
            private_keys = list(session.get_objects({A.CLASS: O.PRIVATE_KEY, A.TOKEN: True}))
            checks = []
            for private in private_keys:
                attributes = {'sensitive': private[A.SENSITIVE], 'extractable': private[A.EXTRACTABLE],
                              'local': private[A.LOCAL], 'always_sensitive': private[A.ALWAYS_SENSITIVE],
                              'never_extractable': private[A.NEVER_EXTRACTABLE]}
                if attributes['extractable'] or not all(attributes[key] for key in ('sensitive', 'local', 'always_sensitive', 'never_extractable')):
                    raise LabError('LAB_UNSAFE')
                pub = find(session, O.PUBLIC_KEY, private[A.ID])
                key = serialization.load_der_public_key(public_der(pub))
                challenge = b'FIRMAAGENT TEST ONLY KEY CHECK - NO PDF SIGNATURE'
                if private[A.KEY_TYPE] == KeyType.RSA:
                    signature = private.sign(challenge, mechanism=Mechanism.SHA256_RSA_PKCS)
                    key.verify(signature, challenge, padding.PKCS1v15(), hashes.SHA256())
                else:
                    digest = hashlib.sha256(challenge).digest()
                    raw = private.sign(digest, mechanism=Mechanism.ECDSA)
                    half = len(raw) // 2
                    signature = utils.encode_dss_signature(int.from_bytes(raw[:half], 'big'), int.from_bytes(raw[half:], 'big'))
                    key.verify(signature, digest, ec.ECDSA(utils.Prehashed(hashes.SHA256())))
                checks.append({'id': private[A.ID].hex(), 'algorithm': private[A.KEY_TYPE].name,
                               **attributes, 'challenge_verified': True})
            certs = []
            for obj in certificates:
                cert = x509.load_der_x509_certificate(obj[A.VALUE])
                ca.public_key().verify(cert.signature, cert.tbs_certificate_bytes, padding.PKCS1v15(), cert.signature_hash_algorithm)
                corresponding = find(session, O.PUBLIC_KEY, obj[A.ID])
                if corresponding and cert.public_key().public_bytes(serialization.Encoding.DER, serialization.PublicFormat.SubjectPublicKeyInfo) != public_der(corresponding):
                    raise LabError('LAB_UNSAFE')
                certs.append({'id': obj[A.ID].hex(), 'label': obj[A.LABEL],
                              'not_before': cert.not_valid_before_utc.isoformat(), 'not_after': cert.not_valid_after_utc.isoformat(),
                              'has_private_key': find(session, O.PRIVATE_KEY, obj[A.ID]) is not None, 'test_ca_signature_verified': True})
            checks.sort(key=lambda item: item['id'])
            certs.sort(key=lambda item: item['id'])
            result.append({'label': label, 'keys': checks, 'certificates': certs})
    return {'ok': True, 'code': 'OK', 'ec_supported': any(k['algorithm'] == 'EC' for t in result for k in t['keys']), 'tokens': result, 'purpose': 'FIRMAAGENT TEST ONLY - NO REAL IDENTITY'}


def run(root, command, pins):
    lab = Lab(root); data = lab.load()
    lib = library(lab, data)
    try:
        if command == 'tokens': return create_tokens(lib, data, pins)
        if command == 'material': return generate(lab, lib, data, pins)
        if command == 'identity-fixtures':
            from _identity_fixtures import create
            return create(lab, lib, data, pins)
        if command == 'verify': return verify(lab, lib, data, pins)
        if command != 'status': raise LabError('LAB_UNSAFE')
        from agent.devices.inventory import collect
        return {'ok': True, 'code': 'OK', 'purpose': data['purpose'], 'inventory': collect(lib),
                'initialized_tokens': len(token_map(lib, data))}
    finally: lib.finalize()


if __name__ == '__main__':
    try:
        pins = json.loads(sys.stdin.buffer.read(4096))
        result = run(Path(sys.argv[1]), sys.argv[2], pins)
    except LabError as exc: result = {'ok': False, 'code': exc.code}
    except MiddlewareError as exc:
        result = {'ok': False, 'code': 'LAB_UNAUTHORIZED' if exc.code in ('UNAUTHORIZED', 'DISABLED') else 'LAB_CHANGED' if exc.code == 'CHANGED' else 'LAB_NATIVE_ERROR'}
    except Exception: result = {'ok': False, 'code': 'LAB_NATIVE_ERROR'}
    finally: pins = None
    print(json.dumps(result))
    sys.exit(0 if result.get('ok') else 2)
