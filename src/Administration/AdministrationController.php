<?php

/** File: src/Administration/AdministrationController.php — Versione componente: 0.3.0 — 2026-12-08.
 * Infrastruttura amministrativa opt-in; contratti, sicurezza e limiti in ADMINISTRATION_API.md.
 */

namespace MyVueFramework\Administration;

use Illuminate\Http\Request;
use Inertia\Inertia;
use MyVueFramework\Config\ConfigCatalog;
use MyVueFramework\Groups\GroupsService;

final class AdministrationController
{
    public function replacements(Request $request)
    {
        app(GroupsService::class)->authorize($request->user(), 'developer');

        return response()->json(app(AccountLifecycle::class)->replacementStatus($request->user()))->header('Cache-Control', 'no-store, private');
    }

    public function privileges(Request $request, AdministrativePrivileges $privileges)
    {
        $privileges->authorize($request->user(), 'admin_privileges');
        $config = app(\MyVueFramework\Config\MyConfigService::class);
        if (!$request->isMethod('get')) {
            $data=$request->validate(['revision'=>['required','string','max:128'],'changes'=>['required','array','min:1'], 'changes.*.key'=>['required','string'], 'changes.*.op'=>['required','in:set,reset']]);
            $keys=array_filter($privileges->catalog(),fn($entry)=>$entry['delegable']);
            foreach($data['changes'] as $change) abort_unless(isset($keys[substr($change['key'],strlen('administration.admin.'))])&&str_starts_with($change['key'],'administration.admin.'),422,'Prerogativa non delegabile.');
            try { $config->apply($data['changes'],$data['revision'],\MyVueFramework\Config\ConfigContext::http($request)); }
            catch(\MyVueFramework\Config\ConfigException $e) {return response()->json(['message'=>'Modifiche non salvate: '.str_replace('-', ' ', $e->reason).'. Rileggere la matrice.'], $e->httpStatus)->header('Cache-Control','no-store, private');}
        }
        return response()->json($privileges->matrix($request->user()))->header('Cache-Control','no-store, private');
    }

    public function page(Request $request, SectionRegistry $registry, AdministrationService $admin)
    {
        $dashboard = $request->route('dashboard');
        $section = $request->route('section') ?? 'overview';
        $navigation = $registry->navigation($request->user(), $dashboard);
        $entry = null;
        foreach ($navigation as $item) {
            if ($item['id'] === $section) {
                $entry = $item;
            }
        }abort_unless($entry, 404);
        app(AccountLifecycle::class)->visited($request->user(), $dashboard);
        $payload = match ($entry['component'] ?? null) {
            'overview' => $admin->overview($dashboard) + ['cards'=>$registry->cards($request->user())],'modules' => ['modules' => $admin->modules()],
            'diagnostics' => ['diagnostics' => $admin->diagnostics()],
            'bootstrap' => ['accounts' => app(AccountLifecycle::class)->overview()],default => [],
        };
        $settings = [];
        $configUrl = null;
        foreach ($navigation as $item) {
            if ($item['id'] === 'configuration') {
                $configUrl = $item['url'];
            }
        }
        if ($configUrl) {
            foreach (app(ConfigCatalog::class)->all() as $key => $d) {
                if (!app(AdministrativePrivileges::class)->configAllowed($request->user(), $d)) {
                    continue;
                }$settings[] = ['key' => $key, 'title' => $d['title'] ?? $d['description'], 'url' => $configUrl.'?category='.rawurlencode($d['category'])];
            }
        }
        $endpoints = [];
        if($entry['component']==='application-design')$endpoints=['baseUrl'=>route('myvue.application-design.scan',[],false),'advanced'=>array_values(array_filter($navigation,fn($n)=>in_array($n['component'],['routes','pages','menus','inertia'],true))),'documentationUrl'=>\Illuminate\Support\Facades\Route::has('myvue.wiki.page')?route('myvue.wiki.page',[],false):null];
        if($entry['component']==='privileges')$endpoints=['baseUrl'=>route('myvue.administration.privileges',[],false)];
        if($entry['component']==='inertia')$endpoints=['inspectUrl'=>route('myvue.inertia.inspect',[],false),'measureUrl'=>route('myvue.inertia.measure',[],false)];
        if(in_array($entry['component'],['pages','menus'],true))$endpoints=['baseUrl'=>route('myvue.'.$entry['component'].'.scan',[],false),'module'=>$entry['component']];
        if($entry['component'] === 'routes') $endpoints=['baseUrl'=>route('myvue.routes.scan',[],false)];
        if ($entry['component'] === 'config') {
            $prefix = '/'.trim(config('myvue-framework.config.routes.prefix'), '/');
            $endpoints = ['adminUrl' => $prefix, 'publicUrl' => $prefix.'/public'];
        }
        if ($entry['component'] === 'groups') {
            $endpoints = ['baseUrl' => '/'.trim(config('myvue-framework.groups.routes.prefix'), '/')];
        }
        if ($entry['component'] === 'mail') {
            $endpoints = ['checkUrl' => route('myvue.mail.check', [], false), 'testUrl' => route('myvue.mail.test', [], false)];
        }
        if ($entry['component'] === 'bootstrap') {
            $endpoints = ['progressUrl' => route('myvue.administration.replacements', [], false), 'usersUrl' => route('myvue.users.index', [], false)];
        }
        if ($entry['component'] === 'users') {
            $endpoints = ['baseUrl' => route('myvue.users.index', [], false)];
        }

        return Inertia::render(config('myvue-framework.administration.page', 'MyVue/Administration'), ['myvueAdministration' => [
            'dashboard' => $dashboard, 'section' => $entry, 'navigation' => $navigation,
            'settingsIndex' => $settings, 'initialCategory' => ['themes'=>'Theme','ldap'=>'Auth','authentication'=>'Auth'][$entry['id']] ?? (is_string($request->query('category')) ? mb_substr($request->query('category'), 0, 100) : ''),
            'bootstrapNotice'=>app(AccountLifecycle::class)->overview()['message'],
            'data' => $payload, 'endpoints' => $endpoints, 'user' => ['label' => (string) ($request->user()->name ?? $request->user()->getAuthIdentifier())],
            'groups'=>app(GroupsService::class)->context($request->user()),
            'returnUrl'=>config('myvue-framework.administration.return_url','/'),
            'layout' => ['manageSession' => config('myvue-framework.session.enabled') === true,
                'sessionRoute' => config('myvue-framework.session.routes.name'), 'loginRoute' => config('myvue-framework.auth.routes.login_name'),
                'logoutRoute' => config('myvue-framework.auth.routes.logout_name')],
        ]])->toResponse($request)->header('Cache-Control','no-store, private');
    }
}
