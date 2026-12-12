<?php

/** File: src/Groups/GroupsService.php — Versione componente: 0.5.2 — 2026-12-12.
 * Motore unico: appartenenze esplicite, struttura, privilegi, CAS e transazioni.
 * Nessuna ereditarietà dei gruppi; DEVELOPER ha sempre prerogative ADMIN; deleghe ADMIN da catalogo/MyConfig.
 * Cache solo per richiesta; scritture ricaricano identità e appartenenze sotto lock.
 * API/invarianti/procedura HOST: GROUPS_API.md. Nessun account o privilegio automatico.
 */

namespace MyVueFramework\Groups;

use BackedEnum;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use MyVueFramework\Config\ConfigContext;
use MyVueFramework\Config\MyConfigService;
use MyVueFramework\Groups\Contracts\GroupsStorage;
use MyVueFramework\Groups\Contracts\GroupUsers;

final class GroupsService
{
    private array $memo = [];
    private ?array $treeMemo = null;
    private ?array $pathMemo = null;
    private ?int $treeRevision = null;

    private bool $locked = false;

    private ?bool $readyMemo = null;

    private array $accountWrites = [];

    public function __construct(public readonly GroupsStorage $store, public readonly GroupUsers $users) {}

    public static function configured(): self
    {
        return app()->bound(GroupsStorage::class) ? app(self::class) : new self(app(config('myvue-framework.groups.storage')), app(config('myvue-framework.groups.users.adapter')));
    }

    public static function developerKeys(): array
    {
        return array_values(array_unique(array_merge(['auth.mode','auth.local_admin_enabled'], config('myvue-framework.groups.developer_config_keys', []), config('myvue-framework.administration.enabled') ? array_keys(array_filter(app(\MyVueFramework\Config\ConfigCatalog::class)->all(),fn($d)=>$d['administration']['write']==='developer')) : [])));
    }

    public function clear(): void
    {
        $this->memo = [];
        $this->treeMemo = null; $this->pathMemo = null; $this->treeRevision = null;
    }

    public function ready(): bool
    {
        try {
            $connection = $this->store->db()->getName();

            return $this->store->ready() && app(MyConfigService::class)->storageReady() && $connection === $this->users->connectionName()
                && $connection === DB::connection(config('myvue-framework.config.connection'))->getName();
        } catch (\Throwable) {
            return false;
        }
    }

    private function requireReady(): void
    {
        if (! config('myvue-framework.groups.enabled') || ! config('myvue-framework.config.enabled')) {
            throw new GroupsException('modulo-non-attivo', 503);
        }
        if ($this->readyMemo === true) {
            return;
        }
        try {
            $connection = $this->store->db()->getName();
            if ($connection !== $this->users->connectionName() || $connection !== DB::connection(config('myvue-framework.config.connection'))->getName()) {
                throw new GroupsException('connessioni-host-non-coerenti', 503);
            }
            $snapshot = app(MyConfigService::class)->snapshot(false);
            if ($snapshot['status'] !== 'ready' || $snapshot['catalogMismatch']) {
                throw new GroupsException('attivare-prima-il-catalogo-myconfig', 503);
            }
            $reservedRows = $this->store->groups()->whereIn('uuid', array_column(SystemGroups::definitions(), 'uuid'))->get();
            if ($reservedRows->count() !== 2) throw new GroupsException('identita-di-sistema-non-univoche',503);
            $reserved = $reservedRows->keyBy('uuid');
            foreach (SystemGroups::definitions() as $g) {
                $row = $reserved[$g['uuid']] ?? null;
                if (! $row || ! $row->is_system || $row->parent_id !== null || $row->name !== $g['name'] || $row->slug !== $g['slug'] || $row->enum_key !== $g['enum_key']) {
                    throw new GroupsException('identita-di-sistema-non-coerenti', 503);
                }
            }
            if (! $this->store->state()->where('id', 1)->exists() || $this->store->groups()->whereIn('parent_id', $reserved->pluck('id')->all())->exists()) {
                throw new GroupsException('stato-o-gerarchia-sistema-non-coerenti', 503);
            }
            $this->readyMemo = true;
        } catch (GroupsException $e) {
            throw $e;
        } catch (\Throwable) {
            throw new GroupsException('storage-gruppi-non-disponibile', 503);
        }
    }

    private function principal(?Authenticatable $user): array
    {
        if (! $user) {
            return ['enabled' => false, 'groups' => []];
        }
        $id = (string) $user->getAuthIdentifier();
        $memoKey=$id.'|'.($user instanceof \Illuminate\Database\Eloquent\Model ? $user->getConnection()->getName().'.'.$user->getTable():get_class($user));
        if (isset($this->memo[$memoKey])) {
            return $this->memo[$memoKey];
        }
        $this->requireReady();
        $stored = $this->users->find($id, $this->locked);
        if($stored instanceof \Illuminate\Database\Eloquent\Model && $user instanceof \Illuminate\Database\Eloquent\Model && ($stored->getTable()!==$user->getTable() || $stored->getConnection()->getName()!==$user->getConnection()->getName())) return ['enabled'=>false,'groups'=>[]];
        $q = $this->store->memberships()->where('user_id', $id);
        $ids = ($this->locked ? $q->lockForUpdate() : $q)->pluck('group_id')->all();
        $q = $this->store->groups()->whereIn('id', $ids);
        $groups = ($this->locked ? $q->lockForUpdate() : $q)->get(['uuid', 'enum_key'])->map(fn ($g) => ['uuid' => strtolower($g->uuid), 'key' => $g->enum_key])->all();

        return $this->memo[$memoKey] = ['enabled' => $stored && $this->users->enabled($stored), 'groups' => $groups];
    }

