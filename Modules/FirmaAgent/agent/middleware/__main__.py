"""Gestione locale da terminale. Nessuna opzione PIN o scrittura via HTTP."""
import argparse
import json
import os
import sys

from .diagnostics import MiddlewareError, diagnostic
from .registry import Registry


def main(argv=None):
    parser = argparse.ArgumentParser(description='Registro locale middleware PKCS#11')
    parser.add_argument('--config-dir', help='Directory privata della configurazione')
    commands = parser.add_subparsers(dest='command', required=True)
    commands.add_parser('list')
    commands.add_parser('import-env')
    add = commands.add_parser('add')
    add.add_argument('path'); add.add_argument('--name'); add.add_argument('--priority', type=int, default=10)
    for name in ('remove', 'enable', 'disable', 'revoke'):
        commands.add_parser(name).add_argument('id')
    priority = commands.add_parser('priority')
    priority.add_argument('id'); priority.add_argument('value', type=int)
    auth = commands.add_parser('authorize')
    auth.add_argument('id'); auth.add_argument('--sha256', required=True)
    check = commands.add_parser('verify')
    check.add_argument('id', nargs='?'); check.add_argument('--all', action='store_true')
    check.add_argument('--timeout', type=float, default=5)
    for name in ('slots', 'devices', 'device', 'monitor', 'refresh', 'diagnostics'):
        sub = commands.add_parser(name)
        sub.add_argument('--url', default='http://127.0.0.1:18765')
        sub.add_argument('--timeout', type=float, default=30)
        sub.add_argument('--offline', action='store_true', help='Solo con servizio fermo; scansione isolata locale')
        if name == 'device':
            sub.add_argument('id')
        if name == 'refresh':
            sub.add_argument('--wait', action='store_true')
    from ..identities.cli import add_commands
    add_commands(commands)
    args = parser.parse_args(argv)
    try:
        if args.command == 'identities' or args.command.startswith('identity'):
            from ..identities.cli import execute
            result, code = execute(args)
            print(json.dumps(result, indent=2, ensure_ascii=False))
            return code
        if args.command in ('slots', 'devices', 'device', 'monitor', 'refresh', 'diagnostics'):
            from ..devices.cli import execute
            if args.offline and args.command not in ('slots', 'devices', 'diagnostics'):
                parser.error('--offline disponibile soltanto per slots, devices e diagnostics')
            result, code = execute(args)
            print(json.dumps(result, indent=2, ensure_ascii=False))
            return code
        registry = Registry(args.config_dir)
        if args.command == 'list':
            result = registry.report()
        elif args.command == 'import-env':
            value = os.getenv('FIRMAAGENT_PKCS11', '')
            if not value:
                raise MiddlewareError('CONFIG_INVALID')
            result = registry.import_legacy(value)
        elif args.command == 'add':
            result = registry.add(args.path, name=args.name, priority=args.priority)
        elif args.command in ('enable', 'disable'):
            result = registry.update(args.id, enabled=args.command == 'enable')
        elif args.command == 'priority':
            result = registry.update(args.id, priority=args.value)
        elif args.command == 'remove':
            result = registry.remove(args.id)
        elif args.command == 'revoke':
            result = registry.revoke(args.id)
        elif args.command == 'authorize':
            result = registry.authorize(args.id, args.sha256)
        else:
            if bool(args.id) == bool(args.all):
                parser.error('specificare ID oppure --all')
            ids = [e['id'] for e in registry.entries()] if args.all else [args.id]
            results = [{'id': identifier, **registry.check(identifier, timeout=args.timeout)} for identifier in ids]
            result = {'checks': results, 'ok': bool(results) and all(r['ok'] for r in results)}
            if not results:
                result['diagnostic'] = diagnostic('NOT_INSTALLED')
        print(json.dumps(result, indent=2, ensure_ascii=False))
        return 0 if args.command != 'verify' or result['ok'] else 1
    except MiddlewareError as exc:
        print(json.dumps(diagnostic(exc.code), ensure_ascii=False))
        return 2
    except (OSError, ValueError):
        print(json.dumps(diagnostic('CONFIG_INVALID'), ensure_ascii=False))
        return 2


if __name__ == '__main__':
    sys.exit(main())
