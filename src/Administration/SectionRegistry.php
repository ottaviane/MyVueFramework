<?php

/** File: src/Administration/SectionRegistry.php — Versione componente: 0.2.0 — 2026-12-07.
 * Infrastruttura amministrativa opt-in; contratti, sicurezza e limiti in ADMINISTRATION_API.md.
 */

namespace MyVueFramework\Administration;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use MyVueFramework\Groups\GroupsService;
use MyVueFramework\Services\Installer\DependencyCatalog;
use MyVueFramework\Services\Installer\IntegrationState;

/** Registro dichiarativo del catalogo moduli, mai scansione file o dati utente persistenti. */
final class SectionRegistry
{
    private array $host = [];

    /** Chiamare dal boot del ServiceProvider HOST. La rotta HOST applica a sua volta la Gate. */
    public function register(string $module, array $section): void
    {
        $id = $section['id'] ?? '';
        if (! preg_match('/\A[a-z][a-z0-9_-]{1,63}\z/D', $id) || isset($this->host[$id])) {
            throw new \LogicException('Sezione amministrativa duplicata o non valida.');
        }
        if (! is_string($section['ability'] ?? null) || ! is_string($section['route'] ?? null)) {
            throw new \LogicException('Rotta e Gate esplicite obbligatorie per una sezione HOST.');
        }
        $this->host[$id] = $section + ['module' => $module, 'component' => null, 'dashboard' => 'admin', 'order' => 100, 'description' => '', 'category' => 'HOST', 'documentation' => null];
    }

    private function entries(): array
    {
        $all = [];
        foreach (app(DependencyCatalog::class)->modules() as $name => $module) {
            foreach ($module['sections'] ?? [] as $section) {
                $id = $section['id'];
                if (isset($all[$id])) {
                    throw new \LogicException('Identificativo sezione duplicato.');
                }$all[$id] = $section + ['module' => $name, 'category' => 'Applicazione', 'order' => 100, 'documentation' => 'ADMINISTRATION_API.md'];
            }
        }
        foreach ($this->host as $id => $section) {
            if (isset($all[$id])) {
                throw new \LogicException('Collisione sezione HOST/Package.');
            }$all[$id] = $section;
        }

        return $all;
    }

    /** Schede del centro unificato: metadata pubblicabili, URL soltanto se utilizzabili. */
    public function cards(Authenticatable $user): array
    {
        app(GroupsService::class)->authorize($user, 'admin');
        $catalog = app(DependencyCatalog::class);
        $modules = $catalog->modules();
        $selected = app(IntegrationState::class)->read()['modules'] ?? [];
        $capabilities = app(AdministrativePrivileges::class)->catalog();
        $direct=[]; foreach($modules as $id=>$module) if($module['available'] && ($problems=$catalog->prerequisites($id))) $direct[$id]=implode('; ',$problems);
        $blocked=$catalog->blocked(array_keys(array_filter($modules,fn($m)=>$m['available'])), $direct);
        $privileges = app(AdministrativePrivileges::class);
        $items = [];
        foreach ($this->entries() as $entry) {
            $module = $modules[$entry['module']] ?? null;
            $status = 'available'; $reason = 'Disponibile';
            if ($entry['future'] ?? false) { $status='future'; $reason='Funzionalità futura dichiarata nel catalogo.'; }
            elseif (!$module || !$module['available']) { $status='not-installed'; $reason='Modulo non installato o non disponibile.'; }
            elseif ($module['config'] ? config('myvue-framework.'.$module['config']) !== true : !in_array($entry['module'], $selected, true)) { $status='inactive'; $reason='Modulo non attivato.'; }
            elseif (($entry['requires'] ?? []) && array_diff($entry['requires'], $catalog->active())) { $status='dependency'; $reason='Dipendenza non attiva.'; }
            elseif (isset($blocked[$entry['module']])) { $status='incomplete'; $reason='Configurazione incompleta: consultare Status e Doctor.'; }
            $capability = $entry['capability'] ?? null;
            $allowed = $capability ? $privileges->allowed($user, $capability) : Gate::forUser($user)->allows($entry['ability']);
            if ($entry['id']==='configuration' && !$allowed) foreach(app(\MyVueFramework\Config\ConfigCatalog::class)->all() as $d) if($privileges->configAllowed($user,$d)) { $allowed=true; break; }
            // Una Gate HOST aggiuntiva non viene mai aggirata dall’autorità DEVELOPER.
            if (isset($this->host[$entry['id']])) $allowed = $allowed && Gate::forUser($user)->allows($entry['ability']);
            if ($status === 'available' && !$allowed) { $status='unauthorized'; $reason=app(GroupsService::class)->isDeveloper($user)?'Autorizzazione HOST richiesta.':($capability && ($capabilities[$capability]['delegable']??false)?'Prerogativa non delegata ad ADMIN.':'Riservato al DEVELOPER.'); }
            if ($status === 'available' && ($entry['development_only'] ?? false) && !app()->environment(['local','development','testing'])) { $status='environment'; $reason='Disponibile soltanto in ambiente di sviluppo.'; }
            $dashboard = $entry['dashboard'] === 'developer' ? 'developer' : 'admin';
            $route = $entry['route'] ?? 'myvue.'.$dashboard;
            if ($status === 'available' && !app('router')->has($route)) { $status='incomplete'; $reason='Rotta della funzionalità non predisposta.'; }
            // Una sezione delegata usa la dashboard ADMIN; le operazioni interne restano protette.
            if ($status === 'available' && $dashboard === 'developer' && !app(GroupsService::class)->isDeveloper($user)) $dashboard='admin';
            if (!isset($entry['route'])) $route='myvue.'.$dashboard;
            $entry['url'] = $status === 'available' ? route($route, isset($entry['route']) ? [] : ['section'=>$entry['id']], false) : null;
            $items[] = array_intersect_key($entry, array_flip(['id','title','description','category','module','component','dashboard','order','documentation','url']))
                + ['status'=>$status,'reason'=>$reason,'enabled'=>$status==='available'];
        }
        usort($items, fn($a,$b)=>[$a['order'],$a['id']]<=>[$b['order'],$b['id']]);
        return $items;
    }

    public function navigation(Authenticatable $user, string $dashboard): array
    {
        app(GroupsService::class)->authorize($user, $dashboard === 'developer' ? 'developer' : 'admin');
        return array_values(array_filter($this->cards($user), fn($entry)=>$entry['enabled']));
    }

    public function section(Authenticatable $user, string $dashboard, string $id): array
    {
        foreach ($this->navigation($user, $dashboard) as $entry) {
            if ($entry['id'] === $id) {
                return $entry;
            }
        }
        abort(404,'Sezione non disponibile o non autorizzata.');
    }
}
