<?php
/** File: src/Auth/Managed/AuthPolicy.php — 0.4.0 — 2026-12-11.
 * Policy MyConfig scoped: modalità/features backend, capacità pubbliche e isolamento account LDAP.
 * Nessuna query/provider nel bootstrap; mai fallback LOCAL se LDAP fallisce.
 */
namespace MyVueFramework\Auth\Managed;
use Illuminate\Contracts\Auth\Authenticatable;
use MyVueFramework\Config\MyConfigService;
use MyVueFramework\Contracts\LdapIdentityResolver;

final class AuthPolicy
{
    public function mode(): string { return app(MyConfigService::class)->get('auth.mode'); }
    public function feature(string $feature): bool
    {
        return ($feature!=='registration'||$this->mode()==='LOCAL')&&app(MyConfigService::class)->get('auth.'.$feature)===true;
    }
    public function origin(Authenticatable $user): string {return app(IdentityOrigins::class)->origin($user);}
    public function localAdministratorsEnabled(): bool {return app(MyConfigService::class)->get('auth.local_admin_enabled')===true;}
    public function canAuthenticate(Authenticatable $user,?string $mode=null,?bool $localAdmins=null): bool
    {
        $mode??=$this->mode();$origin=app(IdentityOrigins::class)->origin($user,$mode==='LOCAL');
        if(config('myvue-framework.groups.enabled')&&!app(\MyVueFramework\Groups\GroupsService::class)->users->enabled($user))return false;
        if($origin==='LDAP')return in_array($mode,['LDAP','hybrid'],true);
        if($origin!=='LOCAL')return false;
        if(in_array($mode,['LOCAL','hybrid'],true))return true;
        if($mode!=='LDAP'||!($localAdmins??$this->localAdministratorsEnabled())||!config('myvue-framework.groups.enabled'))return false;
        $groups=app(\MyVueFramework\Groups\GroupsService::class);
        return $groups->isAdmin($user)||$groups->isDeveloper($user);
    }
    public function assertUsableRoles(array $values=[]): void
    {
        $groups=app(\MyVueFramework\Groups\GroupsService::class);$mode=$values['auth.mode']??$this->mode();$local=$values['auth.local_admin_enabled']??$this->localAdministratorsEnabled();$inherit=true;
        $rows=$groups->store->memberships()->join(config('myvue-framework.groups.tables.groups').' as g','g.id','=','group_id')->whereIn('g.uuid',[\MyVueFramework\Groups\SystemGroups::ADMIN->value,\MyVueFramework\Groups\SystemGroups::DEVELOPER->value])->get(['user_id','g.uuid']);$dev=false;$admin=false;
        foreach($rows->groupBy('user_id') as $id=>$links){$user=$groups->users->find((string)$id,true);if(!$user||!$this->canAuthenticate($user,$mode,$local)||!app(\MyVueFramework\Auth\LoginIdentifiers::class)->usable($user,$values['auth.login_identifier']??null))continue;
            $origin=app(IdentityOrigins::class)->origin($user,$mode==='LOCAL');if($origin==='LOCAL'&&(!$user->getAuthPassword()))continue;if($origin==='LDAP'&&!($this->resolver()?->isLinked($user)))continue;
            $uuids=$links->pluck('uuid')->all();$d=in_array(\MyVueFramework\Groups\SystemGroups::DEVELOPER->value,$uuids,true);$dev=$dev||$d;$admin=$admin||in_array(\MyVueFramework\Groups\SystemGroups::ADMIN->value,$uuids,true)||($inherit&&$d);
        }
        if(!$dev)throw new \MyVueFramework\Groups\GroupsException('ultimo-developer-autenticabile',422);
    }
    /** Normalizzazione nativa Fortify prima della ricerca; la decisione non usa password/stato/ruoli. */
    public function loginOrigin(\Illuminate\Http\Request $request): string
    {
        $field=config('fortify.username','email');$login=$request->input($field,'');
        abort_unless(is_string($login)&&strlen($login)<=512,422,'Credenziali non valide.');
        if($request->attributes->has('myvue.login.username')){
            abort_unless($request->attributes->get('myvue.login.username')===$login,422,'Credenziali non valide.');
            return $request->attributes->get('myvue.login.origin');
        }
        $login=app(\MyVueFramework\Auth\LoginIdentifiers::class)->normalize($login);
        $request->merge([$field=>$login]);
        $origin='LOCAL';$local=null;
        try {
            $mode=$this->mode();$mixed=in_array($mode,['LDAP','hybrid'],true);
            $local=app(\MyVueFramework\Auth\LoginIdentifiers::class)->resolve($login,$mixed);
            if($mixed)$origin=$local?'LOCAL':'LDAP';
        } catch(\MyVueFramework\Auth\AmbiguousLogin) {
            // Fallimento nativo senza interrogare LDAP, senza rivelare la collisione.
            $origin='LOCAL';$local=null;
        } catch(\Throwable) { abort(503,'Accesso temporaneamente non disponibile. Riprova più tardi.'); }
        $request->attributes->set('myvue.login.username',$login);
        $request->attributes->set('myvue.login.local_id',$local?(string)$local->getAuthIdentifier():null);
        $request->attributes->set('myvue.login.origin',$origin);
        return $origin;
    }
    public function resolver(): ?LdapIdentityResolver
    {
        $class = config('myvue-framework.auth.managed.ldap.identity_resolver');
        if (!$class) return null;
        try { $resolver = app($class); } catch (\Throwable) { abort(503, 'Adapter LDAP HOST non disponibile.'); }
        if (!$resolver instanceof LdapIdentityResolver) throw new \LogicException('Configurare un LdapIdentityResolver HOST.');
        return $resolver;
    }
    public function isLocal(Authenticatable $user): bool {return $this->origin($user)==='LOCAL';}
    public function mailAvailable(): bool {try{return app(\MyVueFramework\Mail\MyMailService::class)->check()['ready']===true;}catch(\Throwable){return false;}}
    public function capabilities(): array
    {
        $mode = $this->mode(); $endpoints = []; $local=!request()->user()||$this->isLocal(request()->user());
        foreach (['register','password.request','password.reset','verification.notice','password.confirm','two-factor.login','login.store','register.store','password.email','password.update','user-password.update','password.confirm.store','verification.send','two-factor.login.store','two-factor.enable','two-factor.confirm','two-factor.disable','two-factor.qr-code','two-factor.recovery-codes','two-factor.regenerate-recovery-codes','myvue.auth.account'] as $name) {
            if (app('router')->has($name)) $endpoints[$name] = $name === 'password.reset' ? null : route($name, [], false);
        }
        return app(\MyVueFramework\Auth\LoginIdentifiers::class)->publicConfiguration() + ['managed' => true, 'mode' => $mode,
            'localAdministration'=>$this->localAdministratorsEnabled(),
            'identityOrigin'=>request()->user()?$this->origin(request()->user()):null,
            'registration' => $this->feature('registration'), 'emailVerification' => $local&&$this->feature('email_verification')&&$this->mailAvailable(),
            'resetPassword' => $local&&$this->feature('password_reset')&&$this->mailAvailable(), 'changePassword' => $local&&$this->feature('password_change'),
            'twoFactor' => $local&&$this->feature('two_factor'), 'remember' => $local&&$this->feature('remember'), 'endpoints' => $endpoints,
            'usernameField' => config('fortify.username', 'email'),
            'message' => 'Inserisci il tuo identificativo e la password. Il server gestisce l’accesso secondo la configurazione dell’applicativo.'];
    }
}
