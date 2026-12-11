<?php
/** File: src/Wiki/WikiPublications.php — Versione componente: 0.1.1 — 2026-12-08.
 * Pubblicazioni intere coerenti, manifest immutabile e journal. Nessuna pubblicazione parziale.
 * Preparazione fuori transazione; commit soltanto se sequence/policy sono ancora attuali.
 */
namespace MyVueFramework\Wiki;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Str;
use MyVueFramework\Wiki\Policies\WikiPolicy;
use MyVueFramework\Wiki\Content\DocumentSchema;
final class WikiPublications
{
    public function __construct(private WikiStore $store,private WikiPolicy $policy,private WikiLibrary $library,private WikiOperations $operations,private WikiPrincipal $principals,private DocumentSchema $schema){}
    public function publish(Authenticatable $user,string $id,int $expected,string $label,?string $key=null): array
    {
        $book=$this->store->book($id);$this->policy->authorize($user,$book,'publish');
        if(trim($label)===''||mb_strlen($label)>255)throw new WikiException('nome-edizione-obbligatorio');
        $op=$this->operations->begin($user,$id,'publish',['book_version'=>$expected,'label'=>$label],$key);
        if($op->state==='completed')return json_decode($op->result_json,true);
        if($op->state!=='planned')throw new WikiException('verificare-esito-pubblicazione-precedente',409);
        $op=$this->operations->transition($op,'staging');$manifest=['schema_version'=>'1.0.0','book'=>['uuid'=>$id,'title'=>$book->title,'metadata'=>json_decode($book->metadata_json,true),'typography'=>json_decode($book->typography_json,true),'print_profile'=>json_decode($book->print_profile_json,true)],'nodes'=>[],'joins'=>[],'positions'=>[],'assets'=>[],'access'=>[]];
        $positions=$this->store->table('joins')->where('book_uuid',$id)->whereNull('deleted_at')->orderBy('sort_key')->orderBy('uuid')->get()->keyBy('uuid');
        foreach($positions as $j){
            // Escludere l'intero ramo non destinato ai lettori, mai figli orfani.
            $cursor=$j;$seen=[];$visible=true;while($cursor){if(isset($seen[$cursor->uuid]))throw new WikiException('ciclo-nella-struttura',409);$seen[$cursor->uuid]=true;if(!$cursor->reader_visible){$visible=false;break;}if($cursor->parent_uuid!==null&&!isset($positions[$cursor->parent_uuid]))throw new WikiException('genitore-non-disponibile',409);$cursor=$cursor->parent_uuid===null?null:$positions[$cursor->parent_uuid];}if(!$visible)continue;
            // Una pubblicazione non aggira rami ai quali il pubblicatore non può accedere.
            $this->policy->authorize($user,$book,'publish',$j->uuid);$this->policy->authorize($user,$book,'read',$j->uuid);
            if(!$j->reader_visible)continue;
            $manifest['access'][$j->uuid]=$this->policy->fingerprint($book,$j->uuid);$manifest['joins'][]=$j->uuid;$manifest['positions'][$j->uuid]=['uuid'=>$j->uuid,'parent_uuid'=>$j->parent_uuid,'kind'=>$j->kind,'node_uuid'=>$j->node_uuid,'label'=>$j->label,'sort_key'=>$j->sort_key,'target_book_uuid'=>$j->target_book_uuid,'target_join_uuid'=>$j->target_join_uuid];
            if($j->kind!=='content')continue;
            $n=$this->store->table('nodes')->where('book_uuid',$id)->where('uuid',$j->node_uuid)->whereNull('deleted_at')->first();if(!$n||!$n->head_revision_uuid)throw new WikiException('contenuto-incompleto',409);
            $manifest['nodes'][$n->uuid]=$n->head_revision_uuid;
            foreach($this->store->table('references')->where('book_uuid',$id)->where('source_revision_uuid',$n->head_revision_uuid)->where('target_kind','asset')->get() as $ref){$a=$this->store->table('assets')->where('uuid',$ref->target_asset_uuid)->where('status','ready')->whereNull('deleted_at')->first();if(!$a)throw new WikiException('allegato-non-pronto',409);$manifest['assets'][$a->uuid]=$a->sha256;}
        }
        $op=$this->operations->transition($op,'validated');$actor=$this->principals->identity($user)??throw new WikiException('identita-non-utilizzabile',403);
        $out=$this->store->mutate($id,$expected,function($b)use($user,$book,$manifest,$op,$actor,$label){
            $this->policy->authorize($user,$b,'publish');
            if((int)$b->mutation_sequence!==(int)$book->mutation_sequence+1||(int)$b->policy_version!==(int)$book->policy_version)throw new WikiException('opera-modificata-ripreparare-la-pubblicazione',409);
            foreach($manifest['joins'] as $join){$this->policy->authorize($user,$b,'read',$join);$this->policy->authorize($user,$b,'publish',$join);}
            $uuid=(string)Str::uuid();$json=$this->schema->canonical($manifest);$this->store->table('publications')->insert(['uuid'=>$uuid,'book_uuid'=>$b->uuid,'label'=>$label,'status'=>'ready','source_sequence'=>$book->mutation_sequence,'manifest_schema_version'=>'1.0.0','manifest_json'=>$json,'checksum'=>hash('sha256',$json),'references_version'=>1,'operation_uuid'=>$op->uuid,'created_by_type'=>$actor['type'],'created_by_key'=>$actor['key'],'created_at'=>now('UTC'),'updated_at'=>now('UTC'),'published_at'=>now('UTC')]);
            foreach($manifest['assets'] as $asset=>$hash)$this->store->table('references')->insert(['uuid'=>(string)Str::uuid(),'book_uuid'=>$b->uuid,'source_kind'=>'publication','source_publication_uuid'=>$uuid,'target_kind'=>'asset','target_book_uuid'=>$b->uuid,'target_asset_uuid'=>$asset,'relation'=>'snapshot','reference_key'=>hash('sha256',$uuid.$asset),'created_at'=>now('UTC')]);
            $this->store->table('books')->where('uuid',$b->uuid)->update(['current_publication_uuid'=>$uuid]);$result=['publication_uuid'=>$uuid,'book_version'=>$b->lock_version];$this->operations->transition($op,'committed',[],$result);return $result;
        });
        $this->operations->transition($this->store->table('operations')->where('uuid',$op->uuid)->first(),'completed',[],$out);return $out;
    }
}
