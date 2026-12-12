<?php

/** File: src/Users/EloquentUserAdministration.php — Versione componente: 0.5.1 — 2026-12-11.
 * Infrastruttura amministrativa opt-in; contratti, sicurezza e limiti in ADMINISTRATION_API.md.
 */

namespace MyVueFramework\Users;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use MyVueFramework\Administration\AccountLifecycle;
use MyVueFramework\Auth\Managed\AuthPolicy;
use MyVueFramework\Groups\EloquentGroupUsers;
use MyVueFramework\Groups\GroupsService;
use MyVueFramework\Users\Contracts\UserAdministration;

/** Adapter standard esplicito, non inferisce colonne abilitate/username/LDAP dell'HOST. */
final class EloquentUserAdministration implements UserAdministration, \MyVueFramework\Users\Contracts\DeletesUsers
{
    private ?array $batchGroups = null;

    private ?array $batchMeta = null;

    private function fields(): array
    {
        $fields=config('myvue-framework.users.fields',[]);
        $identifiers=app(\MyVueFramework\Auth\LoginIdentifiers::class);
        if(isset($identifiers->columns()['username'])) $fields[$identifiers->column('username')] ??= ['label'=>'Username', 'rules'=>['nullable','string','max:191','regex:/\\A[^\\s\\x00-\\x1f]+\\z/u'], 'unique'=>true];
        $forbidden=array_merge(['auth_origin','id','uuid','password','remember_token','is_admin','is_developer','role','roles','groups','email_verified_at','two_factor_secret','two_factor_recovery_codes','two_factor_confirmed_at'],config('myvue-framework.groups.users.protected_columns',[]),array_filter([config('myvue-framework.groups.users.enabled_column')]));
        foreach($fields as $key=>$definition)if(!preg_match('/\A[a-z][a-z0-9_]{0,62}\z/D',$key)||in_array($key,$forbidden,true)||!is_array($definition))throw new \LogicException('Campi MyUsers non validi: escludere credenziali, fattori, stato, ruoli e identificativi.');
        return $fields;
    }

    private function query()
    {
        $class = EloquentGroupUsers::modelClass();

        return (new $class)->newQuery();
    }

    public function capabilities(): array
    {
        return ['delete'=>config('myvue-framework.users.allow_delete')===true && is_callable(config('myvue-framework.users.references')), 'create' => config('myvue-framework.users.allow_create') === true,
            'edit' => array_keys($this->fields()),
            'status' => true,'generalMode'=>config('myvue-framework.auth.enabled')?app(AuthPolicy::class)->mode():config('myvue-framework.administration.host_auth_mode','UNKNOWN'),
            'passwordReset' => config('myvue-framework.users.password_broker') !== null && app(AuthPolicy::class)->mailAvailable() && (! config('myvue-framework.auth.managed.enabled') || app(AuthPolicy::class)->feature('password_reset')),
            'verifyEmail' => config('myvue-framework.users.send_verification') === true && app(AuthPolicy::class)->mailAvailable() && (! config('myvue-framework.auth.managed.enabled') || app(AuthPolicy::class)->feature('email_verification'))];
    }

    public function mode(Authenticatable $user): string
    {
        if (config('myvue-framework.auth.enabled')||config('myvue-framework.users.enabled')) return app(\MyVueFramework\Auth\Managed\IdentityOrigins::class)->origin($user);

        return config('myvue-framework.users.default_mode', 'UNKNOWN');
    }

    public function authenticatable(Authenticatable $user, string $mode): bool
    {
        if (! app(GroupsService::class)->users->enabled($user) || $this->mode($user) !== $mode) {
            return false;
        }
        if ($mode === 'LOCAL') {
            return is_string($user->getAuthPassword()) && $user->getAuthPassword() !== '';
        }

        return app(AuthPolicy::class)->resolver()?->isLinked($user) === true;
    }

