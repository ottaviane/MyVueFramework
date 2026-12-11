<?php
/** File: src/Auth/EloquentLoginIdentityLookup.php — 0.1.0 — 2026-12-07.
 * Query OR unica, nessuna scelta tramite password. Scope HOST richiedono adapter esplicito.
 */
namespace MyVueFramework\Auth;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use MyVueFramework\Contracts\LoginIdentityLookup;
use MyVueFramework\Groups\EloquentGroupUsers;
final class EloquentLoginIdentityLookup implements LoginIdentityLookup
{
    public function find(array $identifiers): array
    {
        $class=EloquentGroupUsers::modelClass(); $model=new $class;
        foreach($model->getGlobalScopes() as $scope) if(!$scope instanceof SoftDeletingScope) throw new \RuntimeException('Configurare LoginIdentityLookup HOST che preservi tenant e visibilità dei disabilitati.');
        if(!$identifiers) throw new \RuntimeException('Identificativi HOST non disponibili.');
        foreach(array_keys($identifiers) as $field) if(!preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/D',$field)) throw new \RuntimeException('Colonna identificativo non valida.');
        return $model->newQueryWithoutScopes()->where(function($query)use($identifiers){foreach($identifiers as $field=>$value)$query->orWhere($field,$value);})->limit(2)->get()->all();
    }
}
