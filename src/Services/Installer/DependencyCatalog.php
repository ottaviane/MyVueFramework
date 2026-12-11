<?php
/**
 * File: src/Services/Installer/DependencyCatalog.php
 * Versione componente: 0.16.0
 * Aggiornamento: 2026-12-08
 * Scopo: Accesso al catalogo condiviso, espansione dipendenze e valutazione conservativa dei vincoli.
 * Non esegue package manager. I range complessi non supportati producono esito indeterminato.
 * Destinazione framework: 1.2.0 in sviluppo; collaudo manuale da eseguire.
 */

namespace MyVueFramework\Services\Installer;

class DependencyCatalog
{
    private ?array $data = null;

    /** Snapshot per processo: Composer non può cambiare il piano attraverso un catalogo appena sostituito. */
    public function all(): array {
        if($this->data===null){$this->data=require dirname(__DIR__,3).'/config/myvue-dependencies.php';if(config('myvue-framework.groups.storage',\MyVueFramework\Groups\DatabaseGroupsStorage::class)!==\MyVueFramework\Groups\DatabaseGroupsStorage::class)$this->data['migrations']['groups']=[];}
        return $this->data;
    }
    public function modules(): array { return $this->all()['modules']; }

    public function expand(array $selection): array
    {
        $modules = $this->modules(); $result = []; $visiting = [];
        $add = function (string $name) use (&$add, &$result, &$visiting, $modules): void {
            if (!isset($modules[$name])) throw new \InvalidArgumentException('Modulo sconosciuto: '.$name);
            if (!$modules[$name]['available']) throw new \InvalidArgumentException('Modulo non disponibile: '.$name);
            if (isset($visiting[$name])) throw new \InvalidArgumentException('Dipendenza circolare: '.implode(' → ', array_keys($visiting)).' → '.$name);
            if (isset($result[$name])) return;
            $visiting[$name] = true;
            foreach ($modules[$name]['requires'] as $dependency) $add($dependency);
            unset($visiting[$name]);
            $result[$name] = true;
        };
        foreach ($selection as $name) $add($name);
        return array_keys($result);
    }

    /** Chiusura transitiva dei blocchi, riutilizzata da piano e osservazione runtime.
     * $blocked contiene esclusivamente motivazioni pubbliche, mai valori HOST.
     * expand verifica riferimenti sconosciuti, indisponibili e cicli prima del calcolo.
     */
    public function blocked(array $selection, array $blocked): array
    {
        $selection = $this->expand($selection);
        foreach ($selection as $name) {
            $missing = array_values(array_intersect($this->modules()[$name]['requires'], array_keys($blocked)));
            foreach ($missing as $dependency) {
                $reason = 'Dipendenza sospesa: '.$dependency.' ('.$blocked[$dependency].')';
                if (!isset($blocked[$name])) $blocked[$name] = $reason;
                elseif (!str_contains($blocked[$name], $reason)) $blocked[$name] .= '; '.$reason;
            }
        }
        return $blocked;
    }

