<?php

/** File: src/Groups/GroupsServiceProvider.php — 0.2.0 — 2026-12-07.
 * Modulo opt-in, contratti scoped, Gate Laravel e observer HOST senza query al boot.
 * Nessun Gate::before universale o sostituzione delle autorizzazioni HOST.
 */

namespace MyVueFramework\Groups;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class GroupsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Contracts\GroupsStorage::class, config('myvue-framework.groups.storage'));
        $this->app->scoped(Contracts\GroupUsers::class, config('myvue-framework.groups.users.adapter'));
        $this->app->scoped(GroupsService::class);
        $this->app->scoped(EnumGenerator::class);
        if (config('myvue-framework.groups.users.adapter') === EloquentGroupUsers::class) {
            $guard = config('myvue-framework.auth.guard') ?: config('auth.defaults.guard');
            $provider = config('auth.guards.'.$guard.'.provider');
            $definition = config('auth.providers.'.$provider);
            if (($definition['driver'] ?? null) === 'eloquent') {
                config(['auth.providers.myvue-groups-base' => $definition, 'auth.providers.'.$provider => array_replace($definition, ['driver' => 'myvue-groups', 'base_provider' => 'myvue-groups-base'])]);
                Auth::provider('myvue-groups', fn ($app, $options) => new GroupUserProvider($app['auth']->createUserProvider($options['base_provider'])));
            } elseif (($definition['driver'] ?? null) !== 'myvue-groups' && ! config('myvue-framework.groups.users.protected_writes_integrated')) {
                throw new \LogicException('Provider utenti HOST personalizzato: integrare esplicitamente le guardie MyGroups prima dell’opt-in.');
            }
        } elseif (! config('myvue-framework.groups.users.protected_writes_integrated')) {
            throw new \LogicException('Adapter utenti HOST: dichiarare l’integrazione transazionale delle scritture protette.');
        }
    }

    public function boot(): void
    {
        $this->app->afterResolving(\Illuminate\Contracts\Debug\ExceptionHandler::class,function($handler){
            if(method_exists($handler,'reportable'))$handler->reportable(function(\Illuminate\Database\QueryException $error){
                $request=request();if($request->routeIs('myvue.groups.*')){GroupHttpErrors::report($error,$request);return false;}
            });
            if(method_exists($handler,'renderable'))$handler->renderable(function(\Illuminate\Database\QueryException $error,\Illuminate\Http\Request $request){
                if($request->routeIs('myvue.groups.*'))return GroupHttpErrors::render($error,$request);
            });
        });
        foreach (['view', 'admin', 'developer'] as $ability) {
            $name = 'myvue.groups.'.$ability;
            if (Gate::has($name)) {
                throw new \LogicException('Gate MyGroups già definito: collisione HOST.');
            }Gate::define($name, fn ($user) => match ($ability) {
                'view' => app(GroupsService::class)->isDeveloper($user) || app(GroupsService::class)->isAdmin($user),'admin' => app(GroupsService::class)->isAdmin($user),'developer' => app(GroupsService::class)->isDeveloper($user)
            });
        }
        $this->app['router']->aliasMiddleware('myvue.groups', GroupMiddleware::class);
        if (config('myvue-framework.groups.users.adapter') === EloquentGroupUsers::class) {
            $class = EloquentGroupUsers::modelClass();
            $class::observe(UserObserver::class);
        }
        if (config('myvue-framework.groups.routes.enabled', true)) {
            $this->loadRoutesFrom(__DIR__.'/../../routes/groups.php');
        }
    }
}
