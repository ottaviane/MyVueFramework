<?php
/** File: src/Routes/Console/RoutesCommand.php — Versione 0.1.2 — 2026-12-11.
 * CLI del medesimo motore MyRoutes. Conferma digest/consenso, DEVELOPER e guardie ambiente obbligatori.
 */
namespace MyVueFramework\Routes\Console;
use Illuminate\Console\Command;
use MyVueFramework\Routes\RouteWorkspace;
use MyVueFramework\Routes\RouteCatalog;
use MyVueFramework\Groups\GroupsService;
use MyVueFramework\Services\Installer\SafeFileWriter;

final class RoutesCommand extends Command
{
    use \MyVueFramework\Console\Concerns\ConfirmsInItalian;

    protected $signature='myvue:routes {action=list : list, scan, inspect, export, import, preview, validate, apply, restore} {--actor= : ID HOST del DEVELOPER} {--file= : File JSON strutturato relativo HOST} {--plan= : ID piano preparato} {--digest= : Digest mostrato nell’anteprima} {--method=GET} {--uri=/} {--host=localhost} {--scheme= : http oppure https; default da app.url} {--json : Output JSON} {--dry-run : Nessuna scrittura, neppure dei piani} {--yes : Conferma esplicita} {--acknowledge-security-change : Conferma modifiche a sicurezza/ordine}';
    protected $description='Analizza e gestisce rotte PHP native con anteprima, backup e ripristino; nessuna migration';
    public function handle(RouteWorkspace $workspace,GroupsService $groups,RouteCatalog $catalog,SafeFileWriter $files): int
    {
        try {
            $id=$this->option('actor')??config('myvue-framework.groups.console_actor');$actor=$id?$groups->users->find((string)$id):null;
            $workspace->authorize($actor);$action=$this->argument('action');
            if(in_array($action,['preview','validate','import'],true)) {
                $path=$this->option('file');if(!$path)throw new \RuntimeException('Specificare --file con una richiesta JSON strutturata.');$absolute=$files->path($path);
                if(!is_file($absolute)||filesize($absolute)>1048576)throw new \RuntimeException('File JSON assente o oltre 1 MiB.');
                $request=json_decode(file_get_contents($absolute),true,64,JSON_THROW_ON_ERROR);
                $result=$workspace->preview($actor,$request);
                if($action==='import'&&!$this->option('dry-run')) {
                    if(!$this->confirmed('Preparare il piano senza modificare i sorgenti?'))return self::FAILURE;
                    $result=$workspace->prepare($actor,$request,$result['digest']);
                }
            } elseif(in_array($action,['apply','restore'],true)) {
                if($this->option('dry-run'))throw new \RuntimeException('Per consultare senza scritture usare preview/validate; apply e restore richiedono un piano e conferma.');
                if(!$this->confirmed($action==='restore'?'Ripristinare i file dal journal? Le modifiche successive non verranno sovrascritte.':'Applicare esattamente il piano confermato, con backup dei sorgenti?'))return self::FAILURE;
                $result=$action==='apply'?$workspace->apply($actor,(string)$this->option('plan'),(string)$this->option('digest'),(bool)$this->option('acknowledge-security-change')):$workspace->restore($actor,(string)$this->option('plan'));
            } else $result=match($action) {
                'list'=>['routes'=>$catalog->runtime()], 'scan'=>$workspace->scan($actor),
                'export'=>$workspace->export($actor),
                'inspect'=>$workspace->inspect($actor,['method'=>$this->option('method'),'uri'=>$this->option('uri'),'host'=>$this->option('host'),'scheme'=>$this->option('scheme')]),
                default=>throw new \RuntimeException('Operazione sconosciuta.'),
            };
            $this->line(json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
            return isset($result['valid'])&&!$result['valid']?self::FAILURE:self::SUCCESS;
        } catch (\Throwable $e) { if ($this->isWizardCancellation($e)) throw $e;$this->error($e->getMessage());return self::FAILURE;}
    }
    private function confirmed(string $message): bool {return $this->option('yes')||($this->input->isInteractive()&&$this->confirm($message,false));}
}
