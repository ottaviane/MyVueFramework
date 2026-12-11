<?php
/** File: src/Wiki/Content/DocumentSchema.php — Versione componente: 0.4.0 — 2026-12-08.
 * Schema ProseMirror validato e proiettato lato backend per editor, viewer e stampa.
 * Rifiuta tipi sconosciuti, HTML/CSS/esecuzione, ID duplicati e payload fuori budget.
 * Tipi ammessi espliciti, tabelle/media/esempi con whitelist e riferimenti autorizzati.
 * Nessun Tiptap PHP, parser HTML o secondo documento editabile. WIKI_API.md.
 */
namespace MyVueFramework\Wiki\Content;

use Illuminate\Support\Str;
use MyVueFramework\Wiki\WikiException;

final class DocumentSchema
{
    public const VERSION = '1.0.0';
    public const EDITOR = 'mywiki-prosemirror-1';
    private const BLOCKS = ['paragraph','heading','blockquote','bulletList','orderedList','codeBlock','horizontalRule','table','myWikiImage','myWikiAttachment','myWikiPdf','myWikiAudio','myWikiVideo','myWikiCallout','myWikiPageBreak','myWikiExample'];
    private array $ids = [];
    private int $count = 0;
    /** Registro pubblico limitato alla singola validate(): nessuna cache tra richieste/cataloghi. */
    private ?array $examples = null;

    public function empty(): array
    {
        return ['schema_version'=>self::VERSION,'editor_schema'=>self::EDITOR,'document'=>[
            'type'=>'doc','content'=>[['type'=>'paragraph','attrs'=>['id'=>(string)Str::uuid()]]],
        ]];
    }

    public function validate(array $value): array
    {
        $this->ids=[]; $this->count=0; $this->examples=null;
        $this->keys($value,['schema_version','editor_schema','document']);
        if (($value['schema_version']??null)!==self::VERSION || ($value['editor_schema']??null)!==self::EDITOR) throw new WikiException('schema-non-supportato');
        try { $encoded=json_encode($value,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE); }
        catch (\JsonException) { throw new WikiException('documento-non-valido'); }
        if (strlen($encoded)>(config('myvue-framework.config.enabled')?app(\MyVueFramework\Wiki\WikiSettings::class)->bytes('document'):config('myvue-framework.wiki.limits.document_bytes',1048576))) throw new WikiException('documento-troppo-grande',413);
        $this->node($value['document']??null,'root',0);
        return $value;
    }

    private function keys(array $v,array $allowed): void
    {
        if (array_diff(array_keys($v),$allowed)) throw new WikiException('attributi-non-consentiti');
    }

