<?php
/** File: src/ApplicationDesign/ApplicationController.php — 0.1.0 — 2026-12-08.
 * Adapter HTTP DEVELOPER, no-store. Scan/preview/prepare; nessun apply HTTP.
 */
namespace MyVueFramework\ApplicationDesign;
use Illuminate\Http\Request;
use MyVueFramework\Routes\RouteWorkspace;
final class ApplicationController
{
    public function handle(Request $request,ApplicationWorkspace $application,RouteWorkspace $routes)
    {
        $application->authorize($request->user());
        try{
            $action=$request->route('action','scan');
            if($action==='scan')$result=$application->scan($request->user());
            else {
                $v=$request->validate(['request'=>'required|array','digest'=>'sometimes|string|regex:/\A[a-f0-9]{64}\z/D']);
                $body=$v['request'];$body['action']='application';
                $result=match($action){'preview','verify'=>$routes->preview($request->user(),$body),'prepare'=>isset($v['digest'])?$routes->prepare($request->user(),$body,$v['digest']):abort(422,'Digest richiesto.'),default=>abort(404)};
            }return response()->json($result)->header('Cache-Control','no-store, private');
        }catch(\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e){throw $e;}
        catch(\Throwable $e){return response()->json(['message'=>'Proposta non completata: '.$e->getMessage()],422)->header('Cache-Control','no-store, private');}
    }
}
