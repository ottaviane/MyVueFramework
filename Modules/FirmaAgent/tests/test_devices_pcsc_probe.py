"""ABI PC/SC Linux/Windows simulata; sonde native crash/timeout C effettive."""
import ctypes as c
from types import SimpleNamespace

import pytest
from agent.devices.pcsc import abi, collect, validate
from agent.middleware.probe import inventory
from agent.middleware.inspection import fingerprint
from test_middleware_probe import compile_library


class Function:
    def __init__(self, function): self.function = function
    def __call__(self, *args): return self.function(*args)


@pytest.mark.parametrize('windows', [False, True])
@pytest.mark.parametrize('names,flags,expected', [([], 0, 'NO_READERS'), (['Reader'], 0x10, 'PCSC_READY'),
                                                (['Reader', 'Other'], 0x20, 'PCSC_READY')])
def test_pcsc_native_abi_enumeration_and_context_release(windows, names, flags, expected):
    dword, long, context, state = abi(windows)
    released = []
    def establish(scope, a, b, ptr):
        c.cast(ptr, c.POINTER(context))[0] = 123
        return 0
    def listing(ctx, group, buffer, length):
        if not names: return 0x8010002e
        text = '\0'.join(names) + '\0\0'
        c.cast(length, c.POINTER(dword))[0] = len(text)
        if buffer is not None:
            if windows:
                for i, char in enumerate(text): buffer[i] = char
            else:
                c.memmove(buffer, text.encode(), len(text))
        return 0
    def status(ctx, timeout, ptr, count):
        assert timeout == 0 and count == 1
        c.cast(ptr, c.POINTER(state)).contents.event = flags
        return 0
    api = SimpleNamespace(SCardEstablishContext=Function(establish),
                          SCardReleaseContext=Function(lambda ctx: released.append(ctx.value) or 0))
    setattr(api, 'SCardListReadersW' if windows else 'SCardListReaders', Function(listing))
    setattr(api, 'SCardGetStatusChangeW' if windows else 'SCardGetStatusChange', Function(status))
    result = collect(api, windows=windows)
    assert result['code'] == expected and result['complete']
    assert len(result['readers']) == len(names) and released == [123]
    assert validate(result)['readers'] == result['readers']
    if names: assert result['readers'][0]['card_present'] == bool(flags & 0x20)
    assert c.sizeof(dword) == (4 if windows else c.sizeof(c.c_ulong))
    assert len(state().atr) == (36 if windows else 33)


def test_pcsc_release_even_if_driver_raises():
    released = []
    def listing(*args): raise RuntimeError('native fault')
    api = SimpleNamespace(SCardEstablishContext=Function(lambda *args: 0),
                          SCardReleaseContext=Function(lambda ctx: released.append(True)),
                          SCardListReaders=Function(listing), SCardGetStatusChange=Function(lambda *a: 0))
    with pytest.raises(RuntimeError): collect(api, windows=False)
    assert released == [True]


@pytest.mark.parametrize('mode', ['timeout', 'crash'])
def test_inventory_native_failure_is_isolated(compile_library, mode):
    source = ('#include <unistd.h>\n__attribute__((constructor)) static void init(void) { sleep(30); }'
              if mode == 'timeout' else
              '#include <stdlib.h>\n__attribute__((constructor)) static void init(void) { abort(); }')
    path = compile_library(source)
    result = inventory(path, fingerprint(path), timeout=.5 if mode == 'timeout' else 5)
    assert result['code'] == ('INIT_TIMEOUT' if mode == 'timeout' else 'PROBE_CRASH')
    assert result['ok'] is False
