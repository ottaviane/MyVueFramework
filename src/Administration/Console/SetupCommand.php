<?php

/** File: src/Administration/Console/SetupCommand.php — Versione componente: 0.8.0 — 2026-12-11.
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
    use \MyVueFramework\Console\Concerns\ConfirmsInItalian;

    protected $signature = 'myvue:setup {action? : menu interattivo oppure prepare, configure, accounts, credentials, origin, ldap-check, recover} {--origin= : LOCAL o LDAP, soltanto con azione origin} {--scenario=new : new o existing} {--user=} {--admin-user=} {--revision=} {--dry-run} {--installer-stage : Passo interno della guida NEW, rinuncia con exit 130}';

    protected $description = 'Centro di configurazione e amministrazione MyVueFramework; azioni dirette disponibili';

    public function handle(): int
    {
        $action = $this->argument('action');
        if ($this->option('installer-stage') && (!in_array($action, ['prepare','configure','accounts'], true)
            || !$this->input->isInteractive() || $this->option('dry-run') || $this->option('scenario') !== 'new')) {
            $this->error('Passo della guida NEW: richiede un’azione interattiva prepare, configure o accounts.');
            return self::INVALID;
        }
        if ($action === null && $this->input->isInteractive() && !$this->option('dry-run')
            && !$this->input->hasParameterOption(['--scenario', '--origin', '--user', '--admin-user', '--revision'])) {
            try { return $this->configurationMenu(); }
            catch (\Throwable $error) {
                if ($this->isWizardCancellation($error)) throw $error;
                $this->error('Centro di configurazione non disponibile. Verificare configurazione HOST e prerequisiti con myvue:doctor.');
                return self::FAILURE;
            }
        }
        // Le chiamate dirette e il comportamento storico non interattivo restano disponibili.
        return $this->executeAction($action ?? 'prepare');
    }

    private function configurationMenu(): int
    {
        while (true) {
            $this->cliHeading('MyVueFramework - Centro di configurazione');
            $profile = config('myvue-administration', []);
            if (!is_array($profile)) throw new SetupException('Profilo amministrativo non valido.');
            $state = app(\MyVueFramework\Services\Installer\IntegrationState::class)->read();
            $this->cliText('Applicativo: '.($profile['application_name'] ?? config('app.name')));
            $this->cliText('Stato installer: '.($state['phase'] ?? 'non attestato'));
            $this->cliText('Versione obiettivo framework: '.app(\MyVueFramework\Services\Installer\DependencyCatalog::class)->all()['target'].' (sviluppo)');
            $this->newLine();
            $menu = [1 => 'Impostazioni applicative (MyConfig)', 2 => 'Account iniziali e credenziali',
                3 => 'Gruppi e autorizzazioni', 4 => 'Identità LDAP e verifica accesso',
                5 => 'Verifica configurazione posta elettronica', 6 => 'Stato moduli e installazione',
                7 => 'Diagnostica', 8 => 'Strumenti di recupero', 9 => 'Preparazione e configurazione iniziale', 0 => 'Esci'];
            switch ($this->cliMenu($menu, '0')) {
                case '0': return self::SUCCESS;
                case '1':
                    if (!config('myvue-framework.config.enabled')) { $this->warn('MyConfig non attivo: completare prima installazione e migration autorizzate.'); break; }
                    $this->call('myvue:config', ['--customize' => true]); break;
                case '2':
                    $this->cliHeading('ACCOUNT E CREDENZIALI');
                    $choice = $this->cliMenu([1 => 'Crea gli account iniziali LOCAL (solo NEW)', 2 => 'Sostituisci password di un account LOCAL esistente', 0 => 'Indietro'], '0');
                    if ($choice !== '0') return $this->executeMenuAction($choice === '1' ? 'accounts' : 'credentials');
                    break;
                case '3':
                    $this->call('myvue:groups', ['action' => 'status']);
                    $this->cliText('Per le appartenenze usare il centro Admin nel browser oppure i comandi espliciti myvue:groups --help. Le deleghe ADMIN sono in MyConfig.');
                    break;
                case '4':
                    $this->cliHeading('IDENTITÀ E LDAP');
                    $this->cliText('Server, TLS, resolver e segreti rimangono nella configurazione privata HOST. La modalità LOCAL/LDAP/HYBRID si modifica in MyConfig, categoria Autenticazione.');
                    $choice = $this->cliMenu([1 => 'Registra origine certa di un account HOST', 2 => 'Verifica credenziali e mapping di un account LDAP', 0 => 'Indietro'], '0');
                    if ($choice !== '0') return $this->executeMenuAction($choice === '1' ? 'origin' : 'ldap-check');
                    break;
                case '5':
                    if (!config('myvue-framework.mail.enabled')) { $this->warn('MyMail non attivo. Attivarlo separatamente tramite installer se necessario.'); break; }
                    $this->call('myvue:mail'); break;
                case '6': $this->call('myvue:status'); break;
                case '7': $this->call('myvue:doctor'); break;
                case '8':
                    $this->cliHeading('RECUPERO AMMINISTRATIVO');
                    $this->cliText('Il recupero aggiunge appartenenze esplicite ad account esistenti; richiede autorizzazione HOST. Non cambia password e non crea utenti.');
                    if ($this->cliMenu([1 => 'Avvia recupero', 0 => 'Indietro'], '0') === '1') return $this->executeMenuAction('recover');
                    break;
                case '9':
                    $this->cliHeading('CONFIGURAZIONE INIZIALE');
                    $choice = $this->cliMenu([1 => 'Prepara o consulta il profilo di installazione', 2 => 'Applica le preferenze iniziali del profilo', 0 => 'Indietro'], '0');
                    if ($choice !== '0') return $this->executeMenuAction($choice === '1' ? 'prepare' : 'configure');
                    break;
            }
        }
    }

    private function executeMenuAction(string $action): int
    {
        $result = $this->executeAction($action);
        $this->cliText('Per proseguire con una configurazione aggiornata, riaprire php artisan myvue:setup in un nuovo processo.');
        return $result;
    }

    private function executeAction(string $action): int
    {
        try {
            if ($action === 'prepare') {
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
            switch ($action) {
                case 'configure':
                    $plan = config('myvue-administration.preferences', []);
                    $service = app(MyConfigService::class);
                    $snapshot = $service->snapshot(false);
                    if ($this->option('installer-stage') && ($snapshot['status'] !== 'ready' || $snapshot['catalogMismatch'] || $snapshot['invalid'])) {
                        throw new SetupException('MyConfig non pronto: verificare catalogo, schema e valori con myvue:doctor.');
                    }
                    $changes = [];
                    foreach ($plan as $key => $value) {
                        if ($this->option('installer-stage') && array_key_exists($key, $snapshot['values']) && $snapshot['values'][$key] === $value) continue;
                        $changes[] = ['key' => $key, 'op' => 'set', 'value' => $value];
                    }
                    $this->cliHeading('PREFERENZE INIZIALI');
                    $this->cliText('Questa operazione applica nuovamente le preferenze del profilo iniziale. Per modifiche successive utilizzare MyConfig.');
                    foreach ($changes as $change) {
                        $key = $change['key'];
                        $this->cliText($service->catalog()[$key]['title'] ?? $service->catalog()[$key]['description'] ?? $key);
                        $this->cliText('Attuale: '.$this->cliValue($snapshot['values'][$key] ?? null).' -> Profilo: '.$this->cliValue($change['value']), '    ');
                    }
                    if (!$changes) { $this->info('Nessuna preferenza iniziale da applicare.'); return self::SUCCESS; }
                    if (! $this->confirm('Applicare le preferenze iniziali mostrate? Le eventuali personalizzazioni diverse saranno sostituite.', false)) {
                        return $this->option('installer-stage') ? 130 : self::SUCCESS;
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
                    $this->warn('Creazione esplicita di due utenti LOCAL distinti. I dati sono verificati prima del salvataggio; una collisione concorrente annulla l’intera transazione.');
                    $admin = $this->account('admin');
                    $developer = $this->account('developer', $admin['fields']);
                    try {
                        while (true) {
                            if (!$this->confirm('Creare entrambi gli account e assegnare soltanto i rispettivi gruppi ADMIN e DEVELOPER?', false)) return $this->option('installer-stage') ? 130 : self::SUCCESS;
                            try { $result=$life->createBootstrap($admin, $developer, $groups->revision()); break; }
                            catch (ValidationException | QueryException $error) {
                                if ($error instanceof QueryException && !in_array($error->errorInfo[0] ?? null, ['23000','23505'], true)) throw $error;
                                $this->warn('La transazione non ha creato account. Rileggo i campi non più validi; i dati corretti restano conservati.');
                                $repaired = false;
                                $admin = $this->repairAccount('admin', $admin, [], $repaired);
                                $developer = $this->repairAccount('developer', $developer, $admin['fields'], $repaired);
                                if (!$repaired) throw $error; // Errore non attribuibile ai campi esposti: non ripetere una scrittura alla cieca.
                            }
                        }
                    } finally { unset($admin,$developer); }
                    $this->table(['Account','ID HOST'],[['admin',$result['accounts']['admin']],['developer',$result['accounts']['developer']]]);
                    $requestedMode=config('myvue-administration.requested_auth_mode');
                    if(in_array($requestedMode,['LDAP','hybrid'],true)&&app(\MyVueFramework\Auth\Managed\AuthPolicy::class)->mode()!==$requestedMode&&$this->confirm($requestedMode==='hybrid'?'Attivare ora HYBRID? Gli account iniziali LOCAL resteranno utilizzabili; configurare directory e resolver per gli utenti LDAP. L’identità LOCAL avrà sempre precedenza, senza fallback dopo un rifiuto.':'Attivare ora LDAP? Gli account iniziali LOCAL resteranno utilizzabili con username e password abituali; configurare la directory per gli utenti LDAP.',false)){
                        $previous=config('myvue-framework.groups.console_actor');config(['myvue-framework.groups.console_actor'=>$result['accounts']['developer']]);
                        try{$service=app(MyConfigService::class);$service->set('auth.mode',$requestedMode,$service->snapshot(false)['revision'],ConfigContext::console());}finally{config(['myvue-framework.groups.console_actor'=>$previous]);}
                    }
                    $this->info('Account iniziali creati e identificati. Eseguire login e sostituirli con le identità effettive.');
                    if ($this->option('installer-stage')) $this->cliText('Modalità effettiva: '.strtoupper(app(\MyVueFramework\Auth\Managed\AuthPolicy::class)->mode()).'. Per LDAP resta necessaria la configurazione privata della directory.');
                    break;
                case 'credentials':
                    $target = $this->existingUser('ID dell’account LOCAL esistente', $this->option('user'), function ($target) {
                        if (!$target instanceof \Illuminate\Database\Eloquent\Model || config('myvue-framework.users.adapter') !== \MyVueFramework\Users\EloquentUserAdministration::class) throw new SetupException('Adapter HOST personalizzato: usare la sua procedura sicura per le credenziali.');
                        if (app(\MyVueFramework\Auth\Managed\IdentityOrigins::class)->origin($target) !== 'LOCAL') throw new \InvalidArgumentException('L’account non ha origine LOCAL: scegliere un account locale.');
                    });
                    $id = (string)$target->getAuthIdentifier();
                    $this->line('Account ID '.$id.' · '.$groups->users->describe($target)['label']);
                    $password = $this->passwordFor('Nuova password (almeno 12 caratteri, unica e robusta)');
                    if (!$this->confirm('Sostituire soltanto password e remember token di questo account, senza assegnare privilegi?', false)) return self::SUCCESS;
                    try {
                        $groups->credentialMutation($target, function() use($target,$password,$life) {
                            $target->forceFill([$target->getAuthPasswordName()=>\Illuminate\Support\Facades\Hash::make($password),'remember_token'=>\Illuminate\Support\Str::random(60)])->save();
                            $life->assertAccess();
                        });
                    } finally { unset($password); }
                    $this->info('Credenziali aggiornate; appartenenze e account conservati.');
                    break;
                case 'origin':
                    $target=$this->existingUser('ID dell’identità HOST già esistente', $this->option('user'));
                    $id=(string)$target->getAuthIdentifier();
                    $origin=$this->option('origin');
                    if ($origin && !in_array($origin,['LOCAL','LDAP'],true)) { $this->error('Origine non valida: scegliere LOCAL oppure LDAP.'); $origin=null; }
                    $origin=$origin?:$this->choice('Origine certa dell’identità',['LOCAL','LDAP']);
                    if(!$this->confirm('Registrare questa origine immutabile senza cambiare password, mapping o gruppi?',false))return self::SUCCESS;
                    app(\MyVueFramework\Auth\Managed\IdentityOrigins::class)->claim($groups->users->find($id)??abort(404),$origin);
                    $this->info('Origine registrata; nessun privilegio assegnato.');break;
                case 'ldap-check':
                    $target=$this->existingUser('ID dell’utente LDAP già associato nell’HOST', $this->option('user'), function ($user) { if (app(\MyVueFramework\Auth\Managed\IdentityOrigins::class)->origin($user)!=='LDAP') throw new \InvalidArgumentException('L’account deve avere origine LDAP già associata nell’HOST.'); });
                    $id=(string)$target->getAuthIdentifier();
                    $login = $this->askValidated('Identificativo di accesso LDAP', null, static function ($value) { if (!is_string($value)||trim($value)==='') throw new \InvalidArgumentException('Inserire un identificativo LDAP non vuoto.'); return trim($value); });
                    while (true) {
                        $password = $this->secret('Password LDAP (non sarà memorizzata)', false);
                        try { $life->verifyLdap($id, $login, (string)$password); break; }
                        catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $error) {
                            if ($error->getStatusCode()!==422) throw $error;
                            if ($error->getMessage()==='Credenziali LDAP non confermate.') $this->error('Credenziali LDAP non confermate. Reinserire la password; nessun tentativo LOCAL verrà eseguito.');
                            else throw $error; // Mapping/autorizzazioni non sono errori della password.
                        } finally { unset($password); }
                    }
                    $this->info('Credenziali e mapping LDAP verificati, validità limitata. Questa prova serve per sostituti LDAP; gli amministratori LOCAL espliciti restano utilizzabili e non devono essere disattivati per attivare LDAP.');
                    break;
                case 'recover':
                    if (! config('myvue-framework.administration.recovery_allowed')) {
                        throw new SetupException('Recupero console non autorizzato: abilitare temporaneamente recovery_allowed nel file privato HOST.');
                    }
                    $enabled = function ($user) use ($groups) { if (!$groups->users->enabled($user)) throw new \InvalidArgumentException('L’account è disabilitato. Scegliere un account abilitato.'); };
                    $dev = (string)$this->existingUser('ID DEVELOPER effettivo già esistente e abilitato', $this->option('user'), $enabled)->getAuthIdentifier();
                    $admin = (string)$this->existingUser('ID ADMIN effettivo già esistente e abilitato', $this->option('admin-user'), $enabled)->getAuthIdentifier();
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
        } catch (\Throwable $e) { if ($this->isWizardCancellation($e)) throw $e;
            $this->error($e instanceof GroupsException ? str_replace('-', ' ', $e->reason) : 'Operazione non completata. Verificare prerequisiti, consensi HOST e istruzioni in ADMINISTRATION_API.md.');

            return self::FAILURE;
        }
    }

    private function passwordFor(string $label, bool $bootstrap = false, bool &$temporary = false): string
    {
        $adapter = app(\MyVueFramework\Users\Contracts\UserAdministration::class);
        $nativeBootstrap = $bootstrap && $adapter instanceof \MyVueFramework\Users\EloquentUserAdministration;
        $development = $nativeBootstrap && app()->environment(['local','development'])
            && config('myvue-framework.administration.bootstrap_new_allowed') === true;
        while (true) {
            $temporary = false;
            $rules = $nativeBootstrap ? $adapter->bootstrapPasswordRules() : ($bootstrap ? ['required','string',\Illuminate\Validation\Rules\Password::defaults()] : ['required','string','min:12',\Illuminate\Validation\Rules\Password::defaults()]);
            $password = $this->askValidated($label, null, static function ($value) use ($development,$adapter,$rules) {
                try { \Illuminate\Support\Facades\Validator::make(['password'=>$value], ['password'=>$rules])->validate(); }
                catch (ValidationException) {
                    if (!$development || \Illuminate\Support\Facades\Validator::make(['password'=>$value], ['password'=>$adapter->bootstrapPasswordRules(true)])->fails()) {
                        throw new \InvalidArgumentException('La password non rispetta la lunghezza minima o i requisiti configurati dall’HOST. Reinserire la password.');
                    }
                }
                return $value;
            }, true);
            if ($development && \Illuminate\Support\Facades\Validator::make(['password'=>$password], ['password'=>$rules])->fails()) {
                $this->warn('ATTENZIONE: la password inserita è poco sicura.');
                $this->newLine();
                if (!$this->confirm('Utilizzare comunque questa password temporanea?', false)) { unset($password); continue; }
                $temporary = true;
            }
            $confirmation = $this->secret('Ripeti la password', false);
            if (is_string($confirmation) && hash_equals($password, $confirmation)) return $password;
            unset($password, $confirmation);
            $this->error('Le password non coincidono. Reinserire la password e la relativa conferma; gli altri dati sono conservati.');
        }
    }

    private function existingUser(string $question, ?string $option = null, ?callable $check = null)
    {
        $validate = function ($value) use ($check) {
            $user = app(GroupsService::class)->users->find(trim((string)$value));
            if (!$user) throw new \InvalidArgumentException('L’ID non corrisponde a un account esistente. Inserire un altro ID.');
            if ($check) $check($user);
            return $user;
        };
        if ($option !== null && $option !== '') {
            try { return $validate($option); }
            catch (\InvalidArgumentException $error) { $this->error($error->getMessage()); }
        }
        return $this->askValidated($question, null, $validate);
    }

    private function accountField(string $kind, string $field, array $fields, array $reserved)
    {
        $adapter = app(\MyVueFramework\Users\Contracts\UserAdministration::class);
        if (!is_callable([$adapter,'validateDraft'])) throw new SetupException('L’adapter utenti HOST deve esporre validateDraft(array): array, senza scritture, per validare i campi del wizard. Usare la procedura sicura HOST finché questa integrazione manca.');
        $definition = config('myvue-framework.users.fields.'.$field, []);
        $identifiers = app(\MyVueFramework\Auth\LoginIdentifiers::class);
        $default = $fields[$field] ?? (in_array($field, ['name',$identifiers->column('username')], true) ? $kind : ($field === $identifiers->column('email') ? $kind.'@local.it' : null));
        return $this->askValidated(($definition['label'] ?? $field).' per '.$kind, $default, function ($value) use ($adapter,$fields,$field,$reserved,$identifiers) {
            try { $valid = $adapter->validateDraft(array_replace($fields, [$field=>$value])); }
            catch (ValidationException $error) {
                $failed = $error->validator->failed()[$field] ?? [];
                $message = match (true) {
                    isset($failed['Unique']) => 'Il valore è già utilizzato da un account esistente. Inserire un identificativo differente.',
                    isset($failed['Required']) => 'Il campo è obbligatorio: inserire un valore.',
                    isset($failed['Email']) => 'Inserire un indirizzo email valido.',
                    isset($failed['String']) => 'Inserire un valore testuale.',
                    isset($failed['Regex']) => 'Il formato non è valido: verificare spazi, caratteri di controllo e regole del campo.',
                    isset($failed['Max']) => 'Il valore supera il limite massimo previsto: '.implode(', ', $failed['Max']).'.',
                    isset($failed['Min']) => 'Il valore non raggiunge il minimo previsto: '.implode(', ', $failed['Min']).'.',
                    default => 'Valore non conforme o identificativo non disponibile: verificare le regole del campo e le collisioni tra username ed email.',
                };
                throw new \InvalidArgumentException($message);
            }
            $value = $valid[$field] ?? $value;
            if (in_array($field, array_values($identifiers->columns()), true)) {
                foreach ($identifiers->columns() as $column) {
                    if (isset($reserved[$column]) && is_string($value) && strcasecmp($value,(string)$reserved[$column])===0) throw new \InvalidArgumentException('Identificativo già utilizzato dall’altro account iniziale. Inserire un valore distinto.');
                }
            }
            return $value;
        });
    }

    private function repairAccount(string $kind, array $account, array $reserved, bool &$repaired): array
    {
        $adapter = app(\MyVueFramework\Users\Contracts\UserAdministration::class);
        try { $adapter->validateDraft($account['fields']); }
        catch (ValidationException $error) {
            $invalidFields = array_keys($error->errors());
            foreach ($invalidFields as $field) {
                if (!array_key_exists($field,$account['fields'])) continue;
                $context = $account['fields'];
                foreach ($invalidFields as $other) if ($other !== $field) unset($context[$other]);
                $this->error('Campo non più valido per '.$kind.': '.$field.'. Verificare formato e disponibilità.');
                $account['fields'][$field]=$this->accountField($kind,$field,$context,$reserved); $repaired=true;
            }
        }
        $columns = app(\MyVueFramework\Auth\LoginIdentifiers::class)->columns();
        foreach ($columns as $field) {
            foreach ($columns as $other) {
                if (!isset($reserved[$other],$account['fields'][$field]) || strcasecmp((string)$reserved[$other],(string)$account['fields'][$field])!==0) continue;
                $this->error('Identificativo in conflitto con l’altro account iniziale.');
                $account['fields'][$field]=$this->accountField($kind,$field,$account['fields'],$reserved); $repaired=true; break;
            }
        }
        $rules = $adapter instanceof \MyVueFramework\Users\EloquentUserAdministration
            ? $adapter->bootstrapPasswordRules(($account['temporary_password'] ?? false) === true)
            : ['required','string',\Illuminate\Validation\Rules\Password::defaults()];
        try { \Illuminate\Support\Facades\Validator::make(['password'=>$account['password']], ['password'=>$rules])->validate(); }
        catch (ValidationException) {
            $temporary=false; $account['password']=$this->passwordFor('Password per '.$kind, true, $temporary);
            $account['temporary_password']=$temporary; $repaired=true;
        }
        return $account;
    }

    private function account(string $kind, array $reserved = []): array
    {
        $fields = [];
        foreach (app(\MyVueFramework\Users\Contracts\UserAdministration::class)->capabilities()['edit'] as $field) {
            $fields[$field] = $this->accountField($kind, $field, $fields, $reserved);
        }
        $this->line('Per account amministrativi: raccomandati password robusta e unica, e 2FA dopo il primo accesso.');
        $temporary=false; $password=$this->passwordFor('Password per '.$kind, true, $temporary);
        return ['fields'=>$fields, 'password'=>$password, 'temporary_password'=>$temporary];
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
            $this->info('Profilo esistente conservato. Nessuna personalizzazione modificata.');
            $profileSettings = config('myvue-administration', []);
            $savedModules = $profileSettings['installation_modules'] ?? [];
            if ($this->option('installer-stage')) return self::SUCCESS;
            if (is_array($savedModules) && $savedModules) $this->showInstallInstructions($profileSettings['scenario'] ?? $scenario, $savedModules);
            else $this->cliText('Il profilo storico non conserva la selezione originale dei moduli. Consultare myvue:status e il piano già approvato; nessun modulo viene dedotto automaticamente.');
            return self::SUCCESS;
        }
        if (! $this->input->isInteractive() && ! $this->option('dry-run')) {
            throw new SetupException('La preparazione richiede consenso interattivo.');
        }
        $name = $this->option('dry-run') ? config('app.name') : $this->askValidated('Nome dell’applicativo', config('app.name'), function ($value) { if (!is_string($value) || trim($value)==='') throw new \InvalidArgumentException('Inserire un nome non vuoto per l’applicativo.'); return trim($value); });
        $mode = 'LOCAL';
        if (!$this->option('dry-run')) {
            $this->cliHeading('MODALITÀ DI AUTENTICAZIONE');
            $mode = ['1' => 'LOCAL', '2' => 'LDAP', '3' => 'hybrid'][$this->cliMenu(
                [1 => 'LOCAL', 2 => 'LDAP', 3 => 'HYBRID'], '1',
                [1 => 'Autenticazione mediante utenti locali.', 2 => 'Autenticazione mediante directory LDAP; accesso amministrativo LOCAL configurabile.', 3 => 'Utenti locali e LDAP, con precedenza delle identità locali.'],
                ['LOCAL' => '1', 'LDAP' => '2', 'HYBRID' => '3'])];
        }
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
        if($mode==='hybrid'&&!in_array('auth',$modules,true))$modules[]='auth';
        if(in_array($mode,['LDAP','hybrid'],true))$modules[]='ldap';
        if(!$this->option('dry-run')){ $optional=$this->choice('Moduli opzionali (selezione multipla, configurabili anche in seguito)',['none','audit','files','documentazione','pdf','digital_sign'],'none',null,true);$modules=array_values(array_unique(array_merge($modules,array_diff($optional,['none'])))); }
        if ($mode === 'hybrid') {
            if (!$this->confirm('Adottare i flussi nativi Fortify di MyAuth per HYBRID?', true)) {
                throw new SetupException('Opt-in Fortify non confermato: HYBRID richiede MyAuth gestito. Nessun profilo creato.');
            }
            $managed = true;
        } else {
            $managed = $scenario === 'new' && ($mode === 'LDAP' || (! $this->option('dry-run') && $this->confirm('Adottare i flussi nativi Fortify di MyAuth? Solo NEW: nessuna autenticazione HOST esistente sarà sostituita.', true)));
        }
        if ($managed && ! $this->option('dry-run') && ! $this->confirm('Confermi un lifecycle PHP isolato per richiesta e la proprietà esclusiva MyAuth di callback e rotte Fortify?', false)) {
            throw new SetupException('Opt-in Fortify non confermato.');
        }
        if ($managed) {
            $modules[] = 'auth_managed';
        }
        $this->cliHeading('RIEPILOGO DELLA CONFIGURAZIONE');
        $this->cliText('Nome applicativo       : '.$name);
        $this->cliText('Autenticazione         : '.strtoupper($mode));
        $this->cliText('Tema                   : '.$theme);
        $this->cliText('Gestione sessione      : '.($session ? 'Sì' : 'No'));
        $this->cliText('Posta elettronica      : '.($mail ? 'Sì' : 'No'));
        $this->cliText('MyAuth gestito/Fortify : '.($managed ? 'Sì' : 'No'));
        $this->cliText('Moduli selezionati     : '.implode(', ', $modules));
        if (in_array($mode, ['LDAP','hybrid'], true)) {
            $this->cliText($scenario === 'new'
                ? 'Il bootstrap degli account è LOCAL. La modalità richiesta sarà proposta dopo la creazione degli account. Configurare directory, resolver e TLS prima del login LDAP.'
                : 'Nessun account iniziale negli EXISTING. Verificare identità, mapping e prerogative HOST prima del cambio di modalità in MyConfig.');
        }
        $settings = ['scenario' => $scenario, 'application_name' => $name, 'requested_auth_mode' => $mode,
            'installation_modules' => $modules,
            'framework' => ['administration' => ['console_writes' => true, 'bootstrap_new_allowed' => $scenario === 'new'],
                'users' => ['allow_create' => $scenario === 'new', 'default_mode' => $scenario === 'new' ? 'LOCAL' : 'UNKNOWN'],
                'groups' => ['console_writes' => true, 'bootstrap_allowed' => $scenario === 'new'], 'config' => ['console_writes' => true]],
            'preferences' => ['theme.active' => $theme, 'layout.show_session_timeout' => $session]];
        if ($managed) {
            $settings['framework']['auth']['managed'] = ['request_isolated' => true, 'page' => 'MyVue/Auth'];
            $settings['framework']['users']['password_broker'] = 'myvue-local';
        }
        $content = "<?php\n/** Profilo HOST generato — 0.2.0 — 2026-12-11. Nessun segreto. Personalizzabile; i valori HOST espliciti prevalgono. */\nreturn ".var_export($settings, true).";\n";
        $operation = $files->operation($profile, $content, 'Profilo amministrativo nativo Laravel, solo se assente.', true);
        if ($this->output->isVerbose()) $this->cliText($profile.' : '.$operation['status']);
        $this->cliHeading('SALVATAGGIO DEL PROFILO');
        $this->cliText('Sì: salva le impostazioni selezionate. No: termina senza salvare. Nessuna dipendenza, migration, attivazione o creazione di account in questa fase.');
        if ($this->option('dry-run')) {
            $this->info('DRY-RUN: nessun file o account creato.');
            $this->showInstallInstructions($scenario, $modules);
            return self::SUCCESS;
        }
        if (!$this->confirm('Salvare la configurazione iniziale?', false)) return $this->option('installer-stage') ? 130 : self::SUCCESS;
        $result = $files->apply([$operation])[0];
        if ($result['status'] === 'BLOCKED') {
            throw new SetupException('Profilo non scritto.');
        }
        if (app()->configurationIsCached()) {
            $this->call('config:clear');
        }
        $this->info('Profilo creato. Nessuna dipendenza o tabella modificata.');
        if (!$this->option('installer-stage')) $this->showInstallInstructions($scenario, $modules);

        return self::SUCCESS;
    }

    /** Ripropone esclusivamente moduli realmente salvati; non esegue il comando. */
    private function showInstallInstructions(string $scenario, array $modules): void
    {
        $catalog = app(\MyVueFramework\Services\Installer\DependencyCatalog::class);
        if (!in_array($scenario, ['new','existing'], true) || !$modules || !array_is_list($modules)
            || array_filter($modules, fn ($m) => !is_string($m) || !preg_match('/^[a-z][a-z0-9_]*$/D', $m) || !isset($catalog->modules()[$m]))) {
            $this->warn('Selezione salvata non valida: consultare il piano prima di installare.'); return;
        }
        $command = 'php artisan myvue:install --scenario='.$scenario.' --modules='.implode(',', $modules).' --bootstrap=yes --frontend=yes --migrations --no-build';
        $this->cliHeading('PASSO SUCCESSIVO');
        $this->cliText('Aprire un nuovo processo PHP per l’installazione. Le migration richiedono consenso separato. Per simulare, aggiungere --dry-run.');
        // Comando copiabile integro, non spezzato in righe non eseguibili.
        $this->line($command);
        $this->cliText('Dopo l’installazione: php artisan myvue:setup configure'.($scenario === 'new' ? '; poi php artisan myvue:setup accounts.' : '.'));
    }

}
