<?php
/** File: src/Wiki/WikiGuide.php — Versione componente: 0.2.0 — 2026-12-08.
 * Bundle Composer fidato, sola lettura senza DB; verifica checksum e sorgenti pubbliche.
 * Fonte canonica Wiki, proiezioni verificate e export Markdown gerarchico. WIKI_API.md.
 */
namespace MyVueFramework\Wiki;
use MyVueFramework\Wiki\Content\DocumentSchema;
final class WikiGuide
{
    public function bundle(): array
    {
        $root=dirname(__DIR__,2).'/documentation/Wiki/';$manifest=json_decode(file_get_contents($root.'manifest.json'),true,512,JSON_THROW_ON_ERROR);$json=file_get_contents($root.'guide.json');
        if(!hash_equals($manifest['guide_sha256'],hash('sha256',$json)))throw new WikiException('guida-non-verificabile',503);
        return json_decode($json,true,512,JSON_THROW_ON_ERROR);
    }
    public function checkSources(): array
    {
        $bundle=$this->bundle();$root=dirname(__DIR__,2);$changed=[];
        $directory=$root.'/documentation/Wiki/';$manifest=json_decode(file_get_contents($directory.'manifest.json'),true,512,JSON_THROW_ON_ERROR);
        if(isset($manifest['frontend'])){
            if(!is_file($directory.'index.json')||!hash_equals($manifest['frontend']['index_sha256'],hash_file('sha256',$directory.'index.json')))throw new WikiException('indice-guida-non-verificabile',503);
            foreach($manifest['frontend']['chapters'] as $id=>$hash){if(!preg_match('/^[a-f0-9-]{36}$/D',$id)||!is_file($directory.'chapters/'.$id.'.json')||!hash_equals($hash,hash_file('sha256',$directory.'chapters/'.$id.'.json')))throw new WikiException('capitolo-guida-non-verificabile',503);}
        }
        $allowed='(?:README|SECURITY|[A-Z_]+_API|INSTALLATION|DEVELOPMENT_MODE|UX_GUIDELINES|THIRD_PARTY_NOTICES|CHANGELOG|GUIDE|HISTORY)\.md';
        $canonical=($manifest['source_authority']??null)==='documentation-wiki-manual';
        foreach($bundle['sources'] as $s){
            $source=$s['path']??'';
            $modern=preg_match('~^documentation/Wiki/manual/'.$allowed.'$~D',$source)===1;
            if(!$modern&&!preg_match('~^(README|SECURITY|[A-Z_]+_API)\.md$~D',$source))throw new WikiException('sorgente-documentale-non-consentita');
            if($canonical&&!$modern)throw new WikiException('fonte-editoriale-incompleta');
            $path=$root.'/'.$source;
            if(!is_file($path)||!is_string($s['sha256']??null)||!hash_equals($s['sha256'],hash_file('sha256',$path)))$changed[]=$source;
            if($modern){
                $projection=$s['projection']??'';
                if($projection!==basename($source))throw new WikiException('proiezione-documentale-non-consentita');
                $path=$root.'/'.$projection;
                if(!is_file($path)||!is_string($s['projection_sha256']??null)||!hash_equals($s['projection_sha256'],hash_file('sha256',$path)))$changed[]=$projection;
            }
        }
        foreach($manifest['editorial_checksums']??[] as $name=>$hash){
            if(!in_array($name,['editorial.json','contracts.json','examples.json','navigation-map.json'],true))throw new WikiException('indice-editoriale-non-consentito');
            if(!is_file($directory.$name)||!is_string($hash)||!hash_equals($hash,hash_file('sha256',$directory.$name)))$changed[]='documentation/Wiki/'.$name;
        }
        return ['sources'=>count($bundle['sources']),'nodes'=>count($bundle['nodes']),'changed'=>array_values(array_unique($changed)),
            'editorial_review'=>$canonical?'consolidated':'pending','functional_review'=>'user-validation-pending'];
    }
    public function markdown(): string
    {
        $b=$this->bundle();$out='# '.$b['book']['title']."\n\n";
        $inline=function($n)use(&$inline){if($n['type']==='text'){ $text=$n['text'];foreach($n['marks']??[] as $m)$text=match($m['type']){'code'=>'`'.$text.'`','bold'=>'**'.$text.'**','italic'=>'*'.$text.'*','link'=>'['.$text.']('.$m['attrs']['href'].')',default=>$text};return $text;}return implode('',array_map($inline,$n['content']??[]));};
        $render=function($n)use(&$render,$inline){if($n['type']==='table'){$rows=array_map($render,$n['content']);$header=array_shift($rows);return "\n".$header.'| '.implode(' | ',array_fill(0,count($n['content'][0]['content']),'---'))." |\n".implode('',$rows)."\n";}return match($n['type']){
            'text'=>$inline($n),'paragraph'=>$inline($n)."\n\n",'heading'=>str_repeat('#',max(1,min(6,$n['attrs']['level']))).' '.$inline($n)."\n\n",'codeBlock'=>"```".($n['attrs']['language']??'text')."\n".$inline($n)."\n```\n\n",'listItem'=>'- '.trim(implode('',array_map($render,$n['content'])))."\n",'table'=>"\n".implode('',array_map($render,$n['content']))."\n",'tableRow'=>'| '.implode(' | ',array_map(fn($cell)=>str_replace('|','\\|',trim($inline($cell))),$n['content']))." |\n",'myWikiExample'=>'[Playground: '.$n['attrs']['example_key']."]\n\n",default=>implode('',array_map($render,$n['content']??[])),};};
        $positions=array_column($b['positions'],null,'uuid');
        foreach($b['positions'] as $p){
            if(!preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/D',$p['uuid']))throw new WikiException('posizione-guida-non-valida');
            $depth=0;$parent=$p['parent_uuid'];$seen=[];
            while($parent!==null){if(isset($seen[$parent])||!isset($positions[$parent]))throw new WikiException('gerarchia-guida-non-valida');$seen[$parent]=true;$depth++;$parent=$positions[$parent]['parent_uuid'];}
            $node=$b['nodes'][$p['node_uuid']];
            $out.='<a id="mywiki-join-'.$p['uuid'].'"></a>'."\n\n".str_repeat('#',min(6,$depth+2)).' '.$node['title']."\n\n".$render($node['content']['document']);
        }
        return $out;
    }
}
