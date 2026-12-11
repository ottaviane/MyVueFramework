<?php
/** File: src/Wiki/WikiPrincipal.php — Versione componente: 0.2.0 — 2026-12-07.
 * Riuso dei contratti utenti/gruppi esistenti, identità verificate senza privilegi impliciti.
 * Nessuna creazione/associazione per email. Adapter HOST sostituibile via container.
 */
namespace MyVueFramework\Wiki;

use Illuminate\Contracts\Auth\Authenticatable;
use MyVueFramework\Groups\Contracts\GroupUsers;
use MyVueFramework\Groups\GroupsService;

class WikiPrincipal
{
    public function alias(): string
    {
        $alias=config('myvue-framework.wiki.principal_alias');
        if($alias===null){$guard=config('myvue-framework.auth.guard')?:config('auth.defaults.guard');$alias=config('auth.guards.'.$guard.'.provider');}
        if (!is_string($alias) || $alias==='' || strlen($alias)>64) throw new WikiException('identita-host-non-configurata',503);
        return $alias;
    }
    public function resolve(string $type,string $key): ?Authenticatable
    {
        if ($type!==$this->alias() || !app()->bound(GroupUsers::class)) return null;
        return app(GroupUsers::class)->find($key);
    }
    public function identity(?Authenticatable $user): ?array
    {
        if (!$user) return null;
        $key=(string)$user->getAuthIdentifier();
        if ($key==='' || strlen($key)>191) return null;
        $stored=$this->resolve($this->alias(),$key);
        if (!$stored || get_class($stored)!==get_class($user) || !app(GroupUsers::class)->enabled($stored)) return null;
        if ($stored instanceof \Illuminate\Database\Eloquent\Model && $user instanceof \Illuminate\Database\Eloquent\Model && ($stored->getTable()!==$user->getTable() || $stored->getConnection()->getName()!==$user->getConnection()->getName())) return null;
        return ['type'=>$this->alias(),'key'=>$key];
    }
    public function groups(?Authenticatable $user): array
    {
        if (!$this->identity($user) || !config('myvue-framework.groups.enabled')) return [];
        $groups=app(GroupsService::class); $groups->clear();
        return $groups->explicit($user);
    }
    public function ownerUsable(object $book): bool
    {
        $owner=$this->resolve($book->owner_type,$book->owner_key);
        return $owner && $this->identity($owner)!==null;
    }
}
