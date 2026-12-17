"""Identità opache per profilo: persistono solo hash e tempi, mai seriali/PIN."""
from datetime import datetime
import hashlib
import json
import re
import uuid

from ..middleware.storage import Store
from ..middleware.diagnostics import MiddlewareError


def empty():
    return {'schema': 1, 'namespace': str(uuid.uuid4()), 'seen': {}}


def validate(data):
    try:
        if set(data) != {'schema', 'namespace', 'seen'} or type(data['schema']) is not int or data['schema'] != 1:
            raise ValueError
        uuid.UUID(data['namespace'])
        if not isinstance(data['seen'], dict) or len(data['seen']) > 4096:
            raise ValueError
        for key, times in data['seen'].items():
            if not re.fullmatch('[0-9a-f]{64}', key) or set(times) != {'first_seen', 'last_seen'}:
                raise ValueError
            for value in times.values():
                if datetime.fromisoformat(value).tzinfo is None:
                    raise ValueError
        return data
    except (ValueError, KeyError, TypeError, AttributeError):
        raise MiddlewareError('CONFIG_INVALID') from None


class History:
    def __init__(self, directory=None):
        self.store = Store(directory, filename='device-history.json', validator=validate, empty_factory=empty)
        self.namespace = None
        self.seen = {}

    def load(self):
        with self.store.edit() as data:
            self.namespace = uuid.UUID(data['namespace'])
            self.seen = dict(data['seen'])

    def identity(self, kind, parts):
        digest = hashlib.sha256(json.dumps([kind, parts], ensure_ascii=True, separators=(',', ':')).encode()).hexdigest()
        return kind + '-' + uuid.uuid5(self.namespace, digest).hex, digest

    def mark(self, digest, timestamp):
        times = self.seen.setdefault(digest, {'first_seen': timestamp, 'last_seen': timestamp})
        times['last_seen'] = timestamp
        return times['first_seen']

    def commit(self):
        with self.store.edit() as data:
            if data['namespace'] != str(self.namespace):
                raise MiddlewareError('CONFIG_LOCKED')
            for key, times in self.seen.items():
                old = data['seen'].get(key)
                data['seen'][key] = {'first_seen': min(old['first_seen'], times['first_seen']) if old else times['first_seen'],
                                     'last_seen': max(old['last_seen'], times['last_seen']) if old else times['last_seen']}
            data['seen'] = dict(sorted(data['seen'].items(), key=lambda pair: pair[1]['last_seen'], reverse=True)[:4096])
            self.seen = dict(data['seen'])
