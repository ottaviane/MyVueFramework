"""Percorsi Windows ottenuti dalle API OS e verifiche conservative dei permessi."""
import os
from pathlib import Path
import stat
import tempfile

from .diagnostics import MiddlewareError


def windows_locations():
    import ctypes as c
    from ctypes import wintypes as w
    from uuid import UUID
    shell = c.WinDLL('shell32', use_last_error=True)
    ole = c.WinDLL('ole32')
    shell.SHGetKnownFolderPath.argtypes = [c.c_void_p, w.DWORD, w.HANDLE, c.POINTER(c.c_void_p)]
    shell.SHGetKnownFolderPath.restype = c.c_long
    ole.CoTaskMemFree.argtypes = [c.c_void_p]
    result = {}
    for key, guid in [('program_files', '905e63b6-c1bf-494e-b29c-65b732d3d21a'),
                      ('program_files_x86', '7c5a40ef-a0fb-4bfc-874a-c0f2e0b9fa8e')]:
        raw = c.create_string_buffer(UUID(guid).bytes_le)
        pointer = c.c_void_p()
        if shell.SHGetKnownFolderPath(raw, 0, None, c.byref(pointer)) == 0:
            try:
                result[key] = Path(c.wstring_at(pointer))
            finally:
                ole.CoTaskMemFree(pointer)
    kernel = c.WinDLL('kernel32', use_last_error=True)
    kernel.GetSystemDirectoryW.argtypes = [w.LPWSTR, w.UINT]
    kernel.GetSystemDirectoryW.restype = w.UINT
    buffer = c.create_unicode_buffer(32768)
    length = kernel.GetSystemDirectoryW(buffer, len(buffer))
    if 0 < length < len(buffer):
        result['system'] = Path(buffer.value)
    return result


def _windows_acl_safe(path):
    """Nessuna concessione di scrittura a SID diversi da utente/admin/OS."""
    import ctypes as c
    from ctypes import wintypes as w
    adv = c.WinDLL('advapi32', use_last_error=True)
    kernel = c.WinDLL('kernel32', use_last_error=True)
    pointer = c.c_void_p
    adv.GetNamedSecurityInfoW.argtypes = [w.LPWSTR, c.c_int, w.DWORD,
        c.POINTER(pointer), c.POINTER(pointer), c.POINTER(pointer), c.POINTER(pointer), c.POINTER(pointer)]
    adv.GetNamedSecurityInfoW.restype = w.DWORD
    adv.ConvertSidToStringSidW.argtypes = [pointer, c.POINTER(pointer)]
    adv.ConvertSidToStringSidW.restype = w.BOOL
    adv.OpenProcessToken.argtypes = [w.HANDLE, w.DWORD, c.POINTER(w.HANDLE)]
    adv.GetTokenInformation.argtypes = [w.HANDLE, c.c_int, pointer, w.DWORD, c.POINTER(w.DWORD)]
    adv.GetAce.argtypes = [pointer, w.DWORD, c.POINTER(pointer)]
    adv.LookupAccountNameW.argtypes = [w.LPCWSTR, w.LPCWSTR, pointer, c.POINTER(w.DWORD), w.LPWSTR, c.POINTER(w.DWORD), c.POINTER(w.DWORD)]
    kernel.GetCurrentProcess.restype = w.HANDLE
    kernel.CloseHandle.argtypes = [w.HANDLE]
    kernel.LocalFree.argtypes = [pointer]
    kernel.LocalFree.restype = pointer

    def sid_text(sid):
        text = pointer()
        if not adv.ConvertSidToStringSidW(sid, c.byref(text)):
            raise OSError
        try:
            return c.wstring_at(text)
        finally:
            kernel.LocalFree(text)

    token = w.HANDLE()
    if not adv.OpenProcessToken(kernel.GetCurrentProcess(), 8, c.byref(token)):
        return False
    try:
        size = w.DWORD()
        adv.GetTokenInformation(token, 1, None, 0, c.byref(size))
        buffer = c.create_string_buffer(size.value)
        if not adv.GetTokenInformation(token, 1, buffer, size, c.byref(size)):
            return False
        trusted = {sid_text(pointer.from_buffer(buffer).value), 'S-1-5-18', 'S-1-5-32-544'}
    finally:
        kernel.CloseHandle(token)
    size, domain_size, use = w.DWORD(), w.DWORD(), w.DWORD()
    adv.LookupAccountNameW(None, 'NT SERVICE\\TrustedInstaller', None, c.byref(size), None, c.byref(domain_size), c.byref(use))
    if size.value:
        sid, domain = c.create_string_buffer(size.value), c.create_unicode_buffer(domain_size.value)
        if adv.LookupAccountNameW(None, 'NT SERVICE\\TrustedInstaller', sid, c.byref(size), domain, c.byref(domain_size), c.byref(use)):
            trusted.add(sid_text(sid))
    for item in (Path(path), *Path(path).parents):
        owner, dacl, descriptor = pointer(), pointer(), pointer()
        if adv.GetNamedSecurityInfoW(str(item), 1, 5, c.byref(owner), None, c.byref(dacl), None, c.byref(descriptor)):
            return False
        try:
            if not dacl or sid_text(owner) not in trusted:
                return False
            # ACL: revision/size/AceCount. ACE: type, flags, size, mask, SID.
            count = c.c_ushort.from_address(dacl.value + 4).value
            for index in range(count):
                ace = pointer()
                if not adv.GetAce(dacl, index, c.byref(ace)):
                    return False
                ace_type, flags = c.c_ubyte.from_address(ace.value).value, c.c_ubyte.from_address(ace.value + 1).value
                if flags & 8 or ace_type in (1, 6, 10, 12):
                    continue
                if ace_type != 0:
                    return False
                mask = c.c_uint32.from_address(ace.value + 4).value
                dangerous = 0x10000 | 0x40000 | 0x80000 | 0x10000000 | 0x40000000
                dangerous |= 0x40 if item.is_dir() else 0x2 | 0x4
                if mask & dangerous and sid_text(ace.value + 8) not in trusted:
                    return False
        finally:
            kernel.LocalFree(descriptor)
    return True


def trusted_path(path, *, automatic=False):
    p = Path(path)
    if automatic:
        temporary = [Path(tempfile.gettempdir()).resolve()]
        if os.name != 'nt':
            temporary += [Path('/tmp'), Path('/var/tmp'), Path('/dev/shm')]
        if any(p.is_relative_to(root) for root in temporary):
            raise MiddlewareError('PATH_UNTRUSTED')
    try:
        if os.name == 'nt':
            if not _windows_acl_safe(p):
                raise MiddlewareError('PATH_UNTRUSTED')
        else:
            for item in (p, *p.parents):
                info = item.stat()
                if info.st_uid not in (0, os.geteuid()) or info.st_mode & (stat.S_IWGRP | stat.S_IWOTH):
                    raise MiddlewareError('PATH_UNTRUSTED')
    except OSError:
        raise MiddlewareError('PATH_UNTRUSTED') from None


def dll_search(path):
    """Mantiene il solo path della libreria approvata tra le DLL directory."""
    from contextlib import nullcontext
    if os.name != 'nt':
        return nullcontext()
    import ctypes as c
    kernel = c.WinDLL('kernel32', use_last_error=True)
    kernel.SetDefaultDllDirectories.argtypes = [c.c_uint32]
    if not kernel.SetDefaultDllDirectories(0x800 | 0x400):
        raise MiddlewareError('PATH_UNTRUSTED')
    return os.add_dll_directory(str(Path(path).parent))