    /** Prerequisiti runtime condivisi: sola lettura metadata, nessuna migration implicita. */
    public function prerequisites(string $name): array
    {
        if($name==='pdf_render'){try{return app(\MyVueFramework\Pdf\PdfService::class)->inspect()['issues'];}catch(\Throwable){return ['Predisporre runtime WeasyPrint 70.0, Bubblewrap Linux, font e storage privato; nessuna installazione di sistema automatica'];}}

        if($name==='wiki'){try{return app(\MyVueFramework\Wiki\WikiStore::class)->schemaReady()?[]:['Predisporre le dieci tabelle Wiki con migration autorizzata; nessuna esecuzione implicita'];}catch(\Throwable){return ['Schema Wiki non verificabile'];}}
        if($name==='auth') {
            if(config('myvue-framework.auth.credentials')||config('myvue-framework.auth.authenticator')!==\MyVueFramework\Auth\LaravelAuthenticator::class)return [];
            try{$ids=app(\MyVueFramework\Auth\LoginIdentifiers::class);$columns=$ids->columns();return $ids->mode()==='username'&&!isset($columns['username'])||$ids->mode()==='email'&&!isset($columns['email'])||!$columns?['Configurare le colonne identificativo HOST o LoginIdentityLookup; nessuna migration utenti automatica']:[];}catch(\Throwable){return ['Mapping identificativi o indice username HOST non verificabili'];}
        }
        if($name==='inertia') {
            $issues=[];if(!is_file(dirname(__DIR__,3).'/resources/js/Inertia/useMyInertia.js'))$issues[]='API frontend MyInertia assente dal pacchetto';
            foreach(['always','optional','defer','once','clearHistory','encryptHistory'] as $method)if(!method_exists(\Inertia\ResponseFactory::class,$method))$issues[]='Inertia API richiesta non disponibile: '.$method;
            try{app(\MyVueFramework\Inertia\ContextRegistry::class)->definitions();}catch(\Throwable){$issues[]='Catalogo provider MyInertia non valido (duplicati/dipendenze/namespace)';}return $issues;
        }
        if(in_array($name,['pages','menus'],true))return is_file(base_path('node_modules/@babel/parser/package.json'))?[]:['Editor pagine/menu: @babel/parser nel tooling Node HOST necessario; runtime dei cataloghi nativi indipendente.'];
        if($name==='routes') return class_exists(\PhpParser\ParserFactory::class)&&method_exists(\PhpParser\ParserFactory::class,'createForHostVersion')?[]:['MyRoutes richiede nikic/php-parser ^5 (opzionale per gli altri moduli)'];
        if (in_array($name,['users','administration'],true)) {
            $issues=[];
            try {
                $groups=\MyVueFramework\Groups\GroupsService::configured();
                if(!$groups->ready())$issues[]='Predisporre schema e adapter MyGroups';
                if($groups->store->db()->getSchemaBuilder()->hasTable(config('myvue-framework.administration.accounts_table','myvue_account_lifecycle'))&&!$groups->store->db()->getSchemaBuilder()->hasColumn(config('myvue-framework.administration.accounts_table','myvue_account_lifecycle'),'auth_origin'))$issues[]='Pubblicare/eseguire separatamente la migration delle origini LOCAL/LDAP';
                if(!$groups->store->db()->getSchemaBuilder()->hasTable(config('myvue-framework.administration.accounts_table','myvue_account_lifecycle')))$issues[]='Pubblicare ed eseguire separatamente la migration del ciclo account';
                if($name==='administration'&&!is_file(resource_path('js/Pages/'.config('myvue-framework.administration.page','MyVue/Administration').'.vue')))$issues[]='Pubblicare o predisporre il wrapper MyVue/Administration HOST';
            }catch(\Throwable){$issues[]='Schema/adapter amministrativi non verificabili';}
            return $issues;
        }
        if ($name === 'groups') {
            $issues=[];
            try {
                if(!\MyVueFramework\Groups\GroupsService::configured()->ready())$issues[]='Schema MyGroups, UUID di sistema o adapter HOST non pronti; stessa connessione di utenti/MyConfig obbligatoria';
                $guard=config('myvue-framework.auth.guard')?:config('auth.defaults.guard');$provider=config('auth.guards.'.$guard.'.provider');
                if((config('myvue-framework.groups.users.adapter')!==\MyVueFramework\Groups\EloquentGroupUsers::class || !in_array(config('auth.providers.'.$provider.'.driver'),['eloquent','myvue-groups'],true)) && !config('myvue-framework.groups.users.protected_writes_integrated'))$issues[]='Integrare le guardie delle scritture account nel provider/adapter HOST';
            }catch(\Throwable){$issues[]='Adapter MyGroups HOST non verificabile';}
            return $issues;
        }
        if ($name === 'auth_managed') {
            $issues = [];
            if (!class_exists(\Laravel\Fortify\Fortify::class)) $issues[] = 'Installare Fortify opzionale con consenso HOST';
            elseif (!config('myvue-framework.auth.managed.enabled') && (\Laravel\Fortify\Fortify::$authenticateUsingCallback || \Laravel\Fortify\Fortify::$authenticateThroughCallback)) $issues[] = 'Callback Fortify HOST presenti: concordare esplicitamente ownership prima di attivare MyAuth gestito';
            if (!config('myvue-framework.auth.managed.request_isolated')) $issues[] = 'Dichiarare lifecycle HOST request-isolated';
            if (!config('myvue-framework.auth.managed.page')) $issues[] = 'Pubblicare e configurare la pagina HOST MyAuthPage';
            if (!config('myvue-framework.auth.routes.enabled', true)) $issues[] = 'MyAuth gestito richiede ownership esplicita delle rotte native';
            foreach (['login','logout','register','password.request','two-factor.login'] as $route) {
                $current = app('router')->getRoutes()->getByName($route);
                if ($current && !str_starts_with(ltrim($current->getActionName(), '\\'), 'Laravel\\Fortify\\') && !str_starts_with(ltrim($current->getActionName(), '\\'), 'MyVueFramework\\Auth\\AuthenticatedSessionController@')) $issues[] = 'Rotte autenticazione HOST presenti: concordare ownership e rimuovere i conflitti prima dell’opt-in';
            }
            return array_values(array_unique($issues));
        }
        if ($name === 'config' && !app(\MyVueFramework\Config\MyConfigService::class)->storageReady()) return ['Schema MyConfig non pronto'];
        if ($name === 'session' && config('myvue-framework.session.status') === \MyVueFramework\Session\UserActivity::class) {
            if (config('session.driver') !== 'database') return ['Configurare SessionStatus HOST o scegliere consapevolmente il driver database'];
            try {
                if (!\Illuminate\Support\Facades\DB::connection(config('session.connection'))->getSchemaBuilder()->hasTable(config('session.table', 'sessions'))) return ['Tabella sessioni HOST non disponibile: predisporre lo schema HOST con consenso distinto'];
            } catch (\Throwable) { return ['Database/sessioni HOST non verificabili; nessuna attivazione automatica']; }
        }
        return [];
    }

