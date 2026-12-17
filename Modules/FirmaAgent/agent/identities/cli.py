"""Client locale: PIN da getpass, mai argv/env o log; contesti del servizio."""
import getpass
import json
import sys
from urllib.error import HTTPError, URLError
from urllib.request import build_opener, ProxyHandler, Request
from .diagnostics import diagnostic, IdentityError
from ..devices.cli import base_url


def execute(args):
    http = build_opener(ProxyHandler({})); base = base_url(args.url)
    def call(path, body=None, key=None):
        headers = {'X-FirmaAgent-Key': key} if key else {}
        raw = None
        if body is not None:
            raw = json.dumps(body).encode(); headers['Content-Type'] = 'application/json'
        request = Request(base + path, headers=headers, data=raw)
        try:
            with http.open(request, timeout=120) as response: return json.loads(response.read(4 * 1024 * 1024))
        except HTTPError as exc:
            with exc:
                value = json.loads(exc.read(65536))
            raise IdentityError(value.get('code', 'INVALID_REQUEST')) from None
        finally:
            raw = None
            if body is not None: body.pop('pin', None)
    def identifier(value, prefix):
        if not value.startswith(prefix) or not value[len(prefix):].isalnum() or len(value) > 80:
            raise IdentityError('INVALID_REQUEST')
        return value
    body = None
    try:
        key = call('/api/session-key')['key']
        if args.command == 'identities':
            device = identifier(args.device_id, 'device-')
            return call('/api/devices/' + device + '/certificates', key=key), 0
        context = identifier(args.context_id, 'context-')
        root = '/api/identity-contexts/' + context
        if args.command == 'identity':
            return call(root + '/certificates/' + identifier(args.certificate_id, 'identity-'), key=key), 0
        if args.command in ('identity-state', 'identity-diagnostics'):
            return call(root + ('/diagnostics' if args.command.endswith('diagnostics') else ''), key=key), 0
        action = {'identity-auth': 'authenticate', 'identity-verify': 'verify-key',
                  'identity-select': 'select', 'identity-validate': 'validate', 'identity-close': 'close'}[args.command]
        body = {}
        if args.command in ('identity-verify', 'identity-select'):
            body.update(certificate_id=identifier(args.certificate_id, 'identity-'), key_id=identifier(args.key_id, 'key-'))
        if args.command in ('identity-auth', 'identity-verify', 'identity-validate'):
            state = call(root, key=key)
            body.update(protected_path=args.protected_path, allow_final_try=args.allow_final_try)
            if not args.protected_path and state['login_required']:
                if not sys.stdin.isatty(): raise IdentityError('AUTH_REQUIRED')
                body['pin'] = getpass.getpass('PIN locale del dispositivo (nessun tentativo automatico): ')
            if args.command == 'identity-verify' or getattr(args, 'challenge', False):
                body['purpose'] = 'VERIFY_KEY_ASSOCIATION'
        return call(root + '/' + action, body=body, key=key), 0
    except IdentityError as exc: return diagnostic(exc.code), 2
    except (OSError, URLError, ValueError, KeyError): return diagnostic('NATIVE_ERROR'), 2
    finally:
        if body is not None: body.pop('pin', None)


def add_commands(commands):
    for name in ('identities', 'identity', 'identity-state', 'identity-auth', 'identity-verify',
                 'identity-select', 'identity-validate', 'identity-diagnostics', 'identity-close'):
        sub = commands.add_parser(name)
        sub.add_argument('--url', default='http://127.0.0.1:18765')
        sub.add_argument('device_id' if name == 'identities' else 'context_id')
        if name in ('identity', 'identity-verify', 'identity-select'): sub.add_argument('certificate_id')
        if name in ('identity-verify', 'identity-select'): sub.add_argument('key_id')
        if name in ('identity-auth', 'identity-verify', 'identity-validate'):
            sub.add_argument('--protected-path', action='store_true')
            sub.add_argument('--allow-final-try', action='store_true')
        if name == 'identity-validate': sub.add_argument('--challenge', action='store_true', help='Autorizza esplicitamente una nuova challenge, distinta da firme documentali')
