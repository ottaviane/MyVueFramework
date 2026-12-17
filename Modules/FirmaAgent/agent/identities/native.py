"""PKCS#11 ordinario in sottoprocesso: sessione singola, target esplicito, niente fallback."""
from collections import Counter
from contextlib import contextmanager
import hashlib
from itertools import islice
import secrets

from cryptography import x509
from cryptography.hazmat.primitives import serialization, hashes
from cryptography.hazmat.primitives.asymmetric import rsa, ec, padding, utils
from ..devices.inventory import clean, serial
from ..middleware.registry import Registry
from ..middleware.inspection import fingerprint
from ..middleware.platforms import dll_search
from .association import digest, associate
from .diagnostics import IdentityError, diagnostic
from .x509 import analyze, eligibility, MAX_DER

MAX_OBJECTS = 256


def objects(session, attrs):
    search = session.get_objects(attrs)
    try: result = list(islice(search, MAX_OBJECTS + 1))
    finally:
        if hasattr(search, 'close'): search.close()
    return result[:MAX_OBJECTS], len(result) <= MAX_OBJECTS


def attribute(obj, attr):
    try: return obj[attr]
    except Exception: return None


def octets(value):
    return value.hex() if isinstance(value, bytes) and len(value) <= 128 else None


def token_binding(token):
    number, encoding = serial(token.serial)
    return {'manufacturer': clean(token.manufacturer_id), 'model': clean(token.model),
            'serial': number or None, 'serial_encoding': encoding, 'token_label': clean(token.label)}


def locate(lib, device):
    from pkcs11 import TokenFlag
    slots = [slot for slot in lib.get_slots(token_present=False) if int(slot.slot_id) == device['slot_id']]
    if len(slots) != 1: raise IdentityError('DEVICE_UNAVAILABLE')
    token = slots[0].get_token()
    if not token.flags & TokenFlag.TOKEN_INITIALIZED or token_binding(token) != {k: device[k] for k in token_binding(token)}:
        raise IdentityError('DEVICE_REMOVED')
    return token


@contextmanager
def opened(token, request):
    from pkcs11 import TokenFlag, PROTECTED_AUTH
    auth = request['operation'] in ('authenticate', 'challenge', 'validate')
    options = {}
    if auth and (token.flags & TokenFlag.LOGIN_REQUIRED or request.get('pin') is not None or request.get('protected_path')):
        if token.flags & TokenFlag.USER_PIN_LOCKED: raise IdentityError('PIN_LOCKED')
        if token.flags & TokenFlag.USER_PIN_FINAL_TRY and not request.get('allow_final_try'): raise IdentityError('PIN_LAST_TRY')
        if request.get('protected_path'):
            if not token.flags & TokenFlag.PROTECTED_AUTHENTICATION_PATH: raise IdentityError('PROTECTED_PATH_UNAVAILABLE')
            if request.get('pin') is not None: raise IdentityError('INVALID_REQUEST')
            options['user_pin'] = PROTECTED_AUTH
        else:
            pin = request.get('pin')
            if not isinstance(pin, str) or not 1 <= len(pin) <= 1024: raise IdentityError('AUTH_REQUIRED')
            options['user_pin'] = pin
    try:
        with token.open(**options) as session:
            yield session, bool(options)
    finally:
        options.clear()
        request.pop('pin', None)


def keys(session):
    from pkcs11 import Attribute as A, ObjectClass as O, KeyType
    raw, complete = objects(session, {A.CLASS: O.PRIVATE_KEY})
    result, native = {}, {}
    for key in raw:
        getters = {'class': A.CLASS, 'key_type': A.KEY_TYPE, 'sign': A.SIGN, 'private': A.PRIVATE,
                   'sensitive': A.SENSITIVE, 'extractable': A.EXTRACTABLE}
        attrs = {name: attribute(key, attr) for name, attr in getters.items()}
        attrs['class'] = getattr(attrs['class'], 'name', None)
        kind = attrs['key_type']; attrs['key_type'] = getattr(kind, 'name', None)
        public_der = None
        try:
            if kind == KeyType.RSA:
                modulus, exponent = key[A.MODULUS], key[A.PUBLIC_EXPONENT]
                pub = rsa.RSAPublicNumbers(int.from_bytes(exponent, 'big'), int.from_bytes(modulus, 'big')).public_key()
                public_der = pub.public_bytes(serialization.Encoding.DER, serialization.PublicFormat.SubjectPublicKeyInfo)
            elif kind == KeyType.EC:
                from pkcs11.util.ec import encode_ec_public_key
                public_der = encode_ec_public_key(key)
        except Exception: pass  # Il pubblico associato per ID non prova il legame al privato.
        info = {'cka_id': octets(attribute(key, A.ID)), 'label': clean(attribute(key, A.LABEL) or '', 256),
                'attributes': attrs, 'unavailable_attributes': [name for name, val in attrs.items() if val is None],
                'public_key_fingerprint': hashlib.sha256(public_der).hexdigest() if public_der else None}
        kid = 'key-' + digest(info)
        if kid in result: result[kid]['instances'] += 1
        else:
            result[kid] = {'id': kid, **info, 'instances': 1}
            native[kid] = key
    return list(result.values()), native, complete