    public function active(): array
    {
        return array_keys(array_filter($this->modules(), fn ($m) => $m['config'] && config('myvue-framework.'.$m['config'], false)));
    }

    public function npm(bool $frontend, array $modules): array
    {
        if (!$frontend) return [];
        $data = $this->all(); $result = $data['npm']['required'];
        foreach ($data['npm']['optional'] as $name => $entry) {
            if (array_intersect($modules, $entry['modules'])) $result[$name] = $entry;
        }
        return $result;
    }

    /** Contratti HTTP attesi: condivisi da installer e diagnostica; nessuna rotta creata qui. */
    public function routes(string $module): array
    {
        if (!config('myvue-framework.'.$module.'.routes.enabled', true)) return [];
        if($module==='wiki'){
            $router=new \Illuminate\Routing\Router(new \Illuminate\Events\Dispatcher(app()),app());
            \MyVueFramework\Wiki\WikiRoutes::register($router);$rows=[];
            foreach($router->getRoutes() as $route)foreach(array_diff($route->methods(),['HEAD']) as $method)$rows[]=['method'=>$method,'uri'=>'/'.ltrim($route->uri(),'/'),'name'=>$route->getName()];
            return $rows;
        }
        if ($module==='administration') {
            $p='/'.trim(config('myvue-framework.administration.prefix','myvue'),'/');
            return [['method'=>'GET','uri'=>$p.'/admin/{section?}','name'=>'myvue.admin'],['method'=>'GET','uri'=>$p.'/developer/{section?}','name'=>'myvue.developer'],['method'=>'GET','uri'=>$p.'/api/admin-privileges','name'=>'myvue.administration.privileges'],['method'=>'PATCH','uri'=>$p.'/api/admin-privileges','name'=>'myvue.administration.privileges']];
        }
        if($module==='users'){
            $p='/'.trim(config('myvue-framework.administration.prefix','myvue'),'/').'/api/users';
            return array_map(fn($e)=>['method'=>$e[0],'uri'=>$p.$e[1],'name'=>'myvue.users.'.$e[2]],[['GET','','index'],['POST','','create'],['GET','/explorer','explorer'],['GET','/explorer/users','browse-users'],['GET','/explorer/users/{id}','user-details'],['POST','/explorer/associate','associate'],['POST','/explorer/transfer','transfer'],['POST','/explorer/users','create-user'],['PATCH','/explorer/users/{id}','update-user'],['POST','/explorer/users/{id}/status','status-user'],['DELETE','/explorer/users/{id}','delete-user'],['POST','/{uuid}/duplicate','duplicate'],['PATCH','/{id}','update'],['POST','/{id}/status','status'],['POST','/{id}/notification','notification']]);
        }
        if ($module === 'groups') {
            $p='/'.trim(config('myvue-framework.groups.routes.prefix','myvue/groups'),'/');
            return array_map(fn($e)=>['method'=>$e[0],'uri'=>$p.$e[1],'name'=>'myvue.groups.'.$e[2]],[
                ['GET','','index'],['POST','','create'],['GET','/explorer','explorer'],['GET','/explorer/users','browse-users'],['GET','/explorer/users/{id}','user-details'],['POST','/explorer/associate','associate'],['POST','/explorer/transfer','transfer'],['POST','/explorer/users','create-user'],['PATCH','/explorer/users/{id}','update-user'],['POST','/explorer/users/{id}/status','status-user'],['DELETE','/explorer/users/{id}','delete-user'],['POST','/{uuid}/duplicate','duplicate'],['GET','/export','export'],['POST','/import','import'],['GET','/enums','enums'],['GET','/manage','page'],['GET','/{uuid}/users','users'],['PATCH','/{uuid}','update'],['DELETE','/{uuid}','delete'],['POST','/{uuid}/move','move'],['POST','/{uuid}/grant','grant'],['POST','/{uuid}/revoke','revoke']]);
        }
        if ($module === 'mail') {
            $prefix = '/'.trim(config('myvue-framework.mail.routes.prefix', 'myvue/mail'), '/');
            return [['method' => 'GET', 'uri' => $prefix, 'name' => 'myvue.mail.check'], ['method' => 'POST', 'uri' => $prefix.'/test', 'name' => 'myvue.mail.test']];
        }
        if ($module === 'config') {
            $prefix = '/'.trim(config('myvue-framework.config.routes.prefix', 'myvue/config'), '/');
            $name = config('myvue-framework.config.routes.name', 'myvue.config.');
            return array_map(fn ($entry) => ['method' => $entry[0], 'uri' => $prefix.$entry[1], 'name' => $name.$entry[2]], [
                ['GET', '/public', 'public'], ['GET', '', 'view'], ['POST', '/preview', 'preview'], ['PATCH', '', 'apply'],
                ['POST', '/reset', 'reset'], ['GET', '/export', 'export'], ['POST', '/import/preview', 'import-preview'], ['POST', '/import', 'import'],
            ]);
        }
        $result = [];
        foreach ($this->all()['routes'][$module] ?? [] as $entry) {
            $uri = isset($entry['uri_config']) ? config('myvue-framework.'.$entry['uri_config']) : trim(config('myvue-framework.documentazione.routes.prefix', 'documentazione'), '/').$entry['uri'];
            $name = isset($entry['name_config']) ? config('myvue-framework.'.$entry['name_config']) : (isset($entry['suffix']) ? config('myvue-framework.documentazione.routes.name').$entry['suffix'] : null);
            $result[] = ['method' => $entry['method'], 'uri' => '/'.ltrim($uri, '/'), 'name' => $name];
        }
        if ($module === 'auth' && config('myvue-framework.auth.csrf.enabled', true)) $result[] = ['method' => 'GET', 'uri' => config('myvue-framework.auth.routes.csrf_uri'), 'name' => config('myvue-framework.auth.routes.csrf_name')];
        if ($module === 'session') foreach (config('myvue-framework.session.routes.aliases', []) as $alias) $result[] = ['method' => 'GET', 'uri' => '/'.ltrim($alias, '/'), 'name' => null];
        if ($module === 'documentazione' && config('myvue-framework.documentazione.page')) $result[] = ['method' => 'GET', 'uri' => '/'.trim(config('myvue-framework.documentazione.routes.prefix'), '/'), 'name' => config('myvue-framework.documentazione.routes.name').'page'];
        return $result;
    }