    private function node(mixed $n,string $parent,int $depth): void
    {
        if (!is_array($n) || array_is_list($n) || ++$this->count>config('myvue-framework.wiki.limits.document_nodes',10000) || $depth>config('myvue-framework.wiki.limits.document_depth',64)) throw new WikiException('struttura-documento-non-valida');
        $this->keys($n,['type','attrs','content','text','marks']);
        $type=$n['type']??null;
        $allowed=match($parent) {
            'root'=>['doc'], 'doc','blockquote','listItem','tableCell','tableHeader','myWikiCallout'=>self::BLOCKS,
            'table'=>['tableRow'],'tableRow'=>['tableCell','tableHeader'],
            'bulletList','orderedList'=>['listItem'],
            'paragraph','heading'=>['text','hardBreak'], 'codeBlock'=>['text'], default=>[],
        };
        if (!is_string($type) || !in_array($type,$allowed,true)) throw new WikiException('tipo-contenuto-non-supportato');
        $attrs=$n['attrs']??[];
        if (!is_array($attrs)) throw new WikiException('attributi-non-validi');
        if ($type==='doc' || $type==='text' || $type==='hardBreak') {
            if ($attrs) throw new WikiException('attributi-non-consentiti');
        } else {
            $extra=match($type) {'heading'=>['level'],'orderedList'=>['start'],'codeBlock'=>['language'],'tableCell','tableHeader'=>['colspan','rowspan','colwidth','align'],'myWikiImage'=>['asset_uuid','alt','caption','width','alignment'],'myWikiAttachment','myWikiPdf','myWikiAudio','myWikiVideo'=>['asset_uuid','label','caption'],'myWikiCallout'=>['tone'],'myWikiExample'=>['example_key','contract_version','props'],default=>[]};
            if(in_array($type,['paragraph','heading'],true))$extra=array_merge($extra,['textAlign']);
            $this->keys($attrs,array_merge(['id'],$extra));
            if(isset($attrs['align'])&&!in_array($attrs['align'],['left','right','center'],true))throw new WikiException('allineamento-non-valido');
            if(isset($attrs['textAlign'])&&!in_array($attrs['textAlign'],['left','right','center','justify'],true))throw new WikiException('allineamento-non-valido');
            if(str_starts_with($type,'myWiki')&&isset($attrs['asset_uuid'])&&(!is_string($attrs['asset_uuid'])||!Str::isUuid($attrs['asset_uuid'])))throw new WikiException('asset-non-valido');
            if(in_array($type,['myWikiImage','myWikiAttachment','myWikiPdf','myWikiAudio','myWikiVideo'],true)&&!isset($attrs['asset_uuid']))throw new WikiException('asset-obbligatorio');
            foreach(['alt','caption','label'] as $label)if(isset($attrs[$label])&&(!is_string($attrs[$label])||mb_strlen($attrs[$label])>1000))throw new WikiException('didascalia-non-valida');
            if(isset($attrs['width'])&&(!is_int($attrs['width'])||$attrs['width']<1||$attrs['width']>2400))throw new WikiException('dimensione-immagine-non-valida');
            if(isset($attrs['alignment'])&&!in_array($attrs['alignment'],['left','center','right'],true))throw new WikiException('allineamento-non-valido');
            if($type==='myWikiExample'){
                if(!is_string($attrs['example_key']??null))throw new WikiException('esempio-non-autorizzato');
                $this->examples ??= json_decode(file_get_contents(dirname(__DIR__,3).'/documentation/Wiki/examples.json'),true,512,JSON_THROW_ON_ERROR)['examples'];
                $definition=$this->examples[$attrs['example_key']]??null;$values=$attrs['props']??[];if(!$definition||!is_array($values)||array_diff(array_keys($values),array_keys($definition['props']))||($attrs['contract_version']??'1.0.0')!=='1.0.0')throw new WikiException('esempio-non-autorizzato');
                foreach($values as $key=>$v){$rule=$definition['props'][$key];if(!in_array($rule['type'],['enum','boolean','string'],true)||$rule['type']==='string'&&(!is_string($v)||mb_strlen($v)>($rule['maxLength']??256))||$rule['type']==='enum'&&!in_array($v,$rule['values'],true)||$rule['type']==='boolean'&&!is_bool($v))throw new WikiException('props-esempio-non-valide');}
            }
            if($type==='myWikiCallout'&&!in_array($attrs['tone']??'info',['info','tip','warning','danger'],true))throw new WikiException('nota-non-valida');
            foreach(['colspan','rowspan'] as $span)if(isset($attrs[$span])&&(!is_int($attrs[$span])||$attrs[$span]<1||$attrs[$span]>50))throw new WikiException('tabella-non-valida');
            if(isset($attrs['colwidth'])&&(!is_array($attrs['colwidth'])||count($attrs['colwidth'])>50||array_filter($attrs['colwidth'],fn($v)=>!is_int($v)||$v<1||$v>2400)))throw new WikiException('larghezza-cella-non-valida');
            $id=$attrs['id']??null;
            if (!is_string($id) || !Str::isUuid($id) || strtolower($id)!==$id || isset($this->ids[$id])) throw new WikiException('identificativi-blocchi-non-validi');
            $this->ids[$id]=true;
            if ($type==='heading' && (!is_int($attrs['level']??null) || $attrs['level']<1 || $attrs['level']>6)) throw new WikiException('livello-titolo-non-valido');
            if (isset($attrs['start']) && (!is_int($attrs['start']) || $attrs['start']<1 || $attrs['start']>1000000)) throw new WikiException('inizio-elenco-non-valido');
            if (isset($attrs['language']) && !in_array($attrs['language'],['text','php','javascript','typescript','json','html','css','sql','bash'],true)) throw new WikiException('linguaggio-non-supportato');
        }
        if ($type==='text') {
            if (!is_string($n['text']??null) || $n['text']==='' || isset($n['content']) || str_contains($n['text'],"\0")) throw new WikiException('testo-non-valido');
        } elseif (isset($n['text']) || isset($n['marks'])) throw new WikiException('struttura-documento-non-valida');
        $marks=$n['marks']??[];
        if (!is_array($marks) || !array_is_list($marks) || ($parent==='codeBlock' && $marks)) throw new WikiException('formattazione-non-valida');
        $seen=[];
        foreach ($marks as $mark) {
            if (!is_array($mark)) throw new WikiException('formattazione-non-valida');
            $this->keys($mark,['type','attrs']); $m=$mark['type']??null;
            if (!is_string($m) || isset($seen[$m]) || !in_array($m,['bold','italic','underline','strike','code','subscript','superscript','link','textStyle','highlight'],true)) throw new WikiException('formattazione-non-supportata');
            $seen[$m]=true; $ma=$mark['attrs']??[];
            if (!is_array($ma)) throw new WikiException('formattazione-non-valida');
            if ($m==='link') {
                $this->keys($ma,['href','target','rel','class']);
                $url=$ma['href']??null;
                if (!is_string($url) || strlen($url)>2048 || preg_match('/[\x00-\x20\x7f]/',$url) || (!preg_match('~^(https?://|mailto:)~i',$url)&&!preg_match('/\A#mywiki-join-[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}\z/D',$url))) throw new WikiException('collegamento-non-consentito');
                // Tiptap può emettere attributi di default, ma non classi/CSS arbitrari.
                if (($ma['class']??null)!==null || !in_array($ma['target']??null,[null,'_self','_blank'],true) || !in_array($ma['rel']??null,[null,'noopener noreferrer nofollow','noopener noreferrer','nofollow'],true)) throw new WikiException('attributi-link-non-consentiti');
            } elseif(in_array($m,['textStyle','highlight'],true)){
                $this->keys($ma,$m==='highlight'?['color']:['color','backgroundColor','fontFamily','fontSize','lineHeight']);
                foreach($ma as $k=>$v){if($v===null)continue;$ok=match($k){'color','backgroundColor'=>is_string($v)&&preg_match('/^#[a-fA-F0-9]{6}$/D',$v),'fontFamily'=>in_array($v,['serif','sans-serif','monospace'],true),'fontSize'=>is_string($v)&&preg_match('/^(1[0-9]|2[0-4])px$/D',$v),'lineHeight'=>is_numeric($v)&&$v>=1&&$v<=2.5,default=>false};if(!$ok)throw new WikiException('style-non-consentito');}
            } elseif ($ma) throw new WikiException('attributi-non-consentiti');
        }
        $children=$n['content']??[];
        if (!is_array($children) || !array_is_list($children)) throw new WikiException('struttura-documento-non-valida');
        if (in_array($type,['text','hardBreak','horizontalRule','myWikiImage','myWikiAttachment','myWikiPdf','myWikiAudio','myWikiVideo','myWikiPageBreak','myWikiExample'],true) && $children) throw new WikiException('struttura-documento-non-valida');
        if (in_array($type,['doc','blockquote','bulletList','orderedList','listItem','table','tableRow','tableCell','tableHeader','myWikiCallout'],true) && !$children) throw new WikiException('contenuto-obbligatorio');
        if ($type==='listItem' && ($children[0]['type']??null)!=='paragraph') throw new WikiException('elemento-elenco-non-valido');
        foreach ($children as $child) $this->node($child,$type,$depth+1);
    }

