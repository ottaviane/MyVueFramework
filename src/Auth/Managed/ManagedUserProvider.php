<?php

/** File: src/Auth/Managed/ManagedUserProvider.php — Versione componente: 0.1.0 — 2026-12-06.
 * Identità LOCAL/LDAP separate, autorizzazioni MyGroups e nessun fallback. API: AUTH_MAIL_API.md.
 */

namespace MyVueFramework\Auth\Managed;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;

/** Provider del solo guard gestito: rivalida sessioni e remember, senza cambiare il broker HOST. */
final class ManagedUserProvider implements UserProvider
{
    public function __construct(private UserProvider $base) {}

    private function eligible($user)
    {
        return $user && app(AuthPolicy::class)->canAuthenticate($user) ? $user : null;
    }

    public function retrieveById($identifier)
    {
        return $this->eligible($this->base->retrieveById($identifier));
    }

    public function retrieveByToken($identifier, $token)
    {
        $user = $this->base->retrieveByToken($identifier, $token);

        return $user && app(AuthPolicy::class)->isLocal($user) ? $this->eligible($user) : null;
    }

    public function retrieveByCredentials(array $credentials)
    {
        return $this->base->retrieveByCredentials($credentials);
    }

    public function validateCredentials(Authenticatable $user, array $credentials)
    {
        return app(AuthPolicy::class)->isLocal($user) && app(AuthPolicy::class)->canAuthenticate($user) && $this->base->validateCredentials($user, $credentials);
    }

    public function updateRememberToken(Authenticatable $user, $token)
    {
        $this->base->updateRememberToken($user, $token);
    }

    public function rehashPasswordIfRequired(Authenticatable $user, array $credentials, bool $force = false)
    {
        $this->base->rehashPasswordIfRequired($user, $credentials, $force);
    }

    public function getModel()
    {
        if (! method_exists($this->base, 'getModel')) {
            throw new \LogicException('Fornire provider HOST compatibile con Fortify.');
        }

return $this->base->getModel();
    }
}
