<?php

/** File: src/Administration/Console/SetupCommand.php — Versione componente: 0.4.0 — 2026-12-07.
 * Infrastruttura amministrativa opt-in; contratti, sicurezza e limiti in ADMINISTRATION_API.md.
 */

namespace MyVueFramework\Administration\Console;

use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use MyVueFramework\Administration\AccountLifecycle;
use MyVueFramework\Config\ConfigContext;
use MyVueFramework\Config\ConfigException;
use MyVueFramework\Config\MyConfigService;
use MyVueFramework\Groups\GroupsException;
use MyVueFramework\Groups\GroupsService;
use MyVueFramework\Services\Installer\SafeFileWriter;
use MyVueFramework\Theme\ThemeCatalog;

/** Orchestrazione dell'installer esistente: nessuna migration/Composer alternativa. */
final class SetupCommand extends Command
{
    protected $signature = 'myvue:setup {action=prepare : prepare, configure, accounts, credentials, origin, ldap-check, recover} {--origin= : LOCAL o LDAP, soltanto con azione origin} {--scenario=new : new o existing} {--user=} {--admin-user=} {--revision=} {--dry-run}';

    protected $description = 'Guida amministrativa: piano NEW, account espliciti, transizione LDAP e recupero console';

    public function handle(): int
    {
        try {
            if ($this->argument('action') === 'prepare') {
                return $this->prepare();
            }
            if ($this->option('dry-run')) {
                $this->info('DRY-RUN: nessuna modifica, password richiesta, connessione LDAP o account creato.');

                return self::SUCCESS;
            }
            if (! $this->input->isInteractive()) {
                throw new SetupException('Questa operazione richiede input protetto e conferma interattiva; nessuna password negli argomenti.');
            }
            if (! config('myvue-framework.administration.console_writes')) {
                throw new SetupException('Abilitare administration.console_writes nella configurazione privata HOST.');
            }
            $life = app(AccountLifecycle::class);
            $groups = app(GroupsService::class);
            if (! $life->ready()) {
                throw new SetupException('Schema e moduli non pronti: completare separatamente installer e migration autorizzate.');
            }
            switch ($this->argument('action')) {
                case 'configure':
                    $plan = config('myvue-administration.preferences', []);
                    $service = app(MyConfigService::class);
                    $snapshot = $service->snapshot(false);
                    $changes = [];
                    foreach ($plan as $key => $value) {
                        $changes[] = ['key' => $key, 'op' => 'set', 'value' => $value];
                    }
                    $this->table(['Parametro', 'Valore'], array_map(fn ($c) => [$c['key'], json_encode($c['value'])], $changes));
                    if (! $this->confirm('Salvare queste impostazioni nel motore MyConfig? Nessuna credenziale SMTP sarà modificata.', false)) {
                        return self::SUCCESS;
                    }
                    $service->apply($changes, $snapshot['revision'], ConfigContext::console());
                    $this->info('Impostazioni salvate.');
                    break;
                case 'accounts':
                    if (! config('myvue-framework.administration.bootstrap_new_allowed')) {
                        throw new SetupException('Account iniziali consentiti solo nel profilo NEW esplicitamente autorizzato. Negli EXISTING usare gli utenti HOST e myvue:groups bootstrap.');
                    }
                    $state = $groups->store->state()->where('id', 1)->first();
                    if ($state->bootstrapped) {
                        $this->info('Prima assegnazione già eseguita: nessun account, password, stato o gruppo modificato. Per credenziali esistenti usare myvue:setup credentials --user=ID.');

                        return self::SUCCESS;
                    }
                    $this->warn('Creazione esplicita di due utenti LOCAL distinti. Le collisioni interrompono e annullano l’intera operazione.');
                    $admin = $this->account('admin');
                    $developer = $this->account('developer');
                    if (! $this->confirm('Creare entrambi gli account e assegnare soltanto i rispettivi gruppi ADMIN e DEVELOPER?', false)) {
                        return self::SUCCESS;
                    }
                    try {
                        $result=$life->createBootstrap($admin, $developer, $groups->revision());
                    } finally {
                        unset($admin,$developer);
                    }
                    $this->table(['Account','ID HOST'],[['admin',$result['accounts']['admin']],['developer',$result['accounts']['developer']]]);
                    if(config('myvue-administration.requested_auth_mode')==='LDAP'&&app(\MyVueFramework\Auth\Managed\AuthPolicy::class)->mode()!=='LDAP'&&$this->confirm('Attivare ora LDAP? Gli account iniziali LOCAL resteranno utilizzabili con username e password abituali; configurare la directory per gli utenti LDAP.',false)){
                        $previous=config('myvue-framework.groups.console_actor');config(['myvue-framework.groups.console_actor'=>$result['accounts']['developer']]);
                        try{$service=app(MyConfigService::class);$service->set('auth.mode','LDAP',$service->snapshot(false)['revision'],ConfigContext::console());}finally{config(['myvue-framework.groups.console_actor'=>$previous]);}
                    }
                    $this->info('Account iniziali creati e identificati. Eseguire login e sostituirli con le identità effettive.');
                    break;
                case 'credentials':
                    $id=(string)($this->option('user') ?: $this->ask('ID dell’account LOCAL esistente'));
                    $target=$groups->users->find($id) ?? throw new SetupException('Account non trovato.');
                    if (!$target instanceof \Illuminate\Database\Eloquent\Model || config('myvue-framework.users.adapter') !== \MyVueFramework\Users\EloquentUserAdministration::class) throw new SetupException('Adapter HOST personalizzato: usare la sua procedura sicura per le credenziali.');
                    if (app(\MyVueFramework\Auth\Managed\IdentityOrigins::class)->origin($target) !== 'LOCAL') throw new SetupException('Origine LOCAL non confermata.');
                    $this->line('Account ID '.$id.' · '.$groups->users->describe($target)['label']);
                    $password=$this->secret('Nuova password (almeno 12 caratteri, unica e robusta)');
                    $confirmation=$this->secret('Ripeti la nuova password');
                    if (!is_string($password) || strlen($password)<12 || !is_string($confirmation) || !hash_equals($password,$confirmation)) throw new SetupException('Password troppo breve o conferma non corrispondente.');
                    if (!$this->confirm('Sostituire soltanto password e remember token di questo account, senza assegnare privilegi?', false)) return self::SUCCESS;
                    try {
                        $groups->credentialMutation($target, function() use($target,$password,$life) {
                            $target->forceFill([$target->getAuthPasswordName()=>\Illuminate\Support\Facades\Hash::make($password),'remember_token'=>\Illuminate\Support\Str::random(60)])->save();
                            $life->assertAccess();
                        });
                    } finally { unset($password,$confirmation); }
                    $this->info('Credenziali aggiornate; appartenenze e account conservati.');
                    break;
                case 'origin':
                    $id=(string)($this->option('user')?:$this->ask('ID dell’identità HOST già esistente'));
                    $origin=$this->option('origin')?:$this->choice('Origine certa dell’identità',['LOCAL','LDAP']);
                    if(!$this->confirm('Registrare questa origine immutabile senza cambiare password, mapping o gruppi?',false))return self::SUCCESS;
                    app(\MyVueFramework\Auth\Managed\IdentityOrigins::class)->claim($groups->users->find($id)??abort(404),$origin);
                    $this->info('Origine registrata; nessun privilegio assegnato.');break;
                case 'ldap-check':
                    $id = (string) ($this->option('user') ?: $this->ask('ID dell’utente LDAP già associato nell’HOST'));
                    $login = (string) $this->ask('Identificativo di accesso LDAP');
                    $password = $this->secret('Password LDAP (non sarà memorizzata)');
                    try {
                        $life->verifyLdap($id, $login, (string) $password);
                    } finally {
                        unset($password);
                    }
                    $this->info('Credenziali e mapping LDAP verificati, validità limitata. Questa prova serve per sostituti LDAP; gli amministratori LOCAL espliciti restano utilizzabili e non devono essere disattivati per attivare LDAP.');
                    break;
                case 'recover':
                    if (! config('myvue-framework.administration.recovery_allowed')) {
                        throw new SetupException('Recupero console non autorizzato: abilitare temporaneamente recovery_allowed nel file privato HOST.');
                    }
                    $dev = (string) ($this->option('user') ?: $this->ask('ID DEVELOPER effettivo già esistente e abilitato'));
                    $admin = (string) ($this->option('admin-user') ?: $this->ask('ID ADMIN effettivo già esistente e abilitato'));
                    $this->table(['Prerogativa', 'ID'], [['DEVELOPER', $dev], ['ADMIN', $admin]]);
                    if (! $this->confirm('Aggiungere esplicitamente queste appartenenze? Nessuna password o altro account verrà modificato.', false)) {
                        return self::SUCCESS;
                    }
                    $groups->recover($dev, $admin, $this->option('revision') !== null ? (int) $this->option('revision') : $groups->revision());
                    $this->info('Appartenenze recuperate. Disabilitare recovery_allowed e verificare login e dashboard.');
                    break;
                default:throw new SetupException('Azione non riconosciuta.');
            }

            return self::SUCCESS;
        } catch (SetupException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } catch (ConfigException $e) {
            $this->error('MyConfig: '.str_replace('-', ' ', $e->reason).'. Attivare il catalogo o rileggere la revisione prima di riprovare.');

            return self::FAILURE;
        } catch (ValidationException $e) {
            $this->error('Dati non validi o identità già esistente; nessun valore riservato mostrato.');

            return self::FAILURE;
        } catch (QueryException) {
            $this->error('Operazione annullata: collisione o storage non disponibile. Non ripristinare né cancellare tabelle.');

            return self::FAILURE;
        } catch (\Throwable $e) {
            $this->error($e instanceof GroupsException ? str_replace('-', ' ', $e->reason) : 'Operazione non completata. Verificare prerequisiti, consensi HOST e istruzioni in ADMINISTRATION_API.md.');

            return self::FAILURE;
        }
    }

