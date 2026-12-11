<?php
/** File: src/Wiki/WikiRoutes.php — Versione componente: 0.1.0 — 2026-12-07.
 * Unica dichiarazione di rotte Laravel, utilizzabile su Router isolato per il piano installer.
 * Nessun router/interprete proprietario o esecuzione dei sorgenti HOST.
 */
namespace MyVueFramework\Wiki;
use Illuminate\Routing\Router;
use MyVueFramework\Wiki\Http\WikiController;
final class WikiRoutes
{
    public static function register(Router $router): void
    {
$router->middleware(config('myvue-framework.wiki.routes.middleware',['web','throttle:90,1']))->prefix(config('myvue-framework.wiki.routes.prefix','myvue/wiki'))->group(function()use($router){
    $route=function($method,$uri,$action,$name)use($router){$r=$router->$method($uri,[WikiController::class,'handle'])->defaults('action',$action)->name('myvue.wiki.'.$name);foreach(['book','join','asset','operation'] as $key)$r->whereUuid($key);return $r;};
    $router->get('manage',[WikiController::class,'page'])->middleware('auth')->name('myvue.wiki.page');
    $route('get','books','catalog','books');$route('post','books','create-book','create-book')->middleware('auth');
    $route('get','books/{book}/tree','tree','tree');$route('get','books/{book}/search','search','search');$route('get','books/{book}/nodes/{join}','content','content');$route('get','books/{book}/assets/{asset}','asset','asset');$route('get','books/{book}/print','print','print');
    foreach([['post','books/{book}/reindex','reindex'],['post','operations/{operation}/reconcile','reconcile'],['post','books/{book}/link','link'],['post','books/{book}/duplicate','duplicate'],['post','imports/guide','import-guide'],['get','books/{book}/permissions','permission-list'],['get','books/{book}/recipients','recipients'],['post','books/{book}/nodes','create-node'],['put','books/{book}/nodes/{join}','save'],['put','books/{book}/nodes/{join}/drafts','draft'],['get','books/{book}/nodes/{join}/drafts','drafts'],['get','books/{book}/nodes/{join}/history','history'],['post','books/{book}/nodes/{join}/restore','restore'],['delete','books/{book}/nodes/{join}','remove'],['post','books/{book}/move','move'],['post','books/{book}/share','share'],['post','books/{book}/publish','publish'],['patch','books/{book}/visibility','visibility'],['put','books/{book}/permissions','permissions'],['patch','books/{book}/metadata','metadata'],['post','books/{book}/owner','owner'],['post','books/{book}/nodes/{join}/assets','upload'],['post','books/{book}/export','export'],['get','operations/{operation}','operation'],['get','operations/{operation}/archive','archive'],['post','imports/plan','import-plan'],['post','imports/commit','import']] as [$method,$uri,$action])$route($method,$uri,$action,$action)->middleware('auth');
});
    }
}