    public function explicit(?Authenticatable $user): array
    {
        return array_column($this->principal($user)['groups'], 'uuid');
    }

    public function has(?Authenticatable $user, BackedEnum|string $group): bool
    {
        $p = $this->principal($user);
        if (! $p['enabled']) {
            return false;
        }
        $value = $group instanceof BackedEnum ? $group->value : $group;
        foreach ($p['groups'] as $g) {
            if ($g['uuid'] === strtolower($value) || $g['key'] === $value) {
                return true;
            }
        }

        return false;
    }

    public function hasAny(?Authenticatable $user, array $groups): bool
    {
        foreach ($groups as $g) {
            if ($this->has($user, $g)) {
                return true;
            }
        }

return false;
    }

    public function hasAll(?Authenticatable $user, array $groups): bool
    {
        foreach ($groups as $g) {
            if (! $this->has($user, $g)) {
                return false;
            }
        }

return true;
    }

    public function isDeveloper(?Authenticatable $user): bool
    {
        return $this->has($user, SystemGroups::DEVELOPER);
    }

    /** Compatibilità API: l’autorità amministrativa DEVELOPER è permanente. */
    public function inheritsAdmin(): bool { return true; }

    public function isAdmin(?Authenticatable $user): bool
    {
        return $this->has($user, SystemGroups::ADMIN) || $this->isDeveloper($user);
    }

    public function context(?Authenticatable $user): array
    {
        if (! $user) {
            return ['uuids' => [], 'isAdmin' => false, 'isDeveloper' => false];
        }
        $p = $this->principal($user);

        return ['uuids' => $p['enabled'] ? array_column($p['groups'], 'uuid') : [], 'isAdmin' => $this->isAdmin($user), 'isDeveloper' => $this->isDeveloper($user)];
    }

    public function allows(?Authenticatable $actor, string $capability): bool
    {
        return app(\MyVueFramework\Administration\AdministrativePrivileges::class)->allowed($actor, $capability);
    }

    public function authorize(?Authenticatable $actor, string $ability): void
    {
        $allowed = match ($ability) {
            'developer' => $this->isDeveloper($actor),'admin' => $this->isAdmin($actor),'view' => $this->allows($actor, 'groups_view'), default => $this->allows($actor, $ability)
        };
        if (! $allowed) {
            throw new GroupsException('operazione-non-autorizzata', 403,['ability'=>$ability]);
        }
    }

    /** Primo statement di scrittura: serializza anche SQLite, senza dipendere da FOR UPDATE. */
    private function lockState(?int $expected): object
    {
        // MySQL/MariaDB possono contare le righe cambiate anziché quelle trovate:
        // un UPDATE senza variazioni può restituire zero pur acquisendo il lock.
        $this->store->state()->where('id', 1)->update(['revision' => $this->store->db()->raw('revision')]);
        $state = $this->store->state()->where('id', 1)->lockForUpdate()->first();
        if ($state === null) {
            throw new GroupsException('stato-non-inizializzato', 503);
        }
        if ($expected !== null && (int) $state->revision !== $expected) {
            throw new GroupsException('revisione-modificata-rileggere', 409);
        }
        $this->locked = true;
        $this->clear();
        app(MyConfigService::class)->invalidate();

        return $state;
    }

    public function revision(): int
    {
        $this->requireReady();

        return (int) $this->store->state()->where('id', 1)->value('revision');
    }

    public function privilegedEnabled(bool $inherit = true): array
    {
        $q = $this->store->groups()->whereIn('uuid', [SystemGroups::ADMIN->value, SystemGroups::DEVELOPER->value]);
        $groups = ($this->locked ? $q->lockForUpdate() : $q)->get();
        $ids = [];
        foreach ($groups as $g) {
            $q = $this->store->memberships()->where('group_id', $g->id);
            $ids[$g->uuid] = array_map('strval', ($this->locked ? $q->lockForUpdate() : $q)->pluck('user_id')->all());
        }
        $enabled = $this->users->enabledIds(array_values(array_unique(array_merge(...array_values($ids ?: [[]])))), $this->locked);
        $dev = array_values(array_intersect($ids[SystemGroups::DEVELOPER->value] ?? [], $enabled));
        $admin = array_values(array_intersect($ids[SystemGroups::ADMIN->value] ?? [], $enabled));

        return ['developer' => $dev, 'admin' => array_values(array_unique(array_merge($admin, $dev)))];
    }

    private function preserveLast(bool $inherit): void
    {
        $counts = $this->privilegedEnabled($inherit);
        if (! $counts['developer']) {
            throw new GroupsException('ultimo-developer-abilitato', 409);
        }
    }

    private function changed(string $operation, ?Authenticatable $actor, array $uuids, array $subjects = []): int
    {
        $this->store->state()->where('id', 1)->increment('revision');
        $revision = (int) $this->store->state()->where('id', 1)->value('revision');
        if (config('myvue-framework.audit.enabled')) {
            $this->store->db()->afterCommit(fn () => event(new GroupsChanged($revision, $operation, $actor ? (string) $actor->getAuthIdentifier() : null, $uuids, $subjects)));
        }
        $this->clear();

        return $revision;
    }

