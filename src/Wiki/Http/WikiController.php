<?php
/** File: src/Wiki/Http/WikiController.php — Versione componente: 0.1.0 — 2026-12-07.
 * Controller sottile, native web/CSRF, DTO autorizzati e messaggi senza SQL/stack.
 * Nessuna creazione utenti o privilegio implicito. WIKI_API.md.
 */
namespace MyVueFramework\Wiki\Http;
use Illuminate\Http\Request;
use MyVueFramework\Wiki\{WikiException,WikiService,WikiLibrary,WikiAssets,WikiPublications,WikiPortability,WikiOperations};
final class WikiController
{
    public function page(Request $request)
    {
        $page=config('myvue-framework.wiki.page');if(!is_string($page)||$page==='')abort(503,'Predisporre il wrapper HOST MyWiki.');
        return \Inertia\Inertia::render($page,['myvueWiki'=>['endpoint'=>url(config('myvue-framework.wiki.routes.prefix','myvue/wiki')),'ready'=>app(\MyVueFramework\Wiki\WikiStore::class)->ready(),'session'=>(bool)config('myvue-framework.session.enabled')]]);
    }
    public function handle(Request $r)
    {
        $action=$r->route('action');$u=$r->user();$book=(string)$r->route('book');$join=(string)$r->route('join');
        if(!$r->isMethod('GET')&&!$u)abort(403);
        $rules=match($action){
            'asset'=>['join'=>'required|uuid','revision'=>'required|uuid','download'=>'sometimes|boolean'],'search'=>['q'=>'nullable|string|max:200'],
            'create-book'=>['title'=>'required|string|max:255'],
            'create-node'=>['title'=>'required|string|max:255','version'=>'required|integer|min:1','parent_uuid'=>'nullable|uuid'],
            'save'=>['title'=>'required|string|max:255','content'=>'required|array','description'=>'nullable|string|max:10000','version'=>'required|integer|min:1'],
            'draft'=>['title'=>'required|string|max:255','content'=>'required|array','description'=>'nullable|string|max:10000','base_version'=>'required|integer|min:1','draft_version'=>'required|integer|min:0','workspace_uuid'=>'required|uuid','submission_id'=>'required|uuid'],
            'move'=>['version'=>'required|integer|min:1','join_uuid'=>'required|uuid','parent_uuid'=>'nullable|uuid','order'=>'required|integer|min:0','confirmed'=>'sometimes|boolean'],
            'share'=>['version'=>'required|integer|min:1','join_uuid'=>'required|uuid','parent_uuid'=>'nullable|uuid'],
            'remove','export','duplicate','reindex'=>['version'=>'required|integer|min:1','idempotency_key'=>'nullable|uuid','root_uuid'=>'nullable|uuid'],
            'link'=>['version'=>'required|integer|min:1','target_book_uuid'=>'required|uuid','target_join_uuid'=>'required|uuid','parent_uuid'=>'nullable|uuid'],
            'restore'=>['version'=>'required|integer|min:1','revision'=>'required|uuid'],
            'publish'=>['version'=>'required|integer|min:1','label'=>'required|string|max:255','idempotency_key'=>'nullable|uuid'],
            'visibility'=>['version'=>'required|integer|min:1','visibility'=>'required|in:personal,restricted,authenticated,public','confirmed'=>'required|accepted'],
            'permissions'=>['version'=>'required|integer|min:1','rules'=>'present|array|max:500'],
            'metadata'=>['version'=>'required|integer|min:1','title'=>'sometimes|string|max:255','editorial_mode'=>'sometimes|in:simple,editorial','typography'=>'sometimes|array','print_profile'=>'sometimes|array'],
            'owner'=>['version'=>'required|integer|min:1','target_type'=>'required|string|max:64','target_key'=>'required|string|max:191','reason'=>'required|string|max:1000','recovery'=>'sometimes|boolean'],
            'upload','import-plan'=>['file'=>'required|file'], 'import'=>['operation_uuid'=>'required|uuid','confirmed'=>'required|accepted'],
            default=>[],
        };
        $v=$r->validate($rules);
        try{
            $library=app(WikiLibrary::class);$service=app(WikiService::class);
            $result=match($action){
                'catalog'=>$library->catalog($u),'create-book'=>(array)$service->createBook($u,$v['title']),
                'permission-list'=>$library->permissionList($u,$book),'recipients'=>$library->recipients($u,$book,(string)$r->query('q','')),'tree'=>$library->tree($u,$book),'content'=>$library->content($u,$book,$join,$r->boolean('editing')),
                'create-node'=>$service->createNode($u,$book,$v['version'],$v['title'],$v['parent_uuid']??null),
                'save'=>$service->saveNode($u,$book,$join,$v['version'],$v['title'],$v['content'],$v['description']??null),
                'draft'=>$service->saveDraft($u,$book,$join,$v['workspace_uuid'],$v['base_version'],$v['draft_version'],$v['submission_id'],$v['title'],$v['content'],$v['description']??null),
                'drafts'=>['items'=>$service->drafts($u,$book,$join)],'move'=>$library->move($u,$book,$v['version'],$v['join_uuid'],$v['parent_uuid']??null,$v['order'],$v['confirmed']??false),
                'link'=>$library->link($u,$book,$v['version'],$v['target_book_uuid'],$v['target_join_uuid'],$v['parent_uuid']??null),'share'=>$library->share($u,$book,$v['version'],$v['join_uuid'],$v['parent_uuid']??null),'remove'=>$library->remove($u,$book,$v['version'],$join),
                'history'=>['items'=>$library->history($u,$book,$join)],'restore'=>$library->restore($u,$book,$join,$v['version'],$v['revision']),
                'search'=>$library->search($u,$book,(string)$r->query('q','')),
                'publish'=>app(WikiPublications::class)->publish($u,$book,$v['version'],$v['label'],$v['idempotency_key']??null),
                'visibility'=>$service->changeVisibility($u,$book,$v['version'],$v['visibility'],true),
                'permissions'=>$library->permissions($u,$book,$v['version'],$v['rules']),
                'metadata'=>$library->metadata($u,$book,$v['version'],$v),
                'owner'=>$service->transferOwner($u,$book,$v['version'],$v['target_type'],$v['target_key'],$v['reason'],$v['recovery']??false),
                'upload'=>['asset'=>app(WikiAssets::class)->upload($u,$book,$join,$r->file('file'),$r->input('idempotency_key'))],
                'asset'=>app(WikiAssets::class)->response($u,$book,(string)$r->route('asset'),(string)$r->query('join'),(string)$r->query('revision'),$r->boolean('download'),$r->header('Range')),
                'reconcile'=>app(WikiOperations::class)->reconcile($u,(string)$r->route('operation')),'operation'=>app(WikiOperations::class)->status($u,(string)$r->route('operation')),
                'reindex'=>app(\MyVueFramework\Wiki\WikiReferences::class)->rebuild($u,$book,$v['version']),'duplicate'=>app(WikiPortability::class)->duplicate($u,$book,$v['version'],$v['root_uuid']??null),'import-guide'=>app(WikiPortability::class)->planGuide($u),'export'=>$this->export($u,$book,$v),'archive'=>app(WikiPortability::class)->download($u,(string)$r->route('operation')),
                'import-plan'=>app(WikiPortability::class)->planImport($u,$r->file('file')),'import'=>app(WikiPortability::class)->import($u,$v['operation_uuid'],true),
                'print'=>$this->print($r,$book), default=>throw new WikiException('operazione-non-disponibile',404),
            };
            if($result instanceof \Symfony\Component\HttpFoundation\Response)return $result;
            return response()->json($result)->header('Cache-Control','private, no-store');
        }catch(WikiException $e){return response()->json(['reason'=>$e->reason,'message'=>'MyWiki: '.str_replace('-',' ',$e->reason)],$e->getStatusCode())->header('Cache-Control','private, no-store');}
        catch(\Illuminate\Validation\ValidationException $e){throw $e;}
        catch(\Throwable){return response()->json(['reason'=>'operazione-non-confermata','message'=>'Operazione non confermata. Verificare lo stato prima di ripeterla.'],503)->header('Cache-Control','private, no-store');}
    }
    private function export($user,string $book,array $v): array
    {
        $r=app(WikiPortability::class)->export($user,$book,$v['version'],$v['idempotency_key']??null);$r['download_url']=route('myvue.wiki.archive',['operation'=>$r['operation_uuid']],false);return $r;
    }
    private function print(Request $r,string $id)
    {
        $lib=app(WikiLibrary::class);$store=app(\MyVueFramework\Wiki\WikiStore::class);$b=$store->book($id);$policy=app(\MyVueFramework\Wiki\Policies\WikiPolicy::class);$policy->authorize($r->user(),$b,'export');$tree=$lib->tree($r->user(),$id);$items=[];
        foreach($tree['nodes'] as $row){if($row['kind']!=='content')continue;$policy->authorize($r->user(),$b,'export',$row['id']);$c=$lib->content($r->user(),$id,$row['id']);
            $html=app(\MyVueFramework\Wiki\Content\DocumentSchema::class)->html($c['content'],function($asset)use($r,$b,$row,$c,$store,$policy){$a=$store->table('assets')->where('uuid',$asset)->first();$rev=$store->table('revisions')->where('uuid',$c['revision_uuid'])->first();$policy->asset($r->user(),$b,$a,$rev,$row['id'],true);return route('myvue.wiki.asset',['book'=>$b->uuid,'asset'=>$asset,'join'=>$row['id'],'revision'=>$c['revision_uuid']],false);});$items[]=['title'=>$c['title'],'html'=>$html];}
        return response()->view('myvue::wiki.print',['title'=>$b->title,'items'=>$items,'profile'=>json_decode($b->print_profile_json,true)])->header('Cache-Control','private, no-store')->header('Content-Security-Policy',"default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; frame-ancestors 'self'");
    }
}
