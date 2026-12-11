<?php

/** File: src/Auth/Managed/CompleteLocalPasswordReset.php — Versione componente: 0.1.0 — 2026-12-06.
 * Sicurezza nativa LOCAL/LDAP: AUTH_MAIL_API.md. Nessuna credenziale persistita.
 */

namespace MyVueFramework\Auth\Managed;

use Illuminate\Contracts\Auth\StatefulGuard;
use Laravel\Fortify\Actions\CompletePasswordReset;
use MyVueFramework\Groups\GroupsService;

/** Delega l’azione finale nativa, proteggendo anche la rotazione remember successiva al reset. */
final class CompleteLocalPasswordReset extends CompletePasswordReset
{
    public function __invoke(StatefulGuard $guard, $user)
    {
        abort_unless(app(AuthPolicy::class)->isLocal($user), 403);
        $operation = fn () => parent::__invoke($guard, $user);

        return config('myvue-framework.groups.enabled') ? app(GroupsService::class)->credentialMutation($user, $operation) : $operation();
    }
}