    private function mutate(?Authenticatable $actor, string $ability, int $revision, string $operation, callable $work): array
    {
        $this->requireReady();
        try {
            return $this->store->db()->transaction(function () use ($actor, $ability, $revision, $operation, $work) {
                $this->lockState($revision);
                $this->authorize($actor, $ability);
                $result = $work();
                $this->preserveLast($this->inheritsAdmin());
                if(config('myvue-framework.administration.enabled')) app(\MyVueFramework\Administration\AccountLifecycle::class)->assertAccess();
                elseif(config('myvue-framework.auth.managed.enabled')) app(\MyVueFramework\Auth\Managed\AuthPolicy::class)->assertUsableRoles();
                $new = ($result['changed'] ?? true) ? $this->changed($operation, $actor, $result['uuids'] ?? [], $result['subjects'] ?? []) : $revision;

                return $result + ['revision' => $new];
            }, 1);
        } finally {
            $this->locked = false;
            $this->clear();
        }
    }

    private function group(string $uuid): object
    {
        $q = $this->store->groups()->where('uuid', strtolower($uuid));
        $g = ($this->locked ? $q->lockForUpdate() : $q)->first();
        if (! $g) {
            throw new GroupsException('gruppo-non-trovato', 404);
        }

return $g;
    }

    private function system(object $group): bool
    {
        return (bool) $group->is_system || in_array(strtolower($group->uuid), array_column(SystemGroups::definitions(), 'uuid'), true);
    }

    private function editable(object $group): void
    {
        if ($this->system($group)) {
            throw new GroupsException('gruppo-di-sistema-protetto', 403);
        }
    }

    public function rows(): array
    {
        $this->requireReady();
        if($this->treeMemo!==null)return $this->treeMemo;
        $revision=$this->revision();
        $rows=$this->store->groups()->orderBy('position')->orderBy('id')->get()->map(function($g){
            $row=(array)$g; $row['is_system']=(bool)$row['is_system']; $row['position']=(int)$row['position']; return $row;
        })->all();
        if($this->revision()!==$revision)throw new GroupsException('revisione-modificata-rileggere',409);
        $this->treeRevision=$revision; return $this->treeMemo=$rows;
    }
    public function structureRevision(): int { $this->rows(); return $this->treeRevision; }

    /** Percorsi iterativi: nessun limite artificiale di profondità o ricorsione PHP. */
    public static function paths(array $rows): array
    {
        $by = [];
        foreach ($rows as $g) {
            $by[(string) $g['id']] = $g;
        }
        $paths = [];
        foreach ($rows as $g) {
            $segments = [];
            $seen = [];
            $node = $g;
            while ($node) {
                if (isset($seen[$node['id']])) {
                    throw new GroupsException('gerarchia-circolare', 409);
                }$seen[$node['id']] = true;
                $segments[] = $node['slug'];
                $parent = $node['parent_id'];
                if ($parent !== null && ! isset($by[(string) $parent])) {
                    throw new GroupsException('padre-mancante', 409);
                }$node = $parent === null ? null : $by[(string) $parent];
            }$paths[$g['uuid']] = '/'.implode('/', array_reverse($segments));
        }

return $paths;
    }

    public function path(string $uuid): string
    {
        return ($this->pathMemo ??= self::paths($this->rows()))[$uuid] ?? throw new GroupsException('gruppo-non-trovato', 404);
    }

    public function tree(?Authenticatable $actor): array
    {
        $this->authorize($actor, 'view');
        $rows = $this->rows();
        $paths = self::paths($rows);
        $by = array_column($rows, 'uuid', 'id');

        $capabilities=['structure'=>$this->allows($actor,'groups_structure'),'memberships'=>$this->allows($actor,'memberships'),'systemMemberships'=>$this->isDeveloper($actor)];
        if($this->revision()!==$this->treeRevision)throw new GroupsException('revisione-modificata-rileggere',409);
        return ['revision' => $this->treeRevision, 'groups' => array_map(fn ($g) => array_intersect_key($g, array_flip(['uuid', 'name', 'slug', 'enum_key', 'description', 'position', 'is_system'])) + ['parent_uuid' => $g['parent_id'] === null ? null : $by[$g['parent_id']], 'path' => $paths[$g['uuid']]], $rows), 'capabilities' => $capabilities];
    }

    public static function suggestSlug(string $name): string
    {
        return substr(Str::upper(Str::slug(trim($name),'_')) ?: 'GRUPPO',0,64);
    }

    public static function enumKey(string $path): string
    {
        $key = Str::upper(Str::slug(str_replace('/', '_', trim($path, '/')), '_'));
        $key = preg_match('/^[A-Z]/', $key) ? $key : 'GROUP_'.$key;

        return strlen($key) > 100 ? substr($key, 0, 83).'_'.strtoupper(substr(hash('sha256', $path), 0, 16)) : $key;
    }

    public static function validateKey(string $key): void
    {
        if (! preg_match('/\A[A-Z][A-Z0-9_]{0,99}\z/D', $key) || in_array($key, ['CLASS', 'CASES', 'FROM', 'TRYFROM'], true)) {
            throw new GroupsException('identificativo-simbolico-non-valido');
        }
    }

