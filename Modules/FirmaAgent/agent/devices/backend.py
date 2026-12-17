"""Adattatore sincrono: chiamate native ammesse soltanto dal worker seriale."""
from ..middleware.registry import Registry
from ..middleware.probe import pcsc
from ..config import MODULE


class Backend:
    def __init__(self, directory=None):
        self.registry = Registry(directory)

    def plan(self):
        if MODULE:
            self.registry.import_legacy(MODULE)
        return self.registry.report()['entries']

    def scan(self, entry, timeout):
        return self.registry.scan_slots(entry['id'], timeout=timeout)

    def readers(self, timeout):
        return pcsc(timeout=timeout)
