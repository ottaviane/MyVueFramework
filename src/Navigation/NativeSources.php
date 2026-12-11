<?php
/** File: src/Navigation/NativeSources.php — Versione 0.3.0 — 2026-12-08.
 * AST Babel/SFC tramite runner fidato, cataloghi JS/TS letterali, caching per hash.
 * Non esegue sorgenti HOST; generatori leggibili e modificabili senza editor. PAGES_API.md/MENU_API.md.
 */
namespace MyVueFramework\Navigation;
use MyVueFramework\Services\Installer\SafeFileWriter;
use Symfony\Component\Process\Process;

final class NativeSources
{
    private array $memo=[];
    private array $parseErrors=[];
    private bool $persistentCache=true;
    private ?string $executionError=null;
    /** Ricognizione senza scritture sul backend cache HOST, anche con driver database. */
    public function withoutPersistentCache(callable $work): mixed
    {
        $previous=$this->persistentCache;$this->persistentCache=false;
        try{return $work();}finally{$this->persistentCache=$previous;}
    }
    public function __construct(private SafeFileWriter $files) {}
    private function key(string $code,string $kind): string
    {
        return hash('sha256',base_path().$kind.$code.hash_file('sha256',dirname(__DIR__,2).'/resources/tools/navigation-source.mjs'));
    }
    private function executeParser(array $request): array
    {
        if($this->executionError!==null)throw new \RuntimeException($this->executionError);
        $process=new Process([config('myvue-framework.pages.node','node'),dirname(__DIR__,2).'/resources/tools/navigation-source.mjs'],base_path(),null,json_encode($request,JSON_THROW_ON_ERROR),15);
        try{$process->run();}catch(\Throwable $e){$this->executionError='Parser Node non eseguibile dal processo PHP corrente. Verificare il percorso configurato e le autorizzazioni AppArmor del processo PHP-FPM, senza disabilitare le protezioni.';throw new \RuntimeException($this->executionError,0,$e);}
        $out=json_decode($process->getOutput(),true,512);
        if(!$process->isSuccessful()||!is_array($out)||isset($out['error']))throw new \RuntimeException('Analisi JS/TS non disponibile: '.($out['error']??'verificare Node, @babel/parser e compiler Vue HOST.'));
        return $out;
    }
    private function remember(string $hash,array $out): void
    {
        $this->memo[$hash]=$out;
        if($this->persistentCache)try{\Illuminate\Support\Facades\Cache::put('myvue.navigation.ast.'.$hash,$out,600);}catch(\Throwable){}
    }
    public function parse(string $code,string $kind='definitions'): array
    {
        if($this->executionError!==null)throw new \RuntimeException($this->executionError);
        $hash=$this->key($code,$kind);if(isset($this->parseErrors[$hash]))throw new \RuntimeException($this->parseErrors[$hash]);
        if(isset($this->memo[$hash]))return $this->memo[$hash];
        if($this->persistentCache)try{$cached=\Illuminate\Support\Facades\Cache::get('myvue.navigation.ast.'.$hash);if(is_array($cached))return $this->memo[$hash]=$cached;}catch(\Throwable){}
        $out=$this->executeParser(['code'=>$code,'kind'=>$kind]);$this->remember($hash,$out);return $out;
    }
    /** Stesso parser, avvio ammortizzato: massimo 64 SFC / 1 MiB JSON per lotto.
     * Solo AST per hash, nessuna autorizzazione o sorgente HOST eseguito.
     * Gli errori restano per singolo sorgente; file grandi seguono parse() ordinario.
     */
    public function warmVue(array $sources): void
    {
        $batch=[];$bytes=0;
        $flush=function()use(&$batch,&$bytes){
            if(!$batch)return;
            try{
                $out=$this->executeParser(['kind'=>'batch','items'=>array_values($batch)]);
                if(!is_array($out['results']??null)||count($out['results'])!==count($batch))throw new \RuntimeException('Risposta batch AST non valida.');
                foreach(array_keys($batch) as $i=>$hash){$r=$out['results'][$i];if(!is_array($r)||isset($r['error']))$this->parseErrors[$hash]='Analisi JS/TS non disponibile: '.($r['error']??'risposta non valida');else $this->remember($hash,$r);}
            }catch(\Throwable $e){foreach($batch as $hash=>$item)$this->parseErrors[$hash]=$e->getMessage();}
            finally{$batch=[];$bytes=0;}
        };
        foreach($sources as $code){
            $hash=$this->key($code,'vue');if(isset($this->memo[$hash])||isset($this->parseErrors[$hash])||isset($batch[$hash]))continue;
            if($this->persistentCache)try{$cached=\Illuminate\Support\Facades\Cache::get('myvue.navigation.ast.'.$hash);if(is_array($cached)){$this->memo[$hash]=$cached;continue;}}catch(\Throwable){}
            $item=['code'=>$code,'kind'=>'vue'];
            try{$size=strlen(json_encode($item,JSON_THROW_ON_ERROR))+1;}catch(\JsonException){$this->parseErrors[$hash]='Sorgente non codificabile come UTF-8.';continue;}
            if($size>1048576)continue;
            if(count($batch)>=64||$bytes+$size>1048576)$flush();
            $batch[$hash]=$item;$bytes+=$size;
        }
        $flush();
    }
    public function definitions(string $kind,array $overrides=[]): array
    {
        $path=$this->path($kind);$code=$overrides[$path]??(is_file($this->files->path($path))?file_get_contents($this->files->path($path)):null);
        if($code===null)return ['path'=>$path,'items'=>[],'hash'=>null,'classification'=>'ABSENT','imports'=>[],'comments'=>[]];
        try{$parsed=$this->parse($code);
            foreach(['Groups'=>config('myvue-framework.groups.enums.js'),'Pages'=>$this->path('pages')] as $symbol=>$expected)if(isset($parsed['imports'][$symbol])) {
                $actual=$this->resolveImport($path,$parsed['imports'][$symbol]);
                if(preg_replace('/\.(js|ts)$/','',$actual)!==preg_replace('/\.(js|ts)$/','',$expected))throw new \RuntimeException('Import '.$symbol.' non corrispondente al catalogo HOST configurato.');
            }
            $name=ucfirst($kind);if($kind!=='layouts'&&str_contains(json_encode($parsed['exports'],JSON_THROW_ON_ERROR),'$import'))throw new \RuntimeException('Riferimenti a componenti importati non editabili: conservarli nel sorgente HOST.');if(!isset($parsed['exports'][$name])||count($parsed['exports'])!==1||!is_array($parsed['exports'][$name]))throw new \RuntimeException('Atteso un solo export const '.$name);return ['path'=>$path,'items'=>$parsed['exports'][$name],'hash'=>hash('sha256',$code),'classification'=>'ACQUIRABLE']+$parsed;}
        catch(\Throwable $e){return ['path'=>$path,'items'=>[],'hash'=>hash('sha256',$code),'classification'=>'READ_ONLY','reason'=>$e->getMessage()];}
    }
    public function path(string $kind): string
    {
        if(!in_array($kind,['pages','menus','layouts'],true))throw new \RuntimeException('Catalogo non consentito.');
        $path=config('myvue-framework.pages.sources.'.$kind);
        if(!is_string($path)||!preg_match('~\Aresources/js/Navigation/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-]+\.(?:js|ts)\z~D',$path))throw new \RuntimeException('Percorso catalogo non consentito.');
        $this->files->path($path);return $path;
    }
    public function emitValue(mixed $v): string
    {
        if(is_array($v)) {
            if(isset($v['$group'])&&count($v)===1){$this->identifier($v['$group']);return 'Groups.'.$v['$group'];}
            if(isset($v['$page'])&&count($v)===1){$this->identifier($v['$page']);return 'Pages.'.$v['$page'];}
            if(isset($v['$import'])&&count($v)===1)throw new \RuntimeException('Import da generare solo nel catalogo layout.');
            if(array_is_list($v))return '['.implode(', ',array_map($this->emitValue(...),$v)).']';
            $parts=[];foreach($v as $k=>$x){if(in_array($k,['__proto__','constructor','prototype'],true))throw new \RuntimeException('Chiave non consentita.');$parts[]=json_encode((string)$k,JSON_THROW_ON_ERROR).': '.$this->emitValue($x);}return '{'.implode(', ',$parts).'}';
        }
        if(!is_scalar($v)&&$v!==null)throw new \RuntimeException('Valore non dichiarativo.');return json_encode($v,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }
    public function identifier(string $name): void {if(!preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/D',$name))throw new \RuntimeException('Identificativo simbolico non valido.');}
    private function resolveImport(string $module,string $import): string
    {
        if(!preg_match('~\A(?:\./|\.\./|@/)[A-Za-z0-9_./-]+\z~D',$import))throw new \RuntimeException('Import non statico.');
        $parts=explode('/',str_starts_with($import,'@/')?'resources/js/'.substr($import,2):dirname($module).'/'.$import);$normalized=[];
        foreach($parts as $part){if($part==='..'){if(!$normalized)throw new \RuntimeException('Import fuori radice.');array_pop($normalized);}elseif($part!=='.'&&$part!=='')$normalized[]=$part;}
        $path=implode('/',$normalized);$this->files->path($path);return $path;
    }
    public function layoutFile(string $import): string
    {
        if(!preg_match('~\A(?:\./|\.\./|@/)[A-Za-z0-9_./-]+\.vue\z~D',$import))throw new \RuntimeException('Import layout non statico.');
        $parts=explode('/',str_starts_with($import,'@/')?'resources/js/'.substr($import,2):dirname($this->path('layouts')).'/'.$import);$normalized=[];
        foreach($parts as $part){if($part==='..'){if(!$normalized)throw new \RuntimeException('Import fuori radice.');array_pop($normalized);}elseif($part!=='.'&&$part!=='')$normalized[]=$part;}
        $path=implode('/',$normalized);$root=config('myvue-framework.pages.layout_components','resources/js/Layouts');
        if(!str_starts_with($path,$root.'/'))throw new \RuntimeException('Import fuori dal catalogo layout HOST.');$this->files->path($path);return $path;
    }
    public function render(string $kind,array $items,array $previous=[]): string
    {
        $imports=[];$rendered=[];
        if($kind==='layouts') {
            foreach($items as $key=>$v){$this->identifier($key);$path=$v['$import']??null;if(!is_string($path))throw new \RuntimeException('Import layout richiesto.');$this->layoutFile($path);$imports[]='import '.$key.' from '.json_encode($path).';';$rendered[]=json_encode($key).': '.$key;}
            $literal='{'.implode(', ',$rendered).'}';
        } else {
            $encoded=json_encode($items,JSON_THROW_ON_ERROR);
            if(str_contains($encoded,'$group'))$imports[]="import { Groups } from ".json_encode($this->relative(dirname($this->path($kind)),config('myvue-framework.groups.enums.js'))).';';
            if(str_contains($encoded,'$page'))$imports[]="import { Pages } from ".json_encode($this->relative(dirname($this->path($kind)),$this->path('pages'))).';';
            $literal=$items===[]?'{}':$this->emitValue($items);
        }
        $comments=$previous['comments']??[];
        $code="/* MyVueFramework ".ucfirst($kind)." 0.1.0 — definizioni native HOST; nessun editor richiesto al runtime. */\n";
        foreach($comments as $comment)if(!str_contains($comment,'MyVueFramework '))$code.=$comment."\n";
        $code.=implode("\n",$imports)."\nexport const ".ucfirst($kind)." = ".$literal.";\n";
        $this->parse($code);return $code;
    }
    public function relative(string $from,string $to): string
    {
        $a=explode('/',$from);$b=explode('/',$to);while($a&&$b&&$a[0]===$b[0]){array_shift($a);array_shift($b);}return (count($a)?str_repeat('../',count($a)):'./').implode('/',$b);
    }
}
