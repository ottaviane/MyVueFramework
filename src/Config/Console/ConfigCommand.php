<?php
/**
 * File: src/Config/Console/ConfigCommand.php
 * Versione componente: 0.2.0 — Aggiornamento: 2026-12-04
 * CLI e installer comune. --customize: scelte guidate italiane, valori/default/fonti/regole,
 * draft RAM navigabile, riepilogo precedente/nuovo e conferma finale anche con --yes.
 * --dry-run valida senza salvare; motore, revisioni e comandi non interattivi invariati.
 * Nessuna migration implicita; console_writes HOST richiesto. Export esclusivo 0600, niente overwrite.
 */
namespace MyVueFramework\Config\Console;

use Illuminate\Console\Command;
use MyVueFramework\Config\{MyConfigService, ConfigContext, ConfigException};

final class ConfigCommand extends Command
{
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
            if ($mode === 'customize') return $this->customize($service, $context);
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
        catch (\Throwable) { $this->error('Operazione MyConfig non completata; dettagli riservati omessi.'); return self::FAILURE; }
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
        $snapshot = $service->snapshot();
        if ($snapshot['status'] !== 'ready') throw new ConfigException('storage-unavailable', 503);
        $definitions = $service->catalog(); $changes = []; $defaults = [];
        foreach ($definitions as $key => $definition) $defaults[$key] = $service->describe($key)['baseline'];
        $categories = array_values(array_unique(array_column($definitions, 'category'))); sort($categories);
        $categoryNames = ['Auth' => 'Autenticazione', 'Components' => 'Componenti', 'Files' => 'File',
            'Layout' => 'Layout', 'Modal' => 'Finestre di dialogo', 'Notifications' => 'Notifiche',
            'Session' => 'Sessione', 'Theme' => 'Tema'];
        $this->info('Personalizza MyConfig');
        $this->line('Le modifiche restano in attesa fino alla conferma finale. Puoi tornare indietro senza perderle.');
        $this->line('I valori predefiniti comprendono le impostazioni dell’applicazione ospitante.');
        $this->line('I valori salvati sono quelli letti all’apertura; modifiche concorrenti impediranno il salvataggio senza sovrascriverle.');
        while (true) {
            $this->showInteractiveChanges($changes, $snapshot['values'], $defaults, $definitions);
            $labels = array_map(fn ($name) => $categoryNames[$name] ?? $name, $categories);
            $selection = $this->choice('Scegli una categoria oppure passa al riepilogo', [...$labels, 'Riepilogo e salvataggio', 'Esci senza salvare']);
            if ($selection === 'Esci senza salvare') {
                if ($changes && $this->choice('Vuoi scartare tutte le modifiche in attesa e uscire?', ['Sì, scarta ed esci', 'No, continua a modificare'], 'No, continua a modificare') !== 'Sì, scarta ed esci') continue;
                $this->line('Configuratore chiuso. Nessuna modifica salvata.'); return self::SUCCESS;
            }
            if ($selection === 'Riepilogo e salvataggio') {
                if (!$changes) { $this->line('Non ci sono modifiche da salvare.'); continue; }
                try {
                    $plan = $service->preview(array_values($changes), $snapshot['revision'], $context);
                    $this->showInteractiveChanges(array_column($plan['changes'], null, 'key'), $snapshot['values'], $defaults, $definitions);
                    if (!$plan['changes']) { $this->info('I valori scelti coincidono già con quelli salvati. Nessuna scrittura necessaria.'); return self::SUCCESS; }
                    if ($this->option('dry-run')) { $this->info('Anteprima completata: modifiche valide. Nessun dato salvato (--dry-run).'); return self::SUCCESS; }
                    // Anche --yes non sostituisce la conferma finale del percorso interattivo.
                    if ($this->choice('Vuoi salvare definitivamente tutte le modifiche del riepilogo?', ['Sì, salva le modifiche', 'No, torna alle modifiche'], 'No, torna alle modifiche') !== 'Sì, salva le modifiche') {
                        $this->line('Salvataggio non eseguito. Le modifiche restano in attesa.'); continue;
                    }
                    $result = $service->apply(array_values($changes), $snapshot['revision'], $context);
                    $this->info($result['changed'] ? 'Modifiche salvate correttamente.' : 'I valori erano già aggiornati. Nessuna modifica necessaria.');
                    $this->line('Revisione: '.$result['token']); return self::SUCCESS;
                } catch (ConfigException $error) {
                    $this->interactiveError($error);
                    $this->line('Nessuna modifica di questa operazione è stata salvata. Le scelte restano in attesa.');
                    continue;
                }
            }
            $category = $categories[array_search($selection, $labels, true)];
            $keys = array_keys(array_filter($definitions, fn ($d) => $d['category'] === $category));
            while (true) {
                $labels = array_map(fn ($key) => $definitions[$key]['description'].' ('.$key.')'.(isset($changes[$key]) ? ' — modifica in attesa' : ''), $keys);
                $selection = $this->choice('Scegli il parametro da consultare o modificare', [...$labels, 'Indietro alle categorie']);
                if ($selection === 'Indietro alle categorie') break;
                $key = $keys[array_search($selection, $labels, true)]; $definition = $definitions[$key];
                $this->table(['Informazione', 'Valore'], [
                    ['Parametro', $key], ['Descrizione', $definition['description']],
                    ['Valore attuale salvato', $this->interactiveValue($snapshot['values'][$key])],
                    ['Valore predefinito', $this->interactiveValue($defaults[$key])],
                    ['Provenienza', $this->interactiveSource($snapshot['sources'][$key])],
                    ['Valori ammessi', $this->interactiveAllowed($definition)],
                    ['Unità di misura', $definition['unit']],
                    ['Modifica in attesa', isset($changes[$key]) ? $this->interactiveValue($changes[$key]['op'] === 'reset' ? $defaults[$key] : $changes[$key]['value']) : 'Nessuna'],
                ]);
                if (!$definition['admin_writable'] || $snapshot['sources'][$key] === 'host-locked'
                    || ($key === 'session.lifetime_minutes' && !$service->ttlSupported())) {
                    $this->warn('Questo parametro è in sola lettura per le impostazioni dell’applicazione.'); continue;
                }
                $actions = ['Modifica valore', 'Ripristina valore predefinito', 'Annulla'];
                if (isset($changes[$key])) $actions[] = 'Rimuovi la modifica in attesa';
                $action = $this->choice('Che cosa vuoi fare?', $actions, 'Annulla');
                if ($action === 'Annulla') { $this->line('Nessuna nuova modifica. Le altre scelte sono conservate.'); continue; }
                if ($action === 'Rimuovi la modifica in attesa') { unset($changes[$key]); $this->line('Rimossa solo la modifica di questo parametro.'); continue; }
                if ($action === 'Ripristina valore predefinito') $changes[$key] = ['key' => $key, 'op' => 'reset'];
                else {
                    $current = isset($changes[$key]) ? ($changes[$key]['op'] === 'reset' ? $defaults[$key] : $changes[$key]['value']) : $snapshot['values'][$key];
                    if ($definition['type'] === 'boolean' || isset($definition['rules']['enum'])) {
                        $values = $definition['type'] === 'boolean' ? [true, false] : $definition['rules']['enum'];
                        $options = array_map(fn ($value) => $this->interactiveValue($value), $values);
                        $initial = array_search($current, $values, true);
                        $selected = $this->choice('Scegli il nuovo valore', [...$options, 'Annulla'], $initial === false ? 'Annulla' : $initial);
                        if ($selected === 'Annulla') continue;
                        $value = $values[array_search($selected, $options, true)];
                    } else {
                        $this->line('Inserisci il nuovo valore; scrivi /annulla per tornare indietro senza cambiare la scelta precedente.');
                        $text = $this->ask('Nuovo valore', is_string($current) ? $current : json_encode($current));
                        if ($text === '/annulla') continue;
                        if (in_array($definition['type'], ['integer', 'number'], true)) {
                            try { $value = json_decode($text ?? '', true, 512, JSON_THROW_ON_ERROR); }
                            catch (\JsonException) { $this->error('Inserisci un numero valido, usando il punto per i decimali. La scelta precedente è conservata.'); continue; }
                        } else $value = $text; // Testi e misure non richiedono virgolette JSON.
                    }
                    $changes[$key] = ['key' => $key, 'op' => 'set', 'value' => $value];
                }
                $this->info('Modifica aggiunta alle scelte in attesa; non è ancora salvata.');
                $this->line('La validazione completa sarà eseguita sul riepilogo, considerando insieme tutti i parametri.');
                $this->showInteractiveChanges($changes, $snapshot['values'], $defaults, $definitions);
            }
        }
    }

    /** Solo presentazione del draft: validazione e normalizzazione restano nel servizio. */
    private function showInteractiveChanges(array $changes, array $previous, array $defaults, array $definitions): void
    {
        if (!$changes) { $this->line('Modifiche in attesa: nessuna.'); return; }
        $this->line('Modifiche in attesa di salvataggio ('.$this->interactiveValue(count($changes)).'):');
        $this->table(['Parametro', 'Operazione', 'Valore precedente', 'Nuovo valore'], array_map(fn ($c) => [
            $definitions[$c['key']]['description'].' ('.$c['key'].')',
            $c['op'] === 'reset' ? 'Ripristino predefinito' : 'Modifica',
            $this->interactiveValue($previous[$c['key']]),
            $this->interactiveValue($c['op'] === 'reset' ? $defaults[$c['key']] : $c['value']),
        ], array_values($changes)));
    }

    private function interactiveValue(mixed $value): string
    {
        $text = is_bool($value) ? ($value ? 'Sì (true)' : 'No (false)')
            : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        return \Symfony\Component\Console\Formatter\OutputFormatter::escape($text);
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
        if (isset($rules['enum'])) return implode(', ', array_map(fn ($v) => $this->interactiveValue($v), $rules['enum']));
        if ($definition['type'] === 'boolean') return 'Sì (true) oppure No (false)';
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
        $this->error($message);
        if ($error->keys) $this->line('Parametri da verificare: '.implode(', ', $error->keys));
    }
}
