<?php
/**
 * File: src/Development/ModeManager.php
 * Versione componente: 0.1.0
 * Aggiornamento: 2026-12-06
 * Scopo: pianificazione Laravel del cambio modalità, registro personale e runner esterno.
 * API: inspect(), plan(), prepare(), resume(); nessun Composer nel processo Artisan.
 * Configurazione personale XDG/LOCALAPPDATA; stato privato fuori HOST e vendor.
 * Documentazione: DEVELOPMENT_MODE.md. Target 1.2.0; Da collaudare.
 */
namespace MyVueFramework\Development;

use RuntimeException;
use MyVueFramework\Services\Installer\EnvironmentInspector;

final class ModeManager
{
    public function __construct(private EnvironmentInspector $environment) {}

    public function locations(): array
    {
        $home = getenv('HOME') ?: getenv('USERPROFILE');
        if (!$home) throw new RuntimeException('Home utente non disponibile.');
        $config = getenv('XDG_CONFIG_HOME') ?: (PHP_OS_FAMILY === 'Windows' ? (getenv('APPDATA') ?: $home.'/AppData/Roaming') : $home.'/.config');
        $state = getenv('XDG_STATE_HOME') ?: (PHP_OS_FAMILY === 'Windows' ? (getenv('LOCALAPPDATA') ?: $home.'/AppData/Local') : $home.'/.local/state');
        foreach ([$config, $state] as $path) if (!ModeRuntime::absolute($path)) throw new RuntimeException('Directory personali richieste con percorso assoluto.');
        return ['config' => $config.'/myvue-framework', 'state' => $state.'/myvue-framework'];
    }

    private function vendor(): string
    {
        $info = $this->environment->packageInfo();
        $path = $info['install_path'];
        // install_path preserva il percorso Composer anche quando i sorgenti sono symlink.
        if (basename($path) !== 'framework' || basename(dirname($path)) !== 'myvue') throw new RuntimeException('Percorso vendor non determinabile con sicurezza.');
        return dirname(dirname($path));
    }

    public function inspect(): array
    {
        return ModeRuntime::observe(base_path(), $this->vendor(), $this->locations()['state'], (string) config('app.env'));
    }

    public function plan(string $mode, array $options): array
    {
        $locations = $this->locations();
        $config = $locations['config'].'/settings.json';
        if (is_file($config)) { ModeRuntime::privateDirectory(dirname($config)); ModeRuntime::hash($config); if (DIRECTORY_SEPARATOR === '/' && (fileperms($config) & 0077)) throw new RuntimeException('settings.json deve avere permessi privati 0600.'); }
        $defaults = is_file($config) ? ModeRuntime::json($config) : [];
        foreach (['path','repository','composer'] as $name) if (!$options[$name] && isset($defaults[$name])) $options[$name] = $defaults[$name];
        $options['composer'] = $options['composer'] ?: 'composer';
        $p = ModeRuntime::plan(base_path(), $locations['state'], $mode, $options, (string) config('app.env'), $this->vendor());
        foreach ([$locations['config'], $locations['state']] as $path) if (ModeRuntime::within($path, $p['host']) || ModeRuntime::within($path, $p['vendor'])) throw new RuntimeException('Config/stato personali devono essere esterni all’HOST e a vendor.');
        return $p;
    }

    public function prepare(array $plan): string
    {
        $root = $plan['state'].'/hosts/'.$plan['host_id'];
        ModeRuntime::privateDirectory($root, true);
        for ($parent = $root; dirname($parent) !== $parent; $parent = dirname($parent)) if (file_exists($parent.'/.git')) throw new RuntimeException('Lo stato del runner deve essere esterno ai repository Git.');
        $record = $root.'/mode.json'; ModeRuntime::hash($record);
        $lockPath = $plan['state'].'/locks'; ModeRuntime::privateDirectory($lockPath, true);
        $lockFile = $lockPath.'/'.hash('sha256', $plan['host']); ModeRuntime::hash($lockFile);
        $handle = fopen($lockFile, 'c'); chmod($lockFile, 0600);
        if (!$handle || !flock($handle, LOCK_EX | LOCK_NB)) throw new RuntimeException('HOST occupato.');
        try {
            $current = is_file($record) ? ModeRuntime::json($record) : [];
            if ($current !== $plan['previous']) throw new RuntimeException('Registro modificato durante la preparazione.');
            foreach ($plan['hashes'] as $f => $hash) if (ModeRuntime::hash($plan['host'].'/'.$f) !== $hash) throw new RuntimeException('HOST modificato durante la conferma: preparare un nuovo piano.');
            $dir = $root.'/transitions/'.gmdate('YmdHis').'-'.bin2hex(random_bytes(8));
            ModeRuntime::privateDirectory($dir, true);
            ModeRuntime::write($dir.'/plan.json', $plan);
            ModeRuntime::write($dir.'/runtime.php', file_get_contents(__DIR__.'/ModeRuntime.php'));
            $planHash = ModeRuntime::hash($dir.'/plan.json'); $runtimeHash = ModeRuntime::hash($dir.'/runtime.php');
            $launcher = "<?php\n// Runner autonomo MyVueFramework 0.1.0 — non modificare.\n";
            $launcher .= "if (PHP_SAPI !== 'cli') { exit(1); }\n";
            $launcher .= 'if (is_link(__DIR__.\'/plan.json\') || is_link(__DIR__.\'/runtime.php\') || hash_file(\'sha256\', __DIR__.\'/plan.json\') !== '.var_export($planHash, true).' || hash_file(\'sha256\', __DIR__.\'/runtime.php\') !== '.var_export($runtimeHash, true).") { fwrite(STDERR, \"Integrità del piano/runner non valida.\\n\"); exit(1); }\n";
            $launcher .= "require __DIR__.'/runtime.php';\nexit(\\MyVueFramework\\Development\\ModeRuntime::execute(__DIR__, array_slice(\$argv, 1)));\n";
            ModeRuntime::write($dir.'/runner.php', $launcher);
            ModeRuntime::write($dir.'/journal.json', ['stage' => 'APPROVED', 'prepared' => gmdate('c'), 'approved' => gmdate('c'),
                'runner_hash' => ModeRuntime::hash($dir.'/runner.php'), 'expected' => $plan['hashes'], 'backed_up' => false,
                'files_prepared' => false, 'composer_done' => false, 'composer_in_progress' => false]);
            ModeRuntime::write($record, array_replace($current, ['host' => $plan['host'], 'vendor' => $plan['vendor'], 'pending' => $dir]));
            return $dir.'/runner.php';
        } finally { flock($handle, LOCK_UN); fclose($handle); }
    }

    public function resume(string $transition): string
    {
        $root = $this->locations()['state'].'/hosts/'.hash('sha256', realpath(base_path())).'/transitions/';
        $path = $transition === 'latest' ? null : realpath($root.basename($transition));
        if ($transition === 'latest') {
            $record = dirname(rtrim($root, '/')).'/mode.json';
            $path = is_file($record) ? (ModeRuntime::json($record)['pending'] ?? null) : null;
        }
        if (!$path || !str_starts_with($path, $root) || !is_file($path.'/runner.php')) throw new RuntimeException('Transizione recuperabile non trovata.');
        ModeRuntime::privateDirectory($path);
        return $path.'/runner.php';
    }
}
