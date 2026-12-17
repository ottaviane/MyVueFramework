"""Registro per esposizione: non presume identità fisiche fra middleware."""
from copy import deepcopy
import uuid

from .diagnostics import diagnostic, safe_diagnostic

CATEGORIES = frozenset({'SMART_CARD', 'USB_TOKEN', 'SOFTWARE_TOKEN', 'TRUST_STORE', 'VIRTUAL_TOKEN', 'UNKNOWN'})


def classify(info, reader=None, token=None):
    vendor, description = info.get('vendor', ''), info.get('description', '')
    if vendor == 'SoftHSM' and description in ('Implementation of PKCS11', 'Implementation of PKCS11+FIPS'):
        return 'SOFTWARE_TOKEN', ['SOFTHSM_MODULE']
    if vendor == 'GNOME Keyring' and description == 'GNOME Keyring Daemon Core':
        return 'SOFTWARE_TOKEN', ['GNOME_KEYRING_MODULE']
    if vendor == 'PKCS#11 Kit' and description == 'PKCS#11 Kit Trust Module':
        return 'TRUST_STORE', ['P11_KIT_TRUST_MODULE']
    if vendor == 'PKCS#11 Kit' and description == 'PKCS#11 Kit Proxy Module':
        return 'VIRTUAL_TOKEN', ['PKCS11_PROXY_EXPOSURE']
    # Profilo dichiarato YKCS11: produttore, libreria e modelli esatti documentati
    # dal vendor; non una deduzione dalla label o dalla parola USB nel lettore.
    if (vendor == 'Yubico (www.yubico.com)' and description == 'PKCS#11 PIV Library (SP-800-73)'
            and token and token['manufacturer'] == vendor
            and token['model'] in ('YubiKey NEO', 'YubiKey YK4', 'YubiKey YK5')
            and reader and reader.get('available') and reader.get('card_present') is True):
        return 'USB_TOKEN', ['YKCS11_DECLARED_YUBIKEY_MODEL', 'EXACT_UNIQUE_PCSC_READER_MATCH']
    if reader and reader.get('available') and reader.get('card_present') is True:
        return 'SMART_CARD', ['EXACT_UNIQUE_PCSC_READER_MATCH', 'PCSC_CARD_PRESENT']
    # PKCS#11/PCSC generici non provano il trasporto/enclosure USB. Non viene
    # dedotto USB_TOKEN da label, modello o nome contenente la parola USB.
    return 'UNKNOWN', ['INSUFFICIENT_TRANSPORT_EVIDENCE']


