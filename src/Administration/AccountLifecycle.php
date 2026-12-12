<?php

/** File: src/Administration/AccountLifecycle.php — Versione componente: 0.4.1 — 2026-12-11.
 * Infrastruttura amministrativa opt-in; contratti, sicurezza e limiti in ADMINISTRATION_API.md.
 */

namespace MyVueFramework\Administration;

use Illuminate\Contracts\Auth\Authenticatable;
use MyVueFramework\Auth\Managed\AuthPolicy;
use MyVueFramework\Auth\Managed\LdapCredentialVerifier;
use MyVueFramework\Groups\GroupsException;
use MyVueFramework\Groups\GroupsService;
use MyVueFramework\Groups\SystemGroups;
use MyVueFramework\Users\Contracts\UserAdministration;

/** Nessun bypass HTTP. Prove di accesso legate a identità, login e visite recenti reali. */
final class AccountLifecycle
{
    public function __construct(private GroupsService $groups, private UserAdministration $users) {}

    private array $metadataCache = [];

    private ?bool $readyCache = null;

    public function primeMetadata(array $ids): void
    {
        foreach ($ids as $id) {
            $this->metadataCache[(string) $id] = null;
        }foreach ($this->table()->whereIn('user_id', $ids)->get() as $row) {
            $this->metadataCache[(string) $row->user_id] = $row;
        }
    }

    public function applicationEnabled(string $id): bool
    {
        return ! ($this->metadata($id)->disabled_at ?? null);
    }

    public function setApplicationEnabled(string $id, bool $enabled): void
    {
        $this->ensure($id);
        $this->table()->where('user_id', $id)->update(['disabled_at' => $enabled ? null : now()]);
        unset($this->metadataCache[$id]);
    }

    public function table()
    {
        return $this->groups->store->db()->table(config('myvue-framework.administration.accounts_table', 'myvue_account_lifecycle'));
    }

    public function ready(): bool
    {
        try {
            return $this->readyCache ??= ($this->groups->ready() && $this->groups->store->db()->getSchemaBuilder()->hasTable(config('myvue-framework.administration.accounts_table', 'myvue_account_lifecycle')) && $this->groups->store->db()->getSchemaBuilder()->hasColumn(config('myvue-framework.administration.accounts_table','myvue_account_lifecycle'),'auth_origin'));
        } catch (\Throwable) {
            return false;
        }
    }

    public function metadata(string $id): ?object
    {
        if (! array_key_exists($id, $this->metadataCache)) {
            $this->metadataCache[$id] = $this->table()->where('user_id', $id)->first();
        }

return $this->metadataCache[$id];
    }

    private function ensure(string $id): void
    {
        $this->table()->insertOrIgnore(['user_id' => $id, 'is_bootstrap' => false, 'created_at' => now()]);
    }

    public function invalidateProof(string $id): void
    {
        unset($this->metadataCache[$id]);
        $this->table()->where('user_id', $id)->update(['login_at' => null, 'admin_seen_at' => null, 'developer_seen_at' => null, 'ldap_verified_at' => null, 'ldap_mapping_hash' => null]);
    }

    public function login(Authenticatable $user): void
    {
        if (! $this->ready()) {
            return;
        }$id = (string) $user->getAuthIdentifier();
        $this->ensure($id);
        unset($this->metadataCache[$id]);
        $this->table()->where('user_id', $id)->update(['login_at' => now(), 'login_mode' => $this->users->mode($user), 'admin_seen_at' => null, 'developer_seen_at' => null]);
        unset($this->metadataCache[$id]);
    }

    public function visited(Authenticatable $user, string $dashboard): void
    {
        $this->groups->authorize($user, $dashboard === 'developer' ? 'developer' : 'admin');
        $id = (string) $user->getAuthIdentifier();
        $meta = $this->metadata($id);
        if ($meta?->login_at && $meta->login_mode === $this->users->mode($user)) {
            $this->table()->where('user_id', $id)->update([$dashboard.'_seen_at' => now()]);
        }unset($this->metadataCache[$id]);
    }

    public function mode(): string
    {
        return config('myvue-framework.auth.enabled') ? app(AuthPolicy::class)->mode() : config('myvue-framework.administration.host_auth_mode', 'UNKNOWN');
    }

