<?php
/**
 * File: src/Console/Commands/UpdateCommand.php
 * Versione componente: 0.5.0
 * Aggiornamento: 2026-12-06
 * Scopo: Comando Artisan myvue:update; adegua default, helper e dipendenze autorizzate, riprendendo gli interventi parziali.
 * API e limiti documentati in INSTALLATION.md.
 * LEGACY: lettura per default, lotto B esplicito; API LEGACY_INSTALLER_API.md.
 * Destinazione framework: 1.2.0 in sviluppo; collaudo manuale da eseguire.
 */

namespace MyVueFramework\Console\Commands;

class UpdateCommand extends IntegrationCommand
{
    protected bool $updating = true;
    protected $signature = 'myvue:update
        {--scenario=auto : auto, new, existing o legacy; legacy in lettura salvo --legacy-apply esplicito}
        {--legacy-root=* : Radice storica relativa nelle directory sorgenti HOST; ripetibile}
        {--legacy-alias=* : Mapping esplicito ALIAS=directory-relativa; ripetibile}
        {--legacy-format=text : Rapporto legacy text o json, solo stdout}
        {--legacy-apply : Autorizzazione distinta alla conversione degli import compatibili}
        {--legacy-group=* : Gruppi da migrare; senza selezione propone tutti gli idonei}
        {--legacy-resume= : Riprende un run LEGACY preparato}
        {--legacy-restore= : Ripristina i sorgenti di un run LEGACY senza annullare i gestori}
        {--bootstrap=auto : auto, yes o no; area HOST separata, automatica soltanto per NEW}
        {--yes : Autorizza le operazioni ordinarie del piano}
        {--no-deps : Non esegue Composer o NPM}
        {--update-deps : Autorizza separatamente gli aggiornamenti mirati dei requisiti HOST incompatibili}
        {--no-build : Non esegue build, prevale su --build}
        {--build : Autorizza separatamente npm run build}
        {--run-migrations : Autorizza separatamente le sole migration framework elencate}
        {--dry-run : Mostra gli adeguamenti senza modifiche}
        {--modules=* : Moduli/capacità da aggiungere esplicitamente}
        {--frontend=auto : auto, yes o no}
        {--vite= : Percorso relativo della configurazione Vite}
        {--css= : Entry CSS relativa per Tailwind}
        {--migrations : Predispone le migration dei moduli selezionati mancanti, senza eseguirle}';
    protected $description = 'Adegua l’integrazione alla versione Composer già installata, senza aggiornare il pacchetto';
}
