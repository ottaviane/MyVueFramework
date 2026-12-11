<?php
/** File: src/Groups/GroupWorkspace.php — 0.4.1 — 2026-12-07.
 * Proiezioni paged per esplorazione gruppi/utenti. Nessuna copia di identità o motore autorizzativo.
 */
namespace MyVueFramework\Groups;
use Illuminate\Contracts\Auth\Authenticatable;
use MyVueFramework\Users\UsersService;

final class GroupWorkspace
{
    public function __construct(private GroupsService $groups) {}
    public function tree(Authenticatable $actor): array
    {
        $result=$this->groups->tree($actor);$rows=$this->groups->rows();$byId=array_column($rows,'uuid','id');
        $counts=$this->groups->store->memberships()->selectRaw('group_id, count(*) as total')->groupBy('group_id')->pluck('total','group_id');
        $children=[];foreach($rows as $row)if($row['parent_id']!==null)$children[$byId[$row['parent_id']]]=($children[$byId[$row['parent_id']]]??0)+1;
        $ids=array_column($rows,'id','uuid');foreach($result['groups'] as &$row){$row['users_count']=(int)($counts[$ids[$row['uuid']]]??0);$row['children_count']=$children[$row['uuid']]??0;}unset($row);
        $users=config('myvue-framework.users.enabled')?app(UsersService::class)->adapter->capabilities():[];
        $result['capabilities']+=['manageUsers'=>config('myvue-framework.users.enabled')&&$this->groups->allows($actor,'users_manage'),'statusUsers'=>$users['status']??false,'createUsers'=>($users['create']??false)&&$this->groups->allows($actor,'users_manage'),
            'deleteUsers'=>$users['delete']??false,'deleteGroups'=>(bool)config('myvue-framework.groups.references'),'portability'=>$this->groups->isDeveloper($actor)];
        $result['userFields']=array_map(fn($field)=>['key'=>$field,'label'=>config('myvue-framework.users.fields.'.$field.'.label')??match($field){'name'=>'Nome','email'=>'Email','username'=>'Username',default=>ucfirst(str_replace('_',' ',$field))}],$users['edit']??[]);
        $result['summary']=['groups'=>count($rows),'memberships'=>(int)$counts->sum()];
        if($this->groups->revision()!==$result['revision'])throw new GroupsException('revisione-modificata-rileggere',409);
        return $result;
    }
    public function users(Authenticatable $actor,string $scope,?string $uuid,string $search,int $page): array
    {
        $this->groups->authorize($actor,'view');$revision=$this->groups->revision();$members=null;$associated=true;
        if($scope==='group') {
            $group=$this->groups->store->groups()->where('uuid',$uuid)->first()??throw new GroupsException('gruppo-non-trovato',404);
            $members=$this->groups->store->memberships()->where('group_id',$group->id)->select('user_id');
        } elseif($scope==='unassigned'){$members=$this->groups->store->memberships()->select('user_id');$associated=false;}
        elseif($scope!=='all')throw new GroupsException('destinazione-non-valida');
        $result=$this->groups->users->search($search,$page,$members,$associated);$ids=array_column($result['data'],'id');
        $system=$this->groups->store->groups()->where('is_system',true)->pluck('uuid','id')->all();
        $members=$this->groups->store->memberships()->whereIn('user_id',$ids)->whereIn('group_id',array_keys($system))->get(['user_id','group_id']);
        $roles=[];foreach($members as $member)$roles[(string)$member->user_id][]=$system[$member->group_id];
        foreach($result['data'] as &$row){
            $row=array_intersect_key($row,array_flip(['id','label','enabled','username','email']));$explicit=$roles[(string)$row['id']]??[];
            $row['isDeveloper']=in_array(SystemGroups::DEVELOPER->value,$explicit,true);
            $row['isAdmin']=$row['isDeveloper']||in_array(SystemGroups::ADMIN->value,$explicit,true);
            $row['privileged']=$row['isAdmin'];
        }unset($row);
        if($this->groups->revision()!==$revision)throw new GroupsException('revisione-modificata-rileggere',409);
        return $result+['revision'=>$revision];
    }
    public function user(Authenticatable $actor,string $id): array
    {
        $this->groups->authorize($actor,'view');$revision=$this->groups->revision();$user=$this->groups->users->find($id)??throw new GroupsException('utente-host-non-trovato',404);
        $details=$this->groups->users->describe($user);$context=$this->groups->context($user);$can=$this->groups->isDeveloper($actor)||(!$this->groups->protectedAccount($user)&&$this->groups->allows($actor,'users_manage'));
        $adapter=config('myvue-framework.users.enabled')?app(UsersService::class)->adapter:null;
        $fields=$adapter?($adapter->describe($user)['fields']??[]):[];
        $paths=$this->groups->tree($actor)['groups'];$members=array_values(array_filter($paths,fn($g)=>in_array($g['uuid'],$this->groups->explicit($user),true)));
        $membershipAllowed=$this->groups->isDeveloper($actor)||(!$this->groups->protectedAccount($user)&&$this->groups->allows($actor,'memberships'));
        $revoke=[];foreach($members as $member){
            try{
                $this->groups->authorize($actor,$this->groups->protectedAccount($user)?'developer':'memberships');
                if($member['uuid']===SystemGroups::DEVELOPER->value){
                    if(config('myvue-framework.administration.enabled'))app(\MyVueFramework\Administration\AccountLifecycle::class)->assertAccess(exclude:$id,lockUsers:false);
                    elseif(!array_diff($this->groups->privilegedEnabled()['developer'],[$id]))throw new GroupsException('ultimo-developer-abilitato',409);
                }
                $revoke[$member['uuid']]=['allowed'=>true];
            }catch(GroupsException $e){$revoke[$member['uuid']]=['allowed'=>false]+$e->presentation($this->groups->isDeveloper($actor));}
        }
        $result=['id'=>(string)$user->getAuthIdentifier(),'label'=>$details['label'],'enabled'=>$details['enabled'],
            'username'=>$user->{app(\MyVueFramework\Auth\LoginIdentifiers::class)->column('username')}??null,
            'email'=>$user->{app(\MyVueFramework\Auth\LoginIdentifiers::class)->column('email')}??null,
            'mode'=>$adapter?$adapter->mode($user):'UNKNOWN','fields'=>$fields,'memberships'=>array_map(fn($g)=>array_intersect_key($g,array_flip(['uuid','name','path','is_system'])),$members),
            'isAdmin'=>$context['isAdmin'],'isDeveloper'=>$context['isDeveloper'],'canManage'=>$can&&$adapter!==null,
            'isCurrent'=>(string)$actor->getAuthIdentifier()===(string)$user->getAuthIdentifier(),'operations'=>($adapter?app(UsersService::class)->operationAvailability($actor,$user):[])+['memberships'=>['allowed'=>$membershipAllowed],'revoke'=>$revoke],'canDelete'=>$can&&($adapter?->capabilities()['delete']??false),'protected'=>$this->groups->protectedAccount($user),'revision'=>$revision];
        if($this->groups->revision()!==$revision)throw new GroupsException('revisione-modificata-rileggere',409);
        return $result;
    }
}