    private function data(array $data, ?object $old = null, ?string $uuid = null, bool $ack = false): array
    {
        if($old) {
            $data += ['name'=>$old->name, 'parent_uuid'=>$old->parent_id===null?null:$this->store->groups()->where('id',$old->parent_id)->value('uuid'), 'description'=>$old->description];
        }
        if(!array_key_exists('slug',$data)) $data['slug']=$old && $data['name']===$old->name ? $old->slug : self::suggestSlug((string)($data['name']??''));
        $v = Validator::make($data, ['name' => ['required', 'string', 'max:255'], 'slug' => ['required', 'string', 'max:64', 'regex:/\A[A-Z0-9][A-Z0-9_-]*\z/D'], 'description' => ['nullable', 'string', 'max:2000'], 'enum_key' => ['nullable', 'string', 'max:100'], 'position' => ['sometimes', 'integer', 'min:0', 'max:1000000000'], 'parent_uuid' => ['nullable', 'uuid']])->validate();
        $parent = empty($v['parent_uuid']) ? null : $this->group($v['parent_uuid']);
        if ($parent && $this->system($parent)) {
            throw new GroupsException('nessun-sottogruppo-sotto-admin-o-developer');
        }
        if ($old) {
            $walk = $parent;
            $seen = [];
            while ($walk) {
                if ($walk->id === $old->id || isset($seen[$walk->id])) {
                    throw new GroupsException('gerarchia-circolare',422,['group'=>$old->name??$v['name']??'gruppo']);
                }$seen[$walk->id] = true;
                $walk = $walk->parent_id === null ? null : $this->store->groups()->where('id', $walk->parent_id)->first();
            }
        }
        $path = ($parent ? $this->path($parent->uuid) : '').'/'.$v['slug'];
        $key = $v['enum_key'] ?? $old?->enum_key ?? self::enumKey($path);
        self::validateKey($key);
        if (in_array($key, ['ADMIN', 'DEVELOPER'], true)) {
            throw new GroupsException('identificativo-riservato');
        }
        if ($old && $old->enum_key !== $key && ! $ack) {
            throw new GroupsException('confermare-cambio-enum-conseguenze-codice', 409);
        }
        if(!$old && empty($v['enum_key'])) {
            $base=$key;$suffix=1;while($this->store->groups()->where('enum_key',$key)->exists())$key=substr($base,0,90).'_'.(++$suffix);
        }
        $query = $this->store->groups()->where('enum_key', $key);
        if ($old) {
            $query->where('id', '!=', $old->id);
        }if ($query->exists()) {
            throw new GroupsException('identificativo-simbolico-duplicato', 409);
        }
        $query = $this->store->groups()->where('slug', $v['slug'])->where('parent_id', $parent?->id);
        if ($old) {
            $query->where('id', '!=', $old->id);
        }if ($duplicate=$query->first(['name'])) {
            throw new GroupsException('slug-duplicato-nello-stesso-padre', 409,['group'=>$duplicate->name]);
        }

        return ['name' => $v['name'], 'slug' => $v['slug'], 'parent_id' => $parent?->id, 'enum_key' => $key, 'description' => $v['description'] ?? null, 'position' => $v['position'] ?? $old?->position ?? ((int) $this->store->groups()->where('parent_id', $parent?->id)->max('position') + 1), 'updated_at' => now()];
    }

    public function create(?Authenticatable $actor, array $data, int $revision): array
    {
        if (isset($data['uuid']) || isset($data['is_system'])) {
            throw new GroupsException('identita-riservata-al-backend');
        }

        return $this->mutate($actor, 'groups_structure', $revision, 'create', function () use ($actor, $data) {
            $uuid = (string) Str::uuid();
            $values = $this->data($data) + ['uuid' => $uuid, 'is_system' => false, 'created_at' => now(), 'created_by' => $actor?->getAuthIdentifier(), 'updated_by' => $actor?->getAuthIdentifier()];
            $this->store->groups()->insert($values);

            return ['uuids' => [$uuid]];
        });
    }

    public function update(?Authenticatable $actor, string $uuid, array $data, int $revision, bool $ack = false): array
    {
        if (isset($data['uuid']) || isset($data['is_system'])) {
            throw new GroupsException('identita-immutabile');
        }

        return $this->mutate($actor, 'groups_structure', $revision, 'update', function () use ($actor, $uuid, $data, $ack) {
            $g = $this->group($uuid);
            $this->editable($g);
            $values = $this->data($data, $g, null, $ack) + ['updated_by' => $actor?->getAuthIdentifier()];
            $this->store->groups()->where('id', $g->id)->update($values);

            return ['uuids' => [$uuid]];
        });
    }

    public function move(?Authenticatable $actor, string $uuid, ?string $parentUuid, ?string $beforeUuid, int $revision): array
    {
        return $this->mutate($actor, 'groups_structure', $revision, 'move', function () use ($actor, $uuid, $parentUuid, $beforeUuid) {
            $g = $this->group($uuid);
            $this->editable($g);
            $values = $this->data(array_merge((array) $g, ['parent_uuid' => $parentUuid]), $g);
            $siblings = $this->store->groups()->where('parent_id', $values['parent_id'])->where('id', '!=', $g->id)->orderBy('position')->orderBy('id')->get()->all();
            $index = count($siblings);
            if ($beforeUuid) {
                $index = null;
                foreach ($siblings as $i => $s) {
                    if ($s->uuid === $beforeUuid) {
                        if ($s->is_system) {
                            throw new GroupsException('ordine-gruppi-di-sistema-protetto');
                        }$index = $i;
                    }
                }if ($index === null) {
                    throw new GroupsException('destinazione-ordinamento-non-valida');
                }
            }
            $this->store->groups()->where('id', $g->id)->update($values + ['updated_by' => $actor?->getAuthIdentifier()]);
            array_splice($siblings, $index, 0, [$g]);
            foreach ($siblings as $i => $s) {
                $this->store->groups()->where('id', $s->id)->update(['position' => $i]);
            }

return ['uuids' => [$uuid]];
        });
    }