def certificates(session, authenticated):
    from pkcs11 import Attribute as A, ObjectClass as O
    raw, complete = objects(session, {A.CLASS: O.CERTIFICATE})
    result = {}
    for obj in raw:
        der = attribute(obj, A.VALUE)
        if not isinstance(der, bytes): der = b''
        info = analyze(der if len(der) <= MAX_DER else b'')
        private = attribute(obj, A.PRIVATE)
        info.update(cka_id=octets(attribute(obj, A.ID)), label=clean(attribute(obj, A.LABEL) or '', 256),
                    object_class='CERTIFICATE', access='AUTHENTICATED' if private is True else 'PUBLIC' if private is False else 'UNKNOWN',
                    instances=1)
        if info['access'] != 'PUBLIC' and not authenticated:
            continue  # Non attribuire al pubblico dati di un login condiviso inatteso.
        if not info['malformed']:
            pub = x509.load_der_x509_certificate(der).public_key()
            info['public_key_fingerprint'] = hashlib.sha256(pub.public_bytes(serialization.Encoding.DER, serialization.PublicFormat.SubjectPublicKeyInfo)).hexdigest()
        else: info['public_key_fingerprint'] = None
        cid = 'cert-' + digest([info['fingerprint_sha256'], info['cka_id'], info['label'], info['access']])
        if cid in result: result[cid]['instances'] += 1
        else: result[cid] = {'object_id': cid, **info}
    return list(result.values()), complete


def challenge(record, key_info, key, session, lib, slot_id):
    from pkcs11 import Mechanism, Attribute as A, ObjectClass as O
    certs, _ = objects(session, {A.CLASS: O.CERTIFICATE})
    matches = [obj for obj in certs if isinstance(attribute(obj, A.VALUE), bytes)
               and hashlib.sha256(obj[A.VALUE]).hexdigest() == record['fingerprint_sha256']
               and octets(attribute(obj, A.ID)) == record['cka_id'] and clean(attribute(obj, A.LABEL) or '', 256) == record['label']]
    if len(matches) != 1: raise IdentityError('ASSOCIATION_AMBIGUOUS')
    public = x509.load_der_x509_certificate(matches[0][A.VALUE]).public_key()
    message = b'FirmaAgent VERIFY_KEY_ASSOCIATION v1\0' + secrets.token_bytes(32)
    mechanisms = next(s for s in lib.get_slots() if int(s.slot_id) == slot_id).get_mechanisms()
    try:
        if isinstance(public, rsa.RSAPublicKey):
            if Mechanism.SHA256_RSA_PKCS not in mechanisms: raise IdentityError('UNSUPPORTED_ALGORITHM')
            signature = key.sign(message, mechanism=Mechanism.SHA256_RSA_PKCS)
            public.verify(signature, message, padding.PKCS1v15(), hashes.SHA256())
        elif isinstance(public, ec.EllipticCurvePublicKey):
            if Mechanism.ECDSA not in mechanisms: raise IdentityError('UNSUPPORTED_ALGORITHM')
            hashed = hashlib.sha256(message).digest()
            signature = key.sign(hashed, mechanism=Mechanism.ECDSA)
            size = (public.key_size + 7) // 8
            if len(signature) != size * 2: raise IdentityError('MATCH_FAILED')
            encoded = utils.encode_dss_signature(int.from_bytes(signature[:size], 'big'), int.from_bytes(signature[size:], 'big'))
            public.verify(encoded, hashed, ec.ECDSA(utils.Prehashed(hashes.SHA256())))
        else: raise IdentityError('UNSUPPORTED_ALGORITHM')
    except __import__('cryptography.exceptions', fromlist=['InvalidSignature']).InvalidSignature:
        raise IdentityError('MATCH_FAILED') from None


