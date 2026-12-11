<?php
/** File: src/Auth/Managed/ResetPassword.php — 0.2.0 — 2026-12-06.
 * Action Fortify: reset e cambio password, validazione/hash nativi e account LOCAL.
 */
namespace MyVueFramework\Auth\Managed;
use Illuminate\Support\Facades\{Hash, Validator};
use Illuminate\Validation\Rules\Password;
final class ResetPassword implements \Laravel\Fortify\Contracts\ResetsUserPasswords, \Laravel\Fortify\Contracts\UpdatesUserPasswords
{
    private function validate($user, array $input, bool $current): void
    {
        abort_unless(app(AuthPolicy::class)->isLocal($user), 403);
        $rules = ['password' => ['required','string',Password::defaults(),'confirmed']];
        if ($current) $rules['current_password'] = ['required','string','current_password:'.(config('fortify.guard') ?: config('auth.defaults.guard'))];
        Validator::make($input, $rules)->validate();
    }
    public function reset($user, array $input): void
    {
        abort_unless(app(AuthPolicy::class)->feature('password_reset'), 404);
        $this->validate($user, $input, false);
        $write=fn()=> $user->forceFill(['password' => Hash::make($input['password']), 'remember_token' => \Illuminate\Support\Str::random(60)])->save();
        if (config('myvue-framework.groups.enabled')) app(\MyVueFramework\Groups\GroupsService::class)->credentialMutation($user,$write); else $write();
    }
    public function update($user, array $input): void
    {
        abort_unless(app(AuthPolicy::class)->feature('password_change'), 404);
        $this->validate($user, $input, true);
        $write=fn()=> $user->forceFill(['password' => Hash::make($input['password']), 'remember_token' => \Illuminate\Support\Str::random(60)])->save();
        if (config('myvue-framework.groups.enabled')) app(\MyVueFramework\Groups\GroupsService::class)->credentialMutation($user,$write); else $write();
    }
}
