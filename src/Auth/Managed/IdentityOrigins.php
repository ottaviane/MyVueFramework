<?php

/** File: src/Auth/Managed/IdentityOrigins.php — Versione componente: 0.2.1 — 2026-12-07.
 * Identità LOCAL/LDAP separate, autorizzazioni MyGroups e nessun fallback. API: AUTH_MAIL_API.md.
 */

namespace MyVueFramework\Auth\Managed;

use Illuminate\Contracts\Auth\Authenticatable;
use MyVueFramework\Administration\AccountLifecycle;
use MyVueFramework\Groups\GroupsService;

/** Origine immutabile: registro locale oppure contratto HOST esplicito, mai deduzione per email. */
final class IdentityOrigins
{
    public function registeredOrigin(Authenticatable $user): string
    {
        if (config('myvue-framework.users.enabled')) {
            $meta = app(AccountLifecycle::class)->metadata((string) $user->getAuthIdentifier());
            if (in_array($meta->auth_origin ?? null, ['LOCAL', 'LDAP'], true)) {
                return $meta->auth_origin;
            }
            // Provenienza positiva degli account bootstrap già creati, anche prima del backfill autorizzato.
            if ($meta?->is_bootstrap) {
                return 'LOCAL';
            }
        }
        $callback = (config('myvue-framework.auth.managed.origin_resolver') ?: config('myvue-framework.users.mode_resolver'));
        if ($callback) {
            $value = app()->call($callback, ['user' => $user]);

            return in_array($value, ['LOCAL', 'LDAP'], true) ? $value : 'UNKNOWN';
        }
        return 'UNKNOWN';
    }

    public function origin(Authenticatable $user,bool $allowLocalDefault=true): string
    {
        $registered=$this->registeredOrigin($user);
        if($registered!=='UNKNOWN'||config('myvue-framework.auth.managed.origin_resolver')||config('myvue-framework.users.mode_resolver'))return $registered;
        $resolver = app(AuthPolicy::class)->resolver();
        if ($resolver?->isLinked($user)) {
            return 'LDAP';
        } // mapping LDAP positivo e stabile, non assenza di mapping.
        // Compatibilità dello stack esclusivamente LOCAL; mai utilizzata nel contesto misto LDAP.
        if ($allowLocalDefault && app(AuthPolicy::class)->mode() === 'LOCAL' && config('myvue-framework.auth.managed.default_origin') === 'LOCAL') {
            return 'LOCAL';
        }

        return 'UNKNOWN';
    }

    public function claim(Authenticatable $user, string $origin): void
    {
        abort_unless(in_array($origin, ['LOCAL', 'LDAP'], true), 422, 'Origine non valida.');
        if (! config('myvue-framework.users.enabled')) {
            abort_unless($this->origin($user) === $origin, 422, 'L’HOST deve dichiarare esplicitamente l’origine dell’identità.');

            return;
        }
        $groups = app(GroupsService::class);
        $life = app(AccountLifecycle::class);
        $id = (string) $user->getAuthIdentifier();
        $groups->store->db()->transaction(function () use ($user, $origin, $id, $groups, $life) {
            $groups->store->state()->where('id', 1)->update(['revision' => $groups->store->db()->raw('revision')]);
            $groups->store->state()->where('id', 1)->lockForUpdate()->first();
            $groups->users->find($id, true) ?? abort(404);
            $life->table()->insertOrIgnore(['user_id' => $id, 'is_bootstrap' => false, 'created_at' => now()]);
            $stored = $life->table()->where('user_id', $id)->lockForUpdate()->first();
            if (($stored->auth_origin ?? null) === $origin) {
                return;
            }
            abort_if(($stored->auth_origin ?? null) !== null, 409, 'Origine già assegnata: nessuna conversione o associazione implicita.');
            $callback = (config('myvue-framework.auth.managed.origin_resolver') ?: config('myvue-framework.users.mode_resolver'));
            if ($callback) {
                $declared = app()->call($callback, ['user' => $user]);
                abort_unless($declared === $origin, 409, 'Origine HOST non coerente.');
            }
            $linked = app(AuthPolicy::class)->resolver()?->isLinked($user) ?? false;
            abort_unless($origin === 'LDAP' ? $linked : ! $linked, 409, 'Conflitto tra origine e mapping LDAP: associazione manuale necessaria.');
            $life->table()->where('user_id', $id)->update(['auth_origin' => $origin]);
            $life->invalidateProof($id);
            $groups->clear();
            if ($groups->store->state()->where('id',1)->value('bootstrapped')) $life->assertAccess();
        });
    }
}
