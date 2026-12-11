<?php
/** File: src/Auth/Managed/CreateLocalUser.php — 0.3.0 — 2026-12-07.
 * Action Fortify standard per modello Eloquent configurato: name/email/password e username HOST effettivo, nessun ruolo.
 * Regole password native Laravel; nessun ruolo/gruppo/bootstrap. Sostituibile dall’HOST.
 */
namespace MyVueFramework\Auth\Managed;
use Illuminate\Support\Facades\{Validator, Hash};
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rule;
final class CreateLocalUser implements \Laravel\Fortify\Contracts\CreatesNewUsers
{
    public function create(array $input)
    {
        abort_unless(app(AuthPolicy::class)->feature('registration'), 404);
        $guard = config('fortify.guard') ?: config('auth.defaults.guard');
        $provider = config('auth.guards.'.$guard.'.provider'); $model = config('auth.providers.'.$provider.'.model');
        if (!$model || !is_subclass_of($model, \Illuminate\Database\Eloquent\Model::class)) throw new \LogicException('Registrare una action CreatesNewUsers HOST per questo provider.');
        $rules = ['name' => ['required','string','max:255'], 'email' => ['required','email','max:254',Rule::unique($model)], 'password' => ['required','string',Password::defaults(),'confirmed']];
        // Lo schema standard accetta soltanto email come login; altri modelli richiedono un’action esplicita.
        abort_unless(config('fortify.username') === 'email', 503, 'Fornire una action di registrazione HOST per un identificativo diverso da email.');
        $identifiers=app(\MyVueFramework\Auth\LoginIdentifiers::class);$columns=$identifiers->columns();
        if(isset($columns['username'])&&is_string($input[$columns['username']]??null))$input[$columns['username']]=$identifiers->usernameValue($input[$columns['username']]);
        if(isset($columns['username']))$rules[$columns['username']]=[$identifiers->mode()==='email'?'nullable':'required','string','max:191',Rule::unique($model,$columns['username'])];
        Validator::make($input, $rules)->validate();
        if(isset($columns['username'])&&!empty($input[$columns['username']])) {
            $candidate=(new $model)->newQuery()->where('email',$input[$columns['username']])->orWhere($columns['username'],$input['email'])->exists();
            if($candidate)throw \Illuminate\Validation\ValidationException::withMessages([$columns['username']=>'Identificativi non disponibili.']);
        }
        $user = (new $model)->forceFill(['name' => $input['name'], 'email' => $input['email'], 'password' => Hash::make($input['password'])]);
        if(isset($columns['username']))$user->setAttribute($columns['username'],$input[$columns['username']]??null);
        if (app(AuthPolicy::class)->feature('email_verification')) abort_unless($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail, 503, 'Il modello HOST deve implementare MustVerifyEmail prima di creare account con verifica email.');
        $write=function()use($user){$user->save();if(config('myvue-framework.users.enabled'))app(IdentityOrigins::class)->claim($user,'LOCAL');return $user;};
        return config('myvue-framework.users.enabled')?app(\MyVueFramework\Groups\GroupsService::class)->store->db()->transaction($write):$write();
    }
}
