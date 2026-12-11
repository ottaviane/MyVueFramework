<?php
/** File: src/Routes/ControllerSource.php — Versione 0.1.0 — 2026-12-06.
 * Scheletri ControllerMakeCommand Laravel, azioni 501; inserimenti AST senza riscrivere metodi HOST.
 * Nessuna istanziazione dei controller analizzati, nessuna scrittura in questo generatore.
 */
namespace MyVueFramework\Routes;

use MyVueFramework\Services\Installer\SafeFileWriter;
use PhpParser\Node;

final class ControllerSource
{
    public function __construct(private RouteSource $source,private SafeFileWriter $files) {}

    public function preview(array $request): array
    {
        $class=$this->source->className($request['class']??'');
        $namespace=rtrim(app()->getNamespace(),'\\').'\\Http\\Controllers\\';
        if(!str_starts_with($class,$namespace))throw new \RuntimeException('Generazione limitata al namespace controller nativo HOST.');
        $relative=substr($class,strlen($namespace));
        $path='app/Http/Controllers/'.str_replace('\\','/',$relative).'.php';
        if(str_contains($path,'..'))throw new \RuntimeException('Percorso controller non valido.');
        $file=$this->files->path($path); $old=is_file($file)?file_get_contents($file):null;
        if(($request['action']??'')==='controller') {
            if($old!==null)throw new \RuntimeException('Controller esistente: nessuna sovrascrittura.');
            $type=$request['type']??'simple';if(!in_array($type,['simple','invokable','resource','apiResource'],true))throw new \RuntimeException('Tipo controller non valido.');
            $command=new class(app('files')) extends \Illuminate\Routing\Console\ControllerMakeCommand {
                public function render(string $class,string $type): string {
                    $input=new \Symfony\Component\Console\Input\ArrayInput(['name'=>$class]+match($type){'invokable'=>['--invokable'=>true],'resource'=>['--resource'=>true],'apiResource'=>['--api'=>true],default=>[]});
                    $input->bind($this->getDefinition());$this->input=$input;
                    $this->output=new \Illuminate\Console\OutputStyle($input,new \Symfony\Component\Console\Output\NullOutput);
                    return $this->buildClass($class);
                }
            };$command->setLaravel(app());$code=$command->render($class,$type);
            $ast=$this->source->ast($code);$finder=new \PhpParser\NodeFinder;$edits=[];
            foreach($finder->findInstanceOf($ast,Node\Stmt\ClassMethod::class) as $method) {
                if(!$method->isPublic()||$method->stmts===null||$method->name->toString()==='__construct')continue;
                $start=$method->getStartFilePos();$end=$method->getEndFilePos();$text=substr($code,$start,$end-$start+1);$brace=strpos($text,'{');
                if($brace===false)throw new \RuntimeException('Stub HOST non riconosciuto.');
                $edits[]=[$start+$brace,$end-($start+$brace)+1,"{\n        abort(501, 'Azione da implementare nell’applicativo HOST.');\n    }"];
            }
            usort($edits,fn($a,$b)=>$b[0]<=>$a[0]);foreach($edits as [$offset,$length,$replacement])$code=substr_replace($code,$replacement,$offset,$length);
        } else {
            if($old===null)throw new \RuntimeException('Controller assente.');
            $method=$request['method']??'';if(!is_string($method)||!preg_match('/\A[a-zA-Z][a-zA-Z0-9_]*\z/D',$method)||in_array(strtolower($method),['middleware','getmiddleware','callaction','authorizeresource'],true))throw new \RuntimeException('Nome azione non valido.');
            $ast=$this->source->ast($old);$finder=new \PhpParser\NodeFinder;$matches=[];
            foreach($finder->findInstanceOf($ast,Node\Stmt\Class_::class) as $node)if(isset($node->namespacedName)&&$node->namespacedName->toString()===$class)$matches[]=$node;
            if(count($matches)!==1)throw new \RuntimeException('Classe non univoca nel sorgente.');$node=$matches[0];
            foreach($node->getMethods() as $existing)if(strcasecmp($existing->name->toString(),$method)===0)throw new \RuntimeException('Metodo già esistente.');
            if($node->isAbstract()||$node->getTraitUses()||$node->extends && $node->extends->toString()!==rtrim(app()->getNamespace(),'\\').'\\Http\\Controllers\\Controller')throw new \RuntimeException('Ereditarietà/trait non dimostrati: aggiunta azione manuale.');
            $insert="\n    /** MyRoutes 0.1.0 — completare la logica HOST. */\n    public function $method(\\Illuminate\\Http\\Request \$request)\n    {\n        abort(501, 'Azione da implementare nell’applicativo HOST.');\n    }\n";
            $code=substr_replace($old,$insert,$node->getEndFilePos(),0);
        }
        $this->source->ast($code);token_get_all($code,TOKEN_PARSE);
        return ['path'=>$path,'before'=>$old===null?null:hash('sha256',$old),'old'=>$old,'after'=>$code];
    }
}
