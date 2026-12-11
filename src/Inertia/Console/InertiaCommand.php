<?php
/** File: src/Inertia/Console/InertiaCommand.php — 0.1.0 — 2026-12-07. Diagnostica CLI, mai payload o provider eseguiti. */
namespace MyVueFramework\Inertia\Console;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use MyVueFramework\Inertia\Inspector;
use MyVueFramework\Groups\GroupsService;
final class InertiaCommand extends Command
{
    protected $signature='myvue:inertia {action=status : providers, status, inspect, validate} {--actor=} {--json}';
    protected $description='Metadata e contratti MyInertia senza valutare i provider';
    public function handle(Inspector $inspector,GroupsService $groups): int
    {
        try{if(!in_array($this->argument('action'),['providers','status','inspect','validate'],true))throw new \RuntimeException('Operazione sconosciuta.');$id=$this->option('actor')??config('myvue-framework.groups.console_actor');$actor=$id?$groups->users->find((string)$id):null;$request=Request::create('/');$request->setUserResolver(fn()=>$actor);$result=$inspector->inspect($request);$result['enabled']=config('myvue-framework.inertia.enabled');$this->line(json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));return self::SUCCESS;}catch(\Throwable){$this->error('Diagnostica non disponibile: verificare DEVELOPER, catalogo, dipendenze e configurazione. Nessun provider eseguito.');return self::FAILURE;}
    }
}
