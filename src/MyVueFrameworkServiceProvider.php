<?php
/**
 * File: src/MyVueFrameworkServiceProvider.php
 * Versione componente: 0.21.0
 * Aggiornamento: 2026-12-08
 * Ambito: CORE; destinazione framework 1.2.0 in sviluppo.
 * Provenienza: Provider Package 0.1.0; integrazione del backend recuperato
 * Scopo: Servizi/rotte condizionali, default additivi, flag HOST e comandi di integrazione.
 * Novità 0.14.0: catalogo MyInertia, provider modulari e Inspector nativo, con scope Request.
 * Novità 0.12.0: MyRoutes opt-in, catalogo amministrativo e CLI; nessuna scrittura sorgenti via FPM.
 * Novità 0.9.0: MyGroups opt-in, contratti/guardie HOST, comandi enum e pubblicazione migration.
 * Novità 0.8.0: MyAuth gestito Fortify opt-in e MyMail Laravel; pagina/template pubblicabili.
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
        $this->mergeConfigFrom(__DIR__.'/../config/myvue-pdf.php','myvue-pdf');
        foreach([\MyVueFramework\Pdf\PdfService::class,\MyVueFramework\Pdf\PdfProfiles::class,\MyVueFramework\Wiki\WikiPdfExport::class] as $service)$this->app->scoped($service);
        foreach ([\MyVueFramework\Wiki\WikiStore::class, \MyVueFramework\Wiki\WikiPrincipal::class, \MyVueFramework\Wiki\Content\DocumentSchema::class, \MyVueFramework\Wiki\Policies\WikiPolicy::class, \MyVueFramework\Wiki\WikiService::class, \MyVueFramework\Wiki\WikiLibrary::class, \MyVueFramework\Wiki\WikiOperations::class, \MyVueFramework\Wiki\WikiReferences::class, \MyVueFramework\Wiki\WikiAssets::class, \MyVueFramework\Wiki\WikiPublications::class, \MyVueFramework\Wiki\WikiPortability::class, \MyVueFramework\Wiki\WikiGuide::class, \MyVueFramework\Wiki\WikiSettings::class] as $wikiService) {
            if (!$this->app->bound($wikiService)) $this->app->scoped($wikiService);
        }
        $this->app->scoped(\MyVueFramework\Administration\AdministrativePrivileges::class);
        $this->app->singleton(\MyVueFramework\Inertia\ContextRegistry::class);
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
        $setup=$this->app['config']->get('myvue-administration',[]);
        if(is_array($setup['framework']??null)) $host=$configuration::fillMissing($host,$setup['framework']);
        if(($setup['scenario']??null)==='new' && is_string($setup['application_name']??null)) config(['app.name'=>$setup['application_name']]);
        $this->app['config']->set('myvue-framework', $configuration::fillMissing($host, $configuration->defaults()));
        $configuration->applyModuleFlags($this->app['config']->get('myvue-modules', []), $catalog);
        foreach([\MyVueFramework\Routes\RouteSource::class,\MyVueFramework\Routes\RouteCatalog::class,\MyVueFramework\Routes\RouteWorkspace::class,\MyVueFramework\Navigation\NativeSources::class,\MyVueFramework\Navigation\NavigationWorkspace::class,\MyVueFramework\ApplicationDesign\ApplicationWorkspace::class] as $routeService) $this->app->scoped($routeService);
        if (config('myvue-framework.users.enabled', false) || config('myvue-framework.administration.enabled', false)) $this->app->register(\MyVueFramework\Administration\AdministrationServiceProvider::class);
        if (config('myvue-framework.groups.enabled', false)) $this->app->register(\MyVueFramework\Groups\GroupsServiceProvider::class);
        if (config('myvue-framework.auth.enabled', false) && config('myvue-framework.auth.managed.enabled', false)) {
            $this->app->register(\MyVueFramework\Auth\Managed\ManagedAuthServiceProvider::class);
        }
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
        if(config('myvue-framework.pdf_render.enabled')&&config('myvue-pdf.routes.enabled'))$this->loadRoutesFrom(__DIR__.'/../routes/pdf.php');
        $this->publishes([__DIR__.'/../config/myvue-pdf.php'=>config_path('myvue-pdf.php')],'myvue-pdf-config');
        $this->publishes([__DIR__.'/../database/migrations/2026_12_08_000007_create_myvue_pdf_profiles.php'=>database_path('migrations/2026_12_08_000007_create_myvue_pdf_profiles.php')],'myvue-pdf-profile-migrations');
        if (config('myvue-framework.wiki.enabled', false)) {
            \Illuminate\Support\Facades\Gate::policy(\MyVueFramework\Wiki\Models\Book::class, \MyVueFramework\Wiki\Policies\WikiPolicy::class);
            if(!config('filesystems.disks.myvue-wiki'))config(['filesystems.disks.myvue-wiki'=>['driver'=>'local','root'=>storage_path('app/private/myvue/wiki/assets'),'visibility'=>'private','throw'=>true]]);
            if(config('myvue-framework.wiki.routes.enabled',true))$this->loadRoutesFrom(__DIR__.'/../routes/wiki.php');
        }
        \Illuminate\Support\Facades\Cache::extend('myvue-sqlite-database',function($app,$config){
            $store=new \MyVueFramework\Cache\SqliteDatabaseStore($app['db']->connection($config['connection']??null),$config['table']??'cache',$config['prefix']??$app['config']['cache.prefix'],$config['lock_table']??'cache_locks',$config['lock_lottery']??[2,100],$config['lock_timeout']??86400,$app['config']['cache.serializable_classes']??null);
            $store->setLockConnection($app['db']->connection($config['lock_connection']??$config['connection']??null));
            $repository=new \Illuminate\Cache\Repository($store);
            $repository->setEventDispatcher($app['events']);
            return $repository;
        });
        if(config('myvue-framework.routes.enabled')) {
            if(!config('myvue-framework.groups.enabled')) throw new \LogicException('MyRoutes richiede MyGroups attivo.');
            $this->loadRoutesFrom(__DIR__.'/../routes/route-management.php');
        }
        if(config('myvue-framework.pages.enabled')||config('myvue-framework.menus.enabled')) {
            if(!config('myvue-framework.routes.enabled'))throw new \LogicException('MyPages/MyMenu richiedono MyRoutes attivo per l’amministrazione.');
            $this->loadRoutesFrom(__DIR__.'/../routes/navigation.php');
            if(config('myvue-framework.pages.enabled')&&config('myvue-framework.menus.enabled'))$this->loadRoutesFrom(__DIR__.'/../routes/application-design.php');
        }
        \MyVueFramework\Mail\MailPolicy::apply();
        if(config('myvue-framework.inertia.enabled')&&config('myvue-framework.administration.enabled'))$this->loadRoutesFrom(__DIR__.'/../routes/inertia.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'myvue');
        $this->publishes([__DIR__.'/../database/migrations/2026_12_07_000006_create_myvue_wiki_tables.php'=>database_path('migrations/2026_12_07_000006_create_myvue_wiki_tables.php')], 'myvue-wiki-migrations');
        $this->publishes([__DIR__.'/../database/migrations/2026_12_07_000005_add_myvue_username_to_users.php'=>database_path('migrations/2026_12_07_000005_add_myvue_username_to_users.php')], 'myvue-users-username-migration');
        $this->publishes([__DIR__.'/../database/migrations/2026_12_06_000004_add_myvue_auth_origin.php'=>database_path('migrations/2026_12_06_000004_add_myvue_auth_origin.php')], 'myvue-administration-migrations');
        $this->publishes([__DIR__.'/../database/migrations/2026_12_06_000003_create_myvue_account_lifecycle_table.php'=>database_path('migrations/2026_12_06_000003_create_myvue_account_lifecycle_table.php')], 'myvue-administration-migrations');
        $this->publishes([__DIR__.'/../resources/stubs/host/Administration.vue.stub'=>resource_path('js/Pages/MyVue/Administration.vue')], 'myvue-administration-page');
        $this->publishes([__DIR__.'/../database/migrations/2026_12_06_000002_create_myvue_groups_tables.php' => database_path('migrations/2026_12_06_000002_create_myvue_groups_tables.php')], 'myvue-groups-migrations');
        $this->publishes([__DIR__.'/../resources/stubs/host/Groups.vue.stub' => resource_path('js/Pages/MyVue/Groups.vue')], 'myvue-groups-page');
        $this->publishes([__DIR__.'/../resources/stubs/host/Auth.vue.stub' => resource_path('js/Pages/MyVue/Auth.vue')], 'myvue-auth-page');
        $this->publishes([__DIR__.'/../resources/views/mail' => resource_path('views/vendor/myvue/mail')], 'myvue-mail-views');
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
                \MyVueFramework\Pdf\PdfCommand::class,
                \MyVueFramework\Wiki\Console\WikiCommand::class,
                \MyVueFramework\Inertia\Console\InertiaCommand::class,
                \MyVueFramework\Routes\Console\RoutesCommand::class,
                \MyVueFramework\Navigation\Console\PagesCommand::class,\MyVueFramework\Navigation\Console\MenusCommand::class,
                \MyVueFramework\Config\Console\ConfigCommand::class,
                \MyVueFramework\Console\Commands\InstallCommand::class,
                \MyVueFramework\Console\Commands\DoctorCommand::class,
                \MyVueFramework\Console\Commands\StatusCommand::class,
                \MyVueFramework\Console\Commands\UpdateCommand::class,
                \MyVueFramework\Console\Commands\DevCommand::class,
                \MyVueFramework\Console\Commands\ReleaseCommand::class,
                \MyVueFramework\Console\Commands\SnapshotCommand::class,
                \MyVueFramework\Console\Commands\MailCommand::class,
                \MyVueFramework\Administration\Console\SetupCommand::class,
                \MyVueFramework\Groups\Console\GroupsCommand::class,
                \MyVueFramework\Groups\Console\GroupsEnumsCommand::class,
            ]);
        }
        $this->publishes([
            __DIR__.'/../config/myvue-framework.php' => config_path('myvue-framework.php'),
        ], 'myvue-framework-config');

        foreach (['auth', 'session', 'documentazione', 'config', 'mail'] as $module) {
            if ($module === 'auth' && config('myvue-framework.auth.managed.enabled', false)) continue;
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
