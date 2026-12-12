<?php
/** File: src/Navigation/Console/NavigationCommand.php — 0.1.2 — 2026-12-11.
 * Adapter console unico MyPages/MyMenu; piani/generazione/apply/restore nel motore MyRoutes. */
namespace MyVueFramework\Navigation\Console;
use Illuminate\Console\Command;
use MyVueFramework\Navigation\NavigationWorkspace;
use MyVueFramework\Routes\RouteWorkspace;
use MyVueFramework\Groups\GroupsService;
use MyVueFramework\Services\Installer\SafeFileWriter;
abstract class NavigationCommand extends Command
{
    use \MyVueFramework\Console\Concerns\ConfirmsInItalian;

    protected string $module;
    public function __construct(){ $this->signature='myvue:'.$this->module.' {action=list : list, scan, export, import, preview, validate, apply, restore} {--actor=} {--file=} {--plan=} {--digest=} {--json} {--dry-run} {--yes} {--acknowledge-security-change}';$this->description='Cataloghi nativi '.$this->module.' e generazione coordinata tramite MyRoutes';parent::__construct(); }
    public function handle(NavigationWorkspace $navigation,RouteWorkspace $routes,GroupsService $groups,SafeFileWriter $files): int
    {
        try {
            $id=$this->option('actor')??config('myvue-framework.groups.console_actor');$actor=$id?$groups->users->find((string)$id):null;$navigation->authorize($actor,$this->module);$action=$this->argument('action');
            if(in_array($action,['list','scan','export'],true)){$scan=$navigation->scan($actor,$this->module);$result=$action==='export'?['action'=>'navigation','module'=>$this->module,'operation'=>'replace','items'=>$scan['sources'][$this->module]['items']]:$scan;}
            elseif(in_array($action,['preview','validate','import'],true)) {
                $file=$this->filesPath($files);$body=json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);$body['action']='navigation';$body['module']=$this->module;$result=$routes->preview($actor,$body);
                if($action==='import'&&!$this->option('dry-run')){if(!$this->confirmed('Preparare questo piano coordinato, senza modificare i sorgenti?'))return self::FAILURE;$result=$routes->prepare($actor,$body,$result['digest']);}
            } elseif(in_array($action,['apply','restore'],true)) {
                if($this->option('dry-run'))throw new \RuntimeException('Usare preview/validate per verificare senza scritture.');if(!$this->confirmed('Confermi applicazione/ripristino dei sorgenti del piano firmato?'))return self::FAILURE;
                $result=$action==='apply'?$routes->apply($actor,(string)$this->option('plan'),(string)$this->option('digest'),(bool)$this->option('acknowledge-security-change')):$routes->restore($actor,(string)$this->option('plan'));
            }else throw new \RuntimeException('Operazione sconosciuta.');
            $this->line(json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));return isset($result['valid'])&&!$result['valid']?self::FAILURE:self::SUCCESS;
        }catch (\Throwable $e) { if ($this->isWizardCancellation($e)) throw $e;$this->error($e->getMessage());return self::FAILURE;}
    }
    private function filesPath(SafeFileWriter $files): string {$name=$this->option('file');if(!$name)throw new \RuntimeException('--file richiesto.');$p=$files->path($name);if(!is_file($p)||filesize($p)>1048576)throw new \RuntimeException('JSON assente o oltre 1 MiB.');return $p;}
    private function confirmed(string $message): bool{return $this->option('yes')||($this->input->isInteractive()&&$this->confirm($message,false));}
}
