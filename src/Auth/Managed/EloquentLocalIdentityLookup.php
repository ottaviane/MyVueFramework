<?php

/** File: src/Auth/Managed/EloquentLocalIdentityLookup.php — Versione componente: 0.1.0 — 2026-12-06.
 * Selezione trasparente e deterministica del provider. Contratto e limiti: AUTH_MAIL_API.md.
 */

namespace MyVueFramework\Auth\Managed;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use MyVueFramework\Contracts\LocalIdentityLookup;
use MyVueFramework\Groups\EloquentGroupUsers;

/** Laravel standard: include account disabilitati e soft-deleted. Non rimuove alla cieca scope HOST. */
final class EloquentLocalIdentityLookup implements LocalIdentityLookup
{
    public function find(string $username, string $field): ?Authenticatable
    {
        $class = EloquentGroupUsers::modelClass();
        $model = new $class;
        if (! preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/D', $field)) {
            throw new \LogicException('Configurare un lookup LOCAL HOST per identificativi personalizzati.');
        }
        foreach ($model->getGlobalScopes() as $scope) {
            if (! $scope instanceof SoftDeletingScope) {
                throw new \LogicException('Scope HOST: fornire LocalIdentityLookup che conservi il tenant e includa gli account disabilitati.');
            }
        }
        $rows = $model->newQueryWithoutScopes()->where($field, $username)->limit(2)->get();
        if ($rows->count() > 1) {
            throw new \LogicException('Identificativo HOST non univoco: risolvere la collisione senza scegliere il provider.');
        }
        $user = $rows->first();

        if(!$user)return null;
        $origin=app(IdentityOrigins::class)->registeredOrigin($user);
        if($origin==='UNKNOWN')throw new \LogicException('Origine HOST non determinabile: registrarla esplicitamente prima del login misto.');
        return $origin==='LOCAL'?$user:null;
    }
}
