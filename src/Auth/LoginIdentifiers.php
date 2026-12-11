<?php
/** File: src/Auth/LoginIdentifiers.php — 0.1.0 — 2026-12-07.
 * Identificativo unico email/username/both; risoluzione prima di password e selezione provider.
 * Nessun modello imposto, origine implicita o rimozione dominio dalle email.
 */
namespace MyVueFramework\Auth;
use Illuminate\Contracts\Auth\Authenticatable;
use MyVueFramework\Auth\Managed\{IdentityOrigins,EloquentLocalIdentityLookup};
use MyVueFramework\Config\MyConfigService;
use MyVueFramework\Contracts\{LoginIdentityLookup,LocalIdentityLookup};
use MyVueFramework\Groups\EloquentGroupUsers;
final class LoginIdentifiers
{
    private ?array $columns=null;
    public function mode(): string
    {
        return config('myvue-framework.config.enabled') ? app(MyConfigService::class)->get('auth.login_identifier') : 'both';
    }
    public function normalize(string $input): string { return trim($input); }
    public function usernameValue(string $value): string
    {
        $value=trim($value);$lower=config('myvue-framework.auth.identifiers.lowercase_username') ?? config('fortify.lowercase_usernames',false);
        return !str_contains($value,'@') && $lower ? \Illuminate\Support\Str::lower($value) : $value;
    }
    public function column(string $kind): string
    {
        $legacy=config('myvue-framework.auth.username_column','email');
        $field=config('myvue-framework.auth.identifiers.'.$kind.'_column') ?: ($kind==='email' ? config('myvue-framework.users.email_column','email') : ($legacy!=='email'?$legacy:'username'));
        if(!is_string($field)||!preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/D',$field))throw new \RuntimeException('Mapping identificativi HOST non valido.');
        return $field;
    }
    public function columns(): array
    {
        if($this->columns!==null)return $this->columns;
        $result=['email'=>$this->column('email'),'username'=>$this->column('username')];
        if($result['username']===$result['email'])throw new \RuntimeException('Username ed email richiedono colonne distinte.');
        if(config('myvue-framework.auth.identifiers.lookup',EloquentLoginIdentityLookup::class)!==EloquentLoginIdentityLookup::class)return $this->columns=$result;
        $class=EloquentGroupUsers::modelClass();$model=new $class;$schema=$model->getConnection()->getSchemaBuilder();
        foreach($result as $kind=>$field)if(!$schema->hasColumn($model->getTable(),$field))unset($result[$kind]);
        if(isset($result['username'])) {
            $unique=false;foreach($schema->getIndexes($model->getTable()) as $index)if(($index['unique']??false)&&($index['columns']??[])===[$result['username']])$unique=true;
            if(!$unique)throw new \RuntimeException('La colonna username HOST deve avere un indice univoco.');
        }
        return $this->columns=$result;
    }
    public function values(string $input, ?string $mode=null): array
    {
        $mode??=$this->mode();$columns=$this->columns();$value=$this->normalize($input);$result=[];
        foreach($mode==='both'?['username','email']:[$mode] as $kind)if(isset($columns[$kind])) {
            // Una email non attraversa la normalizzazione dello username.
            $result[$columns[$kind]]=$kind==='username' ? $this->usernameValue($value) : $value;
        }
        if(!$result)throw new \RuntimeException('Predisporre la colonna identificativo o un adapter HOST.');
        return $result;
    }
    public function resolve(string $input, bool $localOnly=false, ?string $mode=null): ?Authenticatable
    {
        if($input===''||strlen($input)>512||str_contains($input,"\0"))return null;
        $values=$this->values($input,$mode);$local=config('myvue-framework.auth.managed.local_identity_lookup',EloquentLocalIdentityLookup::class);
        if($localOnly&&$local!==EloquentLocalIdentityLookup::class) {
            $lookup=app($local);if(!$lookup instanceof LocalIdentityLookup)throw new \RuntimeException('Adapter LOCAL HOST non valido.');
            $rows=[];foreach($values as $field=>$value)if($user=$lookup->find($value,$field))$rows[]=$user;
        } else {
            $lookup=app(config('myvue-framework.auth.identifiers.lookup',EloquentLoginIdentityLookup::class));
            if(!$lookup instanceof LoginIdentityLookup)throw new \RuntimeException('Adapter identificativi HOST non valido.');
            $rows=$lookup->find($values);
        }
        $candidates=[];foreach($rows as $user){if(!$user instanceof Authenticatable)throw new \RuntimeException('Identità HOST non valida.');$key=($user instanceof \Illuminate\Database\Eloquent\Model ? $user->getConnection()->getName().':'.$user->getTable():get_class($user)).':'.$user->getAuthIdentifier();$candidates[$key]=$user;}
        if(count($candidates)>1)throw new AmbiguousLogin();
        $user=reset($candidates)?:null;
        if($user&&$localOnly){$origin=app(IdentityOrigins::class)->registeredOrigin($user);if($origin==='UNKNOWN')throw new \RuntimeException('Origine HOST non registrata.');if($origin!=='LOCAL')return null;}
        return $user;
    }
    public function usable(Authenticatable $user, ?string $mode=null): bool
    {
        $mode??=$this->mode();$columns=$this->columns();
        foreach($mode==='both'?['username','email']:[$mode] as $kind) {
            $value=isset($columns[$kind])?($user->{$columns[$kind]}??null):null;
            if(!is_string($value)||$value==='')continue;
            try{$resolved=$this->resolve($value,false,$mode);if($resolved&&(string)$resolved->getAuthIdentifier()===(string)$user->getAuthIdentifier())return true;}catch(AmbiguousLogin){}
        }
        return false;
    }
    public function publicConfiguration(): array
    {
        $mode=$this->mode();return ['loginIdentifier'=>$mode,'identifierLabel'=>['email'=>'Email','username'=>'Username','both'=>'Username o email'][$mode],'identifierType'=>$mode==='email'?'email':'text','usernameColumn'=>$this->column('username'), 'usernameAvailable'=>isset($this->columns()['username'])];
    }
}
