"""Evidenze di associazione: ID/label non equivalgono a prova crittografica."""
import hashlib
import json
from cryptography.hazmat.primitives import serialization
from .diagnostics import diagnostic


def digest(value):
    return hashlib.sha256(json.dumps(value, sort_keys=True, separators=(',', ':')).encode()).hexdigest()


def associate(certificate, keys, *, authenticated, login_required, complete=True):
    if not complete: return {'state': 'NOT_VERIFIABLE', 'candidates': [], 'diagnostic': diagnostic('INVENTORY_TRUNCATED')}
    exact = [k for k in keys if certificate.get('cka_id') and k['cka_id'] == certificate['cka_id']]
    proven = [k for k in keys if k.get('public_key_fingerprint') == certificate.get('public_key_fingerprint')
              and k.get('public_key_fingerprint')]
    candidates = exact or proven
    public = [{k: v for k, v in key.items() if not k.startswith('_') and k != 'public_key_fingerprint'} for key in candidates]
    def result(state, code): return {'state': state, 'candidates': public, 'diagnostic': diagnostic(code)}
    if not candidates:
        return result('AUTH_REQUIRED', 'AUTH_REQUIRED') if login_required and not authenticated else result('NOT_FOUND', 'PRIVATE_KEY_NOT_FOUND')
    if len(candidates) != 1 or candidates[0]['instances'] != 1:
        return result('AMBIGUOUS', 'ASSOCIATION_AMBIGUOUS')
    key = candidates[0]
    attrs = key['attributes']
    if attrs.get('class') != 'PRIVATE_KEY' or attrs.get('key_type') != certificate['public_key_algorithm']:
        return result('INCOMPATIBLE', 'KEY_INCOMPATIBLE')
    if any(attrs.get(a) is not value for a, value in (('sign', True), ('private', True), ('sensitive', True), ('extractable', False))):
        return result('UNUSABLE', 'KEY_UNUSABLE')
    if key.get('public_key_fingerprint'):
        if key['public_key_fingerprint'] != certificate.get('public_key_fingerprint'):
            return result('FAILED', 'MATCH_FAILED')
        return result('VERIFIED_PUBLIC_ATTRIBUTES', 'OK')
    return result('FOUND', 'MATCH_NOT_VERIFIED')
