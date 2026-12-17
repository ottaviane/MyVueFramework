"""Solo C_GetSlotInfo/C_GetTokenInfo: nessuna sessione, certificato o PIN."""
from itertools import islice

MAX_SLOTS = 256


def clean(value, limit=128):
    if isinstance(value, bytes):
        value = value.decode('utf-8', errors='replace')
    return ''.join(c for c in str(value).strip(' \0') if c.isprintable())[:limit]


def serial(value):
    if isinstance(value, bytes):
        raw = value.rstrip(b' \0')
        if all(32 <= b < 127 for b in raw):
            return raw.decode('ascii'), 'ascii'
        return raw.hex(), 'hex'
    text = str(value).strip(' \0') if value is not None else ''
    return (text, 'text') if all(c.isprintable() for c in text) and len(text) <= 128 else ('', 'absent')


def collect(library):
    from pkcs11 import TokenNotPresent
    raw = list(islice(library.get_slots(token_present=False), MAX_SLOTS + 1))
    result = []
    complete = len(raw) <= MAX_SLOTS
    for slot in raw[:MAX_SLOTS]:
        try:
            item = {'slot_id': int(slot.slot_id), 'description': clean(slot.slot_description),
                    'manufacturer': clean(slot.manufacturer_id), 'flags': int(slot.flags),
                    'token_present': False, 'token': None, 'error': None}
        except Exception:
            complete = False
            continue
        if item['flags'] & 1:
            try:
                token = slot.get_token()
                number, encoding = serial(token.serial)
                item.update(token_present=True, token={
                    'label': clean(token.label), 'manufacturer': clean(token.manufacturer_id),
                    'model': clean(token.model), 'serial': number[:128], 'serial_encoding': encoding,
                    'flags': int(token.flags)})
            except TokenNotPresent:
                item['token_present'] = False
            except Exception:
                item.update(token_present=None, error='TOKEN_UNREADABLE')
        result.append(item)
    return {'slots': result, 'complete': complete}


def validate(value):
    if (not isinstance(value, dict) or type(value.get('complete')) is not bool
            or not isinstance(value.get('slots'), list) or len(value['slots']) > MAX_SLOTS):
        raise ValueError
    checked = []
    ids = set()
    for item in value['slots']:
        if not isinstance(item, dict) or set(item) != {'slot_id', 'description', 'manufacturer', 'flags', 'token_present', 'token', 'error'}:
            raise ValueError
        if (type(item['slot_id']) is not int or not 0 <= item['slot_id'] < 2**64 or item['slot_id'] in ids
                or type(item['flags']) is not int or not 0 <= item['flags'] < 2**64
                or not all(isinstance(item[k], str) and len(item[k]) <= 128 for k in ('description', 'manufacturer'))
                or item['token_present'] is not None and type(item['token_present']) is not bool
                or item['error'] not in (None, 'TOKEN_UNREADABLE')):
            raise ValueError
        token = item['token']
        if item['token_present'] is True:
            if (not isinstance(token, dict) or set(token) != {'label', 'manufacturer', 'model', 'serial', 'serial_encoding', 'flags'}
                    or not all(isinstance(token[k], str) and len(token[k]) <= 128 for k in ('label', 'manufacturer', 'model', 'serial'))
                    or token['serial_encoding'] not in ('ascii', 'hex', 'text', 'absent')
                    or type(token['flags']) is not int or not 0 <= token['flags'] < 2**64):
                raise ValueError
        elif token is not None:
            raise ValueError
        ids.add(item['slot_id'])
        checked.append(item)
    return {'slots': checked, 'complete': value['complete']}
