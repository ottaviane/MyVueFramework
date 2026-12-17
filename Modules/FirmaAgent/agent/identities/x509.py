"""Analisi locale: non costruisce catene, non contatta OCSP/CRL o trust store."""
from datetime import datetime, timezone
import hashlib

from cryptography import x509
from cryptography.hazmat.primitives import serialization
from cryptography.hazmat.primitives.asymmetric import rsa, ec
from cryptography.x509.oid import NameOID, ExtensionOID, ExtendedKeyUsageOID
from .diagnostics import diagnostic

MAX_DER = 128 * 1024
QC_OID = '1.3.6.1.5.5.7.1.3'


def temporal(record, now=None):
    if not record.get('not_before') or not record.get('not_after'): return 'UNKNOWN'
    now = now or datetime.now(timezone.utc)
    if now < datetime.fromisoformat(record['not_before']): return 'NOT_YET_VALID'
    if now > datetime.fromisoformat(record['not_after']): return 'EXPIRED'
    return 'VALID'


def analyze(der):
    base = {'fingerprint_sha256': hashlib.sha256(der).hexdigest(), 'subject': None, 'common_name': None,
            'given_name': None, 'surname': None, 'issuer': None, 'serial_number': None,
            'not_before': None, 'not_after': None, 'public_key_algorithm': 'UNKNOWN', 'key_size': None, 'curve': None,
            'key_usage': None, 'extended_key_usage': [], 'basic_constraints': None,
            'certificate_policies': [], 'qc_statements': {'present': False, 'statement_oids': [], 'qualified_verified': False},
            'category': 'UNKNOWN', 'trust_status': 'NOT_VERIFIED', 'revocation_status': 'NOT_CHECKED',
            'qualification_status': 'NOT_VERIFIED', 'usage_compatible': False, 'algorithm_supported': False,
            'diagnostics': []}
    try:
        if not der or len(der) > MAX_DER: raise ValueError
        cert = x509.load_der_x509_certificate(der)
        # Richiede DER canonico: non ignora dati residui o concatenazioni.
        if cert.public_bytes(serialization.Encoding.DER) != der: raise ValueError
        field = lambda oid: next((a.value[:512] for a in cert.subject.get_attributes_for_oid(oid)), None)
        base.update(subject=cert.subject.rfc4514_string()[:4096], issuer=cert.issuer.rfc4514_string()[:4096],
                    common_name=field(NameOID.COMMON_NAME), given_name=field(NameOID.GIVEN_NAME), surname=field(NameOID.SURNAME),
                    serial_number=str(cert.serial_number), not_before=cert.not_valid_before_utc.isoformat(),
                    not_after=cert.not_valid_after_utc.isoformat())
        public = cert.public_key()
        if isinstance(public, rsa.RSAPublicKey):
            base.update(public_key_algorithm='RSA', key_size=public.key_size, algorithm_supported=2048 <= public.key_size <= 8192)
        elif isinstance(public, ec.EllipticCurvePublicKey):
            base.update(public_key_algorithm='EC', key_size=public.key_size, curve=public.curve.name,
                        algorithm_supported=public.curve.name in ('secp256r1', 'secp384r1', 'secp521r1'))
        def extension(kind):
            try: return cert.extensions.get_extension_for_class(kind).value
            except x509.ExtensionNotFound: return None
        usage = extension(x509.KeyUsage)
        if usage:
            base['key_usage'] = {name: getattr(usage, name) for name in ('digital_signature', 'content_commitment',
                'key_encipherment', 'data_encipherment', 'key_agreement', 'key_cert_sign', 'crl_sign')}
        eku = extension(x509.ExtendedKeyUsage)
        base['extended_key_usage'] = [oid.dotted_string for oid in eku] if eku else []
        basic = extension(x509.BasicConstraints)
        base['basic_constraints'] = {'ca': basic.ca, 'path_length': basic.path_length} if basic else None
        policies = extension(x509.CertificatePolicies)
        base['certificate_policies'] = [p.policy_identifier.dotted_string for p in policies] if policies else []
        try:
            qc = cert.extensions.get_extension_for_oid(x509.ObjectIdentifier(QC_OID)).value
            from asn1crypto import core
            class Statement(core.Sequence):
                _fields_ = [('id', core.ObjectIdentifier), ('info', core.Any, {'optional': True})]
            class Statements(core.SequenceOf): _child_spec = Statement
            statements = Statements.load(qc.value, strict=True)
            if len(statements) > 64: raise ValueError
            base['qc_statements'].update(present=True, statement_oids=[s['id'].dotted for s in statements])
        except x509.ExtensionNotFound: pass
        except Exception:
            base['qc_statements'].update(present=True, parse_error=True)
            base['diagnostics'].append(diagnostic('ATTRIBUTE_UNAVAILABLE'))
        uses = set()
        if usage and (usage.digital_signature or usage.content_commitment): uses.add('SIGNING')
        if usage and (usage.key_encipherment or usage.data_encipherment or usage.key_agreement): uses.add('ENCRYPTION')
        if eku and any(o in eku for o in (ExtendedKeyUsageOID.CLIENT_AUTH, ExtendedKeyUsageOID.SERVER_AUTH)):
            uses.discard('SIGNING'); uses.add('AUTHENTICATION')
        base['category'] = 'CA' if basic and basic.ca else 'MULTIPURPOSE' if len(uses) > 1 else next(iter(uses), 'UNKNOWN')
        # Preliminare documentale conservativo: EKU ristretto richiede futura policy.
        base['usage_compatible'] = bool(usage and (usage.digital_signature or usage.content_commitment)
            and not (basic and basic.ca) and (not eku or ExtendedKeyUsageOID.ANY_EXTENDED_KEY_USAGE in eku))
        if any(e.critical and isinstance(e.value, x509.UnrecognizedExtension) for e in cert.extensions):
            base['usage_compatible'] = False
        base['malformed'] = False
    except Exception:
        base.update(malformed=True, usage_compatible=False, algorithm_supported=False,
                    diagnostics=[diagnostic('CERTIFICATE_MALFORMED')])
    base['temporal_validity'] = temporal(base)
    return base