    public function delete(?Authenticatable $actor, string $uuid, int $revision, string $confirmation): array
    {
        return $this->mutate($actor, 'groups_structure', $revision, 'delete', function () use ($uuid, $confirmation) {
            $g = $this->group($uuid);
            $this->editable($g);
            if ($confirmation !== $g->enum_key) {
                throw new GroupsException('conferma-eliminazione-non-valida');
            }if ($this->store->groups()->where('parent_id', $g->id)->exists() || $this->store->memberships()->where('group_id', $g->id)->exists()) {
                throw new GroupsException('rimuovere-prima-sottogruppi-e-appartenenze', 409);
            }$resolver = config('myvue-framework.groups.references');
            if (! $resolver) {
                throw new GroupsException('revisione-riferimenti-host-necessaria', 409);
            }if (app()->call($resolver, ['uuid' => $uuid]) !== []) {
                throw new GroupsException('riferimenti-applicativi-presenti', 409);
            }$this->store->groups()->where('id', $g->id)->delete();

            return ['uuids' => [$uuid]];
        });
    }

    public function membership(?Authenticatable $actor, string $uuid, string $userId, bool $grant, int $revision): array
    {
        return $this->mutate($actor, 'view', $revision, $grant ? 'grant' : 'revoke', function () use ($actor, $uuid, $userId, $grant) {
            $g = $this->group($uuid);
            $changed=$this->assignMembership($actor,$g,$userId,$grant);
            return ['uuids'=>[$uuid], 'changed'=>$changed, 'subjects'=>[$userId]];
        });
    }

    /** Solo dentro il lock del motore; condiviso da associazione, trasferimento e creazione utente. */
    private function assignMembership(?Authenticatable $actor, object $group, string $userId, bool $grant): bool
    {
        $this->authorize($actor,$this->system($group)?'developer':'memberships');
        $user=$this->users->find($userId,true) ?? throw new GroupsException('utente-host-non-trovato',404);
        if($this->protectedAccount($user))$this->authorize($actor,'developer');
        if($grant&&!$this->users->enabled($user))throw new GroupsException('utente-non-abilitato');
        $q=$this->store->memberships()->where('group_id',$group->id)->where('user_id',$user->getAuthIdentifier());$exists=$q->exists();
        if($grant&&!$exists)$this->store->memberships()->insert(['group_id'=>$group->id,'user_id'=>(string)$user->getAuthIdentifier(),'created_at'=>now(),'created_by'=>$actor?->getAuthIdentifier()]);
        elseif(!$grant&&$exists)$q->delete();
        $this->clear();return $grant!==$exists;
    }

    public function transferMembership(?Authenticatable $actor,string $userId,?string $from,?string $to,bool $copy,int $revision): array
    {
        return $this->mutate($actor,'admin',$revision,'membership-transfer',function()use($actor,$userId,$from,$to,$copy){
            if(!$to&&(!$from||$copy))throw new GroupsException('destinazione-non-valida');
            $source=$from?$this->group($from):null;$target=$to?$this->group($to):null;
            if($source&&!$this->store->memberships()->where('group_id',$source->id)->where('user_id',$userId)->exists())throw new GroupsException('appartenenza-cambiata-rileggere',409);
            if(!$source&&!$copy&&$this->store->memberships()->where('user_id',$userId)->exists())throw new GroupsException('appartenenza-cambiata-rileggere',409);
            if($from===$to)return ['changed'=>false,'uuids'=>[],'subjects'=>[$userId]];
            $changed=false;if($target)$changed=$this->assignMembership($actor,$target,$userId,true)||$changed;
            if($source&&!$copy)$changed=$this->assignMembership($actor,$source,$userId,false)||$changed;
            return ['changed'=>$changed,'uuids'=>array_values(array_filter([$from,$to])),'subjects'=>[$userId]];
        });
    }

    public function associateUsers(?Authenticatable $actor,array $ids,string $uuid,int $revision): array
    {
        return $this->mutate($actor,'admin',$revision,'associate-users',function()use($actor,$ids,$uuid){
            $group=$this->group($uuid);$changed=false;foreach(array_unique($ids) as $id)$changed=$this->assignMembership($actor,$group,(string)$id,true)||$changed;
            return ['changed'=>$changed,'uuids'=>[$uuid],'subjects'=>$ids];
        });
    }

    public function assignCreatedUser(?Authenticatable $actor,string $uuid,string $userId): void
    {
        if(!$this->locked||!$this->store->db()->transactionLevel())throw new GroupsException('operazione-transazionale-richiesta',403);
        $this->assignMembership($actor,$this->group($uuid),$userId,true);
    }

    public function duplicateStructure(?Authenticatable $actor,string $uuid,?string $parent,int $revision): array
    {
        return $this->mutate($actor,'groups_structure',$revision,'duplicate',function()use($actor,$uuid,$parent){
            $source=$this->group($uuid);$this->editable($source);$rows=$this->store->groups()->orderBy('position')->get()->all();
            $children=[];foreach($rows as $row)$children[$row->parent_id??0][]=$row;
            $work=[[$source,$parent,true]];$created=[];
            while($work){[$row,$destination,$root]=array_shift($work);$new=(string)Str::uuid();$name=$row->name.($root?' (copia)':'');$slug=self::suggestSlug($name);$base=$slug;$suffix=1;
                $parentId=$destination?$this->group($destination)->id:null;
                while($this->store->groups()->where('parent_id',$parentId)->where('slug',$slug)->exists())$slug=substr($base,0,55).'_'.(++$suffix);
                $values=$this->data(['name'=>$name,'slug'=>$slug,'description'=>$row->description,'parent_uuid'=>$destination]);
                $this->store->groups()->insert($values+['uuid'=>$new,'is_system'=>false,'created_at'=>now(),'created_by'=>$actor?->getAuthIdentifier(),'updated_by'=>$actor?->getAuthIdentifier()]);$created[]=$new;
                foreach($children[$row->id]??[] as $child)$work[]=[$child,$new,false];
                $this->clear();
            }
            return ['uuids'=>$created,'created_uuid'=>$created[0]];
        });
    }

