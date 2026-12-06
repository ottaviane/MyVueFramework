<?php
/**
 * File: src/Services/Installer/DependencyCatalog.php
 * Versione componente: 0.4.1
 * Aggiornamento: 2026-12-05
 * Scopo: Accesso al catalogo condiviso, espansione dipendenze e valutazione conservativa dei vincoli.
 * Non esegue package manager. I range complessi non supportati producono esito indeterminato.
 * Destinazione framework: 1.2.0 in sviluppo; collaudo manuale da eseguire.
 */

namespace MyVueFramework\Services\Installer;

class DependencyCatalog
{
    private ?array $data = null;

    /** Snapshot per processo: Composer non può cambiare il piano attraverso un catalogo appena sostituito. */
    public function all(): array { return $this->data ??= require dirname(__DIR__, 3).'/config/myvue-dependencies.php'; }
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