def execute(request):
    import pkcs11
    from pkcs11 import TokenFlag
    registry = Registry()
    device = request['device']
    entry = registry.get(device['middleware_id'])
    checked = registry.inspect(entry)
    if not checked['authorized']: raise IdentityError('MIDDLEWARE_CHANGED' if checked['diagnostic']['code'] == 'CHANGED' else 'MIDDLEWARE_UNAUTHORIZED')
    expected = request.get('module_fingerprint')
    if expected is not None and expected != entry['approval']: raise IdentityError('MIDDLEWARE_CHANGED')
    with dll_search(__import__('pathlib').Path(entry['path'])):
        lib = pkcs11.lib(entry['path'])
        try:
            token = locate(lib, device)
            with opened(token, request) as (session, authenticated):
                records, cert_complete = certificates(session, authenticated)
                key_records, key_objects, key_complete = keys(session)
                complete = cert_complete and key_complete
                login_required = bool(token.flags & TokenFlag.LOGIN_REQUIRED)
                for record in records:
                    record['key_association'] = associate(record, key_records, authenticated=authenticated,
                                                          login_required=login_required, complete=complete)
                    if record['instances'] > 1:
                        record['key_association'].update(state='AMBIGUOUS', diagnostic=diagnostic('ASSOCIATION_AMBIGUOUS'))
                    record['signing_eligibility'] = eligibility(record, record['key_association'])
                if request['operation'] in ('challenge', 'validate'):
                    selected = [r for r in records if r['object_id'] == request.get('certificate_object_id')]
                    if len(selected) != 1: raise IdentityError('CERTIFICATE_NOT_FOUND')
                    record = selected[0]
                    assoc = record['key_association']
                    kid = request.get('key_id')
                    if not complete: raise IdentityError('INVENTORY_TRUNCATED')
                    if len(assoc['candidates']) != 1 or assoc['candidates'][0]['id'] != kid or record['instances'] != 1:
                        raise IdentityError('ASSOCIATION_AMBIGUOUS')
                    if assoc['state'] in ('INCOMPATIBLE', 'UNUSABLE', 'FAILED'):
                        raise IdentityError({'INCOMPATIBLE': 'KEY_INCOMPATIBLE', 'UNUSABLE': 'KEY_UNUSABLE', 'FAILED': 'MATCH_FAILED'}[assoc['state']])
                    if request['operation'] == 'challenge' or request.get('purpose') == 'VERIFY_KEY_ASSOCIATION':
                        if request.get('purpose') != 'VERIFY_KEY_ASSOCIATION': raise IdentityError('INVALID_REQUEST')
                        challenge(record, assoc['candidates'][0], key_objects[kid], session, lib, device['slot_id'])
                        assoc.update(state='VERIFIED_CHALLENGE', diagnostic=diagnostic('OK'))
                        record['signing_eligibility'] = eligibility(record, assoc)
                    elif assoc['state'] != 'VERIFIED_PUBLIC_ATTRIBUTES':
                        # Una prova precedente non autorizza una firma qui. In Fase 5
                        # la verifica/challenge va rifatta nella sessione della firma.
                        raise IdentityError('MATCH_NOT_VERIFIED')
                    if not record['signing_eligibility']['technical']:
                        raise IdentityError(record['signing_eligibility']['reasons'][0])
                locate(lib, device)
            current = registry.inspect(registry.get(device['middleware_id']))
            if not current['authorized'] or current.get('fingerprint') != entry['approval']: raise IdentityError('MIDDLEWARE_CHANGED')
            return {'ok': True, 'code': 'OK', 'records': records, 'complete': complete,
                    'authenticated': authenticated, 'login_required': login_required,
                    'protected_authentication_path': bool(token.flags & TokenFlag.PROTECTED_AUTHENTICATION_PATH),
                    'pin_count_low': bool(token.flags & TokenFlag.USER_PIN_COUNT_LOW),
                    'module_fingerprint': entry['approval']}
        finally: lib.finalize()
