<?php
/** File: src/Wiki/Console/WikiCommand.php — Versione componente: 0.1.1 — 2026-12-08.
 * Diagnostica e proiezione della guida; nessuna migration, importazione o scrittura sorgenti.
 */
namespace MyVueFramework\Wiki\Console;
use Illuminate\Console\Command;
use MyVueFramework\Wiki\{WikiGuide,WikiStore};
final class WikiCommand extends Command
{
    protected $signature='myvue:wiki {--guide-check : Verifica le fonti della guida distribuita} {--guide-markdown : Emette la proiezione Markdown su stdout}';
    protected $description='Stato MyWiki e guida ufficiale senza modificare database o sorgenti.';
    public function handle(): int
    {
        if($this->option('guide-markdown')){$this->output->write(app(WikiGuide::class)->markdown());return 0;}
        $guide=app(WikiGuide::class)->checkSources();$this->table(['Voce','Stato'],[['MyWiki',config('myvue-framework.wiki.enabled')?'Attivo':'Disattivato'],['Schema',app(WikiStore::class)->ready()?'Disponibile':'Non attivo o non predisposto'],['Fonti guida',$guide['sources']],['Nodi guida',$guide['nodes']],['Fonte editoriale',($guide['editorial_review']??'pending')==='consolidated'?'Wiki consolidata':'Da riesaminare'],['Collaudo funzionale','Da confermare dall’utente']]);
        if($guide['changed']){$this->warn('Aggiornare la guida per: '.implode(', ',$guide['changed']));return 1;}return 0;
    }
}
