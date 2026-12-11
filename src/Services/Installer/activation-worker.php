<?php
/**
 * File: src/Services/Installer/activation-worker.php
 * Versione componente: 0.1.1 — Aggiornamento: 2026-12-08
 * Scopo: worker CLI interno, in sola lettura, per il piano flag dopo migration autorizzate.
 * Avvio esclusivo tramite InstallerService::freshActivation; nessun comando pubblico nuovo.
 * Bootstrap HOST reale, stesso pianificatore install/update; risposta limitata e non persistita.
 * Non esegue file operations, migration, gestori, diagnostica HTTP o build. API: INSTALLATION.md.
 */
if (PHP_SAPI !== 'cli' || $argc !== 3) exit(1);
// Scarta eventuale output del bootstrap HOST: non includerlo nel protocollo o nei log.
ob_start(static fn ($output) => '', 8192);
try {
    require $argv[1];
    $app = require $argv[2];
    $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $input = json_decode(stream_get_contents(STDIN), true, 64, JSON_THROW_ON_ERROR);
    $plan = $app->make(\MyVueFramework\Services\Installer\InstallerService::class)->plan(
        $input['selection'], $input['frontend'], $input['publishing'], $input['updating'], $input['paths'], $input['host']
    );
    $flags = [];
    foreach ($plan['operations'] as $operation) {
        if ($operation['relative'] === 'config/myvue-modules.php') $flags[] = $operation;
        elseif (!str_starts_with($operation['relative'], 'modulo:') && $operation['status'] !== 'UNCHANGED') {
            // Nessun nuovo intervento sui file può essere autorizzato dalla sola migration.
            throw new \RuntimeException('File da rivalutare prima delle attivazioni.');
        }
    }
    if (count($flags) !== 1) throw new \RuntimeException('Piano flag non univoco.');
    $requirements = $app->make(\MyVueFramework\Services\Installer\DependencyManager::class)->inspect($input['selection'], $input['frontend']);
    $requirements = array_map(fn ($row) => array_intersect_key($row, array_flip(['manager', 'name', 'modules', 'status'])), $requirements);
    $result = ['operation' => $flags[0], 'blocked' => $plan['blocked'], 'modules' => $plan['modules'],
        'selected' => $plan['selected'], 'requirements' => $requirements, 'manual' => $plan['manual']];
    ob_end_clean();
    echo json_encode($result, JSON_THROW_ON_ERROR);
} catch (\Throwable) {
    while (ob_get_level()) ob_end_clean();
    exit(1);
}
