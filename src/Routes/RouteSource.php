<?php
/** File: src/Routes/RouteSource.php — Versione 0.2.0 — 2026-12-06.
 * AST nikic/php-parser 5, grammatica statica conservativa; nessun require/eval dei sorgenti HOST.
 * Modello transitorio per anteprima/interscambio, mai registro operativo delle rotte. API: ROUTES_API.md.
 */
namespace MyVueFramework\Routes;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;

final class RouteSource
{
    public const VERBS = ['get','post','put','patch','delete','options','match','any','resource','apiResource','redirect','permanentRedirect','view','inertia'];
    public const MODIFIERS = ['name','middleware','withoutMiddleware','prefix','domain','controller','where','whereNumber','whereAlpha','whereAlphaNumeric','whereUuid','whereUlid','whereIn','defaults','only','except','names','parameters','shallow','scopeBindings','withoutScopedBindings','withTrashed','missing'];

    public function ast(string $code): array
    {
        if (!class_exists(ParserFactory::class)||!method_exists(ParserFactory::class,'createForHostVersion')) throw new \RuntimeException('Parser PHP assente: attivare la dipendenza opzionale nikic/php-parser ^5.');
        if (strlen($code) > 2097152) throw new \RuntimeException('Sorgente oltre il limite di 2 MiB.');
        $ast = (new ParserFactory)->createForHostVersion()->parse($code) ?? [];
        $traverser = new NodeTraverser;
        $traverser->addVisitor(new NameResolver(null, ['preserveOriginalNames'=>true]));
        return $traverser->traverse($ast);
    }

    public function literal(Node $n): mixed
    {
        if ($n instanceof Node\Scalar\String_ || $n instanceof Node\Scalar\Int_ || $n instanceof Node\Scalar\Float_) return $n->value;
        if ($n instanceof Expr\ConstFetch && in_array(strtolower($n->name->toString()), ['true','false','null'], true)) return ['true'=>true,'false'=>false,'null'=>null][strtolower($n->name->toString())];
        if ($n instanceof Expr\UnaryMinus && is_numeric($v=$this->literal($n->expr))) return -$v;
        if ($n instanceof Expr\ClassConstFetch && $n->class instanceof Node\Name && $n->name instanceof Node\Identifier && $n->name->toString()==='class') return ['class'=>$n->class->toString()];
        if ($n instanceof Expr\PropertyFetch && $n->name instanceof Node\Identifier && $n->name->toString()==='value' && $n->var instanceof Expr\ClassConstFetch && $n->var->class instanceof Node\Name && $n->var->name instanceof Node\Identifier) return ['enum'=>$n->var->class->toString(),'case'=>$n->var->name->toString()];
        if ($n instanceof Expr\BinaryOp\Concat) {
            $a=$this->literal($n->left); $b=$this->literal($n->right);
            if (is_string($a) && is_string($b)) return $a.$b;
            return ['concat'=>[$a,$b]];
        }
        if ($n instanceof Expr\Array_) {
            $a=[];
            foreach($n->items as $item) {
                if (!$item || $item->unpack || $item->byRef) throw new \RuntimeException('Array dinamico.');
                $v=$this->literal($item->value);
                if ($item->key) $a[$this->literal($item->key)]=$v; else $a[]=$v;
            }
            return $a;
        }
        throw new \RuntimeException('Espressione non statica: '.$n->getType());
    }

    private array $memo=[];
    public function analyze(string $code): array
    {
        $hash=hash('sha256',$code); if(isset($this->memo[$hash]))return $this->memo[$hash];
        if(count($this->memo)>64)$this->memo=[];
        $ast=$this->ast($code); $nodes=[]; $imports=[]; $safe=true;
        foreach($ast as $s) {
            if ($s instanceof Stmt\Use_ || $s instanceof Stmt\GroupUse || $s instanceof Stmt\Nop || $s instanceof Stmt\Declare_ && $s->stmts===null) { $imports[]=$s; continue; }
            $n=$this->statement($s, $code); $nodes[]=$n;
            if($n['kind']==='unknown'||!empty($n['readOnly'])) $safe=false;
        }
        return $this->memo[$hash]=['nodes'=>$nodes,'editable'=>$safe,'preamble'=>(new \PhpParser\PrettyPrinter\Standard)->prettyPrint($imports),'hash'=>hash('sha256',$code)];
    }