    public function text(array $value): string
    {
        $this->validate($value);
        $walk=function(array $n) use (&$walk): string {
            if ($n['type']==='text') return $n['text'];
            if ($n['type']==='hardBreak') return "\n";
            return ($n['attrs']['alt']??$n['attrs']['caption']??$n['attrs']['label']??'').implode('',array_map($walk,$n['content']??[])).(in_array($n['type'],self::BLOCKS,true)?"\n":'');
        };
        return trim($walk($value['document']));
    }

    public function html(array $value,?callable $assetUrl=null,array $options=[]): string
    {
        $this->validate($value);
        $escape=fn($s)=>htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        $walk=function(array $n) use (&$walk,$escape,$assetUrl,$options): string {
            $type=$n['type'];
            if ($type==='text') {
                $s=$escape($n['text']);
                foreach ($n['marks']??[] as $m) {
                    if ($m['type']==='link') $s='<a href="'.$escape($m['attrs']['href']).'" rel="noopener noreferrer nofollow">'.$s.'</a>';
                    elseif(in_array($m['type'],['textStyle','highlight'],true)){ $styles=[];foreach($m['attrs']??[] as $k=>$v)if($v!==null)$styles[]=($m['type']==='highlight'?'background-color':(['color'=>'color','backgroundColor'=>'background-color','fontFamily'=>'font-family','fontSize'=>'font-size','lineHeight'=>'line-height'][$k]??'background-color')).':'.$v;$s='<span style="'.$escape(implode(';',$styles)).'">'.$s.'</span>'; }
                    else { $tag=['bold'=>'strong','italic'=>'em','underline'=>'u','strike'=>'s','code'=>'code','subscript'=>'sub','superscript'=>'sup'][$m['type']]; $s='<'.$tag.'>'.$s.'</'.$tag.'>'; }
                }
                return $s;
            }
            if ($type==='hardBreak') return '<br>';
            if ($type==='horizontalRule') return '<hr>';
            if($type==='myWikiExample'&&isset($options['example_renderer']))return ($options['example_renderer'])($n['attrs']);
            if($type==='myWikiExample')return '<p>Esempio interattivo: '.$escape($n['attrs']['example_key']).'</p>';
            if($type==='myWikiPageBreak')return '<div class="wiki-page-break"></div>';
            if(isset($n['attrs']['asset_uuid'])&&isset($options['media_renderer']))return ($options['media_renderer'])($n);
            if(isset($n['attrs']['asset_uuid'])){
                $a=$n['attrs'];$label=$escape($a['caption']??$a['label']??$a['alt']??'Allegato');
                if(!$assetUrl)return '<figure><figcaption>'.$label.'</figcaption></figure>';
                $url=$escape($assetUrl($a['asset_uuid'],$type));
                return match($type){
                    'myWikiImage'=>'<figure><img loading="lazy" src="'.$url.'" alt="'.$escape($a['alt']??'').'"'.(isset($a['width'])?' width="'.$a['width'].'"':'').'><figcaption>'.$label.'</figcaption></figure>',
                    'myWikiAudio'=>'<figure><audio controls preload="none" src="'.$url.'"></audio><figcaption>'.$label.'</figcaption></figure>',
                    'myWikiVideo'=>'<figure><video controls preload="metadata" src="'.$url.'"></video><figcaption>'.$label.'</figcaption></figure>',
                    default=>'<p><a href="'.$url.'" rel="noopener">'.$label.'</a></p>',
                };
            }
            $children=$n['content']??[];
            if($type==='doc'&&isset($options['omit_leading_title'])&&($children[0]['type']??null)==='heading'){$plain=function($node)use(&$plain){return $node['text']??implode('',array_map($plain,$node['content']??[]));};if(trim($plain($children[0]))===trim($options['omit_leading_title']))array_shift($children);}
            $body=implode('',array_map($walk,$children));
            if ($type==='doc') return $body;
            $tag=match($type){'heading'=>'h'.$n['attrs']['level'],'paragraph'=>'p','bulletList'=>'ul','orderedList'=>'ol','listItem'=>'li','codeBlock'=>'pre','table'=>'table','tableRow'=>'tr','tableCell'=>'td','tableHeader'=>'th','myWikiCallout'=>'aside',default=>'blockquote'};
            if ($type==='codeBlock') $body='<code>'.$body.'</code>';
            return '<'.$tag.(isset($options['anchor_prefix'],$n['attrs']['id'])?' id="'.$escape($options['anchor_prefix'].'-'.$n['attrs']['id']).'"':'').(isset($n['attrs']['textAlign'])||isset($n['attrs']['align'])?' style="text-align:'.($n['attrs']['textAlign']??$n['attrs']['align']).'"':'').(in_array($type,['tableCell','tableHeader'],true)?' colspan="'.($n['attrs']['colspan']??1).'" rowspan="'.($n['attrs']['rowspan']??1).'"':'').($type==='orderedList'?' start="'.($n['attrs']['start']??1).'"':'').'>'.$body.'</'.$tag.'>';
        };
        return $walk($value['document']);
    }

    public function hash(array $value): string { return hash('sha256',$this->canonical($value)); }
    public function canonical(mixed $value): string
    {
        $normalize=function($v) use (&$normalize) {
            if (!is_array($v)) return $v;
            if (!array_is_list($v)) ksort($v,SORT_STRING);
            return array_map($normalize,$v);
        };
        return json_encode($normalize($value),JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
    }
}