class DeviceRegistry:
    def __init__(self, history):
        self.history = history
        self.middlewares = {}
        self.readers = {}
        self.slots = {}
        self.devices = {}
        self.current = {}

    def configure(self, entries, timestamp):
        current = {e['id'] for e in entries}
        for mid in set(self.middlewares) - current:
            self.provider_error(mid, diagnostic('NOT_CONFIGURED'), timestamp)
        for entry in entries:
            self.middlewares[entry['id']] = {
                'id': entry['id'], 'name': entry['name'], 'vendor': entry.get('vendor'),
                'version': entry.get('version'), 'enabled': entry['enabled'],
                'authorized': entry['authorized'], 'state': 'NOT_UPDATED',
                'diagnostic': safe_diagnostic(entry['diagnostic'])}

    def apply_readers(self, result, timestamp):
        if not result.get('ok'):
            for reader in self.readers.values():
                if reader['present'] is not False:
                    reader.update(present=None, card_present=None, available=False, stale=True, state='UNAVAILABLE',
                                  diagnostic=safe_diagnostic(result))
            return
        names = set()
        for data in result['readers']:
            names.add(data['name'])
            rid, key = self.history.identity('reader', [data['name']])
            first = self.history.mark(key, timestamp)
            self.readers[rid] = {**data, 'id': rid, 'kind': 'PCSC_READER', 'physical_identity_confirmed': False,
                'present': True, 'stale': not data['available'], 'state': 'AVAILABLE' if data['available'] else 'UNAVAILABLE',
                'first_seen': first, 'last_seen': timestamp,
                'diagnostic': diagnostic(data['error'] or 'OK')}
        if result.get('complete'):
            for reader in self.readers.values():
                if reader['name'] not in names:
                    reader.update(present=False, available=False, card_present=None, stale=False, state='REMOVED', busy=False,
                                  diagnostic=diagnostic('OK'))

    def provider_error(self, mid, result, timestamp):
        if mid in self.middlewares:
            self.middlewares[mid].update(state='UNAVAILABLE', diagnostic=safe_diagnostic(result))
        for slot in self.slots.values():
            if slot['middleware_id'] == mid and slot['state'] != 'REMOVED':
                slot.update(token_present=None, stale=True, state='UNAVAILABLE', diagnostic=safe_diagnostic(result))
        for device in self.devices.values():
            if device['middleware_id'] == mid and device['present'] is not False:
                device.update(present=None, stale=True, state='UNAVAILABLE', last_updated=timestamp,
                              diagnostics=[safe_diagnostic(result)])

    def _remove_current(self, slot_key, timestamp):
        did = self.current.pop(slot_key, None)
        if did in self.devices:
            self.devices[did].update(present=False, stale=False, state='REMOVED', last_updated=timestamp)

    def apply(self, mid, result, timestamp):
        if not result.get('ok'):
            self.provider_error(mid, result, timestamp)
            return
        mw = self.middlewares[mid]
        mw.update(state='AVAILABLE' if result['complete'] else 'PARTIAL', diagnostic=safe_diagnostic(result),
                  vendor=result.get('vendor') or mw.get('vendor'), version=result.get('version') or mw.get('version'))
        seen_slots = set()
        for data in result['slots']:
            number = data['slot_id']
            slot_key = (mid, number)
            seen_slots.add(slot_key)
            sid, slot_digest = self.history.identity('slot', [mid, number])
            matches = [r for r in self.readers.values() if r['present'] is True and r['name'] == data['description']]
            reader = matches[0] if len(matches) == 1 else None
            record = {'id': sid, 'middleware_id': mid, 'slot_id': number, 'description': data['description'],
                      'manufacturer': data['manufacturer'], 'flags': data['flags'],
                      'reader_id': reader['id'] if reader else None,
                      'token_present': data['token_present'], 'device_id': None,
                      'first_seen': self.history.mark(slot_digest, timestamp), 'last_seen': timestamp,
                      'state': 'EMPTY', 'stale': False, 'diagnostic': diagnostic('OK')}
            if data['token_present'] is None:
                record.update(state='UNAVAILABLE', stale=True, diagnostic=diagnostic(data['error'] or 'TOKEN_UNREADABLE'))
                did = self.current.get(slot_key)
                if did:
                    self.devices[did].update(present=None, stale=True, state='UNAVAILABLE', last_updated=timestamp,
                                              diagnostics=[record['diagnostic']])
                    record['device_id'] = did
            elif data['token_present'] is False:
                self._remove_current(slot_key, timestamp)
            else:
                token = data['token']
                category, evidence = classify(result, reader, token)
                strong = bool(token['serial'])
                previous = self.devices.get(self.current.get(slot_key))
                weak_metadata = [token[k] for k in ('label', 'manufacturer', 'model', 'serial_encoding')]
                if strong:
                    did, key = self.history.identity('device', [mid, number, token['manufacturer'], token['model'],
                                                               token['serial_encoding'], token['serial']])
                    first = self.history.mark(key, timestamp)
                elif previous and not previous['stale'] and previous.get('_weak_metadata') == weak_metadata:
                    did, first = previous['id'], previous['first_seen']
                else:
                    did, first = 'device-' + uuid.uuid4().hex, timestamp
                if previous and previous['id'] != did:
                    if previous['stale']:
                        previous.update(present=None, state='IDENTITY_UNCERTAIN', last_updated=timestamp)
                    else:
                        previous.update(present=False, state='REPLACED', last_updated=timestamp)
                notes = [] if strong else [diagnostic('IDENTITY_EPHEMERAL')]
                if category == 'UNKNOWN':
                    notes.append(diagnostic('UNKNOWN_CATEGORY'))
                if reader is None:
                    notes.append(diagnostic('READER_UNCONFIRMED'))
                self.devices[did] = {
                    'id': did, 'middleware_id': mid, 'slot_id': number,
                    'reader': reader['name'] if reader else None, 'reader_id': reader['id'] if reader else None,
                    'token_label': token['label'], 'manufacturer': token['manufacturer'], 'model': token['model'],
                    'serial': token['serial'] or None, 'serial_encoding': token['serial_encoding'],
                    'category': category, 'classification_evidence': evidence, 'physical_identity_confirmed': False,
                    'present': True, 'last_known_present': True, 'stale': False,
                    'state': 'AVAILABLE' if token['flags'] & 0x400 else 'UNINITIALIZED',
                    'first_seen': first, 'last_seen': timestamp, 'last_updated': timestamp,
                    'observation_id': previous.get('observation_id') if previous and previous['id'] == did and previous['present'] is True and not previous['stale'] else uuid.uuid4().hex,
                    'identity_quality': 'SLOT_SCOPED_SERIAL' if strong else 'EPHEMERAL',
                    'diagnostics': notes, 'possible_duplicates': [], '_weak_metadata': weak_metadata}
                self.current[slot_key] = did
                record.update(state='TOKEN_PRESENT', device_id=did)
            self.slots[slot_key] = record
        for key, slot in self.slots.items():
            if key[0] == mid and key not in seen_slots and slot['state'] != 'REMOVED':
                if result['complete']:
                    self._remove_current(key, timestamp)
                    slot.update(state='REMOVED', token_present=False, device_id=None, stale=False)
                else:
                    slot.update(state='UNAVAILABLE', token_present=None, stale=True, diagnostic=diagnostic('TRUNCATED'))
                    did = self.current.get(key)
                    if did:
                        self.devices[did].update(present=None, stale=True, state='UNAVAILABLE', last_updated=timestamp)

    def snapshot(self):
        groups = {}
        for item in self.devices.values():
            if item['present'] is True and item['serial']:
                key = (item['manufacturer'], item['model'], item['serial_encoding'], item['serial'])
                groups.setdefault(key, []).append(item['id'])
        devices = []
        for item in self.devices.values():
            value = {k: v for k, v in item.items() if not k.startswith('_')}
            key = (item['manufacturer'], item['model'], item['serial_encoding'], item['serial'])
            related = groups.get(key, []) if item['present'] is True and item['serial'] else []
            value['possible_duplicates'] = [other for other in related if other != item['id']]
            if value['possible_duplicates']:
                value['diagnostics'] = [*value['diagnostics'], diagnostic('DUPLICATE_SERIAL')]
            devices.append(value)
        # Conserva i correnti e limita gli storici, senza nascondere la troncatura.
        devices.sort(key=lambda d: (2 if d['present'] is True else 1 if d['present'] is None else 0, d['last_updated']), reverse=True)
        truncated = len(devices) > 2048
        kept = {d['id'] for d in devices[:2048]} | set(self.current.values())
        self.devices = {k: v for k, v in self.devices.items() if k in kept}
        return deepcopy({'middlewares': list(self.middlewares.values()), 'readers': list(self.readers.values()),
                         'slots': list(self.slots.values()), 'devices': devices[:2048], 'truncated': truncated})
