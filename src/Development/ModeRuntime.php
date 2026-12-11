<?php
/**
 * File: src/Development/ModeRuntime.php
 * Versione componente: 0.1.1
 * Aggiornamento: 2026-12-08
 * Scopo: protocollo nativo RELEASE/DEVELOPMENT/SNAPSHOT, copiabile fuori vendor.
 * API: plan(), execute(), observe(); nessun autoload Laravel nel runner.
 * Backup/CAS, journal, lock HOST/checkout, Composer mirato senza plugin/script.
 * Non esegue migration, build, commit, push o modifiche ai checkout esistenti.
 * Contratti e limiti: DEVELOPMENT_MODE.md. Target 1.2.0; Da collaudare.
 */
namespace MyVueFramework\Development;

use RuntimeException;
use Throwable;

final class ModeRuntime
{
    public const PACKAGE = 'myvue/framework';
    private static array $processLocks = [];
    public const FILES = ['composer.json', 'composer.lock', '.myvue-development.composer.json', '.myvue-development.composer.lock', '.myvue-snapshot.composer.json', '.myvue-snapshot.composer.lock'];
    public const CONTROL_FILES = [...self::FILES, '.gitignore'];

    public static function json(string $path): array
    {
        $v = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($v)) throw new RuntimeException('Documento JSON non valido.');
        return $v;
    }

    public static function hash(string $path): ?string
    {
        clearstatcache(true, $path);
        if (is_link($path)) throw new RuntimeException('File di controllo symlink non consentito: '.basename($path));
        return is_file($path) ? hash_file('sha256', $path) : null;
    }

    public static function write(string $path, string|array $data): void
    {
        if (is_link($path)) throw new RuntimeException('Destinazione symlink non consentita.');
        $tmp = $path.'.'.bin2hex(random_bytes(6)).'.tmp';
        $body = is_array($data) ? json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n" : $data;
        if (file_put_contents($tmp, $body, LOCK_EX) === false) throw new RuntimeException('Scrittura non riuscita.');
        chmod($tmp, 0600);
        if (!rename($tmp, $path)) { unlink($tmp); throw new RuntimeException('Sostituzione file non riuscita.'); }
    }

    public static function privateDirectory(string $path, bool $create = false): void
    {
        if (!is_dir($path) && (!$create || !mkdir($path, 0700, true))) throw new RuntimeException('Directory privata non disponibile.');
        if (is_link($path) || (DIRECTORY_SEPARATOR === '/' && ((fileperms($path) & 0077) !== 0
            || (function_exists('posix_geteuid') && fileowner($path) !== posix_geteuid())))) {
            throw new RuntimeException('Directory di controllo non privata o appartenente a un altro utente.');
        }
        // Nessun antenato intermedio può consentire sostituzioni da altri utenti.
        for ($p = dirname($path); dirname($p) !== $p; $p = dirname($p)) {
            if (is_link($p) || (DIRECTORY_SEPARATOR === '/' && (fileperms($p) & 0022) && !(fileperms($p) & 01000))) {
                throw new RuntimeException('Antenato della directory di controllo non sicuro.');
            }
        }
    }

    public static function process(array $args, string $cwd, array $env = [], int $timeout = 180): string
    {
        $pipes = [];
        $environment = array_merge(getenv(), ['GIT_OPTIONAL_LOCKS' => '0', 'GIT_TERMINAL_PROMPT' => '0', 'COMPOSER_NO_INTERACTION' => '1'], $env);
        $descriptors = [0 => ['pipe','r'], 1 => ['pipe','w'], 2 => ['pipe','w']];
        // I figli conservano i lock anche se il runner viene terminato durante Composer.
        foreach (self::$processLocks as $index => $handle) $descriptors[3 + $index] = $handle;
        $p = proc_open($args, $descriptors, $pipes, $cwd, $environment, ['bypass_shell' => true]);
        if (!is_resource($p)) throw new RuntimeException('Avvio processo non riuscito: '.basename($args[0]));
        fclose($pipes[0]); stream_set_blocking($pipes[1], false); stream_set_blocking($pipes[2], false);
        $start = microtime(true); $out = ''; $exit = -1; $closed = -1;
        try {
            do {
                $out .= stream_get_contents($pipes[1]); stream_get_contents($pipes[2]);
                if (strlen($out) > 16000000) throw new RuntimeException('Output del processo oltre il limite.');
                $status = proc_get_status($p);
                if (!$status['running']) { $exit = $status['exitcode']; break; }
                if (microtime(true) - $start > $timeout) throw new RuntimeException('Processo scaduto; consultare il checkpoint, nessun rollback vendor implicito.');
                usleep(30000);
            } while (true);
            $out .= stream_get_contents($pipes[1]);
        } finally {
            $status = proc_get_status($p);
            if ($status['running']) { proc_terminate($p); usleep(100000); if (proc_get_status($p)['running']) proc_terminate($p, 9); }
            fclose($pipes[1]); fclose($pipes[2]); $closed = proc_close($p); clearstatcache(true);
        }
        if (($exit >= 0 ? $exit : $closed) !== 0) throw new RuntimeException('Processo '.basename($args[0]).' fallito; output omesso per proteggere dati riservati. Ripetere la diagnostica manualmente.');
        return trim($out);
    }

    public static function git(string $path): array
    {
        $run = fn(array $a) => self::process(array_merge(['git', '-C', $path], $a), $path);
        if ($run(['rev-parse', '--show-toplevel']) !== realpath($path)) throw new RuntimeException('Specificare la radice del checkout Git.');
        $head = $run(['rev-parse', 'HEAD']); $dirty = $run(['status', '--porcelain', '--untracked-files=all']);
        $files = explode("\0", $run(['ls-files', '-z', '--cached', '--others', '--exclude-standard']));
        sort($files); $ctx = hash_init('sha256');
        foreach ($files as $file) {
            if ($file === '') continue;
            $full = $path.'/'.$file;
            $value = is_link($full) ? 'link:'.readlink($full) : (is_file($full) ? hash_file('sha256', $full) : 'absent');
            hash_update($ctx, $file."\0".$value."\0");
        }
        $contentHash = hash_final($ctx);
        try { $branch = $run(['symbolic-ref', '--short', 'HEAD']); } catch (Throwable) { $branch = 'detached'; }
        try { $upstream = $run(['rev-parse', '--abbrev-ref', '@{upstream}']); $distance = $run(['rev-list', '--left-right', '--count', 'HEAD...@{upstream}']); }
        catch (Throwable) { $upstream = null; $distance = null; }
        try { $unpublished = (int) $run(['rev-list', '--count', 'HEAD', '--not', '--remotes']); } catch (Throwable) { $unpublished = null; }
        return ['head' => $head, 'branch' => $branch, 'dirty' => $dirty !== '', 'status_hash' => hash('sha256', $dirty),
            'upstream' => $upstream, 'ahead_behind' => $distance, 'unpublished' => $unpublished,
            'content_hash' => $contentHash, 'manifest_hash' => self::hash($path.'/composer.json')];
    }

    public static function within(string $path, string $parent): bool
    {
        return $path === $parent || str_starts_with($path, rtrim($parent, '/\\').DIRECTORY_SEPARATOR);
    }

    public static function remote(string $url): string
    {
        if (preg_match('~^https://[^/@\s:]+(?::\d+)?/[^\s?#]+$~D', $url)
            || preg_match('~^(?:[\w.-]+@[\w.-]+:[\w./-]+|ssh://(?:[\w.-]+@)?[\w.-]+(?::\d+)?/[\w./-]+)$~D', $url)) return $url;
        throw new RuntimeException('Repository remoto richiesto: HTTPS senza credenziali incorporate oppure SSH.');
    }

    private static function cleanManifest(array $m, ?array $managed = null): array
    {
        unset($m['require'][self::PACKAGE], $m['require-dev'][self::PACKAGE]);
        if ($managed) {
            $repos = $m['repositories'] ?? [];
            foreach ($repos as $k => $r) if ($r === $managed) unset($repos[$k]);
            $m['repositories'] = array_is_list($m['repositories'] ?? []) ? array_values($repos) : $repos;
            unset($m['config']['vendor-dir']);
        }
        foreach (['require','require-dev','repositories','config'] as $key) if (($m[$key] ?? null) === []) unset($m[$key]);
        return $m;
    }

    /** Merge a tre vie: assenza/null distinti; liste atomiche, conflitti mai risolti arbitrariamente. */
    public static function merge(array $base, array $host, array $local, string $prefix = ''): array
    {
        $result = $host;
        foreach (array_unique(array_merge(array_keys($base), array_keys($host), array_keys($local))) as $key) {
            $b = $base[$key] ?? null; $h = $host[$key] ?? null; $l = $local[$key] ?? null;
            $be = array_key_exists($key, $base); $he = array_key_exists($key, $host); $le = array_key_exists($key, $local);
            if ($l === $b && $le === $be) continue;
            if ($h === $l && $he === $le) continue;
            if ($h === $b && $he === $be) { if ($le) $result[$key] = $l; else unset($result[$key]); continue; }
            if ((!$be || (is_array($b) && (!array_is_list($b) || $b === []))) && is_array($h) && is_array($l) && (!array_is_list($h) || $h === []) && (!array_is_list($l) || $l === [])) {
                $result[$key] = self::merge($be ? $b : [], $h, $l, $prefix.$key.'.'); continue;
            }
            throw new RuntimeException('Modifiche HOST in conflitto: '.$prefix.$key.'. Riconciliare i manifest prima di procedere.');
        }
        return $result;
    }

    public static function plan(string $host, string $state, string $mode, array $options, string $environment, string $vendor): array
    {
        $host = realpath($host) ?: throw new RuntimeException('HOST non trovato.');
        if (!in_array($mode, ['RELEASE', 'DEVELOPMENT', 'SNAPSHOT'], true)) throw new RuntimeException('Modalità non valida.');
        if (!in_array($environment, ['local', 'development', 'testing'], true)) throw new RuntimeException('Cambio modalità consentito solo in ambiente local/development/testing. Preparare RELEASE su una copia prima del deploy.');
        $manifest = self::json($host.'/composer.json'); $lock = self::json($host.'/composer.lock');
        try { $tracked = self::process(array_merge(['git','-C',$host,'ls-files','-z','--'], array_slice(self::FILES, 2)), $host); } catch (RuntimeException) { $tracked = ''; }
        if ($tracked !== '') throw new RuntimeException('Manifest operativi già tracciati da Git: rimuoverli esplicitamente dall’indice prima di procedere.');
        if (!isset($lock['packages'])) throw new RuntimeException('Richiesto composer.lock HOST valido.');
        if (is_link($vendor)) throw new RuntimeException('Vendor symlink non consentito per il cambio modalità.');
        $vendor = realpath($vendor) ?: throw new RuntimeException('Vendor HOST non trovato.');
        if (is_link($vendor) || self::within($host, $vendor)) throw new RuntimeException('Vendor condiviso/symlink o percorso non sicuro.');
        $id = hash('sha256', $host); $recordFile = $state.'/hosts/'.$id.'/mode.json';
        $previous = is_file($recordFile) ? self::json($recordFile) : [];
        if (isset($previous['pending'])) throw new RuntimeException('Transizione pendente: usare --resume o il runner --restore.');
        if ($mode !== 'RELEASE' && ($previous['mode'] ?? null) !== $mode) {
            $target = self::manifestName($mode); $targetLock = substr($target, 0, -5).'.lock';
            if (is_file($host.'/'.$target) || is_file($host.'/'.$targetLock)) {
                $known = false;
                foreach (glob($state.'/hosts/'.$id.'/transitions/*/journal.json') ?: [] as $journal) {
                    $transition = dirname($journal);
                    if ((self::json($journal)['stage'] ?? '') !== 'COMPLETED' || !is_file($transition.'/plan.json')) continue;
                    if ((self::json($transition.'/plan.json')['mode'] ?? '') !== $mode) continue;
                    if (self::hash($transition.'/baseline/active.json') === self::hash($host.'/'.$target)
                        && self::hash($transition.'/baseline/active.lock') === self::hash($host.'/'.$targetLock)) { $known = true; break; }
                }
                if (!$known) throw new RuntimeException('Coppia operativa preesistente non riconosciuta o personalizzata: '.basename($target).'. Conservarla e riconciliarla prima di riutilizzare questa modalità.');
            }
        }
        $base = $manifest; $active = null; $managed = $previous['repository'] ?? null;
        if (($previous['mode'] ?? 'RELEASE') !== 'RELEASE') {
            $active = $host.'/'.self::manifestName($previous['mode']);
            if (!is_file($active) || !is_file($previous['baseline'].'/ordinary.json') || !is_file($previous['baseline'].'/active.json')) throw new RuntimeException('Baseline operativa assente: ripristinare il journal prima di cambiare modalità.');
            $oldHost = self::cleanManifest(self::json($previous['baseline'].'/ordinary.json'));
            $oldLocal = self::cleanManifest(self::json($previous['baseline'].'/active.json'), $managed);
            $nowLocal = self::cleanManifest(self::json($active), $managed);
            // Riporta i cambi locali sulla base HOST, poi confronta con le modifiche HOST correnti.
            $reconciled = is_file($previous['baseline'].'/reconciled.json') ? self::cleanManifest(self::json($previous['baseline'].'/reconciled.json')) : $oldHost;
            $delta = self::merge($oldLocal, $reconciled, $nowLocal);
            $base = self::merge($oldHost, self::cleanManifest($manifest), $delta);
            $base['require'][self::PACKAGE] = $manifest['require'][self::PACKAGE] ?? ($manifest['require-dev'][self::PACKAGE] ?? '*');
            if (isset($manifest['require-dev'][self::PACKAGE])) { $base['require-dev'][self::PACKAGE] = $base['require'][self::PACKAGE]; unset($base['require'][self::PACKAGE]); }
            // Non perdere risoluzioni HOST cambiate soltanto nel lock operativo.
            $seed = self::mergeLocks(self::json($previous['baseline'].'/ordinary.lock'), $lock,
                self::json($previous['baseline'].'/active.lock'), self::json(substr($active, 0, -5).'.lock'));
        } else $seed = $lock;
        $installed = self::installed($vendor);
        $remote = $options['repository'] ?: ($previous['remote'] ?? ($installed['source']['url'] ?? ''));
        if ($remote !== '') { try { self::remote($remote); } catch (RuntimeException $e) { if ($options['repository'] !== '' || $mode !== 'DEVELOPMENT') throw $e; $remote = ''; } }
        $checkout = null; $git = null;
        if ($mode === 'DEVELOPMENT') {
            $checkout = $options['path'] ?: ($previous['checkout'] ?? '');
            if (!$checkout) throw new RuntimeException('Specificare --path per il checkout esistente o la nuova copia Git da creare.');
            if (!self::absolute($checkout)) $checkout = $host.'/'.$checkout;
            if (file_exists($checkout)) $checkout = realpath($checkout);
            else { $parent = realpath(dirname($checkout)); if (!$parent) throw new RuntimeException('Creare prima la directory genitore del checkout.'); $checkout = $parent.'/'.basename($checkout); }
            if (self::within($checkout, $host) || self::within($checkout, $vendor)) throw new RuntimeException('Il checkout deve essere esterno all’HOST e a vendor.');
            if (is_dir($checkout)) { $git = self::git($checkout); if ((self::json($checkout.'/composer.json')['name'] ?? '') !== self::PACKAGE) throw new RuntimeException('Checkout non appartenente a myvue/framework.'); }
            else self::remote($remote);
        } else self::remote($remote);
        $version = $options['version'] ?: ($previous['release'] ?? '');
        if ($mode === 'RELEASE' && !preg_match('/^v?\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?$/D', $version)) throw new RuntimeException('Specificare --release-version con un tag RELEASE esatto, ad esempio 1.2.0-beta.1.');
        $commit = $options['commit'];
        if ($mode === 'SNAPSHOT' && !preg_match('/^(?:[a-f0-9]{40}|[a-f0-9]{64})$/D', $commit)) throw new RuntimeException('SNAPSHOT richiede --commit con SHA completo.');
        $hashes = [];
        foreach (array_merge(self::CONTROL_FILES, ['.env', 'bootstrap/cache/config.php']) as $file) $hashes[$file] = self::hash($host.'/'.$file);
        $changes = [];
        foreach (['require', 'require-dev'] as $section) foreach (array_unique(array_merge(array_keys($manifest[$section] ?? []), array_keys($base[$section] ?? []))) as $name) {
            if (($manifest[$section][$name] ?? null) !== ($base[$section][$name] ?? null)) $changes[] = $name;
        }
        $shared = [];
        foreach (glob($state.'/hosts/*/mode.json') ?: [] as $f) {
            $r = self::json($f);
            if (($r['host'] ?? null) !== $host && ($r['vendor'] ?? null) === $vendor) throw new RuntimeException('Vendor già registrato per un altro HOST.');
            if ($checkout && ($r['checkout'] ?? null) === $checkout && ($r['host'] ?? null) !== $host) $shared[] = $r['host'];
        }
        return ['format' => 1, 'host' => $host, 'host_id' => $id, 'state' => $state, 'mode' => $mode, 'environment' => $environment,
            'vendor' => $vendor, 'checkout' => $checkout, 'git' => $git, 'remote' => $remote, 'branch' => $options['branch'],
            'version' => $version, 'commit' => $commit, 'composer' => $options['composer'], 'php' => PHP_BINARY,
            'hashes' => $hashes, 'manifest' => $base, 'lock' => $seed, 'previous' => $previous,
            'targets' => array_values(array_unique(array_merge([self::PACKAGE], $changes))), 'shared' => $shared,
            'expires' => time() + $options['ttl'], 'installed' => $installed,
            'package_path' => $vendor.'/myvue/framework', 'package_link' => is_link($vendor.'/myvue/framework') ? readlink($vendor.'/myvue/framework') : null, 'package_hash' => is_link($vendor.'/myvue/framework') ? null : self::treeHash($vendor.'/myvue/framework'), 'package_git' => self::packageGit($vendor.'/myvue/framework')];
    }

    private static function mergeLocks(array $baseHost, array $host, array $baseLocal, array $local): array
    {
        foreach (['packages', 'packages-dev'] as $section) {
            $map = function (array $lock) use ($section) { $m = []; foreach ($lock[$section] ?? [] as $p) if ($p['name'] !== self::PACKAGE) $m[$p['name']] = $p; return $m; };
            $a = $map($baseHost); $b = $map($baseLocal); $c = $map($local);
            $h = $map($host); $merged = $h;
            foreach (array_unique(array_merge(array_keys($a), array_keys($b), array_keys($h), array_keys($c))) as $name) {
                $hostChanged = ($h[$name] ?? null) !== ($a[$name] ?? null);
                $localChanged = ($c[$name] ?? null) !== ($b[$name] ?? null);
                if ($hostChanged && $localChanged && ($h[$name] ?? null) !== ($c[$name] ?? null)) throw new RuntimeException('Conflitto lock HOST/operativo: '.$name);
                if (!$hostChanged || $localChanged) { if (isset($c[$name])) $merged[$name] = $c[$name]; else unset($merged[$name]); }
            }
            foreach ($host[$section] ?? [] as $p) if ($p['name'] === self::PACKAGE) $merged[self::PACKAGE] = $p;
            ksort($merged); $host[$section] = array_values($merged);
        }
        return $host;
    }

    public static function manifestName(string $mode): string
    {
        return $mode === 'RELEASE' ? 'composer.json' : '.myvue-'.strtolower($mode).'.composer.json';
    }

    public static function absolute(string $p): bool { return str_starts_with($p, '/') || (bool) preg_match('~^[A-Za-z]:[\\\\/]~', $p); }

    public static function installed(string $vendor): array
    {
        $all = self::json($vendor.'/composer/installed.json');
        foreach ($all['packages'] ?? $all as $p) if (($p['name'] ?? '') === self::PACKAGE) return $p;
        throw new RuntimeException('myvue/framework non presente nei metadati Composer.');
    }

    /** Impronta del pacchetto, senza seguire link né includere i dati interni Git. */
    public static function treeHash(string $path): ?string
    {
        if (!is_dir($path)) return null;
        $items = [];
        $walk = function (string $dir, string $prefix = '') use (&$walk, &$items): void {
            foreach (scandir($dir) as $name) {
                if (in_array($name, ['.', '..', '.git'], true)) continue;
                $full = $dir.'/'.$name; $key = $prefix.$name;
                if (is_link($full)) $items[$key] = 'link:'.readlink($full);
                elseif (is_dir($full)) $walk($full, $key.'/');
                elseif (is_file($full)) $items[$key] = hash_file('sha256', $full);
            }
        };
        $walk($path); ksort($items); return hash('sha256', json_encode($items, JSON_THROW_ON_ERROR));
    }

    private static function backupSource(string $source, string $destination): void
    {
        self::privateDirectory($destination, true);
        foreach (scandir($source) as $name) {
            if (in_array($name, ['.', '..', '.git'], true)) continue;
            $from = $source.'/'.$name; $to = $destination.'/'.$name;
            if (is_link($from)) throw new RuntimeException('Backup dist contiene symlink: spostare il lavoro in un checkout Git esterno prima di procedere.');
            if (is_dir($from)) self::backupSource($from, $to);
            elseif (is_file($from)) self::write($to, file_get_contents($from));
        }
    }

    private static function packageGit(string $path): ?array
    {
        if (is_link($path) || (!is_dir($path.'/.git') && !is_file($path.'/.git'))) return null;
        return self::git($path);
    }

    private static function guard(array $p): void
    {
        if (!in_array($p['environment'], ['local', 'development', 'testing'], true)) throw new RuntimeException('Ambiente non autorizzato.');
        $env = getenv('APP_ENV');
        if (is_file($p['host'].'/.env') && preg_match('/^\s*APP_ENV\s*=\s*[\x22\x27]?([^\s\x22\x27#]+)/m', file_get_contents($p['host'].'/.env'), $m)) $env = $env ?: $m[1];
        if ($env && !in_array($env, ['local','development','testing'], true)) throw new RuntimeException('APP_ENV del runner non consente il cambio modalità.');
        foreach (['.env', 'bootstrap/cache/config.php'] as $f) if (self::hash($p['host'].'/'.$f) !== $p['hashes'][$f]) throw new RuntimeException('Ambiente HOST cambiato: preparare un nuovo piano.');
    }

    private static function lock(array $p): array
    {
        $names = [$p['host'], $p['vendor']];
        foreach ([$p['checkout'], $p['previous']['checkout'] ?? null] as $path) if ($path) $names[] = $path;
        $names = array_unique($names); sort($names); $locks = [];
        self::privateDirectory($p['state'].'/locks', true);
        foreach ($names as $name) {
            $file = $p['state'].'/locks/'.hash('sha256', $name); self::hash($file);
            $h = fopen($file, 'c'); chmod($file, 0600);
            if (!$h || !flock($h, LOCK_EX | LOCK_NB)) throw new RuntimeException('HOST o checkout occupato da un’altra transizione.');
            $locks[] = $h;
        }
        return $locks;
    }

    private static function checkpoint(string $dir, array &$j, string $stage, array $extra = []): void
    {
        $j = array_replace($j, $extra, ['stage' => $stage, 'updated' => gmdate('c')]); self::write($dir.'/journal.json', $j);
    }

    public static function execute(string $dir, array $args): int
    {
        $locks = []; $j = [];
        try {
            self::privateDirectory($dir);
            foreach (['plan.json','runtime.php','runner.php','journal.json'] as $f) {
                if (self::hash($dir.'/'.$f) === null || (DIRECTORY_SEPARATOR === '/' && ((fileperms($dir.'/'.$f) & 0077) !== 0 || (function_exists('posix_geteuid') && fileowner($dir.'/'.$f) !== posix_geteuid())))) throw new RuntimeException('Artefatto del runner non privato.');
            }
            $p = self::json($dir.'/plan.json'); $j = self::json($dir.'/journal.json');
            if (self::hash($dir.'/runner.php') !== $j['runner_hash']) throw new RuntimeException('Runner modificato.');
            self::guard($p); $locks = self::lock($p); self::$processLocks = $locks;
            $recordFile = $p['state'].'/hosts/'.$p['host_id'].'/mode.json';
            $record = self::json($recordFile);
            if (($record['pending'] ?? null) !== $dir && $j['stage'] !== 'COMPLETED') throw new RuntimeException('Transizione non più corrente.');
            if (in_array('--restore', $args, true)) return self::restore($dir, $p, $j, $recordFile);
            if ($j['stage'] === 'COMPLETED') { if (($record['pending'] ?? null) === $dir) { unset($record['pending']); self::write($recordFile, $record); } echo "Transizione già completata. Nessuna modifica.\n"; return 0; }
            if ($p['expires'] < time()) throw new RuntimeException('Consenso scaduto. Ripristinare i file tramite --restore e preparare un nuovo piano.');
            if ($j['stage'] !== 'APPROVED' && !in_array('--resume', $args, true)) throw new RuntimeException('Transizione già iniziata: usare --resume oppure --restore.');
            $activeLock = substr(self::manifestName($p['mode']), 0, -5).'.lock';
            foreach ($j['expected'] as $f => $hash) if (self::hash($p['host'].'/'.$f) !== $hash) {
                if ($f === $activeLock && !empty($j['composer_in_progress']) && in_array('--resume', $args, true) && in_array('--adopt-lock', $args, true) && is_file($p['host'].'/'.$f)) {
                    self::json($p['host'].'/'.$f); // Mai eseguire il contenuto del lock.
                    self::write($dir.'/interrupted-lock-'.bin2hex(random_bytes(6)).'.json', file_get_contents($p['host'].'/'.$f));
                    $j['expected'][$f] = self::hash($p['host'].'/'.$f);
                    self::checkpoint($dir, $j, 'RECOVERING', ['resolved' => false, 'dependencies_approved' => false, 'composer_done' => false]);
                    echo "Lock interrotto conservato e acquisito con consenso esplicito; sarà nuovamente risolto.\n";
                } else throw new RuntimeException('File HOST modificato dopo il checkpoint: '.basename($f).'. Conservato; necessaria riconciliazione manuale.');
            }
            if (!empty($j['composer_in_progress'])) {
                if (!in_array('--resume', $args, true)) throw new RuntimeException('Processo Composer interrotto: richiesta ripresa esplicita.');
                // Il lock HOST e quello del checkout sono già acquisiti; nessun processo runner concorrente.
                self::checkpoint($dir, $j, 'RECOVERING', ['composer_in_progress' => false]);
            }
            if (empty($j['composer_attempted'])) self::protectInstalled($p);
            else {
                $currentGit = self::packageGit($p['package_path']);
                if ($currentGit && ($currentGit['dirty'] || ($currentGit['unpublished'] ?? 0) > 0)) throw new RuntimeException('Nuove modifiche nei sorgenti vendor: ripresa sospesa.');
            }
            if (!$j['backed_up']) {
                self::privateDirectory($dir.'/backup', true);
                foreach (self::CONTROL_FILES as $f) if ($p['hashes'][$f] !== null) self::write($dir.'/backup/'.$f, file_get_contents($p['host'].'/'.$f));
                if (!is_link($p['package_path']) && !$p['package_git']) {
                    self::backupSource($p['package_path'], $dir.'/source-backup');
                    if (self::treeHash($dir.'/source-backup') !== $p['package_hash']) throw new RuntimeException('Backup sorgenti vendor non integro.');
                    echo "Installazione dist preesistente: sorgenti conservati nel backup privato, integrità remota precedente non attestata.\n";
                }
                self::checkpoint($dir, $j, 'BACKED_UP', ['backed_up' => true]);
            }
            foreach (self::CONTROL_FILES as $f) if ($p['hashes'][$f] !== null && self::hash($dir.'/backup/'.$f) !== $p['hashes'][$f]) throw new RuntimeException('Backup alterato: ripresa sospesa.');
            $version = self::process([$p['composer'], '--version', '--no-ansi'], $p['host']);
            if (!preg_match('/Composer version 2\.9\./', $version)) throw new RuntimeException('Supportato inizialmente Composer 2.9.x; altra versione richiede verifica esplicita di compatibilità.');
            [$repository, $requirement, $reference] = self::repository($dir, $p);
            if ($p['mode'] === 'DEVELOPMENT' && isset($j['checkout_git']) && self::git($p['checkout']) !== $j['checkout_git']) throw new RuntimeException('Contenuto checkout cambiato dopo il checkpoint.');
            if (isset($j['reference']) && $j['reference'] !== $reference) throw new RuntimeException('Reference remota/checkout cambiata: nuovo piano necessario.');
            $manifest = $p['manifest'];
            $section = isset($manifest['require-dev'][self::PACKAGE]) ? 'require-dev' : 'require';
            $manifest[$section][self::PACKAGE] = $requirement;
            $repos = $manifest['repositories'] ?? []; $reposList = array_is_list($repos);
            // Rimuove solo il repository gestito precedente; gli altri repository HOST restano.
            foreach ($repos as $k => $r) if ($r === ($p['previous']['repository'] ?? null)) unset($repos[$k]);
            if ($p['mode'] === 'RELEASE') {
                // Un path storico che espone lo stesso framework oscurerebbe il tag ufficiale.
                foreach ($repos as $k => $r) if (($r['type'] ?? '') === 'path') {
                    $url = $r['url'] ?? ''; $path = self::absolute($url) ? $url : $p['host'].'/'.$url;
                    if (is_file($path.'/composer.json') && (self::json($path.'/composer.json')['name'] ?? '') === self::PACKAGE) unset($repos[$k]);
                }
            }
            if ($reposList) { $repos = array_values($repos); array_unshift($repos, $repository); }
            else { if (isset($repos['myvue-framework-mode'])) throw new RuntimeException('Nome repository riservato già utilizzato dall’HOST.'); $repos = ['myvue-framework-mode' => $repository] + $repos; }
            $manifest['repositories'] = $repos;
            $manifest['config']['vendor-dir'] = $p['vendor'];
            $name = self::manifestName($p['mode']); $lockName = substr($name, 0, -5).'.lock';
            if (!$j['files_prepared']) {
                self::ignore($p, $dir, $j);
                // Le aggiunte locali restano operative fino al ritorno RELEASE; la coppia ordinaria resta intatta.
                if ($p['mode'] === 'RELEASE') {
                    // Non distribuire vendor-dir assoluto della workstation.
                    if (isset($p['manifest']['config']['vendor-dir'])) $manifest['config']['vendor-dir'] = $p['manifest']['config']['vendor-dir'];
                    else unset($manifest['config']['vendor-dir']);
                    // La sorgente RELEASE è VCS remota, senza percorsi personali.
                }
                self::putHost($p, $dir, $j, $name, $manifest);
                self::putHost($p, $dir, $j, $lockName, $p['lock']);
                self::checkpoint($dir, $j, 'BACKED_UP', ['files_prepared' => true, 'reference' => $reference, 'repository' => $repository, 'checkout_git' => $p['mode'] === 'DEVELOPMENT' ? self::git($p['checkout']) : null]);
            }
            $env = ['COMPOSER' => $name, 'COMPOSER_VENDOR_DIR' => $p['vendor']];
            $common = ['--no-interaction', '--no-ansi', '--no-scripts', '--no-plugins'];
            // Prima risolve solo il lock; il vendor cambia esclusivamente dopo il riepilogo approvato.
            if (empty($j['resolved'])) {
                echo "Risoluzione mirata Composer senza installazione.\n";
                self::checkpoint($dir, $j, 'RESOLVING', ['composer_in_progress' => true]);
                try {
                    self::process(array_merge([$p['composer'], 'update'], $p['targets'], ['--with-dependencies','--prefer-source','--no-install'], $common), $p['host'], $env, 1800);
                } finally {
                    $j['expected'][$lockName] = self::hash($p['host'].'/'.$lockName);
                    self::checkpoint($dir, $j, 'RESOLVING', ['composer_in_progress' => false]);
                }
                self::checkpoint($dir, $j, 'RESOLVED', ['resolved' => true]);
            }
            $changes = self::lockChanges($p['lock'], self::json($p['host'].'/'.$lockName));
            echo "Variazioni risolte (compresi i cambi transitivi):\n";
            foreach ($changes as $c) echo $c['name'].': '.($c['before'] ?? 'assente').' → '.($c['after'] ?? 'rimosso')."\n";
            if (!$changes) echo "Nessuna variazione di versione; sarà verificato anche il tipo di installazione.\n";
            if (empty($j['dependencies_approved'])) {
                if (!in_array('--accept-dependencies', $args, true)) {
                    if (!function_exists('stream_isatty') || !stream_isatty(STDIN)) throw new RuntimeException('Riepilogo disponibile. Riprendere con --resume --accept-dependencies per autorizzarlo.');
                    echo "Installare queste variazioni? [s/N] ";
                    if (!in_array(strtolower(trim((string) fgets(STDIN))), ['s','si','sì'], true)) throw new RuntimeException('Installazione non autorizzata; lock risolto e backup conservati.');
                }
                self::checkpoint($dir, $j, 'RESOLVED', ['dependencies_approved' => true]);
            }
            if (!$j['composer_done']) {
                self::checkpoint($dir, $j, 'COMPOSER_RUNNING', ['composer_in_progress' => true, 'composer_attempted' => true]);
                try {
                    // Composer VCS controlla il target già durante download(): non deve
                    // seguire il symlink verso un checkout DEVELOPMENT modificabile.
                    // Dopo consenso/backup si rimuove solo il link registrato nel piano.
                    if ($p['mode'] !== 'DEVELOPMENT' && is_link($p['package_path'])) {
                        if (readlink($p['package_path']) !== ($p['package_link'] ?? null)) throw new RuntimeException('Collegamento vendor cambiato dopo il piano.');
                        self::checkpoint($dir, $j, 'COMPOSER_RUNNING', ['package_link_detached' => true]);
                        if (!unlink($p['package_path'])) throw new RuntimeException('Impossibile rimuovere il solo collegamento vendor. Checkout preservato.');
                    }
                    self::process(array_merge([$p['composer'], 'install', '--prefer-source'], $common), $p['host'], $env, 1800);
                    if ($p['mode'] !== 'DEVELOPMENT' && !self::packageGit($p['package_path'])) {
                        // Un dist già installato alla stessa versione non viene convertito da install.
                        self::process(array_merge([$p['composer'], 'reinstall', self::PACKAGE, '--prefer-source'], $common), $p['host'], $env, 1800);
                    }
                } finally {
                    $j['expected'][$lockName] = self::hash($p['host'].'/'.$lockName);
                    self::checkpoint($dir, $j, 'COMPOSER_RUNNING', ['composer_in_progress' => false]);
                }
                self::checkpoint($dir, $j, 'VERIFYING', ['composer_done' => true]);
            }
            self::checkpoint($dir, $j, 'VERIFYING');
            self::verify($p, $reference, $requirement, $lockName, $j['checkout_git'] ?? null);
            foreach ([['package:discover', '--no-interaction'], ['myvue:doctor', '--no-interaction'], ['myvue:status', '--no-interaction']] as $a) {
                // La modalità diventa attestata solo dopo i nuovi processi. Doctor ignora il solo journal corrente.
                self::process(array_merge([$p['php'], $p['host'].'/artisan'], $a), $p['host'], array_merge($env, ['MYVUE_MODE_VERIFY' => $dir]), 180);
            }
            self::privateDirectory($dir.'/baseline', true);
            self::write($dir.'/baseline/reconciled.json', $p['manifest']);
            foreach (['ordinary.json' => 'composer.json', 'ordinary.lock' => 'composer.lock', 'active.json' => $name, 'active.lock' => $lockName] as $to => $from) self::write($dir.'/baseline/'.$to, file_get_contents($p['host'].'/'.$from));
            $mode = ['mode' => $p['mode'], 'host' => $p['host'], 'vendor' => $p['vendor'], 'checkout' => $p['checkout'],
                'checkout_manifest_hash' => $p['mode'] === 'DEVELOPMENT' ? self::hash($p['checkout'].'/composer.json') : null,
                'remote' => $p['remote'], 'reference' => $reference, 'version' => $requirement, 'repository' => $repository, 'package_hash' => $p['mode'] === 'DEVELOPMENT' ? null : self::treeHash($p['package_path']),
                'release' => $p['mode'] === 'RELEASE' ? $p['version'] : ($p['previous']['release'] ?? self::releaseVersion($p['installed'])),
                'baseline' => $dir.'/baseline', 'transition' => $dir, 'pending' => $dir, 'completed' => gmdate('c')];
            self::write($recordFile, $mode);
            self::checkpoint($dir, $j, 'COMPLETED', ['changes' => $changes]);
            unset($mode['pending']); self::write($recordFile, $mode);
            echo "Modalità {$p['mode']} verificata. Riavviare Vite. Collaudo funzionale da effettuare.\n";
            foreach ($changes as $c) echo $c['name'].': '.($c['before'] ?? 'assente').' → '.($c['after'] ?? 'rimosso')."\n";
            return 0;
        } catch (Throwable $e) {
            if ($j && !in_array($j['stage'] ?? '', ['COMPLETED', 'RESTORED'], true)) {
                // Non registrare messaggi arbitrari o output dei processi.
                self::checkpoint($dir, $j, 'FAILED', ['error' => 'transition-failed']);
            }
            fwrite(STDERR, 'Operazione sospesa: '.$e->getMessage()."\nRunner e backup conservati; --resume oppure --restore. Nessun rollback vendor/DB implicito.\n");
            return 1;
        } finally { self::$processLocks = []; foreach ($locks as $h) { flock($h, LOCK_UN); fclose($h); } }
    }

    private static function lockChanges(array $before, array $after): array
    {
        $map = function (array $l): array { $r = []; foreach (array_merge($l['packages'] ?? [], $l['packages-dev'] ?? []) as $p) $r[$p['name']] = $p; return $r; };
        $a = $map($before); $b = $map($after); $result = [];
        foreach (array_unique(array_merge(array_keys($a), array_keys($b))) as $name) {
            if (($a[$name] ?? null) !== ($b[$name] ?? null)) $result[] = ['name' => $name, 'before' => $a[$name]['version'] ?? null, 'after' => $b[$name]['version'] ?? null];
        }
        return $result;
    }

    private static function releaseVersion(array $installed): ?string
    {
        $v = $installed['pretty_version'] ?? $installed['version'] ?? '';
        return preg_match('/^v?\d+\.\d+\.\d+(?:-[\w.-]+)?$/D', $v) ? $v : null;
    }

    private static function encodeManifest(array $manifest): string
    {
        // json_decode associativo non distingue {} da []; ripristina gli oggetti dello schema Composer.
        foreach (['require','require-dev','conflict','replace','provide','autoload','autoload-dev','config','extra','scripts','scripts-descriptions','scripts-aliases','support'] as $key) {
            if (isset($manifest[$key]) && $manifest[$key] === []) $manifest[$key] = new \stdClass();
        }
        foreach (['autoload','autoload-dev'] as $key) foreach (['psr-0','psr-4'] as $kind) {
            if (is_array($manifest[$key] ?? null) && ($manifest[$key][$kind] ?? null) === []) $manifest[$key][$kind] = new \stdClass();
        }
        foreach (['platform','allow-plugins'] as $key) if (is_array($manifest['config'] ?? null) && ($manifest['config'][$key] ?? null) === []) $manifest['config'][$key] = new \stdClass();
        return json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
    }

    private static function putHost(array $p, string $dir, array &$j, string $f, array|string $value): void
    {
        if (self::hash($p['host'].'/'.$f) !== ($j['expected'][$f] ?? null)) throw new RuntimeException('File modificato durante la transizione: '.basename($f));
        if (is_array($value) && str_ends_with($f, 'composer.json')) $value = self::encodeManifest($value);
        self::write($p['host'].'/'.$f, $value); $j['expected'][$f] = self::hash($p['host'].'/'.$f);
        self::checkpoint($dir, $j, $j['stage']);
    }

    private static function ignore(array $p, string $dir, array &$j): void
    {
        $local = false;
        try {
            $gitRoot = self::process(['git','-C',$p['host'],'rev-parse','--show-toplevel'], $p['host']);
            if ($gitRoot !== $p['host']) throw new RuntimeException('HOST annidato in repository esterno.');
            $exclude = self::process(['git','-C',$p['host'],'rev-parse','--git-path','info/exclude'], $p['host']);
            if (!self::absolute($exclude)) $exclude = $p['host'].'/'.$exclude;
            if (!is_dir(dirname($exclude))) throw new RuntimeException('Directory Git info assente.');
        } catch (Throwable) { $exclude = $p['host'].'/.gitignore'; $local = true; }
        self::hash($exclude); $body = is_file($exclude) ? file_get_contents($exclude) : '';
        $lines = [];
        foreach (array_slice(self::FILES, 2) as $f) if (!in_array('/'.$f, preg_split('/\R/', $body), true)) $lines[] = '/'.$f;
        if ($lines) {
            $body = rtrim($body)."\n# MyVue Framework: manifest locali, non distribuire\n".implode("\n", $lines)."\n";
            if ($local) self::putHost($p, $dir, $j, '.gitignore', $body);
            else self::write($exclude, $body);
        }
        // Le esclusioni in info/exclude restano additive; .gitignore partecipa al backup/CAS.
    }

    private static function protectInstalled(array $p): void
    {
        $path = $p['package_path'];
        if (is_link($path)) {
            if (readlink($path) !== ($p['package_link'] ?? null)) throw new RuntimeException('Collegamento vendor cambiato dopo il piano.');
            return; // Il checkout esterno non è possesso del gestore.
        }
        $current = self::packageGit($path);
        if ($current && ($current['dirty'] || ($current['unpublished'] ?? 0) > 0)) throw new RuntimeException('Sorgenti vendor modificati o commit locali: salvarli in un checkout esterno prima di sostituirli.');
        if (self::treeHash($path) !== $p['package_hash']) throw new RuntimeException('Sorgenti vendor cambiati dopo il piano.');
        if ($current !== $p['package_git']) throw new RuntimeException('Checkout vendor cambiato dopo il piano.');
    }

    private static function repository(string $dir, array $p): array
    {
        if ($p['mode'] === 'DEVELOPMENT') {
            if (!is_dir($p['checkout'])) {
                self::process(['git','clone','--branch',$p['branch'],'--',$p['remote'],$p['checkout']], dirname($p['checkout']), [], 900);
            } elseif ($p['git'] && self::git($p['checkout']) !== $p['git']) throw new RuntimeException('Checkout cambiato dopo il piano: preparare un nuovo consenso.');
            $m = self::json($p['checkout'].'/composer.json');
            if (($m['name'] ?? '') !== self::PACKAGE) throw new RuntimeException('Nome del pacchetto nel checkout non valido.');
            return [['type' => 'path', 'url' => $p['checkout'], 'options' => ['symlink' => true, 'versions' => [self::PACKAGE => 'dev-myvue-development']]], 'dev-myvue-development', self::git($p['checkout'])['head']];
        }
        $cache = $dir.'/remote.git';
        if (!is_dir($cache)) {
            $init = ['git','init','--bare']; if (strlen($p['commit']) === 64) $init[] = '--object-format=sha256'; $init[] = $cache;
            self::process($init, $dir);
        }
        $ref = $p['commit'];
        if ($p['mode'] === 'RELEASE') {
            $tag = $p['version']; $refs = self::process(['git','ls-remote','--tags','--',$p['remote'],'refs/tags/'.$tag,'refs/tags/'.$tag.'^{}'], $dir, [], 180);
            $map = []; foreach (preg_split('/\R/', $refs) as $line) if (preg_match('/^([a-f0-9]{40,64})\s+(.+)$/D', $line, $m)) $map[$m[2]] = $m[1];
            $ref = $map['refs/tags/'.$tag.'^{}'] ?? $map['refs/tags/'.$tag] ?? null;
            if (!$ref) throw new RuntimeException('Tag ufficiale non disponibile sul remoto autorizzato. Nessuna release creata.');
        }
        self::process(['git','-C',$cache,'fetch','--no-tags','--depth=1','--',$p['remote'],$ref], $dir, [], 900);
        if (self::process(['git','-C',$cache,'cat-file','-t',$ref], $dir) !== 'commit') throw new RuntimeException('Reference non corrispondente a un commit.');
        $m = json_decode(self::process(['git','-C',$cache,'show',$ref.':composer.json'], $dir), true, 512, JSON_THROW_ON_ERROR);
        if (($m['name'] ?? '') !== self::PACKAGE || ($m['type'] ?? 'library') !== 'library') throw new RuntimeException('Metadati remoti non appartenenti al pacchetto.');
        $version = $p['mode'] === 'SNAPSHOT' ? 'dev-myvue-snapshot-'.substr($ref, 0, 12) : ltrim($p['version'], 'v');
        // Solo metadati supportati; niente repository o codice remoto eseguito per analizzarli.
        $allowed = ['name','type','description','license','require','require-dev','conflict','replace','provide','autoload','autoload-dev','extra','bin','include-path','target-dir'];
        $m = array_intersect_key($m, array_flip($allowed)); $m['version'] = $version;
        $m['source'] = ['type' => 'git', 'url' => $p['remote'], 'reference' => $ref];
        return [['type' => 'package', 'package' => $m], $version, $ref];
    }

    private static function verify(array $p, string $ref, string $version, string $lockName, ?array $expectedGit = null): void
    {
        $installed = self::installed($p['vendor']); $lock = self::json($p['host'].'/'.$lockName); $locked = null;
        foreach (array_merge($lock['packages'] ?? [], $lock['packages-dev'] ?? []) as $pkg) if ($pkg['name'] === self::PACKAGE) $locked = $pkg;
        if (!$locked || ($locked['version'] ?? '') !== $version || ($installed['version'] ?? '') !== $version) throw new RuntimeException('Versione lock/installed non corrispondente.');
        if ($p['mode'] === 'DEVELOPMENT') {
            if (!is_link($p['package_path']) || realpath($p['package_path']) !== realpath($p['checkout'])) throw new RuntimeException('Symlink Composer non corrispondente al checkout richiesto.');
            if ($expectedGit !== null && self::git($p['checkout']) !== $expectedGit) throw new RuntimeException('Sorgenti checkout cambiati durante Composer.');
            if (self::git($p['checkout'])['head'] !== $ref) throw new RuntimeException('HEAD checkout cambiato durante Composer.');
        } else {
            if (is_link($p['package_path']) || ($locked['source']['reference'] ?? '') !== $ref || ($installed['source']['reference'] ?? '') !== $ref) throw new RuntimeException('Reference effettiva non corrispondente.');
            $git = self::packageGit($p['package_path']);
            if (!$git || $git['head'] !== $ref || $git['dirty']) throw new RuntimeException('Integrità Git non dimostrabile: richiesta installazione source pulita al commit esatto.');
        }
    }

    private static function restore(string $dir, array $p, array &$j, string $recordFile): int
    {
        if (in_array($j['stage'], ['COMPLETED','RESTORED'], true)) throw new RuntimeException('Ripristino consentito solo per transizioni incomplete.');
        if (!$j['backed_up']) { self::write($recordFile, $p['previous']); self::checkpoint($dir,$j,'RESTORED'); return 0; }
        foreach (self::CONTROL_FILES as $f) {
            if (self::hash($p['host'].'/'.$f) !== ($j['expected'][$f] ?? null)) throw new RuntimeException('Ripristino sospeso: nuova modifica HOST in '.basename($f).'. Nessun file ripristinato.');
            $backup = $dir.'/backup/'.$f;
            if ($p['hashes'][$f] !== null && self::hash($backup) !== $p['hashes'][$f]) throw new RuntimeException('Backup non integro.');
        }
        self::checkpoint($dir, $j, 'RESTORE_REQUIRED');
        foreach (self::CONTROL_FILES as $f) {
            if ($p['hashes'][$f] === null) { if (is_file($p['host'].'/'.$f)) unlink($p['host'].'/'.$f); }
            else self::write($p['host'].'/'.$f, file_get_contents($dir.'/backup/'.$f));
            $j['expected'][$f] = self::hash($p['host'].'/'.$f);
            self::checkpoint($dir, $j, 'RESTORE_REQUIRED');
        }
        self::write($recordFile, $p['previous']); self::checkpoint($dir, $j, 'RESTORED');
        echo "Manifest/lock ripristinati. Vendor NON ripristinato: eseguire un nuovo piano e verificare doctor.\n"; return 0;
    }

    public static function observe(string $host, string $vendor, string $state, string $environment): array
    {
        $id = hash('sha256', realpath($host) ?: $host); $file = $state.'/hosts/'.$id.'/mode.json';
        $r = is_file($file) ? self::json($file) : []; $issues = []; $checkoutGit = null; $mode = $r['mode'] ?? 'NON DETERMINABILE';
        $pending = $r['pending'] ?? null;
        $verifying = $pending && getenv('MYVUE_MODE_VERIFY') === $pending && is_file($pending.'/journal.json') && (self::json($pending.'/journal.json')['stage'] ?? '') === 'VERIFYING';
        if ($pending && !$verifying) $issues[] = ['ERROR', 'Transizione incompleta; consultare runner/journal, nessuna riparazione automatica.'];
        $path = $vendor.'/myvue/framework'; $linked = is_link($path);
        if ($linked && !in_array($environment, ['local','development','testing'], true)) $issues[] = ['ERROR', 'Sorgenti collegati localmente in ambiente non di sviluppo.'];
        if (!$r) $issues[] = ['WARNING', 'Modalità non attestata; installazione '.($linked ? 'locale symlink' : 'Composer').' preesistente. Il solo numero versione non certifica RELEASE.'];
        elseif (isset($r['reference']) && !$verifying) {
            $installed = self::installed($vendor);
            $operationalLock = $host.'/'.substr(self::manifestName($mode), 0, -5).'.lock';
            $locked = null;
            if (is_file($operationalLock)) {
                $l = self::json($operationalLock);
                foreach (array_merge($l['packages'] ?? [], $l['packages-dev'] ?? []) as $package) if ($package['name'] === self::PACKAGE) $locked = $package;
            }
            if (!$locked || ($locked['version'] ?? '') !== $r['version'] || ($installed['version'] ?? '') !== $r['version']
                || ($mode !== 'DEVELOPMENT' && ($locked['source']['reference'] ?? '') !== $r['reference'])) $issues[] = ['ERROR', 'Lock/versione installata non corrispondenti al registro operativo.'];
            if ($mode === 'DEVELOPMENT') {
                if (!$linked || realpath($path) !== ($r['checkout'] ?? null)) $issues[] = ['ERROR','Collegamento DEVELOPMENT sostituito: nuovo piano necessario.'];
                else {
                    $checkoutGit = self::git(realpath($path));
                    if (isset($r['checkout_manifest_hash']) && $checkoutGit['manifest_hash'] !== $r['checkout_manifest_hash']) $issues[] = ['WARNING','composer.json del checkout modificato: rivalutare le dipendenze su ciascun HOST collegato.'];
                }
            } else {
                $git = self::packageGit($path);
                if ($linked || !$git || $git['head'] !== $r['reference'] || $git['dirty'] || ($installed['source']['reference'] ?? '') !== $r['reference'] || (isset($r['package_hash']) && self::treeHash($path) !== $r['package_hash'])) $issues[] = ['ERROR','Commit/integrità effettivi diversi dalla modalità registrata.'];
            }
        }
        if ($verifying) $mode = self::json($pending.'/plan.json')['mode'];
        $manifest = self::json($host.'/composer.json'); $lock = self::json($host.'/composer.lock');
        $local = false;
        foreach ($manifest['repositories'] ?? [] as $repo) if (in_array($repo['type'] ?? '', ['path'], true) || str_starts_with($repo['url'] ?? '', 'file:')) $local = true;
        foreach (array_merge($lock['packages'] ?? [], $lock['packages-dev'] ?? []) as $pkg) if (($pkg['dist']['type'] ?? '') === 'path' || str_starts_with($pkg['dist']['url'] ?? '', 'file:') || str_contains($pkg['version'] ?? '', 'myvue-development') || str_contains($pkg['version'] ?? '', 'myvue-snapshot')) $local = true;
        if ($local) $issues[] = [$mode === 'RELEASE' ? 'ERROR' : 'WARNING','Riferimenti locali nel manifest/lock ordinario: non distribuire questi artefatti.'];
        $operational = array_values(array_filter(array_slice(self::FILES, 2), fn($f) => is_file($host.'/'.$f)));
        if ($operational) $issues[] = ['WARNING','Manifest operativi locali presenti: escluderli dagli artefatti di distribuzione.'];
        return ['declared' => $mode, 'observed' => array_filter($issues, fn($i) => $i[0] === 'ERROR') ? 'INCOERENTE' : ($r ? $mode : 'NON DETERMINABILE'),
            'git' => $checkoutGit, 'reference' => $r['reference'] ?? 'non attestata', 'checkout' => $linked ? realpath($path) : null, 'pending' => $pending, 'issues' => $issues];
    }
}
