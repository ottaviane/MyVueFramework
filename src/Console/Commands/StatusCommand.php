<?php
/**
 * File: src/Console/Commands/StatusCommand.php
 * Versione componente: 0.6.1
 * Aggiornamento: 2026-12-08
 * Scopo: Comando Artisan myvue:status, informativo e senza modifiche ai file; metadata MyConfig/sessioni solo se selezionati.
 * API e limiti documentati in INSTALLATION.md e DEVELOPMENT_MODE.md.
 * Destinazione framework: 1.2.0 in sviluppo; collaudo manuale da eseguire.
 */

namespace MyVueFramework\Console\Commands;

use Illuminate\Console\Command;
use MyVueFramework\Services\Installer\DependencyCatalog;
use MyVueFramework\Services\Installer\EnvironmentInspector;
use MyVueFramework\Services\Installer\IntegrationState;
use MyVueFramework\Services\Installer\DependencyManager;

class StatusCommand extends Command
{
    protected $signature = 'myvue:status';
    protected $description = 'Mostra versione Composer, target di sviluppo, installazione, moduli e configurazione HOST';

    public function handle(DependencyCatalog $catalog, EnvironmentInspector $environment, IntegrationState $states, DependencyManager $dependencies): int
    {
        try {
            $mode = app(\MyVueFramework\Development\ModeManager::class)->inspect();
            $this->table(['Modalità dichiarata', 'Modalità osservata', 'Commit verificato', 'Transizione pendente'], [[$mode['declared'], $mode['observed'], $mode['reference'], $mode['pending'] ?? 'nessuna']]);
            if ($mode['git']) $this->line('Checkout: '.$mode['checkout'].'; HEAD attuale '.$mode['git']['head'].'; ramo '.$mode['git']['branch'].'; modifiche locali '.($mode['git']['dirty'] ? 'presenti (preservate)' : 'assenti').'.');
            foreach ($mode['issues'] as [$level, $detail]) $this->line($level.': '.$detail);
        } catch (\Throwable) { $this->warn('Modalità operativa non determinabile: verificare registro personale, manifest e vendor.'); }
        $info = $environment->packageInfo();
        $this->table(['Voce', 'Valore'], [
            ['Versione complessiva (Composer effettiva)', $info['installed']],
            ['Target durante lo sviluppo', $info['target'].' in sviluppo (non prova di release)'],
            ['Sorgenti pacchetto', $info['path']], ['Percorso installazione', $info['install_path']], ['Modalità', $info['mode']],
            ['Configurazione HOST', is_file(config_path('myvue-framework.php')) ? 'pubblicata' : 'default del pacchetto'],
            ['Flag HOST separati', is_file(config_path('myvue-modules.php')) ? 'presenti' : 'assenti'],
            ['Cache configurazione', app()->configurationIsCached() ? 'attiva' : 'non attiva'],
        ]);
        try { $state = $environment->json(EnvironmentInspector::STATE); }
        catch (\Throwable) { $state = []; $this->warn('Stato installer non leggibile; configurazioni HOST non modificate.'); }
        $this->line('Scenario HOST: '.($state['host']['scenario'] ?? 'non dichiarato').'; area dedicata: '.(($state['host']['bootstrap'] ?? false) ? 'richiesta' : 'non richiesta').'.');
        $rows = [];
        try { $features = $states->features($dependencies->inspect($states->selection(), $state['frontend'] ?? false)); }
        catch (\Throwable) { $this->error('Stato o manifest non leggibili: correggerli prima di eseguire l’integrazione. Nessuna modifica.'); return self::FAILURE; }
        foreach ($catalog->modules() as $name => $module) {
            $feature = $features[$name];
            $rows[] = [$name, $module['config'] ? 'BACKEND' : 'FRONTEND', $feature['status'],
                $feature['selected'] ? 'sì' : 'no', $feature['selected'] ? ($feature['deps'] ? 'OK' : 'mancanti/incompatibili') : 'N/A',
                $feature['configured'] ? 'sì' : 'non attestata', $feature['active'] ? 'sì' : 'no', $feature['usable'] ? 'sì' : 'no', $feature['reason'] ?? ''];
        }
        $this->table(['Modulo', 'Ambito', 'Stato', 'Selezionato', 'Dipendenze', 'Configurato', 'Flag attivo/predisposto', 'Prerequisiti utilizzabili', 'Cause / prerequisiti'], $rows);
        $this->line('Fase installer: '.($state['phase'] ?? 'profilo storico/assente').'.');
        $legacy = $state['legacy']['runs'][$state['legacy']['last'] ?? ''] ?? null;
        if ($legacy) $this->line('LEGACY ultimo run: '.$legacy['id'].'; stato operazione: '.$legacy['status'].'; migrazione: '.($legacy['migration_state'] ?? 'parziale/non attestata').'; riferimenti storici residui: '.count($legacy['remaining'] ?? []).'.');
        if (!$state && $environment->frontendDetected()) $this->warn('Profilo assente: confermare i moduli frontend con --modules; la sola presenza di Axios/Heroicons non ricostruisce la selezione storica.');
        $this->line(config('myvue-framework.wiki.enabled')
            ? 'Biblioteca MyWiki JSON attivata; ATTIVO non significa collaudato. Per schema, storage, dipendenze e prerequisiti usare myvue:doctor.'
            : 'Il frontend Wiki storico richiede un backend HOST; la biblioteca JSON è attivabile con il modulo wiki. ATTIVO non significa collaudato. Usare myvue:doctor per i prerequisiti.');
        if(config('myvue-framework.pdf_render.enabled')){try{$pdf=app(\MyVueFramework\Pdf\PdfService::class)->inspect();$this->table(['PDF','Stato'],[['Visualizzazione','Componenti frontend distinti; esecuzione browser non attestata'],['Fusione',config('myvue-framework.pdf.enabled')?'selezionata; FPDF/FPDI distinti':'non selezionata'],['Generazione',$pdf['ready']?'prerequisiti statici disponibili':'non pronta: '.implode('; ',$pdf['issues'])],['Isolamento HOST',($pdf['deployment']['verified']??false)?'lanciatore fidato verificato; runtime da self-check':'non attestato; predisporre identità/profili/lanciatore dedicati'],['Profili SQL',$pdf['profiles']?'schema disponibile':'opzionale/non disponibile'],['Coda',$pdf['queue_configured']?'configurata; worker non osservato':'non configurata']]);}catch(\Throwable){$this->warn('Infrastruttura PDF non verificabile. Nessuna modifica applicata.');}}
        return self::SUCCESS;
    }
}