    private function fresh(?string $date): bool
    {
        return $date !== null && strtotime($date) >= time() - min(120,max(1,(int) config('myvue-framework.administration.proof_minutes', 30))) * 60;
    }

    private function fingerprint(Authenticatable $user): string
    {
        $resolver = config('myvue-framework.administration.identity_fingerprint');
        abort_unless(is_callable($resolver) || is_array($resolver), 503, 'Per la transizione LDAP configurare un fingerprint del mapping HOST stabile.');

        return hash('sha256', (string) app()->call($resolver, ['user' => $user]));
    }

    /** Verifica esplicita, senza provisioning, sessioni o memorizzazione password. */
    public function verifyLdap(string $id, string $login, #[\SensitiveParameter] string $password): void
    {
        abort_unless(app()->runningInConsole() && config('myvue-framework.administration.console_writes'), 403);
        $user = $this->groups->users->find($id) ?? abort(404);
        $identity = app(LdapCredentialVerifier::class)->verify($login, $password);
        abort_unless($identity,422,'Credenziali LDAP non confermate.');
        $this->groups->store->db()->transaction(function()use($id,$identity){
            $this->groups->store->state()->where('id',1)->update(['revision'=>$this->groups->store->db()->raw('revision')]);
            $this->groups->store->state()->where('id',1)->lockForUpdate()->first();
            $user=$this->groups->users->find($id,true)??abort(404);
            $resolved=app(AuthPolicy::class)->resolver()?->resolve($identity);
            abort_unless($resolved&&(string)$resolved->getAuthIdentifier()===$id&&$this->users->authenticatable($user,'LDAP'),422,'Mapping o abilitazione LDAP non confermati.');
            $this->ensure($id);$this->table()->where('user_id',$id)->update(['ldap_verified_at'=>now(),'ldap_mapping_hash'=>$this->fingerprint($user)]);unset($this->metadataCache[$id]);
        });
    }

    public function assertAccess(?string $mode = null, bool $proof = false, ?string $exclude = null, ?bool $inherit = null, bool $staged = false, ?bool $localAdmins = null, ?string $identifierMode = null, bool $lockUsers = true): void
    {
        if (! $this->ready()) {
            throw new GroupsException('storage-account-non-disponibile', 503);
        }
        // Una prelettura della UI non deve congelare osservazioni usate dalla scrittura.
        if($lockUsers)$this->metadataCache=[];
        $state = $this->groups->store->state()->where('id', 1)->first();
        if (! $state->bootstrapped) {
            return;
        }
        $mode ??= $this->mode();
        if (in_array($mode, ['LDAP', 'hybrid'], true) && config('myvue-framework.auth.enabled')) {
            abort_unless(config('myvue-framework.auth.managed.enabled'), 422, 'La modalità '.$mode.' richiede MyAuth gestito opt-in e il resolver HOST.');
        }$inherit = true;
        abort_unless(in_array($mode, ['LOCAL', 'LDAP', 'hybrid'], true), 503, 'Dichiarare la modalità di autenticazione HOST e il relativo adapter.');
        $localAdmins??=config('myvue-framework.auth.enabled')?app(AuthPolicy::class)->localAdministratorsEnabled():true;
        $counts = ['admin' => 0, 'developer' => 0];
        $links = $this->groups->store->memberships()->join(config('myvue-framework.groups.tables.groups', 'myvue_groups').' as g', 'g.id', '=', 'group_id')->whereIn('g.uuid', [SystemGroups::ADMIN->value, SystemGroups::DEVELOPER->value])->get(['user_id', 'g.uuid']);
        foreach ($links->groupBy('user_id') as $id => $members) {
            $id = (string) $id;
            if ($id === $exclude) {
                continue;
            }$user = $this->groups->users->find($id, $lockUsers);
            if(!$user)continue;
            $origin=config('myvue-framework.auth.enabled')?app(\MyVueFramework\Auth\Managed\IdentityOrigins::class)->origin($user,$mode==='LOCAL'):$this->users->mode($user);
            $allowed=$mode==='hybrid' ? in_array($origin,['LOCAL','LDAP'],true) : ($origin===$mode||($mode==='LDAP'&&$origin==='LOCAL'&&$localAdmins));
            // Questa lista contiene solo appartenenze ADMIN/DEVELOPER: nessun ordinario LOCAL è ammesso.
            if(!$allowed||!$this->users->authenticatable($user,$origin)||!app(\MyVueFramework\Auth\LoginIdentifiers::class)->usable($user,$identifierMode))continue;
            $meta = $this->metadata($id);
            $uuids = $members->pluck('uuid')->all();
            foreach (['developer', 'admin'] as $ability) {
                $eligible = $ability === 'developer' ? in_array(SystemGroups::DEVELOPER->value, $uuids, true) : in_array(SystemGroups::ADMIN->value, $uuids, true) || ($inherit && in_array(SystemGroups::DEVELOPER->value, $uuids, true));
                if (! $eligible) {
                    continue;
                }
                if($staged&&$origin==='LDAP'&&(!$this->fresh($meta?->ldap_verified_at)||!hash_equals($meta->ldap_mapping_hash??'',$this->fingerprint($user))))continue;
                if ($proof) {
                    if ($meta?->is_bootstrap) {
                        continue;
                    }
                    if ($origin === 'LDAP') {
                        if (! $this->fresh($meta?->ldap_verified_at) || ! hash_equals($meta->ldap_mapping_hash ?? '', $this->fingerprint($user))) {
                            continue;
                        }
                        if (! $staged && (! $this->fresh($meta?->login_at) || $meta->login_mode !== 'LDAP' || ! $this->fresh($meta->{$ability.'_seen_at'} ?? null))) {
                            continue;
                        }
                    } elseif (! $this->fresh($meta?->login_at) || $meta->login_mode !== 'LOCAL' || ! $this->fresh($meta->{$ability.'_seen_at'} ?? null)) {
                        continue;
                    }
                }
                $counts[$ability]++;
            }
        }
        if (! $counts['developer']) {
            throw new GroupsException($proof ? 'verificare-accesso-del-developer-sostituto' : 'ultimo-account-autenticabile-protetto', 422);
        }
    }

    public function assertReplacement(string $id): void
    {
        $this->assertAccess(exclude:$id);
    }

    public function transition(array $changes, array $values): void
    {
        $staged=(bool)array_filter($changes,fn($c)=>in_array($c['key']??null,['auth.mode','auth.local_admin_enabled'],true));
        $this->assertAccess($values['auth.mode']??null,false,null,true,$staged,$values['auth.local_admin_enabled']??null,$values['auth.login_identifier']??null);
    }

    public function overview(): array
    {
        $active = [];
        foreach ($this->table()->where('is_bootstrap', true)->get(['user_id', 'bootstrap_kind']) as $row) {
            $u = $this->groups->users->find($row->user_id);
            if ($u && $this->groups->users->enabled($u)) {
                $active[] = ['id' => $row->user_id, 'kind' => $row->bootstrap_kind];
            }
        }

        return ['activeBootstrap' => $active, 'mode' => $this->mode(), 'message' => $active ? 'Account iniziali attivi: sostituzione fortemente consigliata dopo la verifica dei sostituti LOCAL o LDAP. Il passaggio a LDAP non richiede la loro disattivazione.' : null];
    }

    public function replacementStatus(?Authenticatable $actor = null): array
    {
        $rows = [];
        $ids = $this->groups->store->memberships()->whereIn('group_id', $this->groups->store->groups()->whereIn('uuid', [SystemGroups::ADMIN->value, SystemGroups::DEVELOPER->value])->select('id'))->distinct()->pluck('user_id');
        foreach ($ids as $id) {
            $user = $this->groups->users->find((string) $id);
            if (! $user) {
                continue;
            }$meta = $this->metadata((string) $id);
            $rows[] = $this->groups->users->describe($user) + ['bootstrap' => (bool) ($meta->is_bootstrap ?? false),
                'admin' => $this->groups->isAdmin($user), 'developer' => $this->groups->isDeveloper($user),
                'mode' => $this->users->mode($user), 'recentLogin' => $this->fresh($meta?->login_at) && $meta?->login_mode === $this->users->mode($user),
                'adminVisited' => $this->fresh($meta?->admin_seen_at), 'developerVisited' => $this->fresh($meta?->developer_seen_at),
                'ldapVerified' => $this->fresh($meta?->ldap_verified_at),
                'retirement'=>$actor ? app(\MyVueFramework\Users\UsersService::class)->operationAvailability($actor,$user)['status'] : ['allowed'=>false]];
        }
        $verifiedReplacement = true;
        try {
            $this->assertAccess(null, true);
        } catch (\Throwable) {
            $verifiedReplacement = false;
        }

        // Compatibilità del riepilogo: almeno un account iniziale disattivabile, non un consenso globale.
        $canRetire=(bool)array_filter($rows,fn($row)=>$row['bootstrap']&&$row['enabled']&&($row['retirement']['allowed']??false));
        return ['accounts' => $rows, 'canRetire' => $canRetire, 'verifiedReplacement'=>$verifiedReplacement, 'revision' => $this->groups->revision(), 'mode' => $this->mode()];
    }

    public function createBootstrap(#[\SensitiveParameter] array $admin, #[\SensitiveParameter] array $developer, int $revision): array
    {
        abort_unless(app()->runningInConsole() && config('myvue-framework.administration.console_writes') && config('myvue-framework.administration.bootstrap_new_allowed'), 403, 'Bootstrap NEW non autorizzato.');
        abort_unless(config('myvue-framework.auth.enabled') && ($this->mode()==='LOCAL'||(config('myvue-framework.auth.managed.enabled')&&app(AuthPolicy::class)->localAdministratorsEnabled())), 422, 'Bootstrap LOCAL richiede MyAuth e accesso amministrativo LOCAL abilitato nella modalità corrente.');

        return $this->groups->store->db()->transaction(function () use ($admin, $developer, $revision) {
            // La stessa riga serializza creazione e prima assegnazione; nessuna credenziale nel journal.
            $this->groups->store->state()->where('id', 1)->update(['revision' => $this->groups->store->db()->raw('revision')]);
            $state = $this->groups->store->state()->where('id', 1)->lockForUpdate()->first();
            abort_unless($state && $state->revision === $revision && ! $state->bootstrapped, 409, 'Prima assegnazione già eseguita o revisione cambiata: nessun account modificato.');
            abort_if($this->table()->where('is_bootstrap', true)->exists(), 409, 'Account iniziali già registrati.');
            // La deroga è esplicita per ciascun account, solo console development, mai una policy globale.
            foreach ([$admin,$developer] as $account) {
                $temporary = ($account['temporary_password'] ?? false) === true;
                if ($this->users instanceof \MyVueFramework\Users\EloquentUserAdministration) {
                    \Illuminate\Support\Facades\Validator::make(['password'=>$account['password']], ['password'=>$this->users->bootstrapPasswordRules($temporary)])->validate();
                } elseif ($temporary) throw new \LogicException('L’adapter HOST personalizzato non supporta la deroga bootstrap temporanea.');
            }
            $a = ($admin['temporary_password'] ?? false) === true
                ? $this->users->create($admin['fields'], $admin['password'], true) : $this->users->create($admin['fields'], $admin['password']);
            $d = ($developer['temporary_password'] ?? false) === true
                ? $this->users->create($developer['fields'], $developer['password'], true) : $this->users->create($developer['fields'], $developer['password']);
            foreach ([[$a, 'admin'], [$d, 'developer']] as [$user,$kind]) {
                $id = (string) $user->getAuthIdentifier();
                app(\MyVueFramework\Auth\Managed\IdentityOrigins::class)->claim($user,'LOCAL');
                $this->table()->updateOrInsert(['user_id'=>$id],['is_bootstrap'=>true,'bootstrap_kind'=>$kind,'created_at'=>now(),'auth_origin'=>'LOCAL']);
                unset($this->metadataCache[$id]);
            }
            $result = $this->groups->bootstrap((string) $d->getAuthIdentifier(),(string) $a->getAuthIdentifier(),$revision);
            $this->assertAccess();

            return $result+['accounts'=>['admin'=>(string)$a->getAuthIdentifier(),'developer'=>(string)$d->getAuthIdentifier()]];
        });
    }
}
