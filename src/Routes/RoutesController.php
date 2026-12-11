<?php
/** File: src/Routes/RoutesController.php — Versione 0.1.0 — 2026-12-06.
 * Adapter HTTP DEVELOPER, no-store, validazione strutturata. Nessuna scrittura di sorgenti via FPM.
 */
namespace MyVueFramework\Routes;
use Illuminate\Http\Request;

final class RoutesController
{
    private function prepare(Request $request, RouteWorkspace $workspace): array
    {
        $v=$request->validate(['request'=>'required|array','digest'=>'required|string|regex:/\A[a-f0-9]{64}\z/D']);
        return $workspace->prepare($request->user(),$v['request'],$v['digest']);
    }
    public function handle(Request $request,RouteWorkspace $workspace)
    {
        $workspace->authorize($request->user());
        try {
            $action=$request->route('action','scan');
            $result=match($action) {
                'scan'=>$workspace->scan($request->user()),
                'inspect'=>$workspace->inspect($request->user(),$request->validate(['method'=>'required|string|max:10','uri'=>'required|string|max:4096','host'=>'required|string|max:255','scheme'=>'sometimes|in:http,https'])),
                'preview'=>$workspace->preview($request->user(),$request->validate(['request'=>'required|array'])['request']),
                'prepare'=>$this->prepare($request,$workspace),
                default=>abort(404),
            };
            return response()->json($result)->header('Cache-Control','no-store, private');
        } catch(\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {throw $e;}
        catch(\Throwable $e) {return response()->json(['message'=>'Operazione MyRoutes non completata. '.$e->getMessage()],422)->header('Cache-Control','no-store, private');}
    }
}