    public function usersFor(?Authenticatable $actor, string $uuid, string $search, int $page, bool $associated): array
    {
        $this->authorize($actor, 'view');
        $g = $this->group($uuid);
        $members = $this->store->memberships()->where('group_id', $g->id)->select('user_id');

        return $this->users->search($search, $page, $members, $associated);
    }

    public function bootstrap(string $developerId, string $adminId, int $revision): array
    {
        $this->requireReady();
        if (! app()->runningInConsole() || ! config('myvue-framework.groups.console_writes') || ! config('myvue-framework.groups.bootstrap_allowed')) {
            throw new GroupsException('prima-assegnazione-console-non-autorizzata', 403);
        }
        try {
            return $this->store->db()->transaction(function () use ($developerId, $adminId, $revision) {
                $state = $this->lockState($revision);
                if ($state->bootstrapped) {
                    throw new GroupsException('prima-assegnazione-gia-eseguita', 409);
                }$reserved = $this->store->groups()->where('is_system', true)->pluck('id')->all();
                if ($this->store->memberships()->whereIn('group_id', $reserved)->exists()) {
                    throw new GroupsException('appartenenze-privilegiate-preesistenti', 409);
                }foreach ([[SystemGroups::DEVELOPER, $developerId], [SystemGroups::ADMIN, $adminId]] as [$group,$id]) {
                    $u = $this->users->find($id, true);
                    if (! $u || ! $this->users->enabled($u)) {
                        throw new GroupsException('utente-bootstrap-non-abilitato');
                    }$id = (string) $u->getAuthIdentifier();
                    $g = $this->group($group->value);
                    $this->store->memberships()->insert(['group_id' => $g->id, 'user_id' => $id, 'created_at' => now(), 'created_by' => 'console:bootstrap']);
                }$this->store->state()->where('id', 1)->update(['bootstrapped' => true]);
                $this->preserveLast($this->inheritsAdmin());
                if(config('myvue-framework.administration.enabled'))app(\MyVueFramework\Administration\AccountLifecycle::class)->assertAccess();
                elseif(config('myvue-framework.auth.managed.enabled'))app(\MyVueFramework\Auth\Managed\AuthPolicy::class)->assertUsableRoles();

                return ['revision' => $this->changed('bootstrap', null, [SystemGroups::ADMIN->value, SystemGroups::DEVELOPER->value],[$developerId,$adminId])];
            }, 1);
        } finally {
            $this->locked = false;
            $this->clear();
        }
    }

    public function recover(string $developerId,string $adminId,int $revision): array
    {
        $this->requireReady();
        if(!app()->runningInConsole()||!config('myvue-framework.administration.console_writes')||!config('myvue-framework.administration.recovery_allowed'))throw new GroupsException('recupero-console-non-autorizzato',403);
        try{return $this->store->db()->transaction(function()use($developerId,$adminId,$revision){
            $this->lockState($revision);
            foreach([[SystemGroups::DEVELOPER,$developerId],[SystemGroups::ADMIN,$adminId]] as [$kind,$id]){
                $user=$this->users->find($id,true);if(!$user||!$this->users->enabled($user))throw new GroupsException('utente-recupero-non-abilitato');
                $group=$this->group($kind->value);
                $this->store->memberships()->insertOrIgnore(['group_id'=>$group->id,'user_id'=>(string)$user->getAuthIdentifier(),'created_at'=>now(),'created_by'=>'console:recovery']);
            }
            $this->store->state()->where('id',1)->update(['bootstrapped'=>true]);$this->clear();$this->preserveLast($this->inheritsAdmin());
            if(config('myvue-framework.administration.enabled'))app(\MyVueFramework\Administration\AccountLifecycle::class)->assertAccess();
                elseif(config('myvue-framework.auth.managed.enabled'))app(\MyVueFramework\Auth\Managed\AuthPolicy::class)->assertUsableRoles();
            return ['revision'=>$this->changed('recovery',null,[SystemGroups::ADMIN->value,SystemGroups::DEVELOPER->value],[$developerId,$adminId])];
        });}finally{$this->locked=false;$this->clear();}
    }

    /** Chiamata dal motore MyConfig anche dentro il CAS: nessun secondo storage policy. */
    public function guardPolicy(array $changes, ConfigContext $context, callable $prepare, bool $writing): array
    {
        $structural = (bool) array_filter($changes, fn ($c) => in_array($c['key'] ?? null, self::developerKeys(), true));
        if (!$structural && !($context->channel === 'http' && config('myvue-framework.administration.enabled'))) return $prepare();
        $this->requireReady();
        $actor = $context->principal();
        if (! $actor && $context->channel !== 'http') {
            $id = config('myvue-framework.groups.console_actor');
            $actor = $id ? $this->users->find((string) $id) : null;
        }
        try {
            if ($writing) {
                $this->lockState(null);
            }
            if ($structural) $this->authorize($actor, 'developer');
            else $context->authorizeChanges($changes);
            $plan = $prepare();
            if(config('myvue-framework.administration.enabled')) app(\MyVueFramework\Administration\AccountLifecycle::class)->transition($changes,$plan['values']);
            elseif(config('myvue-framework.auth.managed.enabled')) app(\MyVueFramework\Auth\Managed\AuthPolicy::class)->assertUsableRoles($plan['values']);
            $this->preserveLast(true);
            if ($writing && array_filter($plan['changes'], fn ($c) => str_starts_with($c['key'], 'administration.admin.'))) {
                $this->changed('policy', $actor, []);
            }

return $plan;
        } finally {
            if ($writing) {
                $this->locked = false;
                $this->clear();
            }
        }
    }

