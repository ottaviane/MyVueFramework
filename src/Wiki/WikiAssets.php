<?php
/** File: src/Wiki/WikiAssets.php — Versione componente: 0.1.0 — 2026-12-07.
 * Acquisizione immutabile con journal, MIME/hash e commit CAS dopo IO verificato.
 * Stream autorizzato per revisione/posizione, mai URL pubbliche per UUID. WIKI_API.md.
 */
namespace MyVueFramework\Wiki;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use MyVueFramework\Wiki\Policies\WikiPolicy;
final class WikiAssets
{
    public function __construct(private WikiStore $store,private WikiPolicy $policy,private WikiOperations $operations,private WikiPrincipal $principals){}
    public function disk(){ $name=config('myvue-framework.wiki.disk');if(!is_string($name)||$name===''||config('filesystems.disks.'.$name.'.visibility')!=='private')throw new WikiException('predisporre-un-disco-wiki-privato',503);return Storage::disk($name); }
    /** Classificazione unica per upload e import; nessun tipo derivato dal nome file. */
    public function kindForMime(string $mime): string
    {
        return match(true){in_array($mime,['image/png','image/jpeg','image/webp','image/gif'],true)=>'image',$mime==='application/pdf'=>'document',in_array($mime,['audio/mpeg','audio/ogg','audio/wav','audio/x-wav'],true)=>'audio',in_array($mime,['video/mp4','video/webm','video/ogg'],true)=>'video',in_array($mime,['text/plain','application/zip','application/octet-stream','application/vnd.openxmlformats-officedocument.wordprocessingml.document'],true)=>'attachment',default=>throw new WikiException('tipo-file-non-consentito')};
    }
    public function upload(Authenticatable $user,string $book,string $join,UploadedFile $file,?string $key=null): array
    {
        $b=$this->store->book($book);$this->policy->authorize($user,$b,'edit',$join);
        if(!$file->isValid()||$file->getSize()>(config('myvue-framework.config.enabled')?app(WikiSettings::class)->bytes('asset'):config('myvue-framework.wiki.limits.asset_bytes',20971520)))throw new WikiException('file-non-valido-o-troppo-grande',413);
        $mime=$file->getMimeType();$kind=$this->kindForMime($mime);
        $name=mb_substr(basename(str_replace('\\','/',$file->getClientOriginalName())),0,255);$name=preg_replace('/[\x00-\x1f\x7f]/u','',$name);$hash=hash_file('sha256',$file->getRealPath());
        $op=$this->operations->begin($user,$book,'acquire',['join_uuid'=>$join,'sha256'=>$hash,'size'=>$file->getSize()],$key);
        if($op->state==='completed')return json_decode($op->result_json,true);
        if($op->state!=='planned')throw new WikiException('verificare-esito-del-caricamento-precedente',409);
        $asset=(string)Str::uuid();$object='books/'.$book.'/'. $kind.'/'.$asset;$disk=$this->disk();
        $op=$this->operations->transition($op,'staging',['object_key'=>$object,'disk'=>config('myvue-framework.wiki.disk')]);
        try{
            $input=fopen($file->getRealPath(),'rb');try{$ok=$disk->put($object,$input,['visibility'=>'private']);}finally{if(is_resource($input))fclose($input);}
            if(!$ok||$disk->size($object)!==$file->getSize())throw new WikiException('verifica-file-fallita',503);
            $stream=$disk->readStream($object);if(!is_resource($stream))throw new WikiException('verifica-file-fallita',503);$ctx=hash_init('sha256');hash_update_stream($ctx,$stream);fclose($stream);if(!hash_equals($hash,hash_final($ctx)))throw new WikiException('verifica-file-fallita',503);
            $op=$this->operations->transition($op,'validated');$a=$this->principals->identity($user)??throw new WikiException('identita-non-utilizzabile',403);
            $result=$this->store->mutate($book,null,function($fresh)use($user,$join,$asset,$object,$kind,$mime,$name,$hash,$file,$op,$a){
                $this->policy->authorize($user,$fresh,'edit',$join);
                $this->store->table('assets')->insert(['uuid'=>$asset,'book_uuid'=>$fresh->uuid,'kind'=>$kind,'disk'=>config('myvue-framework.wiki.disk'),'object_key'=>$object,'object_locator_hash'=>hash('sha256',json_encode([config('myvue-framework.wiki.disk'),$object])),'original_name'=>$name,'detected_mime'=>$mime,'byte_size'=>$file->getSize(),'sha256'=>$hash,'metadata_json'=>'{}','status'=>'ready','operation_uuid'=>$op->uuid,'created_by_type'=>$a['type'],'created_by_key'=>$a['key'],'created_at'=>now('UTC'),'updated_at'=>now('UTC')]);
                $out=['asset_uuid'=>$asset,'join_uuid'=>$join,'kind'=>$kind,'name'=>$name,'mime'=>$mime];$this->operations->transition($op,'committed',[], $out);return $out;
            });
            $current=$this->store->table('operations')->where('uuid',$op->uuid)->first();$this->operations->transition($current,'completed',[],$result);return $result;
        }catch(\Throwable $e){
            // Non cancellare l'oggetto su esito incerto: il journal ne conserva la chiave.
            $current=$this->store->table('operations')->where('uuid',$op->uuid)->first();
            if($current&&in_array($current->state,['staging','validated'],true))$this->operations->transition($current,'uncertain');
            if($e instanceof WikiException)throw $e;throw new WikiException('caricamento-non-confermato-verificare-operazione',503);
        }
    }
    public function response(?Authenticatable $user,string $book,string $asset,string $join,string $revision,bool $download,?string $range)
    {
        $b=$this->store->book($book);$a=$this->store->table('assets')->where('book_uuid',$book)->where('uuid',$asset)->first()??throw new WikiException('risorsa-non-disponibile',404);
        $r=$this->store->table('revisions')->where('book_uuid',$book)->where('uuid',$revision)->first()??throw new WikiException('risorsa-non-disponibile',404);
        $download=$download||$a->kind==='attachment';$this->policy->asset($user,$b,$a,$r,$join,$download);
        $stream=Storage::disk($a->disk)->readStream($a->object_key);if(!is_resource($stream))throw new WikiException('file-non-disponibile',503);
        $size=(int)$a->byte_size;$start=0;$end=max(0,$size-1);$status=200;$headers=['Content-Type'=>$a->detected_mime,'X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store','Content-Security-Policy'=>"default-src 'none'; sandbox",'Content-Disposition'=>($download?'attachment':'inline').'; filename="asset"; filename*=UTF-8\'\''.rawurlencode($a->original_name)];
        $seekable=stream_get_meta_data($stream)['seekable']??false;if($seekable)$headers['Accept-Ranges']='bytes';
        if($range!==null){
            if(!$seekable||!preg_match('/^bytes=(\d*)-(\d*)$/D',$range,$m)||($m[1]===''&&$m[2]==='')){fclose($stream);abort(416);}
            if($m[1]===''){$length=(int)$m[2];$start=max(0,$size-$length);}else{$start=(int)$m[1];if($m[2]!=='')$end=min($end,(int)$m[2]);}
            if($start>$end||$start>=$size){fclose($stream);abort(416);}if(fseek($stream,$start)!==0){fclose($stream);abort(416);}$status=206;$headers['Content-Range']='bytes '.$start.'-'.$end.'/'.$size;
        }
        $length=$size===0?0:$end-$start+1;$headers['Content-Length']=(string)$length;
        return response()->stream(function()use($stream,$length){try{$left=$length;while($left>0&&!feof($stream)){$chunk=fread($stream,min(65536,$left));if($chunk===false||$chunk==='')break;$left-=strlen($chunk);echo $chunk;}}finally{fclose($stream);}},$status,$headers);
    }
}