    private function statement(Node $s, string $code): array
    {
        $start=$s->getStartFilePos(); $end=$s->getEndFilePos();
        $base=['id'=>(string)$start,'line'=>$s->getStartLine(),'start'=>$start,'end'=>$end,'comments'=>array_map(fn($c)=>$c->getText(),$s->getComments())];
        try {
            if (!$s instanceof Stmt\Expression) throw new \RuntimeException('Statement non gestibile.');
            if($s->expr instanceof Expr\Include_) {
                if(!in_array($s->expr->type,[Expr\Include_::TYPE_REQUIRE,Expr\Include_::TYPE_REQUIRE_ONCE],true)) throw new \RuntimeException('Solo require statici.');
                $e=$s->expr->expr;
                if(!$e instanceof Expr\BinaryOp\Concat || !$e->left instanceof Node\Scalar\MagicConst\Dir || !$e->right instanceof Node\Scalar\String_) throw new \RuntimeException('Include non statico.');
                return $base+['kind'=>'include','target'=>$e->right->value,'once'=>$s->expr->type===Expr\Include_::TYPE_REQUIRE_ONCE];
            }
            $calls=[]; $e=$s->expr; $readOnly=false;
            while($e instanceof Expr\MethodCall) {
                if(!$e->name instanceof Node\Identifier) throw new \RuntimeException('Metodo dinamico.');
                array_unshift($calls,[$e->name->toString(),$e->args]); $e=$e->var;
            }
            if(!$e instanceof Expr\StaticCall || !$e->class instanceof Node\Name || ltrim($e->class->toString(),'\\')!=='Illuminate\\Support\\Facades\\Route' || !$e->name instanceof Node\Identifier) throw new \RuntimeException('Non è una dichiarazione Route nativa riconosciuta.');
            array_unshift($calls,[$e->name->toString(),$e->args]); $ops=[]; $children=null; $type=null;
            foreach($calls as $callIndex=>[$method,$args]) {
                if($children!==null)throw new \RuntimeException('Modificatori dopo group non supportati.');
                if($method==='group') {
                    if ($type!==null) throw new \RuntimeException('Gruppo ambiguo.');
                    $type='group'; $closure=end($args)->value ?? null;
                    if(!$closure instanceof Expr\Closure || $closure->uses || $closure->params || $closure->static) throw new \RuntimeException('Gruppo con contesto dinamico.');
                    if(count($args)===2) {
                        if($ops)throw new \RuntimeException('Attributi group con catena non dimostrabili.');
                        $attributes=$this->literal($args[0]->value);
                        if(!is_array($attributes)||array_diff(array_keys($attributes),['prefix','as','middleware','controller','domain','where']))throw new \RuntimeException('Attributi group non supportati.');
                        $ops[]=['method'=>'attributes','args'=>[$attributes]];
                    }
                    elseif(count($args)!==1) throw new \RuntimeException('Gruppo non riconosciuto.');
                    $children=array_map(fn($n)=>$this->statement($n,$code),$closure->stmts);
                    if(array_filter($children,fn($n)=>!empty($n['readOnly'])))$readOnly=true;
                    if(array_filter($children,fn($n)=>$n['kind']==='unknown' || $n['kind']==='include')) throw new \RuntimeException('Gruppo con codice/include non acquisibile in sicurezza.');
                    continue;
                }
                if(!in_array($method,array_merge(self::VERBS,self::MODIFIERS),true) || $method==='missing') throw new \RuntimeException('Macro/callback o metodo non supportato: '.$method);
                $values=[];
                foreach($args as $argumentIndex=>$arg) {
                    if($arg->unpack || $arg->name) throw new \RuntimeException('Argomenti dinamici/nominati.');
                    if(in_array($method,['get','post','put','patch','delete','options','match','any'],true)&&$argumentIndex===($method==='match'?2:1)&&($arg->value instanceof Expr\Closure || $arg->value instanceof Expr\ArrowFunction)) {
                        $values[]=['closure'=>true];$readOnly=true;
                    } else $values[]=$this->literal($arg->value);
                }
                if(in_array($method,self::VERBS,true)) { if($type!==null) throw new \RuntimeException('Più dichiarazioni concatenate.'); $type='route'; }
                $ops[]=['method'=>$method,'args'=>$values];
            }
            if(!$type) throw new \RuntimeException('Dichiarazione incompleta.');
            $counts=array_count_values(array_column($ops,'method'));
            foreach(['name','prefix','domain','controller','only','except','names','parameters'] as $modifier)if(($counts[$modifier]??0)>1)$readOnly=true;
            return $base+['kind'=>$type,'ops'=>$ops,'readOnly'=>$readOnly,'readOnlyReason'=>$readOnly?'Closure/callback o modificatori ripetuti non normalizzabili: osservati, mai riscritti.':null]+($children===null?[]:['children'=>$children]);
        } catch(\Throwable $e) { return $base+['kind'=>'unknown','reason'=>$e->getMessage(),'code'=>substr($code,$start,$end-$start+1)]; }
    }

