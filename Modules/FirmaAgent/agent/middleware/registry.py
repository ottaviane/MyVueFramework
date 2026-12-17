"""Scoperta limitata da catalogo e registro canonico, senza caricamenti nativi."""
import json
import os
from pathlib import Path
import re
import sys
import sysconfig
import uuid

from .diagnostics import MiddlewareError, MESSAGES, SUCCESS, diagnostic
from .inspection import binary_info, canonical_path, compatible, fingerprint
from .platforms import trusted_path, windows_locations
from .storage import Store

CATALOG = Path(__file__).with_name('catalog.json')


def entry_id(path, platform):
    name = str(path).lower() if platform == 'windows' else str(path)
    return 'pkcs11-' + uuid.uuid5(uuid.NAMESPACE_URL, platform + ':' + name).hex


def same_file(a, b):
    try:
        return Path(a).samefile(b)
    except OSError:
        return str(a) == str(b)


class Registry:
    def __init__(self, directory=None, *, platform=None, roots=None):
        self.platform = platform or ('windows' if os.name == 'nt' else 'linux' if sys.platform.startswith('linux') else 'unsupported')
        self.store = Store(directory)
        self.catalog = json.loads(CATALOG.read_text())
        self.roots = roots
        self.rejected = []

    def candidates(self):
        if self.platform == 'linux':
            multiarch = sysconfig.get_config_var('MULTIARCH') or ''
            roots = self.roots if self.roots is not None else [Path(s.format(multiarch=multiarch)) for s in self.catalog['linux_roots']]
        elif self.platform == 'windows':
            if self.roots is not None:
                roots = self.roots
            else:
                bases = windows_locations()
                roots = [bases[key] / relative for key, relative in self.catalog['windows_locations'] if key in bases]
        else:
            raise MiddlewareError('UNSUPPORTED_PLATFORM')
        for root in roots:
            for family in self.catalog['families']:
                for name in family[self.platform]:
                    path = Path(root) / name
                    if path.is_file():
                        try:
                            trusted_path(canonical_path(path), automatic=True)
                        except MiddlewareError as exc:
                            self.rejected.append({'path': str(path), 'family': family['id'],
                                                  'diagnostic': diagnostic(exc.code)})
                            continue
                        yield path, family
        if self.platform == 'linux' and self.roots is None:
            generic = next(f for f in self.catalog['families'] if f['id'] == 'system-pkcs11')
            for directory in self.catalog['linux_manifests']:
                # Solo registrazioni di sistema, non profili del browser, con
                # limiti espliciti. Non vengono eseguiti comandi o macro p11-kit.
                for manifest in sorted(Path(directory).glob('*.module'))[:128]:
                    try:
                        trusted_path(manifest.resolve(), automatic=True)
                        if manifest.stat().st_size > 65536:
                            continue
                        names = [line.split(':', 1)[1].strip() for line in manifest.read_text().splitlines()
                                 if line.startswith('module:')]
                        if len(names) != 1:
                            continue
                        name = names[0]
                        if Path(name).is_absolute():
                            paths = [Path(name)]
                        elif re.fullmatch(r'[A-Za-z0-9_+.-]+\.so(?:\.\d+)*', name):
                            paths = [Path(root) / name for root in roots]
                        else:
                            continue
                        for path in paths:
                            if path.is_file():
                                trusted_path(canonical_path(path), automatic=True)
                                yield path, generic
                    except (MiddlewareError, OSError, UnicodeError):
                        continue

    def _new(self, path, *, source, family=None, name=None, priority=100):
        canonical = canonical_path(path)
        family = family or next((f for f in self.catalog['families'] if canonical.name.casefold() in
            [n.casefold() for n in f.get(self.platform, [])]), None)
        if source == 'automatic' and family and family['id'] == 'system-pkcs11':
            priority = 1000
        label = name or (family['name'] if family and family['id'] != 'system-pkcs11' else ''.join(c for c in canonical.name if c.isprintable())[:128] or 'PKCS#11')
        return {'id': entry_id(canonical, self.platform), 'name': label,
                'vendor': family['vendor'] if family else None, 'version': None,
                'path': str(canonical), 'aliases': [str(path)], 'platform': self.platform,
                'source': source, 'family': family['id'] if family else None,
                'enabled': True, 'priority': priority, 'approval': None, 'last_check': None}

    def _validate_saved(self, entry):
        try:
            if (not isinstance(entry, dict) or entry['platform'] not in ('linux', 'windows')
                    or not isinstance(entry['path'], str) or not Path(entry['path']).is_absolute()
                    or entry['id'] != entry_id(Path(entry['path']), entry['platform'])
                    or entry['source'] not in ('manual', 'automatic')
                    or type(entry['enabled']) is not bool or type(entry['priority']) is not int
                    or not -1000000 <= entry['priority'] <= 1000000
                    or not isinstance(entry['aliases'], list) or not all(isinstance(a, str) for a in entry['aliases'])
                    or not isinstance(entry['name'], str) or not 1 <= len(entry['name']) <= 128
                    or any(ord(c) < 32 for c in entry['name'])
                    or entry.get('vendor') is not None and not isinstance(entry['vendor'], str)
                    or entry.get('version') is not None and not isinstance(entry['version'], str)):
                raise ValueError
            last = entry.get('last_check')
            if last is not None and (not isinstance(last, dict) or last.get('code') not in MESSAGES
                    or type(last.get('ok')) is not bool or last['ok'] != (last['code'] in SUCCESS)):
                raise ValueError
            approval = entry['approval']
            if approval is not None and (not isinstance(approval, dict) or set(approval) != {'sha256', 'size', 'device', 'inode', 'mtime_ns'}
                or not re.fullmatch('[0-9a-f]{64}', approval['sha256'])
                or not all(type(approval[k]) is int for k in ('size', 'device', 'inode', 'mtime_ns'))):
                raise ValueError
        except (KeyError, TypeError, ValueError):
            raise MiddlewareError('CONFIG_INVALID') from None

    def entries(self):
        self.rejected = []
        doc = self.store.read()
        entries = []
        for stored in doc['entries']:
            self._validate_saved(stored)
            if stored['platform'] == self.platform:
                entries.append(stored)
        for path, family in self.candidates():
            entry = self._new(path, source='automatic', family=family)
            if entry['id'] in doc['ignored']:
                continue
            existing = next((e for e in entries if same_file(e['path'], entry['path'])), None)
            if existing:
                existing['aliases'] = sorted(set(existing['aliases'] + entry['aliases']))
            else:
                entries.append(entry)
        # Anche configurazioni manuali preesistenti di hardlink vengono deduplicate.
        unique = []
        for entry in entries:
            old = next((e for e in unique if same_file(e['path'], entry['path'])), None)
            if old:
                old['aliases'] = sorted(set(old['aliases'] + entry['aliases']))
            else:
                unique.append(entry)
        return sorted(unique, key=lambda e: (e['priority'], e['id']))

    def get(self, identifier):
        try:
            return next(e for e in self.entries() if e['id'] == identifier)
        except StopIteration:
            raise MiddlewareError('LIBRARY_NOT_FOUND') from None

    def inspect(self, entry):
        result = {**entry, 'available': False, 'architecture': None, 'authorized': False,
                  'compatibility': 'not_checked', 'diagnostic': diagnostic('NOT_CHECKED')}
        try:
            path = Path(entry['path'])
            identity = fingerprint(path)
            result.update(available=True, fingerprint=identity)
            info = binary_info(path)
            result.update(architecture=info['architecture'], binary=info)
            if not compatible(info):
                raise MiddlewareError('ARCH_INCOMPATIBLE')
            result['compatibility'] = 'architecture_compatible'
            trusted_path(path, automatic=entry['source'] == 'automatic')
            if not entry['enabled']:
                raise MiddlewareError('DISABLED')
            if entry['approval'] is None:
                raise MiddlewareError('UNAUTHORIZED')
            if identity != entry['approval']:
                raise MiddlewareError('CHANGED')
            result['authorized'] = True
            last = entry.get('last_check')
            result['diagnostic'] = last if last and last.get('fingerprint') == identity else diagnostic('NOT_CHECKED')
            if result['diagnostic'].get('ok'):
                result['compatibility'] = 'initialized'
        except MiddlewareError as exc:
            result['diagnostic'] = diagnostic(exc.code)
        return result

    def report(self):
        entries = [self.inspect(e) for e in self.entries()]
        return {'schema': 1, 'platform': self.platform, 'configuration': str(self.store.path),
                'entries': entries, 'rejected_candidates': self.rejected,
                'diagnostic': diagnostic('NOT_CHECKED' if entries else 'PATH_UNTRUSTED' if self.rejected else 'NOT_INSTALLED'),
                'recognized_families': [{**f, 'available': any(e['family'] == f['id'] for e in entries)} for f in self.catalog['families']]}

    def _save(self, entry, *, changes=None, restore=False):
        with self.store.edit() as doc:
            if entry['id'] in doc['ignored'] and not restore:
                raise MiddlewareError('CONFIG_LOCKED')
            old = next((e for e in doc['entries'] if e['id'] == entry['id']), None)
            if changes is not None:
                if 'last_check' in changes and 'approval' not in changes and old is not None and old['approval'] != entry['approval']:
                    raise MiddlewareError('CONFIG_LOCKED')
                entry = {**(old or entry), **changes}
            self._validate_saved(entry)
            doc['entries'] = [e for e in doc['entries'] if e['id'] != entry['id']]
            doc['entries'].append(entry)
            doc['ignored'] = [i for i in doc['ignored'] if i != entry['id']]

    def add(self, path, *, name=None, priority=10):
        if type(priority) is not int or not -1000000 <= priority <= 1000000:
            raise MiddlewareError('CONFIG_INVALID')
        if name is not None and (not 1 <= len(name) <= 128 or any(ord(c) < 32 for c in name)):
            raise MiddlewareError('CONFIG_INVALID')
        entry = self._new(path, source='manual', name=name, priority=priority)
        fingerprint(entry['path'])  # Non carica né approva il binario.
        existing = next((e for e in self.entries() if same_file(e['path'], entry['path'])), None)
        if existing:
            entry = {**existing, 'source': 'manual', 'priority': priority,
                     'aliases': sorted(set(existing['aliases'] + [str(path)]))}
            if name is not None:
                entry['name'] = name
        self._save(entry, restore=True)
        return entry

    def update(self, identifier, **changes):
        entry = self.get(identifier)
        if set(changes) - {'enabled', 'priority'}:
            raise MiddlewareError('CONFIG_INVALID')
        entry.update(changes)
        self._validate_saved(entry)
        self._save(entry, changes=changes)
        return entry

    def remove(self, identifier):
        entry = self.get(identifier)
        with self.store.edit() as doc:
            doc['entries'] = [e for e in doc['entries'] if e['id'] != identifier]
            doc['ignored'] = sorted(set(doc['ignored'] + [identifier]))
        return entry

    def revoke(self, identifier):
        entry = self.get(identifier)
        self._save(entry, changes={'approval': None, 'last_check': None})
        return self.get(identifier)

    def authorize(self, identifier, sha256):
        entry = self.get(identifier)
        path = Path(entry['path'])
        trusted_path(path, automatic=entry['source'] == 'automatic')
        info = binary_info(path)
        if not compatible(info):
            raise MiddlewareError('ARCH_INCOMPATIBLE')
        identity = fingerprint(path)
        if sha256 != identity['sha256']:
            raise MiddlewareError('CHANGED')
        entry.update(approval=identity, last_check=None)
        self._save(entry, changes={'approval': identity, 'last_check': None})
        return entry

    def import_legacy(self, path):
        requested = str(Path(path).absolute())
        canonical = str(canonical_path(path))
        doc = self.store.read()
        binding = doc['legacy'].get(requested)
        if binding:
            if not isinstance(binding, dict) or set(binding) != {'canonical', 'id'}:
                raise MiddlewareError('CONFIG_INVALID')
            if binding['canonical'] != canonical:
                raise MiddlewareError('CHANGED')
            return self.get(binding['id'])
        entry = self.add(path, priority=-100)
        # Definire FIRMAAGENT_PKCS11 è il consenso esplicito legacy; fissato una
        # sola volta. Sostituzioni successive richiedono authorize, mai refresh.
        entry = self.authorize(entry['id'], fingerprint(canonical)['sha256'])
        with self.store.edit() as doc:
            doc['legacy'][requested] = {'id': entry['id'], 'canonical': canonical}
        return entry

    def check(self, identifier, *, timeout=5):
        from .probe import verify
        entry = self.get(identifier)
        inspected = self.inspect(entry)
        if not inspected['authorized']:
            result = inspected['diagnostic']
        else:
            result = verify(entry['path'], entry['approval'], timeout=timeout)
        entry['last_check'] = {**result, 'fingerprint': inspected.get('fingerprint')}
        if result['ok']:
            entry['vendor'] = result.get('vendor') or entry['vendor']
            entry['version'] = result.get('version')
        self._save(entry, changes={k: entry[k] for k in ('last_check', 'vendor', 'version')})
        return entry['last_check']

    def select(self, legacy=None):
        if legacy:
            entry = self.import_legacy(legacy)
        else:
            all_entries = self.entries()
            enabled = [e for e in all_entries if e['enabled']]
            if not enabled:
                raise MiddlewareError('DISABLED' if all_entries else 'NOT_INSTALLED')
            approved = [e for e in enabled if e['approval'] is not None]
            entry = (approved or enabled)[0]
        inspected = self.inspect(entry)
        if not inspected['authorized']:
            raise MiddlewareError(inspected['diagnostic']['code'])
        return entry

    def scan_slots(self, identifier, *, timeout=5):
        """Snapshot isolato senza PIN. Non riscrive il profilo a ogni poll."""
        from .probe import inventory
        entry = self.get(identifier)
        inspected = self.inspect(entry)
        if not inspected['authorized']:
            return inspected['diagnostic']
        result = inventory(entry['path'], entry['approval'], timeout=timeout)
        current = self.inspect(self.get(identifier))
        if not current['authorized']:
            return current['diagnostic']
        if current['fingerprint'] != entry['approval']:
            return diagnostic('CHANGED')
        return result
