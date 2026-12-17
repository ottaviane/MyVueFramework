"""Registro e hotplug simulati: nessuna prova di identità fisica o firma reale."""
from copy import deepcopy
from types import SimpleNamespace

import pytest
from pkcs11 import TokenNotPresent

from agent.devices.history import History
from agent.devices.inventory import collect, validate
from agent.devices.model import DeviceRegistry, classify, CATEGORIES
from agent.devices.diagnostics import diagnostic
from agent.middleware.diagnostics import diagnostic as mw_diagnostic

T1, T2, T3 = ('2026-12-17T10:00:00+00:00', '2026-12-17T10:01:00+00:00', '2026-12-17T10:02:00+00:00')


def entry(mid='m1'):
    return {'id': mid, 'name': mid, 'vendor': 'Acme', 'version': '1.0', 'enabled': True,
            'authorized': True, 'diagnostic': mw_diagnostic('INITIALIZED')}


def scan(*, present=True, serial='123', number=1, name='Reader', vendor='Acme', description='Module'):
    token = {'label': 'Test token', 'manufacturer': 'Acme', 'model': 'Card', 'serial': serial,
             'serial_encoding': 'text', 'flags': 0x400} if present is True else None
    slot = {'slot_id': number, 'description': name, 'manufacturer': 'Acme', 'flags': 7,
            'token_present': present, 'token': token, 'error': 'TOKEN_UNREADABLE' if present is None else None}
    return {**mw_diagnostic('INITIALIZED'), 'vendor': vendor, 'description': description,
            'version': '1.0', 'complete': True, 'slots': [slot]}


def readers(*, present=True, card=True, busy=False):
    return {**diagnostic('PCSC_READY' if present else 'NO_READERS'), 'complete': True,
            'readers': [{'name': 'Reader', 'card_present': card, 'available': True, 'busy': busy, 'error': None}] if present else []}


@pytest.fixture
def model(tmp_path):
    history = History(tmp_path / 'profile')
    history.load()
    model = DeviceRegistry(history)
    model.configure([entry(), entry('m2')], T1)
    return model


def test_empty_reader_insert_remove_reconnect(model):
    model.apply_readers(readers(card=False), T1)
    model.apply('m1', scan(present=False), T1)
    assert model.snapshot()['slots'][0]['state'] == 'EMPTY'
    assert model.snapshot()['devices'] == []
    model.apply_readers(readers(), T2)
    model.apply('m1', scan(), T2)
    first = model.snapshot()['devices'][0]
    assert first['category'] == 'SMART_CARD' and first['present']
    model.apply_readers(readers(card=False), T3)
    model.apply('m1', scan(present=False), T3)
    assert model.snapshot()['devices'][0]['state'] == 'REMOVED'
    model.apply_readers(readers(present=False), T3)
    assert model.snapshot()['readers'][0]['state'] == 'REMOVED'
    model.apply_readers(readers(), T3)
    model.apply('m1', scan(), T3)
    again = model.snapshot()['devices'][0]
    assert again['id'] == first['id'] and again['first_seen'] == T2


@pytest.mark.parametrize('code', ['INIT_ERROR', 'INIT_TIMEOUT', 'PROBE_CRASH', 'CHANGED', 'BUSY', 'BACKOFF'])
def test_provider_error_is_not_removal_and_recovers(model, code):
    model.apply('m1', scan(), T1)
    known = model.snapshot()['devices'][0]
    result = diagnostic(code) if code in ('BUSY', 'BACKOFF') else mw_diagnostic(code)
    model.apply('m1', result, T2)
    device = model.snapshot()['devices'][0]
    assert device['present'] is None and device['stale'] and device['last_seen'] == T1
    model.apply('m1', scan(), T3)
    assert model.snapshot()['devices'][0]['id'] == known['id']
    assert model.snapshot()['devices'][0]['present'] is True


def test_unreadable_token_and_partial_scan_are_not_removal(model):
    model.apply('m1', scan(), T1)
    model.apply('m1', scan(present=None), T2)
    assert model.snapshot()['devices'][0]['present'] is None
    model.apply('m1', {**scan(), 'slots': [], 'complete': False}, T3)
    assert model.snapshot()['devices'][0]['state'] == 'UNAVAILABLE'
    model.apply('m1', {**scan(), 'slots': [], 'complete': True}, T3)
    assert model.snapshot()['devices'][0]['present'] is False


def test_duplicate_serial_multiple_slots_and_middleware_never_merge(model):
    data = scan()
    data['slots'] += scan(number=2)['slots']
    model.apply('m1', data, T1)
    model.apply('m2', scan(), T1)
    items = model.snapshot()['devices']
    assert len(items) == 3 and len({d['id'] for d in items}) == 3
    assert all(len(d['possible_duplicates']) == 2 for d in items)
    assert all('DUPLICATE_SERIAL' in [n['code'] for n in d['diagnostics']] for d in items)