    public function protectedAccount(Authenticatable $user): bool
    {
        $resolver = config('myvue-framework.groups.users.protected_resolver');

        return (bool) array_intersect($this->explicit($user), [SystemGroups::ADMIN->value, SystemGroups::DEVELOPER->value]) || ($resolver && app()->call($resolver, ['user' => $user]) === true);
    }

    public function accountWriteAllowed(object $user, array $dirty, bool $deleting): bool
    {
        foreach (array_reverse($this->accountWrites) as $allow) {
            if ($allow['id'] === (string) $user->getAuthIdentifier()) {
                return $allow['fields'] === null || (! $deleting && ! array_diff($dirty, $allow['fields']));
            }
        }

return false;
    }

    public function accountMutation(?Authenticatable $actor, Authenticatable $target, callable $work, int $revision): mixed
    {
        $result = $this->mutate($actor, 'view', $revision, 'account', function () use ($actor, $target, $work) {
            $this->authorize($actor, $this->protectedAccount($target) ? 'developer' : 'users_manage');
            $this->accountWrites[] = ['id' => (string) $target->getAuthIdentifier(), 'fields' => null];
            try {
                $value = $work();
            } finally {
                array_pop($this->accountWrites);
            }$this->clear();

            return ['value' => $value, 'uuids' => [], 'subjects' => [(string) $target->getAuthIdentifier()]];
        });

        return $result['value'];
    }

    /** Solo integrazioni PHP fidate dopo verifica password/broker nativo, non endpoint amministrativo. */
    public function credentialMutation(Authenticatable $target, callable $work): mixed
    {
        if (! $this->protectedAccount($target)) {
            return $work();
        }
        try {
            return $this->store->db()->transaction(function () use ($target, $work) {
                $state = $this->lockState(null);
                $this->accountWrites[] = ['id' => (string) $target->getAuthIdentifier(), 'fields' => ['password', 'remember_token']];
                try {
                    $value = $work();
                } finally {
                    array_pop($this->accountWrites);
                }if ($state->bootstrapped) {
                    $this->preserveLast($this->inheritsAdmin());
                    if(config('myvue-framework.administration.enabled')) app(\MyVueFramework\Administration\AccountLifecycle::class)->assertAccess();
                    elseif(config('myvue-framework.auth.managed.enabled')) app(\MyVueFramework\Auth\Managed\AuthPolicy::class)->assertUsableRoles();
                }

return $value;
            }, 1);
        } finally {
            $this->locked = false;
            $this->clear();
        }
    }

    /** Flusso nativo 2FA dopo autenticazione e conferma password Fortify, solo sé stesso. */
    public function factorMutation(Authenticatable $target,callable $work): mixed
    {
        if(!$this->protectedAccount($target))return $work();
        try{return $this->store->db()->transaction(function()use($target,$work){
            $this->lockState(null);$this->accountWrites[]=['id'=>(string)$target->getAuthIdentifier(),'fields'=>['two_factor_secret','two_factor_recovery_codes','two_factor_confirmed_at']];
            try{$result=$work();}finally{array_pop($this->accountWrites);}
            $this->preserveLast($this->inheritsAdmin());
            if(config('myvue-framework.administration.enabled')) app(\MyVueFramework\Administration\AccountLifecycle::class)->assertAccess();
            return $result;
        });}finally{$this->locked=false;$this->clear();}
    }

    public function exportStructure(?Authenticatable $actor): array
    {
        $this->authorize($actor, 'developer');
        $tree = $this->tree($actor);

        return ['schema' => 1, 'groups' => array_map(fn ($g) => array_diff_key($g, array_flip(['path'])), $tree['groups'])];
    }

    public function withStructureLock(?Authenticatable $actor, int $revision, callable $work): mixed
    {
        $result = $this->mutate($actor, 'developer', $revision, 'source', fn () => ['changed' => false, 'value' => $work()]);

        return $result['value'];
    }

    /** Criazione utenti e recupero console condividono il lock/revisione dei gruppi. */
    public function administrationMutation(?Authenticatable $actor,int $revision,callable $work): mixed
    {
        return $this->mutate($actor,'users_manage',$revision,'users',function()use($work){$value=$work();return ['value'=>$value,'uuids'=>is_array($value)?($value['groups']??[]):[],'subjects'=>is_array($value)&&isset($value['id'])?[(string)$value['id']]:[]];})['value'];
    }

