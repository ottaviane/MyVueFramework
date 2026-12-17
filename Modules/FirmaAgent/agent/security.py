"""Confine HTTP locale: Host/Origin rigorosi e autenticazione prima del body."""

import ipaddress
import re
import secrets
from urllib.parse import urlsplit

from fastapi.responses import JSONResponse


PROTECTED = frozenset({("GET", "/api/token"),
                       ("POST", "/api/certificates"), ("POST", "/api/sign"),
                       ('GET', '/api/middleware/slots'), ('GET', '/api/devices'),
                       ('GET', '/api/device-monitor'), ('POST', '/api/device-monitor/refresh'),
                       ('GET', '/api/device-monitor/diagnostics')})


def canonical_origin(value):
    """Accetta soltanto un'Origin HTTP(S) serializzata, senza ambiguità."""
    if (not value or not value.isascii() or any(ord(c) <= 32 or ord(c) == 127 for c in value)
            or any(c in value for c in ("*", ",", "\\", "?", "#", "%"))):
        raise ValueError("Origin non valida")
    try:
        parsed = urlsplit(value)
        host, port = parsed.hostname, parsed.port
        if (parsed.scheme not in ("http", "https") or not host or parsed.path
                or parsed.query or parsed.fragment or parsed.username is not None
                or parsed.password is not None or parsed.netloc.endswith(":")):
            raise ValueError
        if port is not None and not 1 <= port <= 65535:
            raise ValueError
        if ":" in host:
            host = "[" + ipaddress.IPv6Address(host).compressed + "]"
        elif (len(host) > 253 or not all(
                re.fullmatch(r"[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?", label)
                for label in host.split("."))):
            raise ValueError
        default_port = 80 if parsed.scheme == "http" else 443
        expected = f"{parsed.scheme}://{host}"
        if port is not None and port != default_port:
            expected += f":{port}"
        if value != expected:
            raise ValueError
        return expected
    except (ValueError, UnicodeError):
        raise ValueError("Origin non valida") from None


def values(scope, name):
    return [value for key, value in scope.get("headers", ()) if key.lower() == name]


class BoundaryMiddleware:
    """Prima di CORS e routing: nessun DNS, alias, wildcard o proxy fidato."""

    def __init__(self, app, allowed_hosts, allowed_origins, local_origins=()):
        self.app = app
        self.allowed_hosts = frozenset(h.encode("ascii") for h in allowed_hosts)
        self.allowed_origins = frozenset(allowed_origins)
        self.local_origins = frozenset(local_origins)

    async def __call__(self, scope, receive, send):
        if scope["type"] != "http":
            return await self.app(scope, receive, send)
        hosts = values(scope, b"host")
        if len(hosts) != 1 or hosts[0].lower() not in self.allowed_hosts:
            return await JSONResponse({"detail": "Host non autorizzato"}, status_code=400)(scope, receive, send)
        origins = values(scope, b"origin")
        if origins:
            try:
                origin = canonical_origin(origins[0].decode("ascii")) if len(origins) == 1 else None
            except (ValueError, UnicodeError):
                origin = None
            if origin not in self.allowed_origins:
                return await JSONResponse({"detail": "Origine non autorizzata"}, status_code=403)(scope, receive, send)
        local_only = (scope['path'].startswith('/api/identity-contexts')
                      or scope['path'].endswith('/certificates') and scope['path'].startswith('/api/devices/')
                      or scope['path'] in ('/api/certificates', '/api/sign'))
        if local_only:
            referers = values(scope, b'referer')
            sites = values(scope, b'sec-fetch-site')
            if (origins and origins[0].decode('ascii') not in self.local_origins
                    or referers and (len(referers) != 1 or not any(referers[0].startswith((local + '/').encode()) for local in self.local_origins))
                    or sites and (len(sites) != 1 or sites[0] not in (b'none', b'same-origin', b'same-site'))):
                return await JSONResponse({'detail': 'Operazione consentita solo al contesto locale'}, status_code=403)(scope, receive, send)
        return await self.app(scope, receive, send)


class APIKeyMiddleware:
    """Interno a CORS: preflight senza chiave; API protette prima del parsing."""

    def __init__(self, app, key):
        self.app = app
        self.key = key.encode("ascii")

    async def __call__(self, scope, receive, send):
        if scope["type"] == "http" and ((scope["method"], scope["path"]) in PROTECTED
                or scope['method'] == 'GET' and scope['path'].startswith('/api/devices/')
                or scope['method'] != 'OPTIONS' and scope['path'].startswith('/api/identity-contexts')):
            keys = values(scope, b"x-firmaagent-key")
            if len(keys) != 1 or not secrets.compare_digest(keys[0], self.key):
                return await JSONResponse({"detail": "Chiave di sessione non valida"}, status_code=401)(scope, receive, send)
        return await self.app(scope, receive, send)
