<?php

/** File: src/Groups/UserObserver.php — Versione componente: 0.3.1 — 2026-12-07.
 * Guardia fail-closed per identità/stato/credenziali privilegiati tramite Eloquent.
 * Operazioni HOST devono passare da accountMutation; SQL diretto richiede integrazione HOST.
 */

namespace MyVueFramework\Groups;

final class UserObserver
{
    private function check($user, bool $deleting): void
    {
        $service = app(GroupsService::class);
        $sensitive = array_unique(array_merge([app(\MyVueFramework\Auth\LoginIdentifiers::class)->column('username'), 'auth_origin', 'password', 'email', 'username', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at'], config('myvue-framework.groups.users.protected_columns', []), array_filter([config('myvue-framework.groups.users.enabled_column')])));
        $dirty = array_values(array_intersect(array_keys($user->getDirty()), $sensitive));
        // L'ID originale impedisce di eludere il controllo cambiando la chiave del model.
        $key = $user->getKeyName();
        if ($user->isDirty($key)) {
            throw new GroupsException('chiave-utente-immutabile', 403);
        }
        if (! $deleting && ! $dirty) {
            return;
        }
        if (! $service->protectedAccount($user)) {
            return;
        }
        if (! $service->accountWriteAllowed($user, $dirty, $deleting)) {
            throw new GroupsException('account-privilegiato-usare-guardia-host', 403);
        }
        if(config('myvue-framework.users.enabled')&&($deleting||array_diff($dirty,['remember_token']))) app(\MyVueFramework\Administration\AccountLifecycle::class)->invalidateProof((string)$user->getAuthIdentifier());
    }

    public function saving($user): void
    {
        if ($user->exists) {
            $this->check($user, false);
        }
    }

    public function deleting($user): void
    {
        $this->check($user, true);
    }
}
