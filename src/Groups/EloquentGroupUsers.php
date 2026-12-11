<?php

/** File: src/Groups/EloquentGroupUsers.php — Versione componente: 0.3.0 — 2026-12-07.
 * Gruppi espliciti, gerarchia organizzativa e contratti HOST.
 * API e limiti: GROUPS_API.md; modulo opt-in, nessuna migrazione automatica.
 */

namespace MyVueFramework\Groups;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use MyVueFramework\Groups\Contracts\GroupUsers;

final class EloquentGroupUsers implements GroupUsers
{
    public static function modelClass(): string
    {
        $guard = config('myvue-framework.auth.guard') ?: config('auth.defaults.guard');
        $provider = config('auth.guards.'.$guard.'.provider');
        $class = config('myvue-framework.groups.users.model') ?: config('auth.providers.'.$provider.'.model');
        if (! $class || ! is_subclass_of($class, Model::class) || ! is_subclass_of($class, Authenticatable::class)) {
            throw new GroupsException('configurare-adapter-utenti-host', 503);
        }
        $model = new $class;
        if ($model->getAuthIdentifierName() !== $model->getKeyName()) {
            throw new GroupsException('identificativo-auth-diverso-da-pk-configurare-adapter-host', 503);
        }

        return $class;
    }

    private function query()
    {
        $class = self::modelClass();

        return (new $class)->newQuery();
    }

    public function connectionName(): string
    {
        $class = self::modelClass();

        return (new $class)->getConnection()->getName();
    }

    public function find(string $id, bool $lock = false): ?Authenticatable
    {
        $q = $this->query()->whereKey($id);

        return ($lock ? $q->lockForUpdate() : $q)->first();
    }

    public function enabled(Authenticatable $user): bool
    {
        $callback = config('myvue-framework.groups.users.enabled_resolver');
        if ($callback) {
            return (!config('myvue-framework.users.enabled') || app(\MyVueFramework\Administration\AccountLifecycle::class)->applicationEnabled((string)$user->getAuthIdentifier())) && app()->call($callback, ['user' => $user]) === true;
        }
        $column = config('myvue-framework.groups.users.enabled_column');

        return (!config('myvue-framework.users.enabled') || app(\MyVueFramework\Administration\AccountLifecycle::class)->applicationEnabled((string)$user->getAuthIdentifier())) && ! ($user->trashed ?? false) && (! $column || $user->getAttribute($column) === true || $user->getAttribute($column) === 1);
    }

    public function enabledIds(array $ids, bool $lock = false): array
    {
        if (! $ids) {
            return [];
        }
        $q = $this->query()->whereKey($ids);

        return ($lock ? $q->lockForUpdate() : $q)->get()->filter(fn ($u) => $this->enabled($u))->map(fn ($u) => (string) $u->getAuthIdentifier())->values()->all();
    }

    public function describe(Authenticatable $user): array
    {
        $column = config('myvue-framework.groups.users.label_column', 'name');

        return ['id' => (string) $user->getAuthIdentifier(), 'label' => (string) ($user->getAttribute($column) ?? $user->getAuthIdentifier()), 'enabled' => $this->enabled($user)];
    }

    public function search(string $search, int $page, ?Builder $members = null, bool $associated = true): array
    {
        $q = $this->query();
        $model = $q->getModel();
        $key = $model->getKeyName();
        $label = config('myvue-framework.groups.users.label_column', 'name');
        if ($members) {
            if ($associated) {
                $q->whereIn($key, $members);
            } else {
                $q->whereNotIn($key, $members);
            }
        }
        if ($search !== '') {
            $fields=array_values(array_unique(array_merge([$label],array_values(app(\MyVueFramework\Auth\LoginIdentifiers::class)->columns()))));
            $q->where(function($q)use($fields,$search){foreach($fields as $field)$q->orWhere($field,'like','%'.addcslashes($search,'%_\\').'%');});
        }
        $result = $q->orderBy($label)->orderBy($key)->simplePaginate(25, ['*'], 'page', max(1, $page));

        if(config('myvue-framework.users.enabled'))app(\MyVueFramework\Administration\AccountLifecycle::class)->primeMetadata($result->getCollection()->map(fn($u)=>(string)$u->getAuthIdentifier())->all());
        return ['data' => $result->getCollection()->map(fn ($u) => $this->describe($u))->all(), 'page' => $result->currentPage(), 'hasMore' => $result->hasMorePages()];
    }
}
