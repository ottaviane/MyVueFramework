<?php

/** File: src/Administration/AdministrationServiceProvider.php — Versione componente: 0.1.0 — 2026-12-06.
 * Infrastruttura amministrativa opt-in; contratti, sicurezza e limiti in ADMINISTRATION_API.md.
 */

namespace MyVueFramework\Administration;

use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use MyVueFramework\Users\Contracts\UserAdministration;
use MyVueFramework\Users\UsersService;

final class AdministrationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(UserAdministration::class, config('myvue-framework.users.adapter'));
        $this->app->scoped(AccountLifecycle::class);
        $this->app->scoped(UsersService::class);
        $this->app->scoped(AdministrationService::class);
        $this->app->singleton(SectionRegistry::class);
    }

    public function boot(): void
    {
        if (! config('myvue-framework.groups.enabled')) {
            throw new \LogicException('MyUsers/Administration richiedono MyGroups attivo.');
        }
        Event::listen(Login::class, function (Login $event) {
            $guard = config('myvue-framework.auth.guard') ?: config('auth.defaults.guard');
            if ($event->guard === $guard) {
                app(AccountLifecycle::class)->login($event->user);
            }
        });
        if (config('myvue-framework.administration.enabled')) {
            $this->loadRoutesFrom(__DIR__.'/../../routes/administration.php');
        }
    }
}