    public function describe(Authenticatable $user): array
    {
        $fields = [];
        foreach (array_keys($this->fields()) as $key) {
            $fields[$key] = $user->getAttribute($key);
        }
        $id = (string) $user->getAuthIdentifier();
        $meta = $this->batchMeta !== null ? ($this->batchMeta[$id] ?? null) : app(AccountLifecycle::class)->metadata($id);

        return app(GroupsService::class)->users->describe($user) + ['fields' => $fields, 'mode' => $this->mode($user),
            'groups' => $this->batchGroups !== null ? ($this->batchGroups[$id] ?? []) : app(GroupsService::class)->explicit($user), 'bootstrap' => (bool) ($meta->is_bootstrap ?? false),
            'emailVerified' => $user instanceof MustVerifyEmail ? $user->hasVerifiedEmail() : null,
            'twoFactorEnabled' => method_exists($user, 'hasEnabledTwoFactorAuthentication') ? $user->hasEnabledTwoFactorAuthentication() : null];
    }

    public function listing(array $filters): array
    {
        $query = $this->query();
        $fields = array_keys($this->fields());
        $search = (string) ($filters['search'] ?? '');
        if ($search !== '' && $fields) {
            $query->where(function ($q) use ($fields, $search) {
                foreach ($fields as $field) {
                    $q->orWhere($field, 'like', '%'.addcslashes($search, '%_\\').'%');
                }
            });
        }
        $enabled = config('myvue-framework.groups.users.enabled_column');
        if (isset($filters['enabled'])) {
            if ($enabled) {
                $query->where($enabled, (bool) $filters['enabled']);
            } else {
                $disabled = app(AccountLifecycle::class)->table()->whereNotNull('disabled_at')->select('user_id');
                $method = $filters['enabled'] ? 'whereNotIn' : 'whereIn';
                $query->$method($query->getModel()->getKeyName(), $disabled);
            }
        }
        $sort = in_array($filters['sort'] ?? null, $fields, true) ? $filters['sort'] : $query->getModel()->getKeyName();
        $page = $query->orderBy($sort, ($filters['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc')->simplePaginate(25, ['*'], 'page', max(1, (int) ($filters['page'] ?? 1)));
        $ids = $page->getCollection()->map(fn ($u) => (string) $u->getAuthIdentifier())->all();
        $groups = app(GroupsService::class);
        app(AccountLifecycle::class)->primeMetadata($ids);
        $this->batchGroups = [];
        foreach ($groups->store->memberships()->whereIn('user_id', $ids)->join(config('myvue-framework.groups.tables.groups').' as g', 'g.id', '=', 'group_id')->get(['user_id', 'g.uuid']) as $row) {
            $this->batchGroups[(string) $row->user_id][] = $row->uuid;
        }
        $this->batchMeta = app(AccountLifecycle::class)->table()->whereIn('user_id', $ids)->get()->keyBy('user_id')->all();

        return ['data' => $page->getCollection()->map(fn ($u) => $this->describe($u))->all(), 'page' => $page->currentPage(), 'hasMore' => $page->hasMorePages()];
    }

    /** Prevalidazione readonly per wizard; create() ripete tutti i controlli nella transazione. */
    public function validateDraft(array $data): array
    {
        return $this->values($data, null, true);
    }

    private function values(array $data, ?Authenticatable $user = null, bool $partial = false): array
    {
        $fields = $this->fields();
        $username=app(\MyVueFramework\Auth\LoginIdentifiers::class)->column('username');
        if(isset($data[$username])&&is_string($data[$username]))$data[$username]=app(\MyVueFramework\Auth\LoginIdentifiers::class)->usernameValue($data[$username]);
        abort_if(array_diff(array_keys($data), array_keys($fields)), 422, 'Campo non autorizzato.');
        $forbidden = array_merge(['password', 'remember_token', 'id', 'uuid', 'is_admin', 'is_developer', 'role', 'roles', 'groups', 'email_verified_at', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at'], config('myvue-framework.groups.users.protected_columns', []), array_filter([config('myvue-framework.groups.users.enabled_column')]));
        abort_if(array_intersect(array_keys($data), $forbidden), 422, 'Campo di sicurezza non modificabile nel modulo dati utente.');
        $rules = [];
        foreach ($fields as $field => $definition) {
            if ($partial && !array_key_exists($field, $data)) continue;
            $rules[$field] = array_merge([$user ? 'sometimes' : 'required'], $definition['rules'] ?? ['string', 'max:255']);
            if ($definition['unique'] ?? false) {
                $rule = Rule::unique($this->query()->getModel()->getConnection()->getName().'.'.$this->query()->getModel()->getTable(), $field);
                if ($user) {
                    $rule->ignore($user->getAuthIdentifier(), $user->getAuthIdentifierName());
                }$rules[$field][] = $rule;
            }
        }

        $values=Validator::make($data, $rules)->validate();
        $identifiers=app(\MyVueFramework\Auth\LoginIdentifiers::class);$columns=$identifiers->columns();
        if(!$user && (!$partial || array_key_exists($columns['username'] ?? '', $data)) && $identifiers->mode()!=='email' && isset($columns['username']) && empty($values[$columns['username']])) throw \Illuminate\Validation\ValidationException::withMessages([$columns['username']=>'Lo username è obbligatorio per i nuovi account.']);
        if(isset($columns['username'],$columns['email']) && (!$partial || isset($values[$columns['username']]) || isset($values[$columns['email']]))) {
            $q=$this->query();if($user)$q->whereKeyNot($user->getAuthIdentifier());
            $username=$values[$columns['username']]??$user?->{$columns['username']};$email=$values[$columns['email']]??$user?->{$columns['email']};
            $q->where(function($q)use($columns,$username,$email,$partial){if(!$partial || $email!==null)$q->where($columns['username'],$email);if(!$partial || $username!==null)$q->orWhere($columns['email'],$username);});
            if($q->exists())throw \Illuminate\Validation\ValidationException::withMessages([$columns['username']=>'Identificativi non disponibili: verificare la corrispondenza tra username ed email.']);
        }
        return $values;
    }

    /** Regole bootstrap soltanto; nessuna modifica alle regole globali Laravel o ai normali utenti. */
    public function bootstrapPasswordRules(bool $temporary = false): array
    {
        if ($temporary && (!app()->runningInConsole() || !app()->environment(['local','development'])
            || config('myvue-framework.administration.bootstrap_new_allowed') !== true)) {
            throw new \LogicException('Password temporanea consentita soltanto per il bootstrap console autorizzato in local/development.');
        }
        $minimum = config('myvue-framework.administration.bootstrap_passwords.'.($temporary ? 'development_min_length' : 'min_length'), $temporary ? 4 : null);
        if ($minimum !== null && (!is_int($minimum) || $minimum < 1)) throw new \LogicException('La lunghezza minima bootstrap deve essere un intero positivo oppure null per la policy Laravel.');
        $rules = ['required','string'];
        if (!$temporary) $rules[] = Password::defaults();
        if ($minimum !== null) $rules[] = 'min:'.$minimum;
        return $rules;
    }

    public function create(array $data, #[\SensitiveParameter] string $password, bool $temporaryBootstrap = false): Authenticatable
    {
        abort_unless($this->capabilities()['create'], 403, 'Creazione utenti non autorizzata dall’HOST.');
        Validator::make(['password' => $password], ['password' => $temporaryBootstrap ? $this->bootstrapPasswordRules(true) : ['required', 'string', Password::defaults()]])->validate();
        $class = EloquentGroupUsers::modelClass();
        $values = $this->values($data);
        $user = new $class;
        $user->forceFill($values);
        $user->setAttribute($user->getAuthPasswordName(), Hash::make($password));
        if ($enabled = config('myvue-framework.groups.users.enabled_column')) {
            $user->setAttribute($enabled, true);
        }
        $user->save();
        return $user;
    }

    public function update(Authenticatable $user, array $data): void
    {
        $values = $this->values($data, $user);
        $user->forceFill($values);
        if ($user instanceof MustVerifyEmail && $user->isDirty('email')) {
            $user->setAttribute('email_verified_at', null);
        }$user->save();
    }

    public function delete(Authenticatable $user): void
    {
        abort_unless($this->capabilities()['delete'],403,'Eliminazione non predisposta dall’applicativo.');
        $references=app()->call(config('myvue-framework.users.references'),['user'=>$user]);
        if($references!==[])throw new \MyVueFramework\Groups\GroupsException('riferimenti-utenti-presenti',409,['references_count'=>is_array($references)?count($references):null]);
        $user->delete();
    }

    public function setEnabled(Authenticatable $user, bool $enabled): void
    {
        $column = config('myvue-framework.groups.users.enabled_column');
        if ($column) {
            $user->setAttribute($column,$enabled);
            $user->save();
        } else {
            app(AccountLifecycle::class)->setApplicationEnabled((string) $user->getAuthIdentifier(),$enabled);
        }
    }
}