    /** Stessa regola prudente per piano e gestore: i pin identici sono compatibili.
     * Non è un risolutore generale di intersezione SemVer; range indimostrati bloccano.
     */
    public function declaredCompatible(string $declared,string $constraint): bool
    {
        if($declared===$constraint&&preg_match('/^\d+\.\d+\.\d+$/D',$constraint))return true;
        preg_match('/^[\^~]?(\d+)\./',$declared,$host);preg_match('/^[\^~]?(\d+)\./',$constraint,$wanted);
        return $host&&$wanted&&$this->satisfies($host[1].'.999.999',$constraint)===true;
    }

    /** null: sintassi/range non valutabili con certezza, mai trattati come compatibili. */
    public function satisfies(string $version, string $constraint): ?bool
    {
        $version = ltrim($version, 'v');
        if (!preg_match('/^\d+\.\d+\.\d+$/D', $version)) return null;
        $unknown = false;
        foreach (explode('||', $constraint) as $alternative) {
            $part = trim($alternative);
            if (!preg_match('/^(\^|~|>=|>|<=|<|=)?\s*(\d+)(?:\.(\d+))?(?:\.(\d+))?$/D', $part, $m)) { $unknown = true; continue; }
            $operator = $m[1] ?: '='; $major = (int) $m[2]; $minor = (int) ($m[3] ?? 0); $patch = (int) ($m[4] ?? 0);
            $base = "$major.$minor.$patch";
            if ($operator === '^' || $operator === '~') {
                $upper = $operator === '~' ? $major.'.'.($minor + 1).'.0'
                    : ($major > 0 ? ($major + 1).'.0.0' : ($minor > 0 ? '0.'.($minor + 1).'.0' : '0.0.'.($patch + 1)));
                $ok = version_compare($version, $base, '>=') && version_compare($version, $upper, '<');
            } else $ok = version_compare($version, $base, $operator);
            if ($ok) return true;
        }
        return $unknown ? null : false;
    }
}