    private function account(string $kind): array
    {
        $fields = [];
        foreach (app(\MyVueFramework\Users\Contracts\UserAdministration::class)->capabilities()['edit'] as $field) {
            $definition=config('myvue-framework.users.fields.'.$field, []);
            $fields[$field] = $this->ask(($definition['label'] ?? $field).' per '.$kind, in_array($field, ['name', app(\MyVueFramework\Auth\LoginIdentifiers::class)->column('username')], true) ? $kind : null);
        }
        $this->line('Per account amministrativi: raccomandati almeno 12 caratteri, password unica e 2FA dopo il primo accesso.');
        $password = (string) $this->secret('Password per '.$kind);
        $confirmation = (string) $this->secret('Ripeti password per '.$kind);
        if (strlen($password) < 12 || ! hash_equals($password, $confirmation)) {
            throw new SetupException('Password di almeno 12 caratteri e conferma corrispondente richieste.');
        }
        unset($confirmation);

        return ['fields' => $fields, 'password' => $password];
    }

    private function prepare(): int
    {
        $scenario = (string) $this->option('scenario');
        if (! in_array($scenario, ['new', 'existing'], true)) {
            throw new SetupException('Scenario non valido.');
        }
        $profile = 'config/myvue-administration.php';
        $files = app(SafeFileWriter::class);
        if (is_file($files->path($profile))) {
            $this->info('Profilo esistente conservato. Proseguire con l’installer e i passi configure/accounts, senza sovrascrivere personalizzazioni.');

            return self::SUCCESS;
        }
        if (! $this->input->isInteractive() && ! $this->option('dry-run')) {
            throw new SetupException('La preparazione richiede consenso interattivo.');
        }
        $name = $this->option('dry-run') ? config('app.name') : $this->ask('Nome dell’applicativo', config('app.name'));
        $mode = $this->option('dry-run') ? 'LOCAL' : $this->choice('Modalità finale di autenticazione', ['LOCAL', 'LDAP'], 'LOCAL');
        $theme = $this->option('dry-run') ? 'classic' : $this->choice('Tema iniziale', app(ThemeCatalog::class)->ids(), 'classic');
        $session = $this->option('dry-run') ? true : $this->confirm('Gestire la sessione e mostrare il tempo residuo?', true);
        $mail = $this->option('dry-run') ? false : $this->confirm('Predisporre MyMail? SMTP e segreti rimangono nella configurazione privata Laravel.', false);
        $modules = ['administration', 'users', 'groups', 'config', 'inertia', 'layout', 'theme'];
        if ($session) {
            $modules[] = 'session';
        }if ($mail) {
            $modules[] = 'mail';
        }if ($scenario === 'new') {
            $modules[] = 'auth';
        }
        if($mode==='LDAP')$modules[]='ldap';
        if(!$this->option('dry-run')){ $optional=$this->choice('Moduli opzionali (selezione multipla, configurabili anche in seguito)',['none','audit','files','documentazione','pdf','digital_sign'],'none',null,true);$modules=array_values(array_unique(array_merge($modules,array_diff($optional,['none'])))); }
        $managed = $scenario === 'new' && ($mode === 'LDAP' || (! $this->option('dry-run') && $this->confirm('Adottare i flussi nativi Fortify di MyAuth? Solo NEW: nessuna autenticazione HOST esistente sarà sostituita.', true)));
        if ($managed && ! $this->option('dry-run') && ! $this->confirm('Confermi un lifecycle PHP isolato per richiesta e la proprietà esclusiva MyAuth di callback e rotte Fortify?', false)) {
            throw new SetupException('Opt-in Fortify non confermato.');
        }
        if ($managed) {
            $modules[] = 'auth_managed';
        }
        $this->line('Moduli: '.implode(', ', $modules));
        $this->warn('LDAP: gli account iniziali LOCAL restano utilizzabili come amministratori con username e password abituali. Raccomandati password robuste, 2FA e sostituzione; nessun fallback da LDAP. Configurare resolver/TLS e ownership Fortify prima di attivare auth_managed.');
        $settings = ['scenario' => $scenario, 'application_name' => $name, 'requested_auth_mode' => $mode,
            'framework' => ['administration' => ['console_writes' => true, 'bootstrap_new_allowed' => $scenario === 'new'],
                'users' => ['allow_create' => $scenario === 'new', 'default_mode' => $scenario === 'new' ? 'LOCAL' : 'UNKNOWN'],
                'groups' => ['console_writes' => true, 'bootstrap_allowed' => $scenario === 'new'], 'config' => ['console_writes' => true]],
            'preferences' => ['theme.active' => $theme, 'layout.show_session_timeout' => $session]];
        if ($managed) {
            $settings['framework']['auth']['managed'] = ['request_isolated' => true, 'page' => 'MyVue/Auth'];
            $settings['framework']['users']['password_broker'] = 'myvue-local';
        }
        $content = "<?php\n/** Profilo HOST generato — 0.1.0 — 2026-12-07. Nessun segreto. Personalizzabile; i valori HOST espliciti prevalgono. */\nreturn ".var_export($settings, true).";\n";
        $operation = $files->operation($profile, $content, 'Profilo amministrativo nativo Laravel, solo se assente.', true);
        $this->table(['File', 'Operazione'], [[$profile, $operation['status']]]);
        $command = 'php artisan myvue:install --scenario='.$scenario.' --modules='.implode(',', $modules).' --bootstrap=yes --frontend=yes --migrations --no-build';
        $this->line("Passo successivo in un nuovo processo (migration sempre con consenso separato):\nclear\n".$command.' --dry-run');
        $this->line("clear\n".$command);
        if ($this->option('dry-run')) {
            $this->info('DRY-RUN: nessun file o account creato.');

            return self::SUCCESS;
        }
        if (! $this->confirm('Creare il solo profilo mostrato? Nessuna dipendenza, migration o account sarà eseguito ora.', false)) {
            return self::SUCCESS;
        }
        $result = $files->apply([$operation])[0];
        if ($result['status'] === 'BLOCKED') {
            throw new SetupException('Profilo non scritto.');
        }
        if (app()->configurationIsCached()) {
            $this->call('config:clear');
        }
        $this->info('Profilo creato. Dopo installer/migration: myvue:setup configure; per NEW: myvue:setup accounts. Configurazioni HOST esplicite incompatibili richiedono integrazione, mai sovrascrittura.');

        return self::SUCCESS;
    }
}
