<?php
/** File: src/Navigation/NavigationController.php — 0.1.0 — 2026-12-06. API DEVELOPER, no-store; niente scritture sorgenti HTTP. */
namespace MyVueFramework\Navigation;
use Illuminate\Http\Request;
use MyVueFramework\Routes\RouteWorkspace;
final class NavigationController
{
    public function handle(Request $request,NavigationWorkspace $navigation,RouteWorkspace $routes)
    {
        $module=$request->route('module');$navigation->authorize($request->user(),$module);
        try {
            $action=$request->route('action','scan');
            if($action==='scan')$result=$navigation->scan($request->user(),$module);
            else {
                $v=$request->validate(['request'=>'required|array','digest'=>'sometimes|string|size:64']);$body=$v['request'];$body['action']='navigation';$body['module']=$module;
                $result=match($action){'preview'=>$routes->preview($request->user(),$body),'prepare'=>isset($v['digest'])?$routes->prepare($request->user(),$body,$v['digest']):abort(422,'Digest richiesto.'),default=>abort(404)};
            }return response()->json($result)->header('Cache-Control','no-store, private');
        }catch(\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e){throw $e;}catch(\Throwable $e){return response()->json(['message'=>'Operazione non completata: '.$e->getMessage()],422)->header('Cache-Control','no-store, private');}
    }
}
