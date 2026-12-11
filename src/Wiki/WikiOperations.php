<?php
/** File: src/Wiki/WikiOperations.php — Versione componente: 0.2.0 — 2026-12-08.
 * Journal di business recuperabile, non una seconda coda. Nessun retry cieco dopo commit.
 * Percentuale 0 durante lavoro non misurato e 100 solo a conclusione. WIKI_API.md.
 */
namespace MyVueFramework\Wiki;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Str;
final class WikiOperations
{
    public function __construct(private WikiStore $store,private WikiPrincipal $principals){}
    public function begin(Authenticatable $user,?string $book,string $type,array $plan,?string $key=null): object
    {
        $this->store->requireReady();$a=$this->principals->identity($user)??throw new WikiException('identita-non-utilizzabile',403);$key??=(string)Str::uuid();if(!Str::isUuid($key))throw new WikiException('chiave-operazione-non-valida');
        $hash=hash('sha256',app(\MyVueFramework\Wiki\Content\DocumentSchema::class)->canonical($plan));
        return $this->store->db()->transaction(function()use($a,$book,$type,$plan,$key,$hash){
            $q=$this->store->table('operations')->where('actor_type',$a['type'])->where('actor_key',$a['key'])->where('type',$type)->where('idempotency_key',$key);$existing=$q->first();
            if($existing){if($existing->request_hash!==$hash||$existing->book_uuid!==$book)throw new WikiException('operazione-differente-con-la-stessa-chiave',409);return $existing;}
            $id=(string)Str::uuid();$this->store->table('operations')->insert(['uuid'=>$id,'book_uuid'=>$book,'actor_type'=>$a['type'],'actor_key'=>$a['key'],'type'=>$type,'state'=>'planned','request_hash'=>$hash,'idempotency_key'=>$key,'checkpoint_json'=>json_encode($plan,JSON_THROW_ON_ERROR),'progress'=>0,'lock_version'=>1,'created_at'=>now('UTC'),'updated_at'=>now('UTC')]);return $q->first();
        });
    }
    public function transition(object $operation,string $state,array $checkpoint=[],?array $result=null): object
    {
        $allowed=['planned'=>['staging','failed'],'staging'=>['validated','failed','uncertain'],'validated'=>['committed','failed','uncertain'],'committed'=>['cleanup_pending','completed'],'cleanup_pending'=>['completed'],'uncertain'=>[],'failed'=>[],'completed'=>[]];
        if(!in_array($state,$allowed[$operation->state]??[],true))throw new WikiException('transizione-operazione-non-consentita',409);
        $values=['state'=>$state,'checkpoint_json'=>json_encode(array_replace(json_decode($operation->checkpoint_json,true),$checkpoint),JSON_THROW_ON_ERROR),'lock_version'=>$operation->lock_version+1,'updated_at'=>now('UTC')];
        if($state==='staging')$values['started_at']=now('UTC');if($state==='committed')$values['committed_at']=now('UTC');
        if($state==='completed'){$values['finished_at']=now('UTC');$values['progress']=100;}
        if($result!==null)$values['result_json']=json_encode($result,JSON_THROW_ON_ERROR);
        if($this->store->table('operations')->where('uuid',$operation->uuid)->where('lock_version',$operation->lock_version)->update($values)!==1)throw new WikiException('operazione-concorrente',409);
        return $this->store->table('operations')->where('uuid',$operation->uuid)->first();
    }
    public function reconcile(Authenticatable $user,string $uuid): array
    {
        $status=$this->status($user,$uuid);$op=$this->store->table('operations')->where('uuid',$uuid)->first();
        if($op->state==='completed')return $status;
        if(!in_array($op->state,['committed','cleanup_pending'],true))return array_merge($status,['requires_new_plan'=>true,'message'=>'Nessuna ripetizione automatica: verificare gli oggetti in staging e preparare un nuovo piano. Gli originali sono conservati.']);
        if(!$op->result_json)throw new WikiException('ricevuta-operazione-non-disponibile',409);
        $result=json_decode($op->result_json,true,512,JSON_THROW_ON_ERROR);
        $valid=match($op->type){
            'acquire'=>isset($result['asset_uuid'])&&$this->store->table('assets')->where('uuid',$result['asset_uuid'])->where('operation_uuid',$uuid)->where('status','ready')->exists(),
            'publish'=>isset($result['publication_uuid'])&&$this->store->table('publications')->where('uuid',$result['publication_uuid'])->where('operation_uuid',$uuid)->where('status','ready')->exists(),
            'export'=>(json_decode($op->checkpoint_json,true)['format']??null)==='pdf'&&app(WikiPdfExport::class)->reconcile($user,$uuid),
            'import'=>isset($result['book_uuid'])&&$this->store->table('books')->where('uuid',$result['book_uuid'])->exists(),
            default=>false,
        };
        if(!$valid)return array_merge($status,['requires_review'=>true,'message'=>'Esito da verificare: nessuna scrittura o cancellazione ripetuta automaticamente.']);
        $this->transition($op,'completed',[],$result);return $this->status($user,$uuid);
    }
    public function status(Authenticatable $user,string $uuid): array
    {
        $a=$this->principals->identity($user)??throw new WikiException('identita-non-utilizzabile',403);
        $r=$this->store->table('operations')->where('uuid',$uuid)->where('actor_type',$a['type'])->where('actor_key',$a['key'])->first()??throw new WikiException('operazione-non-disponibile',404);
        if($r->book_uuid!==null){$book=$this->store->book($r->book_uuid);$checkpoint=json_decode($r->checkpoint_json,true);app(\MyVueFramework\Wiki\Policies\WikiPolicy::class)->authorize($user,$book,'read',$checkpoint['join_uuid']??null);}
        return ['uuid'=>$r->uuid,'state'=>$r->state,'progress'=>$r->state==='completed'?100:null,'result'=>$r->result_json?json_decode($r->result_json,true):null];
    }
}
