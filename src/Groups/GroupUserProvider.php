<?php

/** File: src/Groups/GroupUserProvider.php — 0.1.0 — 2026-12-06.
 * Decoratore UserProvider nativo: preserva algoritmi HOST e protegge rehash/token.
 * Solo driver Eloquent standard automaticamente; custom provider tramite adapter HOST.
 */

namespace MyVueFramework\Groups;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;

final class GroupUserProvider implements UserProvider
{
    public function __construct(private UserProvider $base) {}

    private function enabled($user)
    {
        return $user && app(Contracts\GroupUsers::class)->enabled($user) ? $user : null;
    }

    public function retrieveById($id)
    {
        return $this->enabled($this->base->retrieveById($id));
    }

    public function retrieveByToken($id, $token)
    {
        return $this->enabled($this->base->retrieveByToken($id, $token));
    }

    public function retrieveByCredentials(array $credentials)
    {
        return $this->enabled($this->base->retrieveByCredentials($credentials));
    }

    public function validateCredentials(Authenticatable $user, array $credentials)
    {
        return app(Contracts\GroupUsers::class)->enabled($user) && $this->base->validateCredentials($user, $credentials);
    }

    public function updateRememberToken(Authenticatable $user, $token)
    {
        return app(GroupsService::class)->credentialMutation($user, fn () => $this->base->updateRememberToken($user, $token));
    }

    public function rehashPasswordIfRequired(Authenticatable $user, array $credentials, bool $force = false)
    {
        return app(GroupsService::class)->credentialMutation($user, fn () => $this->base->rehashPasswordIfRequired($user, $credentials, $force));
    }

    public function getModel()
    {
        if (! method_exists($this->base, 'getModel')) {
            throw new GroupsException('provider-host-senza-model-fortify', 503);
        }

return $this->base->getModel();
    }
}