def eligibility(record, association):
    reasons = []
    if record.get('malformed'): reasons.append('CERTIFICATE_MALFORMED')
    state = temporal(record)
    if state != 'VALID': reasons.append({'EXPIRED': 'CERTIFICATE_EXPIRED', 'NOT_YET_VALID': 'CERTIFICATE_NOT_YET_VALID'}.get(state, 'CERTIFICATE_MALFORMED'))
    if not record.get('usage_compatible'): reasons.append('USAGE_INCOMPATIBLE')
    if not record.get('algorithm_supported'): reasons.append('UNSUPPORTED_ALGORITHM')
    match = association.get('state', 'NOT_VERIFIABLE')
    if match not in ('VERIFIED_PUBLIC_ATTRIBUTES', 'VERIFIED_CHALLENGE'):
        reasons.append({'AUTH_REQUIRED': 'AUTH_REQUIRED', 'NOT_FOUND': 'PRIVATE_KEY_NOT_FOUND', 'AMBIGUOUS': 'ASSOCIATION_AMBIGUOUS',
            'INCOMPATIBLE': 'KEY_INCOMPATIBLE', 'UNUSABLE': 'KEY_UNUSABLE', 'FAILED': 'MATCH_FAILED'}.get(match, 'MATCH_NOT_VERIFIED'))
    return {'technical': not reasons, 'status': 'PRELIMINARY_ELIGIBLE' if not reasons else 'DENIED',
            'reasons': list(dict.fromkeys(reasons)), 'trust_status': 'NOT_VERIFIED', 'production_ready': False}