    public function valueCode(mixed $v): string
    {
        if(is_array($v)) {
            if(isset($v['closure']))throw new \RuntimeException('Closure HOST: mai generata o modificata dall’editor.');
            if(isset($v['class']) && count($v)===1) return '\\'.$this->className($v['class']).'::class';
            if(isset($v['enum'],$v['case']) && count($v)===2) {
                if(!preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/D',$v['case'])) throw new \RuntimeException('Caso enum non valido.');
                return '\\'.$this->className($v['enum']).'::'.$v['case'].'->value';
            }
            if(isset($v['concat']) && count($v)===1 && is_array($v['concat']) && count($v['concat'])===2) return '('.$this->valueCode($v['concat'][0]).' . '.$this->valueCode($v['concat'][1]).')';
            $parts=[]; foreach($v as $k=>$x) $parts[]=var_export($k,true).' => '.$this->valueCode($x);
            return '['.implode(', ',$parts).']';
        }
        if(!is_scalar($v) && $v!==null) throw new \RuntimeException('Valore non ammesso.');
        return var_export($v,true);
    }

    public function className(mixed $name): string
    {
        if(!is_string($name) || !preg_match('/\A[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)*\z/D',ltrim($name,'\\'))) throw new \RuntimeException('Nome classe non valido.');
        return ltrim($name,'\\');
    }

    public function render(array $nodes, int $depth=0): string
    {
        if($depth>24 || count($nodes)>2000) throw new \RuntimeException('Struttura oltre i limiti.');
        $code=''; $indent=str_repeat('    ',$depth);
        foreach($nodes as $node) {
            if(!empty($node['readOnly']))throw new \RuntimeException('Nodo HOST in sola lettura.');
            foreach($node['comments']??[] as $comment) $code.=$indent.$comment."\n";
            if($node['kind']==='include') {
                $target=$node['target'];
                if(!is_string($target)||!preg_match('~\A/[A-Za-z0-9_/-]+\.php\z~D',$target)||str_contains($target,'..')) throw new \RuntimeException('Include non sicuro.');
                $code.=$indent.'require'.(!empty($node['once'])?'_once':'').' __DIR__ . '.var_export($target,true).";\n"; continue;
            }
            if(!in_array($node['kind'],['group','route'],true)) throw new \RuntimeException('Codice dinamico: sola lettura.');
            $expression='\\Illuminate\\Support\\Facades\\Route'; $separator='::'; $attributes=null;
            foreach($node['ops'] as $op) {
                $method=$op['method'];
                if($method==='attributes') { $attributes=$this->valueCode($op['args'][0]); continue; }
                if(!in_array($method,array_merge(self::VERBS,self::MODIFIERS,['attributes']),true)||$method==='missing') throw new \RuntimeException('Metodo non ammesso.');
                $expression.=$separator.$method.'('.implode(', ',array_map($this->valueCode(...),$op['args'])).')'; $separator='->';
            }
            if($node['kind']==='group') $expression.=$separator.'group('.($attributes!==null?$attributes.', ':'')."function () {\n".$this->render($node['children']??[],$depth+1).$indent.'})';
            $code.=$indent.$expression.";\n";
        }
        $this->ast("<?php\n".$code);
        return $code;
    }
}
