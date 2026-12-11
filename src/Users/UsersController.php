<?php

/** File: src/Users/UsersController.php — Versione componente: 0.1.2 — 2026-12-07.
 * Infrastruttura amministrativa opt-in; contratti, sicurezza e limiti in ADMINISTRATION_API.md.
 */

namespace MyVueFramework\Users;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use MyVueFramework\Groups\GroupsException;
use MyVueFramework\Groups\GroupsService;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

final class UsersController
{
    public function handle(Request $request, UsersService $users)
    {
        try {
            app(GroupsService::class)->authorize($request->user(), 'admin');
            $id = (string) $request->route('id');
            $action = $request->route('action', 'index');
            if ($action === 'index') {
                $filters = $request->validate(['search' => 'nullable|string|max:100', 'page' => 'nullable|integer|min:1|max:1000000', 'sort' => 'nullable|string|max:100', 'direction' => 'nullable|in:asc,desc', 'enabled' => 'sometimes|boolean']);
                $result = $users->listing($request->user(), $filters);
            } else {
                if ($action === 'create') {
                    $request->validate(['password' => ['required', 'string', 'confirmed', 'max:4096']]);
                }
                $v = $request->validate(['revision' => 'required|integer|min:0', 'fields' => 'sometimes|array', 'enabled' => 'sometimes|boolean', 'password' => 'sometimes|string|max:4096', 'operation' => 'sometimes|in:reset,verification']);
                $result = match ($action) {
                    'create' => $users->create($request->user(), $v['fields'] ?? [], (string) ($v['password'] ?? ''), $v['revision']),
                    'update' => $users->update($request->user(), $id, $v['fields'] ?? [], $v['revision']),
                    'status' => $this->status($users, $request, $id, $v),
                    'notification' => $users->notification($request->user(), $id, $v['operation'] ?? 'reset', $v['revision']),
                    default => abort(404),
                };
            }

            return response()->json($result)->header('Cache-Control', 'no-store, private');
        } catch (QueryException $e) {
            return \MyVueFramework\Groups\GroupHttpErrors::render($e, $request);
        } catch (GroupsException $e) {
            return response()->json($e->presentation(app(GroupsService::class)->isDeveloper($request->user())), $e->getStatusCode());
        } catch (TransportExceptionInterface) {
            return response()->json(['message' => 'Invio email non completato. Verificare SMTP e TLS sul server.'], 503);
        } finally {
            $request->request->remove('password');
            $request->request->remove('password_confirmation');
        }
    }

    private function status(UsersService $users, Request $request, string $id, array $v): array
    {
        abort_unless(array_key_exists('enabled', $v), 422, 'Specificare lo stato.');
        $users->status($request->user(), $id, (bool) $v['enabled'], $v['revision']);

        return ['message' => 'Stato aggiornato.'];
    }
}
