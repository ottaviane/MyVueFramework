<?php
/** File: src/Pdf/PdfProfiles.php — 0.1.0 — 2026-12-08.
 * Repository opzionale: owner/grant, revisioni append-only e CAS, nessun FK utente HOST.
 * Adapter identità/groups HOST o MyGroups nativi; nessuna prerogativa amministrativa implicita.
 */
namespace MyVueFramework\Pdf;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
final class PdfProfiles
{
    public function __construct(private PdfService $pdf){}
    private function db(){if(!config('myvue-pdf.profiles.enabled'))throw new PdfException('profile-storage-disabled',503);return DB::connection(config('myvue-pdf.profiles.connection'));}
    public function ready(): bool
    {if(!config('myvue-pdf.profiles.enabled'))return false;try{foreach(['profiles','profile_revisions','profile_grants'] as $t)if(!$this->db()->getSchemaBuilder()->hasTable('myvue_pdf_'.$t))return false;return true;}catch(\Throwable){return false;}}
    public function identity(?Authenticatable $user): array
    {
        if(!$user)throw new PdfException('profile-access-denied',403);
        $callback=config('myvue-pdf.profiles.identity');
        if($callback)$a=app()->call($callback,['user'=>$user]);
        elseif(config('myvue-framework.groups.enabled')&&app()->bound(\MyVueFramework\Groups\Contracts\GroupUsers::class)){
            $users=app(\MyVueFramework\Groups\Contracts\GroupUsers::class);$stored=$users->find((string)$user->getAuthIdentifier());
            $guard=config('myvue-framework.auth.guard')?:config('auth.defaults.guard');
            $a=$stored&&get_class($stored)===get_class($user)&&$users->enabled($stored)?['type'=>config('auth.guards.'.$guard.'.provider'),'key'=>(string)$stored->getAuthIdentifier()]:null;
        }else throw new PdfException('profile-identity-adapter-required',503);
        if(!is_array($a)||!is_string($a['type']??null)||$a['type']===''||strlen($a['type'])>64||!is_string($a['key']??null)||$a['key']===''||strlen($a['key'])>191)throw new PdfException('profile-access-denied',403);
        return ['type'=>$a['type'],'key'=>$a['key']];
    }
    private function owner(array $a,object $p): bool{return $a['type']===$p->owner_type&&$a['key']===$p->owner_key;}
    public function authorize(Authenticatable $user,object $p,string $action): void
    {
        $a=$this->identity($user);if(!in_array($action,['use','edit','share'],true)||$p->deleted_at!==null)throw new PdfException('profile-access-denied',403);
        $callback=config('myvue-pdf.profiles.authorize');if($callback&&app()->call($callback,compact('user','action')+['profile'=>$p])!==true)throw new PdfException('profile-access-denied',403);
        if($this->owner($a,$p))return;
        $groups=[];$cb=config('myvue-pdf.profiles.groups');
        if($cb)$groups=app()->call($cb,['user'=>$user]);elseif(config('myvue-framework.groups.enabled')){$g=app(\MyVueFramework\Groups\GroupsService::class);$g->clear();$groups=$g->explicit($user);}
        $grants=$this->db()->table('myvue_pdf_profile_grants')->where('profile_uuid',$p->uuid)->where('permission',$action)->get();
        foreach($grants as $grant)if(($grant->subject_type===$a['type']&&$grant->subject_key===$a['key'])||($grant->subject_type==='group'&&in_array($grant->subject_key,$groups,true)))return;
        throw new PdfException('profile-access-denied',403);
    }
    private function row(string $id): object
    {return $this->db()->table('myvue_pdf_profiles')->where('uuid',$id)->whereNull('deleted_at')->first()??throw new PdfException('profile-not-found',404);}
    public function resolve(Authenticatable $user,string $id,?string $revision=null): array
    {
        if(isset($this->pdf->catalog()['profiles'][$id]))return $this->pdf->catalog()['profiles'][$id]+['readonly'=>true,'revision'=>'1.0.0'];
        $host=config('myvue-pdf.host_profiles',[])[$id]??null;if($host){if(isset($this->pdf->catalog()['profiles'][$id]))throw new PdfException('profile-id-collision');$values=$this->pdf->profile($host['base_profile_id']??'technical',$host['values']??[]);$hostRevision=$host['revision']??hash('sha256',json_encode($values));if($revision!==null&&$revision!==$hostRevision)throw new PdfException('profile-conflict',409);return ['id'=>$id,'label'=>$host['label']??$id,'base_profile_id'=>$host['base_profile_id']??'technical','revision'=>$hostRevision,'values'=>$values,'readonly'=>true,'abilities'=>['use'=>true,'edit'=>false,'share'=>false]];}
        $p=$this->row($id);$this->authorize($user,$p,'use');
        $r=$this->db()->table('myvue_pdf_profile_revisions')->where('profile_uuid',$id)->where('uuid',$revision??$p->current_revision_uuid)->first()??throw new PdfException('profile-revision-invalid');
        return ['id'=>$p->uuid,'label'=>$p->name,'description'=>$p->description,'base_profile_id'=>$p->base_profile_id,'version'=>(int)$p->version,'revision'=>$r->uuid,'values'=>json_decode($r->payload_json,true,512,JSON_THROW_ON_ERROR),'readonly'=>false,'owner'=>$this->owner($this->identity($user),$p),'abilities'=>array_combine(['use','edit','share'],array_map(function($action)use($user,$p){try{$this->authorize($user,$p,$action);return true;}catch(PdfException){return false;}},['use','edit','share']))];
    }
    public function listing(Authenticatable $user): array
    {
        $items=array_values($this->pdf->catalog()['profiles']);foreach(array_keys(config('myvue-pdf.host_profiles',[])) as $id){if(isset($this->pdf->catalog()['profiles'][$id]))throw new PdfException('profile-id-collision');$items[]=$this->resolve($user,$id);}if(!$this->ready())return $items;
        foreach($this->db()->table('myvue_pdf_profiles')->whereNull('deleted_at')->orderBy('name')->cursor() as $p)try{$items[]=$this->resolve($user,$p->uuid);}catch(PdfException $e){if($e->status!==403)throw $e;}
        return $items;
    }
    public function save(Authenticatable $user,array $input,?string $id=null,?int $expected=null): array
    {
        if(array_diff(array_keys($input),['name','description','base_profile_id','values'])||!is_string($input['name']??null)||trim($input['name'])===''||mb_strlen($input['name'])>160||!is_array($input['values']??null)||mb_strlen($input['description']??'')>4000)throw new PdfException('profile-invalid');
        $a=$this->identity($user);$values=$this->pdf->profile($input['base_profile_id']??'technical',$input['values']);
        $uuid=$this->db()->transaction(function()use($user,$input,$id,$expected,$a,$values){
            $now=now('UTC');$revision=(string)Str::uuid();$p=$id?$this->row($id):null;if($p)$this->authorize($user,$p,'edit');
            $uuid=$id??(string)Str::uuid();$seq=$p?((int)$p->version+1):1;
            if($p){$n=$this->db()->table('myvue_pdf_profiles')->where('uuid',$uuid)->where('version',$expected)->whereNull('deleted_at')->update(['version'=>$seq,'name'=>$input['name'],'description'=>$input['description']??null,'base_profile_id'=>$input['base_profile_id']??'technical','current_revision_uuid'=>$revision,'updated_at'=>$now]);if($n!==1)throw new PdfException('profile-conflict',409);}
            else $this->db()->table('myvue_pdf_profiles')->insert(['uuid'=>$uuid,'owner_type'=>$a['type'],'owner_key'=>$a['key'],'name'=>$input['name'],'description'=>$input['description']??null,'base_profile_id'=>$input['base_profile_id']??'technical','version'=>1,'current_revision_uuid'=>$revision,'created_at'=>$now,'updated_at'=>$now]);
            $json=json_encode($values,JSON_THROW_ON_ERROR);$this->db()->table('myvue_pdf_profile_revisions')->insert(['uuid'=>$revision,'profile_uuid'=>$uuid,'sequence'=>$seq,'payload_json'=>$json,'sha256'=>hash('sha256',$json),'actor_type'=>$a['type'],'actor_key'=>$a['key'],'created_at'=>$now]);return $uuid;
        });
        // edit non concede implicitamente use; il DTO di salvataggio non espone documenti altrui.
        $p=$this->row($uuid);try{return $this->resolve($user,$uuid);}catch(PdfException $e){if($e->status!==403)throw $e;}return ['id'=>$uuid,'version'=>(int)$p->version,'revision'=>$p->current_revision_uuid,'label'=>$p->name,'values'=>$values];
    }
    public function duplicate(Authenticatable $user,string $id,string $name): array
    {$p=$this->resolve($user,$id);return $this->save($user,['name'=>$name,'base_profile_id'=>$p['base_profile_id']??$id,'values'=>$p['values']]);}
    public function grants(Authenticatable $user,string $id,array $grants,int $expected): array
    {
        if(count($grants)>200)throw new PdfException('profile-grants-invalid');
        return $this->db()->transaction(function()use($user,$id,$grants,$expected){$p=$this->row($id);$a=$this->identity($user);$this->authorize($user,$p,'share');$rows=[];$seen=[];
            foreach($grants as $g){if(!is_array($g)||array_diff(array_keys($g),['type','key','permission'])||!is_string($g['type']??null)||$g['type']===''||strlen($g['type'])>64||!is_string($g['key']??null)||$g['key']===''||strlen($g['key'])>191||!in_array($g['permission']??null,['use','edit','share'],true))throw new PdfException('profile-grants-invalid');
                if(!$this->owner($a,$p)&&$g['permission']!=='use')throw new PdfException('profile-owner-required',403);
                $digest=hash('sha256',json_encode([$id,$g['type'],$g['key'],$g['permission']],JSON_THROW_ON_ERROR));if(isset($seen[$digest]))throw new PdfException('profile-grants-invalid');$seen[$digest]=true;
                $rows[]=['uuid'=>(string)Str::uuid(),'profile_uuid'=>$id,'subject_type'=>$g['type'],'subject_key'=>$g['key'],'permission'=>$g['permission'],'digest'=>$digest,'created_at'=>now('UTC')];}
            if($this->db()->table('myvue_pdf_profiles')->where('uuid',$id)->where('version',$expected)->update(['version'=>$expected+1,'updated_at'=>now('UTC')])!==1)throw new PdfException('profile-conflict',409);
            $this->db()->table('myvue_pdf_profile_grants')->where('profile_uuid',$id)->delete();foreach($rows as $row)$this->db()->table('myvue_pdf_profile_grants')->insert($row);return ['version'=>$expected+1];});
    }
    public function readGrants(Authenticatable $user,string $id): array
    {$p=$this->row($id);$this->authorize($user,$p,'share');return $this->db()->table('myvue_pdf_profile_grants')->where('profile_uuid',$id)->get()->map(fn($g)=>['type'=>$g->subject_type,'key'=>$g->subject_key,'permission'=>$g->permission])->all();}
    public function recipients(Authenticatable $user,string $query): array
    {$this->identity($user);$cb=config('myvue-pdf.profiles.recipients');if(!$cb)throw new PdfException('profile-recipient-adapter-required',503);$rows=app()->call($cb,['user'=>$user,'query'=>mb_substr($query,0,100)]);$out=[];foreach(array_slice($rows,0,30) as $r){if(!is_string($r['type']??null)||!is_string($r['key']??null)||!is_string($r['label']??null))throw new PdfException('profile-recipient-invalid');$out[]=['id'=>$r['type'].':'.$r['key'],'type'=>$r['type'],'key'=>$r['key'],'label'=>$r['label']];}return $out;}
    public function remove(Authenticatable $user,string $id,int $expected): void
    {$p=$this->row($id);$this->authorize($user,$p,'edit');if(!$this->owner($this->identity($user),$p))throw new PdfException('profile-owner-required',403);if($this->db()->table('myvue_pdf_profiles')->where('uuid',$id)->where('version',$expected)->whereNull('deleted_at')->update(['deleted_at'=>now('UTC'),'version'=>$expected+1])!==1)throw new PdfException('profile-conflict',409);}
    public function export(Authenticatable $user,string $id): array
    {$p=$this->resolve($user,$id);return ['schema'=>'myvue-pdf-profile-1','name'=>$p['label'],'base_profile_id'=>$p['base_profile_id']??$id,'values'=>array_replace($p['values'],['logo'=>''])];}
    public function import(Authenticatable $user,array $data): array
    {if(($data['schema']??null)!=='myvue-pdf-profile-1')throw new PdfException('profile-import-invalid');unset($data['schema']);return $this->save($user,$data);}
}
