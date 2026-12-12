<?php
/**
 * File: src/Config/Console/ConfigCommand.php
 * Versione componente: 0.4.0 — Aggiornamento: 2026-12-11
 * CLI e installer comune. --customize: menu numerati, titoli/valori correnti, dettaglio e scelte dirette,
 * draft RAM navigabile, riepilogo precedente/nuovo e conferma finale anche con --yes.
 * --dry-run valida senza salvare; motore, revisioni e comandi non interattivi invariati.
 * Identità CLI esplicita solo in local/development, se non già definita dall'HOST e con entrambi i consensi console.
 * Preverifica dei permessi strutturali; guardie del motore e CAS invariati. Nessuna migration implicita.
 * Export esclusivo 0600, niente overwrite.
 */
namespace MyVueFramework\Config\Console;

use Illuminate\Console\Command;
use MyVueFramework\Config\{MyConfigService, ConfigContext, ConfigException};

final class ConfigCommand extends Command
{
    use \MyVueFramework\Console\Concerns\ConfirmsInItalian;

    protected $signature = 'myvue:config
        {--changes-json= : Batch JSON facoltativo per correggere valori durante --activate-catalog}
        {--activate-catalog : Attiva esplicitamente uno schema aggiornato dopo validazione}
        {--customize : Personalizzazione interattiva per categoria}
        {--list : Elenca valori pubblici e provenienza}
        {--get= : Legge una chiave}
        {--set= : Modifica una chiave}
        {--value-json= : Valore JSON tipizzato per --set}
        {--reset=* : Ripristina le chiavi indicate, opzione ripetibile}
        {--export= : Scrive un nuovo file JSON privato}
        {--import= : Importa un file JSON versionato}
        {--revision= : Revisione attesa, obbligatoria fuori da --customize}
        {--dry-run : Anteprima senza scritture, export compreso}
        {--yes : Conferma le modifiche dirette; --customize richiede comunque la conferma finale}';
    protected $description = 'Legge e personalizza MyConfig attraverso il servizio condiviso';

    private bool $sessionActorSelectionAllowed = false;

