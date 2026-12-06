<?php
/**
 * File: src/MyVueFrameworkServiceProvider.php
 * Versione componente: 0.7.0
 * Aggiornamento: 2026-12-06
 * Ambito: CORE; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Provider Package 0.1.0; integrazione del backend recuperato
 * Scopo: Servizi/rotte condizionali, default additivi, flag HOST e comandi di integrazione.
 * Novità 0.7.0: comandi Development Mode in due passi, senza mutazioni automatiche.
 * Novità 0.6.0: catalogo MyTheme scoped e direttiva Blade pubblica anticipata, senza persistenza separata.
 * Novità 0.5.0: MyConfig scoped, middleware pre-sessione, comando/rotte e pubblicazione migration isolata.
 * Novità 0.4.0: specializzazione della guardia CSRF standard per il solo protocollo login recuperabile.
 * Novità 0.3.0: installer/doctor/status/update registrati in console; moduli sempre opt-in.
 * Tutti i moduli disattivati per default. Nessun caricamento/esecuzione automatico di migration, bind LDAP o avvio polling.
 * Configurazione e contratti: config/myvue-framework.php e MIGRATION.md.
 * Nessun collaudo funzionale eseguito.
 */

namespace MyVueFramework;

use Illuminate\Support\ServiceProvider;
use MyVueFramework\Contracts\Authenticator;
use MyVueFramework\Contracts\SessionStatus;
use MyVueFramework\Documentazione\DocumentazioneService;
use MyVueFramework\Http\Middleware\AuthorizeDocumentazione;
use MyVueFramework\Http\Middleware\ShareInertiaData;

class MyVueFrameworkServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(\MyVueFramework\Theme\ThemeCatalog::class);
        $this->app->scoped(\MyVueFramework\Config\MyConfigService::class);
        $this->app->scoped(\MyVueFramework\Config\ConfigCatalog::class);
        $this->app->scoped(\MyVueFramework\Config\ConfigRepository::class);
        $configuration = new \MyVueFramework\Services\Installer\ConfigurationService();
        $catalog = new \MyVueFramework\Services\Installer\DependencyCatalog();
        $host = $this->app['config']->get('myvue-framework', []);
        if (!is_array($host)) {
            throw new \LogicException('La configurazione myvue-framework deve restituire un array.');
        }
        $this->app->instance('myvue-framework.host-config', $host);
        $this->app['config']->set('myvue-framework', $configuration::fillMissing($host, $configuration->defaults()));
        $configuration->applyModuleFlags($this->app['config']->get('myvue-modules', []), $catalog);
        if (config('myvue-framework.auth.enabled', false)) {
            $this->app->bindIf(Authenticator::class, config('myvue-framework.auth.authenticator'));
        }
        if (config('myvue-framework.session.enabled', false)) {
            $this->app->bindIf(SessionStatus::class, config('myvue-framework.session.status'));
        }
        foreach ([
            'ldap' => \MyVueFramework\Ldap\LdapCoreService::class,
            'digital_sign' => \MyVueFramework\Utility\DigitalSign\DigitalSign::class,
            'pdf' => \MyVueFramework\Pdf\PdfMerger::class,
            'files' => \MyVueFramework\Files\FileStorage::class,
            'documentazione' => DocumentazioneService::class,
        ] as $module => $service) {
            if (config('myvue-framework.'.$module.'.enabled', false)) {
                $this->app->bindIf($service, $service);
            }
        }
        if (config('myvue-framework.ldap.enabled', false) && config('myvue-framework.ldap.users_enabled', false)) {
            $this->app->bindIf(\MyVueFramework\Ldap\LdapUsersService::class, \MyVueFramework\Ldap\LdapUsersService::class);
        }
    }

    public function boot(): void
    {
        if ($this->app->bound('blade.compiler')) \Illuminate\Support\Facades\Blade::directive('myvueTheme', fn ($expression) => '<?php echo app(\\MyVueFramework\\Theme\\ThemeBootstrap::class)->render('.($expression ?: 'null').'); ?>');
        if (config('myvue-framework.auth.enabled', false) && config('myvue-framework.auth.csrf.enabled', true)) {
            $router = $this->app['router'];
            $standard = \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class;
            // Non sostituire binding HOST o guardie personalizzate: in assenza del marcatore il client non ritenta.
            if (!$this->app->bound($standard)) {
                foreach (config('myvue-framework.auth.csrf.middleware_groups', ['web']) as $group) {
                    $middleware = $router->getMiddlewareGroups()[$group] ?? null;
                    if (!is_array($middleware)) continue;
                    $router->middlewareGroup($group, array_map(
                        fn ($entry) => $entry === $standard ? \MyVueFramework\Http\Middleware\LoginCsrfProtection::class : $entry,
                        $middleware
                    ));
                }
            }
        }
        $this->app['router']->aliasMiddleware('myvue.config', \MyVueFramework\Config\Http\ApplyMyConfig::class);
        if (config('myvue-framework.config.enabled', false)) {
            $router = $this->app['router'];
            foreach ($router->getMiddlewareGroups() as $name => $stack) {
                if (in_array(\Illuminate\Session\Middleware\StartSession::class, $stack, true)) {
                    $router->prependMiddlewareToGroup($name, \MyVueFramework\Config\Http\ApplyMyConfig::class);
                }
            }
        }
        if ($this->app->runningInConsole()) {
            $this->commands([
                \MyVueFramework\Config\Console\ConfigCommand::class,
                \MyVueFramework\Console\Commands\InstallCommand::class,
                \MyVueFramework\Console\Commands\DoctorCommand::class,
                \MyVueFramework\Console\Commands\StatusCommand::class,
                \MyVueFramework\Console\Commands\UpdateCommand::class,
                \MyVueFramework\Console\Commands\DevCommand::class,
                \MyVueFramework\Console\Commands\ReleaseCommand::class,
                \MyVueFramework\Console\Commands\SnapshotCommand::class,
            ]);
        }
        $this->publishes([
            __DIR__.'/../config/myvue-framework.php' => config_path('myvue-framework.php'),
        ], 'myvue-framework-config');

        foreach (['auth', 'session', 'documentazione', 'config'] as $module) {
            if (config('myvue-framework.'.$module.'.enabled', false) && config('myvue-framework.'.$module.'.routes.enabled', true)) {
                $this->loadRoutesFrom(__DIR__.'/../routes/'.$module.'.php');
            }
        }
        $this->publishes([
            __DIR__.'/../database/migrations/2026_12_04_000001_create_myvue_config_tables.php'
                => database_path('migrations/2026_12_04_000001_create_myvue_config_tables.php'),
        ], 'myvue-framework-config-migrations');
        if (config('myvue-framework.documentazione.enabled', false)) {
            $this->app['router']->aliasMiddleware('myvue.documentazione', AuthorizeDocumentazione::class);
            $documentMigrations = [];
            foreach ((new \MyVueFramework\Services\Installer\DependencyCatalog())->all()['migrations']['documentazione'] as $name) {
                $documentMigrations[__DIR__.'/../database/migrations/'.$name.'.php'] = database_path('migrations/'.$name.'.php');
            }
            $this->publishes($documentMigrations, 'myvue-framework-documentazione-migrations');
        }
        if (config('myvue-framework.inertia.enabled', false)) {
            $this->app['router']->aliasMiddleware('myvue.inertia', ShareInertiaData::class);
            $this->app['router']->pushMiddlewareToGroup(
                config('myvue-framework.inertia.middleware_group', 'web'),
                ShareInertiaData::class
            );
        }
    }
}