def test_missing_serial_is_ephemeral_after_gap(model):
    model.apply('m1', scan(serial=''), T1)
    first = model.snapshot()['devices'][0]['id']
    model.apply('m1', scan(serial=''), T2)
    assert model.snapshot()['devices'][0]['id'] == first
    model.apply('m1', diagnostic('BUSY'), T2)
    model.apply('m1', scan(serial=''), T3)
    assert len(model.snapshot()['devices']) == 2
    assert model.snapshot()['devices'][0]['id'] != first


def test_strong_identity_survives_restart_without_plaintext_history(model):
    model.apply('m1', scan(serial='sensitive-hardware-serial'), T1)
    first = model.snapshot()['devices'][0]
    model.history.commit()
    path = model.history.store.path
    assert 'sensitive-hardware-serial' not in path.read_text()
    assert 'Test token' not in path.read_text()
    history = History(path.parent)
    history.load()
    fresh = DeviceRegistry(history)
    fresh.configure([entry()], T2)
    fresh.apply('m1', scan(serial='sensitive-hardware-serial'), T2)
    second = fresh.snapshot()['devices'][0]
    assert second['id'] == first['id'] and second['first_seen'] == T1
    other = History(path.parent.parent / 'other')
    other.load()
    assert other.identity('device', ['test'])[0] != history.identity('device', ['test'])[0]


@pytest.mark.parametrize('vendor,description,expected', [
    ('GNOME Keyring', 'GNOME Keyring Daemon Core', 'SOFTWARE_TOKEN'),
    ('PKCS#11 Kit', 'PKCS#11 Kit Trust Module', 'TRUST_STORE'),
    ('PKCS#11 Kit', 'PKCS#11 Kit Proxy Module', 'VIRTUAL_TOKEN'),
    ('Unknown', 'USB Smart Card', 'UNKNOWN'),
])
def test_classification_uses_module_evidence(model, vendor, description, expected):
    model.apply('m1', scan(vendor=vendor, description=description), T1)
    device = model.snapshot()['devices'][0]
    assert device['category'] == expected
    assert device['physical_identity_confirmed'] is False
    assert expected in CATEGORIES


def test_declared_ykcs11_usb_profile_and_hotplug(model):
    data = scan(vendor='Yubico (www.yubico.com)', description='PKCS#11 PIV Library (SP-800-73)')
    data['slots'][0]['token'].update(manufacturer='Yubico (www.yubico.com)', model='YubiKey YK5')
    model.apply_readers(readers(), T1)
    model.apply('m1', data, T1)
    assert model.snapshot()['devices'][0]['category'] == 'USB_TOKEN'
    model.apply_readers(readers(present=False), T2)
    model.apply('m1', {**data, 'slots': []}, T2)
    assert model.snapshot()['devices'][0]['present'] is False
    assert classify({'vendor': 'random', 'description': 'USB'}, token=data['slots'][0]['token'])[0] == 'UNKNOWN'


def test_reader_failure_preserves_uncertain_presence(model):
    model.apply_readers(readers(), T1)
    model.apply_readers(diagnostic('PCSC_SERVICE_UNAVAILABLE'), T2)
    reader = model.snapshot()['readers'][0]
    assert reader['stale'] and reader['card_present'] is None and reader['present'] is None


def test_slot_enumeration_empty_full_unreadable_never_opens_session():
    class Slot:
        slot_description = 'Reader'; manufacturer_id = 'Acme'; flags = 7
        def __init__(self, number, failure=None):
            self.slot_id, self.failure = number, failure
        def get_token(self):
            if self.failure:
                raise self.failure('sensitive raw data')
            return SimpleNamespace(label='Token', manufacturer_id='Acme', model='Card', serial=b'12\x00\xff', flags=0x400)
    class Library:
        def get_slots(self, *, token_present):
            assert token_present is False
            empty = Slot(0); empty.flags = 6
            return [empty, Slot(1), Slot(2, TokenNotPresent), Slot(3, RuntimeError)]
    result = collect(Library())
    assert validate(result) == result
    assert [s['token_present'] for s in result['slots']] == [False, True, False, None]
    assert result['slots'][1]['token']['serial_encoding'] == 'hex'
    assert 'sensitive raw data' not in str(result)


@pytest.mark.parametrize('mutation', ['duplicate', 'bad_flags', 'bad_token'])
def test_inventory_protocol_rejects_malformed(mutation):
    data = scan()
    if mutation == 'duplicate': data['slots'] *= 2
    if mutation == 'bad_flags': data['slots'][0]['flags'] = True
    if mutation == 'bad_token': data['slots'][0]['token']['serial'] = []
    with pytest.raises(ValueError):
        validate(data)
