<?php

/** File: src/Groups/GroupMiddleware.php — 0.1.0 — 2026-12-06.
 * Middleware Laravel: group, any, all, admin, developer. Backend unico, niente trust client.
 */

namespace MyVueFramework\Groups;

use Closure;

final class GroupMiddleware
{
    public function handle($request, Closure $next, string $mode, ...$groups)
    {
        $s = app(GroupsService::class);
        $user = $request->user();
        $ok = match ($mode) {
            'group' => count($groups) === 1 && $s->has($user, $groups[0]),'any' => (bool) $groups && $s->hasAny($user, $groups),'all' => (bool) $groups && $s->hasAll($user, $groups),'admin' => $s->isAdmin($user),'developer' => $s->isDeveloper($user),default => false
        };
        if (! $ok) {
            throw new GroupsException('accesso-gruppi-negato', 403);
        }

        return $next($request);
    }
}
