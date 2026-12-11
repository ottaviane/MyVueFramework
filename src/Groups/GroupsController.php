<?php

/** File: src/Groups/GroupsController.php — 0.3.2 — 2026-12-07.
 * Adapter HTTP: attore da Laravel, CAS obbligatorio, risposte minimali e no-store.
 * Scritture sempre nel motore; nessuna generazione sorgenti tramite HTTP.
 */

namespace MyVueFramework\Groups;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Inertia\Inertia;
use MyVueFramework\Config\ConfigContext;
use MyVueFramework\Config\ConfigException;
use MyVueFramework\Config\MyConfigService;

final class GroupsController
{
    public function handle(Request $request, GroupsService $groups)
    {
        try {
            $action = $request->route('action') ?? 'index';
            $actor = $request->user();
            $uuid = (string) $request->route('uuid');
            $result = match ($action) {
                'index' => $groups->tree($actor),
                'explorer' => app(GroupWorkspace::class)->tree($actor),
                'browse-users' => $this->browse($request,$actor),
                'user-details' => app(GroupWorkspace::class)->user($actor,(string)$request->route('id')),
                'transfer' => $this->transfer($request,$groups),
                'associate' => $this->associate($request,$groups),
                'duplicate' => $groups->duplicateStructure($actor,$uuid,$request->input('parent_uuid'),$this->revision($request)),
                'create-user','update-user','status-user','delete-user' => $this->userOperation($request,$action),
                'users' => $this->users($request, $groups, $uuid),
                'create' => $groups->create($actor, $request->all(), $this->revision($request)),
                'update' => $groups->update($actor, $uuid, $request->all(), $this->revision($request), $request->boolean('acknowledgeEnumChange')),
                'move' => $groups->move($actor, $uuid, $request->input('parent_uuid'), $request->input('before_uuid'), $this->revision($request)),
                'delete' => $groups->delete($actor, $uuid, $this->revision($request), (string) $request->input('confirmation')),
                'grant','revoke' => $groups->membership($actor, $uuid, (string) $request->validate(['user_id' => ['required', 'string', 'max:255']])['user_id'], $action === 'grant', $this->revision($request)),
                'export' => $groups->exportStructure($actor),
                'import' => $groups->importStructure($actor, $this->document($request), $this->revision($request), $request->boolean('dryRun', true), $request->boolean('acknowledgeEnumChange')),
                'enums' => $this->enums($actor),
                
                default => throw new GroupsException('operazione-non-disponibile', 404),
            };

            return response()->json($result)->header('Cache-Control', 'no-store, private');
        } catch (ConfigException $e) {
            return response()->json(['reason' => $e->reason, 'message' => 'Configurazione MyGroups non applicata: '.str_replace('-', ' ', $e->reason).'.'], $e->httpStatus)->header('Cache-Control', 'no-store, private');
        } catch (QueryException $error) {
            return GroupHttpErrors::render($error,$request);
        } catch (GroupsException $e) {
            return response()->json($e->presentation(app(GroupsService::class)->isDeveloper($request->user())), $e->getStatusCode())->header('Cache-Control', 'no-store, private');
        } finally { $request->request->remove('password'); $request->request->remove('password_confirmation'); }
    }

    private function browse(Request $request,$actor): array
    {
        $v=$request->validate(['scope'=>'required|in:group,unassigned,all','group'=>'nullable|uuid','search'=>'nullable|string|max:100','page'=>'nullable|integer|min:1|max:1000000']);
        return app(GroupWorkspace::class)->users($actor,$v['scope'],$v['group']??null,$v['search']??'',(int)($v['page']??1));
    }
    private function associate(Request $request,GroupsService $groups): array
    {
        $v=$request->validate(['user_ids'=>'required|array|min:1|max:100','user_ids.*'=>'required|string|max:255','group'=>'required|uuid']);
        return $groups->associateUsers($request->user(),$v['user_ids'],$v['group'],$this->revision($request));
    }
    private function transfer(Request $request,GroupsService $groups): array
    {
        $v=$request->validate(['user_id'=>'required|string|max:255','from'=>'nullable|uuid','to'=>'nullable|uuid','copy'=>'required|boolean']);
        return $groups->transferMembership($request->user(),$v['user_id'],$v['from']??null,$v['to']??null,$v['copy'],$this->revision($request));
    }
    private function userOperation(Request $request,string $action): array
    {
        $users=app(\MyVueFramework\Users\UsersService::class);$actor=$request->user();$id=(string)$request->route('id');$revision=$this->revision($request);
        $v=$request->validate(['fields'=>'sometimes|array','enabled'=>'sometimes|boolean','group'=>'nullable|uuid']);
        if($action==='create-user') {
            $request->validate(['password'=>'required|string|max:4096|confirmed']);
            return $users->create($actor,$v['fields']??[],(string)$request->input('password'),$revision,$v['group']??null);
        }
        if($action==='update-user')return $users->update($actor,$id,$v['fields']??[],$revision);
        if($action==='delete-user')return $users->delete($actor,$id,$revision);
        abort_unless(array_key_exists('enabled',$v),422);$users->status($actor,$id,$v['enabled'],$revision);return ['message'=>'Stato aggiornato.'];
    }

    private function users(Request $request, GroupsService $groups, string $uuid): array
    {
        $v = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'page' => ['nullable', 'integer', 'min:1', 'max:1000000']]);

        return $groups->usersFor($request->user(), $uuid, $v['search'] ?? '', (int) ($v['page'] ?? 1), $request->boolean('associated', true));
    }

    private function revision(Request $request): int
    {
        return $request->validate(['revision' => ['required', 'integer', 'min:0']])['revision'];
    }

    private function document(Request $request): array
    {
        $data = $request->validate(['document' => ['required', 'array']])['document'];
        if (strlen(json_encode($data, JSON_THROW_ON_ERROR)) > 1048576) {
            throw new GroupsException('documento-troppo-grande', 413);
        }

return $data;
    }

    private function enums($actor): array
    {
        $p = app(EnumGenerator::class)->plan($actor);

        return array_diff_key($p, ['operations' => true]) + ['files' => array_map(fn ($o) => array_intersect_key($o, array_flip(['relative', 'status', 'reason', 'before', 'content'])), $p['operations'])];
    }

    public function page(Request $request, GroupsService $groups)
    {
        $groups->authorize($request->user(), 'view');
        $page = config('myvue-framework.groups.page');
        abort_unless(is_string($page) && $page !== '',404);

        return Inertia::render($page,['myvueGroupsEndpoints' => ['baseUrl' => route('myvue.groups.index',[],false)]]);
    }
}