    public function handle(MyConfigService $service): int
    {
        try {
            $modes = array_filter(['activate-catalog', 'customize', 'list', 'get', 'set', 'reset', 'export', 'import'], fn ($name) => (bool) $this->option($name));
            if (count($modes) > 1) throw new ConfigException('conflicting-options');
            $mode = $modes ? reset($modes) : 'list';
            if ($this->option('changes-json') !== null && $mode !== 'activate-catalog') throw new ConfigException('conflicting-options');
            if ($this->option('dry-run')) $service->snapshot(false);
            $context = ConfigContext::console();
            if ($mode === 'list') {
                $snapshot = $service->publicSnapshot();
                if ($service->snapshot()['catalogMismatch']) $this->warn('Schema catalogo cambiato: valutare --activate-catalog --dry-run con questa revisione, dopo il drain dei vecchi worker.');
                $this->line('Stato: '.$snapshot['status'].'; revisione: '.($snapshot['revision'] ?? 'non disponibile'));
                $this->table(['Key', 'Valore JSON', 'Provenienza'], array_map(fn ($key) => [$key, json_encode($snapshot['values'][$key]), $snapshot['sources'][$key]], array_keys($snapshot['values'])));
                return self::SUCCESS;
            }
            if ($mode === 'get') { $this->line(json_encode($service->describe($this->option('get')), JSON_THROW_ON_ERROR)); return self::SUCCESS; }
            if ($mode === 'export') {
                $document = $service->export($context);
                if ($this->option('dry-run')) { $this->line('DRY-RUN: export validato, nessun file creato.'); return self::SUCCESS; }
                $mask = umask(0077);
                try { $file = @fopen($this->option('export'), 'x'); } finally { umask($mask); }
                if (!$file) throw new ConfigException('export-file-exists-or-unwritable');
                try {
                    if ((fstat($file)['mode'] & 0777) !== 0600) throw new ConfigException('private-export-unavailable');
                    $json = json_encode($document, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n";
                    if (fwrite($file, $json) !== strlen($json)) throw new ConfigException('export-write-failed');
                } finally { fclose($file); }
                $this->info('Export creato con permessi privati.'); return self::SUCCESS;
            }
            if ($mode === 'customize') {
                $previousActor = config('myvue-framework.groups.console_actor');
                // Stesso modello console fidata di myvue:groups; mai negli installer, in produzione
                // o in sostituzione di un'identità esplicitamente imposta dall'HOST.
                $this->sessionActorSelectionAllowed = $context->channel === 'cli'
                    && app()->environment(['local', 'development'])
                    && ($previousActor === null || $previousActor === '');
                try { return $this->customize($service, $context); }
                finally {
                    config(['myvue-framework.groups.console_actor' => $previousActor]);
                    $this->sessionActorSelectionAllowed = false;
                    if (app()->resolved(\MyVueFramework\Groups\GroupsService::class)) app(\MyVueFramework\Groups\GroupsService::class)->clear();
                }
            }
            $revision = $this->option('revision');
            if (!is_string($revision) || $revision === '') throw new ConfigException('revision-required', 428);
            if ($mode === 'activate-catalog') {
                $changes = json_decode($this->option('changes-json') ?? '[]', true, 512, JSON_THROW_ON_ERROR);
                if (!is_array($changes)) throw new ConfigException('invalid-batch');
                $plan = $service->activateCatalog($revision, $context, true, $changes);
                $this->showPlan($plan);
                $this->line($plan['catalogActivation'] ? 'Nuovo schema validato; i vecchi writer saranno esclusi dall’attivazione.' : 'Catalogo già attivo.');
                if (($plan['catalogActivation'] || $plan['changes']) && $this->confirmed()) $service->activateCatalog($revision, $context, false, $changes);
                return self::SUCCESS;
            }
            if ($mode === 'import') {
                $context->authorize('import');
                $limit = config('myvue-framework.config.max_import_bytes', 1048576);
                $file = @fopen($this->option('import'), 'rb');
                if (!$file) throw new ConfigException('import-unreadable');
                try { $json = stream_get_contents($file, $limit + 1); } finally { fclose($file); }
                if ($json === false || strlen($json) > $limit) throw new ConfigException('payload-too-large', 413);
                $document = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
                if (!is_array($document)) throw new ConfigException('invalid-import');
                $plan = $service->import($document, $revision, $context, true);
                $changes = $document['changes'];
            } else {
                $changes = $mode === 'reset' ? array_map(fn ($key) => ['key' => $key, 'op' => 'reset'], $this->option('reset'))
                    : [['key' => $this->option('set'), 'op' => 'set', 'value' => json_decode($this->option('value-json') ?? '', true, 512, JSON_THROW_ON_ERROR)]];
                $plan = $service->preview($changes, $revision, $context);
            }
            $this->showPlan($plan);
            if (!$this->confirmed()) return self::SUCCESS;
            $result = $mode === 'import' ? $service->import($document, $revision, $context, false) : $service->apply($changes, $revision, $context);
            $this->info('Configurazione aggiornata; revisione '.$result['token']); return self::SUCCESS;
        } catch (ConfigException $error) {
            if ($this->option('customize')) $this->interactiveError($error);
            else $this->error($error->getMessage());
            if ($error->httpStatus === 503 && !$this->option('customize')) $this->line('Verificare attivazione, schema e connessione HOST. Nessuna migration eseguita automaticamente.');
            return self::FAILURE;
        } catch (\JsonException) { $this->error('JSON non valido. Nessun valore registrato.'); return self::INVALID; }
        catch (\Throwable $wizardError) { if ($this->isWizardCancellation($wizardError)) throw $wizardError; $this->error('Operazione MyConfig non completata; dettagli riservati omessi.'); return self::FAILURE; }
    }

    private function confirmed(): bool
    {
        if ($this->option('dry-run')) { $this->line('DRY-RUN: nessuna scrittura.'); return false; }
        if ($this->option('yes')) return true;
        return $this->input->isInteractive() && $this->confirm('Applicare il batch MyConfig mostrato?', false);
    }

    private function showPlan(array $plan): void
    {
        $this->table(['Key', 'Operazione', 'Nuovo valore JSON'], array_map(fn ($c) => [$c['key'], $c['op'], $c['op'] === 'set' ? json_encode($c['value']) : 'baseline HOST/Package'], $plan['changes']));
    }

    private function customize(MyConfigService $service, ConfigContext $context): int
    {
        $context->authorize('manage');
        if (!$this->input->isInteractive()) throw new ConfigException('interactive-required');
        $service->invalidate();
        $snapshot = $service->snapshot(false);
        if ($snapshot['status'] !== 'ready') throw new ConfigException('storage-unavailable', 503);
        $definitions = $service->catalog();
        $changes = []; $defaults = [];
        foreach ($definitions as $key => $definition) $defaults[$key] = $service->describe($key)['baseline'];
        $categories = array_values(array_unique(array_column($definitions, 'category'))); sort($categories);
        $categoryNames = ['Auth' => 'Autenticazione', 'Components' => 'Componenti', 'Files' => 'File',
            'Layout' => 'Layout', 'Modal' => 'Finestre di dialogo', 'Notifications' => 'Notifiche',
            'Session' => 'Sessione', 'Theme' => 'Tema', 'Mail' => 'Posta elettronica', 'Pages' => 'Pagine'];
        // Solo una classificazione di presentazione: nessun parametro viene rimosso dal catalogo.
        $moduleCatalog = app(\MyVueFramework\Services\Installer\DependencyCatalog::class);
        $knownModules = $moduleCatalog->modules(); $activeModules = $moduleCatalog->active();
        $inactive = [];
        foreach ($categories as $category) {
            $entries = array_filter($definitions, fn ($d) => $d['category'] === $category);
            $inactive[$category] = $entries && !array_filter($entries, function ($definition) use ($knownModules, $activeModules) {
                $modules = $definition['administration']['modules'] ?? [];
                if (!$modules) return true;
                foreach ($modules as $module) {
                    if (!isset($knownModules[$module]) || !$knownModules[$module]['config'] || in_array($module, $activeModules, true)) return true;
                }
                return false;
            });
        }
        $showAll = false;
        $this->cliHeading('MyVueFramework - Configurazione applicativa');
        $this->cliText('Le modifiche restano in attesa fino al salvataggio finale. I valori predefiniti comprendono le impostazioni HOST. Le modifiche concorrenti non vengono sovrascritte.');
        if ($this->option('dry-run')) $this->cliText('SIMULAZIONE: nessuna modifica verrà salvata.');
        while (true) {
            $this->cliHeading('CATEGORIE');
            $this->cliText('Modifiche in attesa: '.count($changes));
            if (config('myvue-framework.groups.enabled')) $this->cliText('Operatore console: '.$this->consoleActorStatus());
            $visible = array_values(array_filter($categories, fn ($category) => $showAll || !$inactive[$category]));
            $menu = [];
            foreach ($visible as $i => $category) {
                $count = count(array_filter($changes, fn ($c) => $definitions[$c['key']]['category'] === $category));
                $menu[$i+1] = ($categoryNames[$category] ?? $category).($inactive[$category] ? ' [moduli associati non attivi]' : '').($count ? ' ['.$count.' in attesa]' : '');
            }
            if (in_array(true, $inactive, true)) $menu['A'] = $showAll ? 'Mostra solo le categorie pertinenti' : 'Mostra anche i moduli non attivi';
            if (config('myvue-framework.groups.enabled')) $menu['O'] = 'Operatore DEVELOPER della console';
            $menu['S'] = 'Riepilogo e salvataggio';
            $menu[0] = 'Esci dal configuratore';
            $selection = $this->cliMenu($menu);
            if ($selection === 'A') { $showAll = !$showAll; continue; }
            if ($selection === 'O') { $this->chooseConsoleActor(); continue; }
            if ($selection === '0') {
                if ($changes && !$this->confirm('Scartare tutte le modifiche in attesa e uscire?', false)) continue;
                $this->info('Configuratore chiuso. Nessuna modifica salvata.'); return self::SUCCESS;
            }
            if ($selection === 'S') {
                if (!$changes) { $this->line('Non ci sono modifiche da salvare.'); continue; }
                try {
                    if (config('myvue-framework.groups.enabled')) app(\MyVueFramework\Groups\GroupsService::class)->clear();
                    $plan = $service->preview(array_values($changes), $snapshot['revision'], $context);
                    $this->cliHeading('RIEPILOGO DELLE MODIFICHE');
                    $this->showInteractiveChanges(array_column($plan['changes'], null, 'key'), $snapshot['values'], $defaults, $definitions);
                    if (!$plan['changes']) { $this->info('I valori scelti coincidono già con quelli salvati. Nessuna scrittura necessaria.'); return self::SUCCESS; }
                    if ($this->option('dry-run')) { $this->info('Anteprima completata: modifiche valide. Nessun dato salvato (--dry-run).'); return self::SUCCESS; }
                    // Anche --yes non sostituisce la conferma finale del percorso interattivo.
                    if (!$this->confirm('Salvare definitivamente tutte le modifiche del riepilogo?', false)) {
                        $this->line('Salvataggio non eseguito. Le modifiche restano in attesa.'); continue;
                    }
                    $result = $service->apply(array_values($changes), $snapshot['revision'], $context);
                    $this->info($result['changed'] ? 'Modifiche salvate correttamente.' : 'I valori erano già aggiornati. Nessuna modifica necessaria.');
                    if ($this->output->isVerbose()) $this->cliText('Revisione: '.$result['token']); return self::SUCCESS;
                } catch (ConfigException $error) {
                    $this->interactiveError($error);
                    $this->line('Nessuna modifica di questa operazione è stata salvata. Le scelte restano in attesa.');
                    continue;
                }
            }
            $category = $visible[(int)$selection-1];
            $keys = $this->interactiveKeys($category, $definitions);
            while (true) {
                $this->cliHeading(mb_strtoupper($categoryNames[$category] ?? $category, 'UTF-8'));
                if ($inactive[$category]) $this->cliText('I moduli associati nel catalogo non sono attivi. Le impostazioni restano consultabili; la loro efficacia dipende dai prerequisiti HOST.');
                $menu = [];
                $titles = array_map(fn ($key) => $this->interactiveTitle($definitions[$key]), $keys);
                $labelWidth = min(45, max(array_map('mb_strwidth', $titles)));
                foreach ($keys as $i => $key) {
                    $definition = $definitions[$key];
                    $value = $this->draftValue($key, $changes, $snapshot['values'], $defaults);
                    $title = $titles[$i];
                    $suffix = isset($changes[$key]) ? ' [in attesa]' : '';
                    if ($key === 'auth.local_admin_enabled' && $this->draftValue('auth.mode', $changes, $snapshot['values'], $defaults) !== 'LDAP') $suffix .= ' [solo LDAP]';
                    $menu[$i+1] = $title.str_repeat(' ', max(0, $labelWidth - mb_strwidth($title))).' : '.$this->interactiveValue($value, $definition).$suffix;
                }
                $menu[0] = 'Indietro';
                $selection = $this->cliMenu($menu);
                if ($selection === '0') break;
                $key = $keys[(int)$selection-1];
                $this->editInteractiveParameter($service, $key, $definitions[$key], $snapshot, $defaults, $changes);
            }
        }
    }

    private function interactiveKeys(string $category, array $definitions): array
    {
        $keys = array_keys(array_filter($definitions, fn ($d) => $d['category'] === $category));
        // Priorità di navigazione, non modifica del catalogo/schema.
        $priority = match ($category) {
            'Auth' => ['auth.mode', 'auth.login_identifier', 'auth.local_admin_enabled', 'auth.login_timeout_ms',
                'auth.registration', 'auth.email_verification', 'auth.password_change', 'auth.password_reset', 'auth.remember', 'auth.two_factor'],
            'Theme' => ['theme.active', 'theme.profile', 'theme.personal_enabled', 'theme.button_variant', 'theme.badge_color'],
            'Session' => ['session.lifetime_minutes', 'session.warning_below_seconds', 'session.poll_interval_ms'],
            default => [],
        };
        return array_values(array_merge(array_intersect($priority, $keys), array_diff($keys, $priority)));
    }

    /** Stessa selezione delle chiavi protette di MyConfigService::prepareAuthorized(). */
    private function isStructuralKey(string $key): bool
    {
        return str_starts_with($key, 'administration.admin.') || (config('myvue-framework.groups.enabled')
            && in_array($key, \MyVueFramework\Groups\GroupsService::developerKeys(), true));
    }

    /** Soltanto letture; le autorizzazioni definitive rimangono nel motore. */
    private function structuralBlock(): ?string
    {
        if (!config('myvue-framework.groups.enabled')) return 'MyGroups non attivo.';
        if (!config('myvue-framework.groups.console_writes')) return 'Scritture console MyGroups non autorizzate dall’applicazione HOST.';
        try {
            $groups = app(\MyVueFramework\Groups\GroupsService::class);
            if (!$groups->ready()) return 'Schema o adapter MyGroups non pronti. Consultare myvue:doctor.';
            $id = config('myvue-framework.groups.console_actor');
            if ($id === null || $id === '') return 'Nessun operatore DEVELOPER definito per la console.';
            if (!is_string($id) && !is_int($id)) return 'Identità console HOST non valida.';
            $groups->clear();
            $groups->authorize($groups->users->find((string)$id), 'developer');
            return null;
        } catch (\MyVueFramework\Groups\GroupsException $error) {
            return $error->getStatusCode() === 403 ? 'L’identità console configurata non è un DEVELOPER abilitato.' : 'Autorizzazioni MyGroups non verificabili. Consultare myvue:doctor.';
        } catch (\Throwable) { return 'Identità console non verificabile. Consultare myvue:doctor.'; }
    }

    private function consoleActorStatus(): string
    {
        if ($block = $this->structuralBlock()) return $block;
        return 'DEVELOPER, ID '.(string)config('myvue-framework.groups.console_actor');
    }

    private function canChooseConsoleActor(): bool
    {
        $id = config('myvue-framework.groups.console_actor');
        return $this->sessionActorSelectionAllowed && ($id === null || $id === '')
            && config('myvue-framework.groups.enabled') && config('myvue-framework.groups.console_writes')
            && config('myvue-framework.config.console_writes') === true;
    }

    private function chooseConsoleActor(): void
    {
        $this->cliHeading('OPERATORE DEVELOPER DELLA CONSOLE');
        $this->cliText($this->consoleActorStatus());
        if (!$this->canChooseConsoleActor()) {
            $this->cliText('L’identità eventualmente imposta dall’HOST rimane prioritaria. Fuori da local/development occorre configurare groups.console_actor nella configurazione privata HOST. I consensi alle scritture console restano obbligatori.');
            $this->cliMenu([0 => 'Indietro'], '0'); return;
        }
        $groups = app(\MyVueFramework\Groups\GroupsService::class);
        if (!$groups->ready()) { $this->warn('Schema o adapter MyGroups non pronti.'); return; }
        $this->cliText('Solo per questa sessione di sviluppo. L’operatore OS autorizzato dichiara un’identità DEVELOPER esistente, come in myvue:groups --actor. Non è un login web e non assegna privilegi. Nessun file verrà modificato.');
        // Riuso dell'elenco di identità abilitate, già utilizzato per proteggere l'ultimo DEVELOPER.
        try {
            $groups->clear();
            $ids = $groups->privilegedEnabled()['developer'];
            $choices = []; $selectable = [];
            foreach ($ids as $id) {
                $user = $groups->users->find((string)$id);
                if (!$user || !$groups->isDeveloper($user)) continue;
                $index = count($selectable) + 1;
                $selectable[$index] = (string)$id;
                $choices[$index] = ($groups->users->describe($user)['label'] ?? $id).' (ID '.$id.')';
            }
        } catch (\Throwable) { $this->warn('Elenco DEVELOPER non verificabile. Consultare myvue:doctor.'); return; }
        if (!$selectable) { $this->warn('Nessun DEVELOPER abilitato disponibile.'); return; }
        $choices[0] = 'Indietro';
        $choice = $this->cliMenu($choices, '0');
        if ($choice === '0') return;
        $id = $selectable[(int)$choice];
        $user = $groups->users->find($id);
        $groups->clear();
        if (!$user || !$groups->isDeveloper($user)) { $this->warn('Identità non più disponibile o autorizzata.'); return; }
        $this->cliText('Identità: '.($groups->users->describe($user)['label'] ?? $id).' (ID '.$id.')');
        if (!$this->confirm('Usare questo operatore soltanto nel configuratore corrente?', false)) return;
        config(['myvue-framework.groups.console_actor' => $id]);
        $this->info('Operatore console selezionato. Nessuna assegnazione di privilegi o modifica permanente.');
    }

    private function interactiveTitle(array $definition): string
    {
        return $definition['title'] ?? $definition['description'];
    }

    private function draftValue(string $key, array $changes, array $previous, array $defaults): mixed
    {
        return isset($changes[$key]) ? ($changes[$key]['op'] === 'reset' ? $defaults[$key] : $changes[$key]['value']) : $previous[$key];
    }

    private function editInteractiveParameter(MyConfigService $service, string $key, array $definition, array $snapshot, array $defaults, array &$changes): void
    {
        $title = $this->interactiveTitle($definition);
        $this->cliHeading($title);
        if ($definition['description'] !== $title) { $this->cliText($definition['description']); $this->newLine(); }
        $this->cliText('Valore salvato     : '.$this->interactiveValue($snapshot['values'][$key], $definition));
        $this->cliText('Valore predefinito : '.$this->interactiveValue($defaults[$key], $definition));
        $this->cliText('Provenienza        : '.$this->interactiveSource($snapshot['sources'][$key]));
        $current = $this->draftValue($key, $changes, $snapshot['values'], $defaults);
        if (isset($changes[$key])) $this->cliText('In attesa          : '.$this->interactiveValue($current, $definition));
        if ($unit = $this->numericUnit($definition)) $this->cliText('Unità di input     : '.$unit);
        if (!empty($definition['apply_mode'])) $this->cliText('Efficacia          : '.$definition['apply_mode']);
        if ($key === 'auth.local_admin_enabled' && $this->draftValue('auth.mode', $changes, $snapshot['values'], $defaults) !== 'LDAP') $this->cliText('Non applicabile alla modalità scelta; il valore resta disponibile per LDAP.');
        if ($this->output->isVerbose()) {
            $this->cliText('Chiave: '.$key);
            $this->cliText('Valori ammessi: '.$this->interactiveAllowed($definition));
        }
        if ($this->output->isVeryVerbose() && !empty($definition['tooltip']) && $definition['tooltip'] !== $definition['description']) $this->cliText($definition['tooltip']);
        if ($this->output->isDebug() && !empty($definition['examples'])) foreach ($definition['examples'] as $example) $this->cliText('Esempio: '.$example);
        $this->newLine();
        if (!$definition['admin_writable'] || $snapshot['sources'][$key] === 'host-locked'
            || ($key === 'session.lifetime_minutes' && !$service->ttlSupported())) {
            $this->warn('Parametro in sola lettura per le impostazioni HOST.');
            $this->cliMenu([0 => 'Indietro'], '0'); return;
        }
        // Non far preparare una modifica strutturale se già sappiamo che l'attore non è autorizzato.
        while ($this->isStructuralKey($key) && ($block = $this->structuralBlock())) {
            $this->cliText('Sola consultazione: '.$block);
            $this->cliText('Valori ammessi: '.$this->interactiveAllowed($definition));
            $options = [];
            if ($this->canChooseConsoleActor()) $options['O'] = 'Seleziona operatore DEVELOPER per questa sessione';
            else $this->cliText('Verificare il consenso console e groups.console_actor nella configurazione privata HOST.');
            if (isset($changes[$key])) $options['D'] = 'Rimuovi la modifica in attesa';
            $options[0] = 'Indietro';
            $choice = $this->cliMenu($options, '0');
            if ($choice === '0') return;
            if ($choice === 'D') { unset($changes[$key]); return; }
            $this->chooseConsoleActor();
            $this->cliHeading($title);
            $this->cliText('Valore salvato: '.$this->interactiveValue($snapshot['values'][$key], $definition));
            if (isset($changes[$key])) $this->cliText('In attesa: '.$this->interactiveValue($current, $definition));
        }
        $values = $definition['type'] === 'boolean' ? [true, false] : ($definition['rules']['enum'] ?? null);
        $menu = []; $details = [];
        if ($values !== null) {
            foreach ($values as $i => $value) {
                $menu[$i+1] = $this->interactiveValue($value, $definition)
                    .($value === $snapshot['values'][$key] ? ' [SALVATO]' : '')
                    .(isset($changes[$key]) && $value === $current ? ' [IN ATTESA]' : '');
                if (is_string($value) && isset($definition['option_descriptions'][$value])) $details[$i+1] = $definition['option_descriptions'][$value];
            }
        } else {
            $this->cliText('Valori ammessi: '.$this->interactiveAllowed($definition));
            $menu[1] = 'Modifica valore';
        }
        $menu['R'] = 'Ripristina valore predefinito';
        if (isset($changes[$key])) $menu['D'] = 'Rimuovi la modifica in attesa';
        $menu[0] = 'Indietro';
        while (true) {
            $selection = $this->cliMenu($menu, '0', $details);
            if ($selection === '0') return;
            if ($selection === 'D') {
                unset($changes[$key]);
                $this->info('Rimossa solo la modifica di questo parametro.');
                return;
            }
            $candidate = $changes;
            if ($selection === 'R') $candidate[$key] = ['key' => $key, 'op' => 'reset'];
            else {
                if ($values !== null) $value = $values[(int)$selection-1];
                else {
                    $this->cliText('Inserire il nuovo valore; /annulla torna indietro senza modificare il parametro.');
                    $value = $this->askValidated('Nuovo valore'.(($unit = $this->numericUnit($definition)) ? ' ('.$unit.')' : ''), is_string($current) ? $current : json_encode($current), function ($text) use ($definition, $service, $changes, $key) {
                        if ($text === '/annulla') return $text;
                        $value = $text;
                        if (in_array($definition['type'], ['integer', 'number'], true)) {
                            try { $value = json_decode((string)$text, true, 512, JSON_THROW_ON_ERROR); }
                            catch (\JsonException) { throw new \InvalidArgumentException('Inserire un numero valido, con il punto per i decimali.'); }
                        }
                        $candidate = $changes; $candidate[$key] = ['key'=>$key, 'op'=>'set', 'value'=>$value];
                        try { $service->validate(array_values($candidate)); }
                        catch (ConfigException $error) {
                            if ($error->httpStatus !== 422) throw $error;
                            $this->interactiveError($error);
                            throw new \InvalidArgumentException('Correggere il valore. Le altre modifiche sono conservate.');
                        }
                        return $value;
                    });
                    if ($value === '/annulla') return;
                }
                $candidate[$key] = ['key' => $key, 'op' => 'set', 'value' => $value];
            }
            try { $service->validate(array_values($candidate)); }
            catch (ConfigException $error) { $this->interactiveError($error); continue; }
            $changes = $candidate;
            $this->info('Scelta validata, in attesa di salvataggio.');
            return;
        }
    }

    private function showInteractiveChanges(array $changes, array $previous, array $defaults, array $definitions): void
    {
        if (!$changes) { $this->line('Modifiche in attesa: nessuna.'); return; }
        foreach ($changes as $change) {
            $key = $change['key']; $definition = $definitions[$key];
            $this->cliText($this->interactiveTitle($definition).($change['op'] === 'reset' ? ' (ripristino)' : ''));
            $this->cliText('Prima: '.$this->interactiveValue($previous[$key], $definition), '    ');
            $this->cliText('Dopo : '.$this->interactiveValue($change['op'] === 'reset' ? $defaults[$key] : $change['value'], $definition), '    ');
        }
    }

    private function numericUnit(array $definition): ?string
    {
        $unit = $definition['unit'] ?? null;
        return in_array($definition['type'] ?? null, ['integer', 'number'], true) && is_string($unit) && $unit !== '' && $unit !== '—' ? $unit : null;
    }

    private function interactiveValue(mixed $value, array $definition = []): string
    {
        $display = $this->cliValue($value, $definition['option_labels'] ?? []);
        if ((is_int($value) || is_float($value)) && ($unit = $this->numericUnit($definition))) {
            if ($unit === 'ms' && abs($value) >= 1000) return $this->cliValue($value / 1000).' s ('.$display.' ms)';
            return $display.' '.$unit;
        }
        return $display;
    }

    private function interactiveSource(string $source): string
    {
        return match ($source) {
            'database' => 'Personalizzazione generale salvata',
            'host' => 'Impostazioni dell’applicazione ospitante',
            'host-locked' => 'Imposto dall’applicazione (non modificabile)',
            'package' => 'Valore predefinito del framework',
            default => 'Non disponibile',
        };
    }

    private function interactiveAllowed(array $definition): string
    {
        $rules = $definition['rules'];
        if (isset($rules['enum'])) return implode(', ', array_map(fn ($v) => $this->interactiveValue($v, $definition), $rules['enum']));
        if ($definition['type'] === 'boolean') return 'Sì oppure No';
        $parts = [match ($definition['type']) { 'integer' => 'Numero intero', 'number' => 'Numero (punto per i decimali)', 'CSS length' => 'Misura positiva con unità', default => 'Testo senza virgolette aggiuntive' }];
        foreach (['min' => 'Minimo', 'max' => 'Massimo', 'min_length' => 'Lunghezza minima', 'max_length' => 'Lunghezza massima', 'zero_or_min' => 'Zero oppure almeno'] as $name => $label) {
            if (isset($rules[$name])) $parts[] = $label.': '.$rules[$name];
        }
        if (isset($rules['units'])) $parts[] = 'Unità: '.implode(', ', $rules['units']);
        if (isset($rules['max_by_unit'])) $parts[] = 'Massimo per unità: '.implode(', ', array_map(fn ($unit, $max) => $max.$unit, array_keys($rules['max_by_unit']), array_values($rules['max_by_unit'])));
        $parts[] = 'Restano validi i limiti e i vincoli dell’applicazione';
        return implode('; ', $parts);
    }

    private function interactiveError(ConfigException $error): void
    {
        $message = match ($error->reason) {
            'interactive-required' => 'Questo percorso richiede un terminale interattivo.',
            'forbidden' => 'Operazione non autorizzata. Verifica il consenso console e le autorizzazioni dell’applicazione.',
            'groups-operazione-non-autorizzata', 'groups-forbidden' => 'Operazione strutturale non autorizzata. Controlla l’operatore DEVELOPER (O nelle categorie) e il consenso HOST. In caso di identità revocata o cambiata, riapri il configuratore.',
            'groups-console-forbidden' => 'Scritture console MyGroups non autorizzate. Verifica groups.console_writes nella configurazione privata HOST.',
            'groups-disabled' => 'MyGroups non attivo. Completare l’integrazione autorizzata prima di modificare questa impostazione.',
            'storage-unavailable', 'storage-uninitialized', 'security-policy-unavailable' => 'Configurazione non disponibile. Verifica attivazione, migration e connessione al database.',
            'revision-conflict' => 'Un’altra operazione ha modificato la configurazione o le impostazioni dell’applicazione. Esci e riapri il configuratore per leggere i valori aggiornati; nessuna sovrascrittura automatica.',
            'catalog-upgrade-required' => 'Il catalogo dei parametri è cambiato. Occorre completarne l’attivazione dalla console prima di salvare.',
            'invalid-type', 'invalid-value' => 'Il valore inserito non rispetta il tipo o i valori ammessi. Correggi i parametri indicati.',
            'host-limit' => 'Il valore supera il limite consentito dall’applicazione ospitante.',
            'locked' => 'Il parametro non è modificabile per le impostazioni dell’applicazione.',
            'warning-exceeds-lifetime' => 'La soglia di avviso non può superare la durata della sessione. Correggi i due valori nello stesso riepilogo.',
            'unsupported-ttl' => 'La modifica della durata non è supportata dal driver o dal ciclo di gestione della sessione dell’applicazione.',
            'ttl-increase-blocked' => 'L’applicazione non consente di aumentare la durata della sessione, anche tramite ripristino del valore predefinito.',
            default => 'Operazione non completata. Verifica i valori ammessi e le impostazioni dell’applicazione.',
        };
        $this->cliText('Errore: '.$message);
        if ($error->keys) $this->cliText('Parametri da verificare: '.implode(', ', $error->keys));
    }
}
