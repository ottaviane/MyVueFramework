<?php

/** File: src/Administration/AdministrationService.php — Versione componente: 0.1.0 — 2026-12-06.
 * Infrastruttura amministrativa opt-in; contratti, sicurezza e limiti in ADMINISTRATION_API.md.
 */

namespace MyVueFramework\Administration;

use MyVueFramework\Development\ModeManager;
use MyVueFramework\Services\Installer\DependencyCatalog;
use MyVueFramework\Services\Installer\DiagnosticsService;
use MyVueFramework\Services\Installer\EnvironmentInspector;
use MyVueFramework\Services\Installer\IntegrationState;

final class AdministrationService
{
    public function modules(): array
    {
        $catalog = app(DependencyCatalog::class);
        $state = app(IntegrationState::class)->read();
        $result = [];
        $direct = [];
        foreach ($catalog->modules() as $id => $module) {
            $issues = $module['available'] ? $catalog->prerequisites($id) : [$module['note']];
            if ($issues) {
                $direct[$id] = implode('; ', $issues);
            }
            $result[$id] = ['id' => $id, 'available' => $module['available'], 'selected' => in_array($id, $state['modules'] ?? [], true),
                'active' => $module['config'] ? config('myvue-framework.'.$module['config']) === true : ($state['features'][$id]['active'] ?? $state['features'][$id]['configured'] ?? false),
                'requires' => $module['requires'], 'issues' => $issues, 'instructions' => $module['note']];
        }
        foreach ($catalog->blocked(array_keys(array_filter($result, fn ($m) => $m['available'])), $direct) as $id => $reason) {
            $result[$id]['issues'] = array_values(array_unique(array_merge($result[$id]['issues'], [$reason])));
        }

        return array_values($result);
    }

    public function overview(string $dashboard): array
    {
        $data = ['appName' => config('app.name'), 'accounts' => app(AccountLifecycle::class)->overview()];
        $data['alerts']=[];$snapshot=app(\MyVueFramework\Config\MyConfigService::class)->snapshot(false);
        $data['status']=$snapshot['status']==='ready'&&!$snapshot['catalogMismatch']?'Configurazione disponibile':'Configurazione da completare';
        if($snapshot['catalogMismatch'])$data['alerts'][]='Il catalogo MyConfig richiede attivazione da console prima delle modifiche.';
        if(config('myvue-framework.mail.enabled')){try{if(!app(\MyVueFramework\Mail\MyMailService::class)->check()['ready'])$data['alerts'][]='Posta elettronica da completare: verifica e recupero password potrebbero non essere disponibili.';}catch(\Throwable){$data['alerts'][]='Configurazione email non verificabile: richiedere la verifica allo sviluppatore.';}}
        if(!config('myvue-framework.auth.managed.enabled'))$data['alerts'][]='Autenticazione gestita dall’HOST: le sue funzionalità e autorizzazioni restano indipendenti.';
        if ($dashboard === 'developer') {
            $data['versions'] = ['framework' => app(EnvironmentInspector::class)->composerVersion('myvue/framework'), 'target' => app(DependencyCatalog::class)->all()['target'], 'laravel' => app()->version(), 'php' => PHP_VERSION];
            $mode = app(ModeManager::class)->inspect();
            $data['distribution'] = array_intersect_key($mode, array_flip(['declared', 'observed', 'reference']));
        }

        return $data;
    }

    public function diagnostics(): array
    {
        return app(DiagnosticsService::class)->inspect();
    }
}
