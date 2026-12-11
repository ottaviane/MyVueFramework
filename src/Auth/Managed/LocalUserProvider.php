<?php
/** File: src/Auth/Managed/LocalUserProvider.php — 0.1.0 — 2026-12-06.
 * Decoratore del solo password broker gestito: esclude identità LDAP dai reset LOCAL.
 * Il provider del guard HOST resta invariato; tutti gli algoritmi rimangono Laravel.
 */
namespace MyVueFramework\Auth\Managed;
use Illuminate\Contracts\Auth\{UserProvider, Authenticatable};
final class LocalUserProvider implements UserProvider
{
    public function __construct(private UserProvider $base) {}
    private function local($user) { return $user && app(AuthPolicy::class)->isLocal($user) ? $user : null; }
    public function retrieveById($identifier) { return $this->local($this->base->retrieveById($identifier)); }
    public function retrieveByToken($identifier, $token) { return $this->local($this->base->retrieveByToken($identifier, $token)); }
    public function updateRememberToken(Authenticatable $user, $token) { $this->base->updateRememberToken($user, $token); }
    public function retrieveByCredentials(array $credentials) { return $this->local($this->base->retrieveByCredentials($credentials)); }
    public function validateCredentials(Authenticatable $user, array $credentials) { return app(AuthPolicy::class)->isLocal($user) && $this->base->validateCredentials($user, $credentials); }
    public function rehashPasswordIfRequired(Authenticatable $user, array $credentials, bool $force = false) { $this->base->rehashPasswordIfRequired($user, $credentials, $force); }
}