    private function importPlan(array $document, bool $ack): array
    {
        if (($document['schema'] ?? null) !== 1 || ! is_array($document['groups'] ?? null) || ! array_is_list($document['groups']) || count($document['groups']) > 10000) {
            throw new GroupsException('documento-gruppi-non-valido');
        }
        $current = $this->rows();
        $byId = array_column($current, 'uuid', 'id');
        $before = [];
        foreach ($current as $g) {
            $g['parent_uuid'] = $g['parent_id'] === null ? null : $byId[$g['parent_id']];
            $before[$g['uuid']] = array_intersect_key($g, array_flip(['uuid', 'parent_uuid', 'name', 'slug', 'enum_key', 'description', 'position', 'is_system']));
        }
        $target = $before;
        $seen = [];
        foreach ($document['groups'] as $input) {
            if (! is_array($input) || ! Str::isUuid($input['uuid'] ?? '') || isset($seen[strtolower($input['uuid'])])) {
                throw new GroupsException('uuid-import-non-valido-o-duplicato');
            }
            $uuid = strtolower($input['uuid']);
            $seen[$uuid] = true;
            $old = $before[$uuid] ?? null;
            $g = Validator::make($input, ['name' => ['required', 'string', 'max:255'], 'slug' => ['required', 'string', 'max:64', 'regex:/\A[A-Z0-9][A-Z0-9_-]*\z/D'], 'parent_uuid' => ['nullable', 'uuid'], 'description' => ['nullable', 'string', 'max:2000'], 'enum_key' => ['nullable', 'string', 'max:100'], 'position' => ['required', 'integer', 'min:0', 'max:1000000000'], 'is_system' => ['sometimes', 'boolean']])->validate();
            $g += ['parent_uuid' => null, 'description' => null, 'enum_key' => $old['enum_key'] ?? null, 'is_system' => false];
            $g['uuid'] = $uuid;
            $g['parent_uuid'] = $g['parent_uuid'] === null ? null : strtolower($g['parent_uuid']);
            $g['is_system'] = (bool) $g['is_system'];
            if ($old && $old['is_system']) {
                foreach ($old as $key => $value) {
                    if (($g[$key] ?? null) !== $value) {
                        throw new GroupsException('gruppi-di-sistema-import-protetti');
                    }
                }
            } elseif ($g['is_system'] || in_array($uuid, array_column(SystemGroups::definitions(), 'uuid'), true)) {
                throw new GroupsException('identita-di-sistema-riservata');
            }
            $target[$uuid] = $g;
        }
        $paths = [];
        foreach ($target as $uuid => $g) {
            $node = $g;
            $segments = [];
            $walk = [];
            while ($node) {
                if (isset($walk[$node['uuid']])) {
                    throw new GroupsException('gerarchia-circolare');
                }$walk[$node['uuid']] = true;
                $segments[] = $node['slug'];
                $parent = $node['parent_uuid'];
                if ($parent !== null && ! isset($target[$parent])) {
                    throw new GroupsException('padre-import-mancante');
                }if ($parent !== null && $target[$parent]['is_system']) {
                    throw new GroupsException('nessun-sottogruppo-sotto-admin-o-developer');
                }$node = $parent === null ? null : $target[$parent];
            }$paths[$uuid] = '/'.implode('/', array_reverse($segments));
        }
        $keys = [];
        $slugs = [];
        $diff = [];
        foreach ($target as $uuid => &$g) {
            $g['enum_key'] ??= self::enumKey($paths[$uuid]);
            self::validateKey($g['enum_key']);
            if (! $g['is_system'] && in_array($g['enum_key'], ['ADMIN', 'DEVELOPER'], true)) {
                throw new GroupsException('identificativo-riservato');
            }
            $scope = ($g['parent_uuid'] ?? 'ROOT').'/'.$g['slug'];
            if (isset($keys[$g['enum_key']]) || isset($slugs[$scope])) {
                throw new GroupsException('enum-o-slug-import-duplicato', 409);
            }
            $keys[$g['enum_key']] = true;
            $slugs[$scope] = true;
            $old = $before[$uuid] ?? null;
            if ($old && $old['enum_key'] !== $g['enum_key'] && ! $ack) {
                throw new GroupsException('confermare-cambio-enum-conseguenze-codice', 409);
            }
            if ($old === null || array_diff_assoc($g, $old) || array_diff_assoc($old, $g)) {
                $diff[] = ['uuid' => $uuid, 'before' => $old, 'after' => $g];
            }
        }unset($g);
        usort($diff, fn ($a, $b) => strcmp($a['uuid'], $b['uuid']));

        return ['diff' => $diff, 'uuids' => array_column($diff, 'uuid'), 'changed' => (bool) $diff];
    }

    public function importStructure(?Authenticatable $actor, array $document, int $revision, bool $dryRun = true, bool $ack = false): array
    {
        $this->authorize($actor, 'developer');
        if ($dryRun) {
            if ($this->revision() !== $revision) {
                throw new GroupsException('revisione-modificata-rileggere', 409);
            }

$plan=$this->importPlan($document,$ack);
            if($this->treeRevision!==$revision || $this->revision()!==$revision)throw new GroupsException('revisione-modificata-rileggere',409);
            return $plan + ['revision' => $revision, 'dryRun' => true];
        }

        return $this->mutate($actor, 'developer', $revision, 'import', function () use ($actor, $document, $ack) {
            $plan = $this->importPlan($document, $ack);
            $pending = $plan['diff'];
            $ids = $this->store->groups()->pluck('id','uuid')->all();
            while ($pending) {
                $progress = false;
                foreach ($pending as $i => $change) {
                    $g = $change['after'];
                    $parent = $g['parent_uuid'];
                    if ($parent !== null && ! isset($ids[$parent])) {
                        continue;
                    }
                    $values = array_diff_key($g,array_flip(['uuid', 'parent_uuid']));
                    $values['parent_id'] = $parent === null ? null : $ids[$parent];
                    $values['updated_at'] = now();
                    $values['updated_by'] = $actor?->getAuthIdentifier();
                    if (isset($ids[$g['uuid']])) {
                        $this->store->groups()->where('id',$ids[$g['uuid']])->update($values);
                    } else {
                        $ids[$g['uuid']] = $this->store->groups()->insertGetId($values + ['uuid' => $g['uuid'], 'created_at' => now(), 'created_by' => $actor?->getAuthIdentifier()]);
                    }
                    unset($pending[$i]);
                    $progress = true;
                }if (! $progress) {
                    throw new GroupsException('padre-import-mancante');
                }
            }

return $plan;
        });
    }
}
