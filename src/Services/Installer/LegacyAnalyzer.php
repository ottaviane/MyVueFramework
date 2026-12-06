<?php
/**
 * File: src/Services/Installer/LegacyAnalyzer.php
 * Versione componente: 0.2.0 — Aggiornamento: 2026-12-06
 * Scopo: LEGACY lotto A, rilevamento/rapporto/piano esclusivamente in lettura.
 * Riusa percorsi protetti, metadati ambiente, catalogo dipendenze e analisi frontend installer.
 * Nessuna include di config HOST, query DB, rete, processo, scrittura o adapter generato.
 * API analyze(roots=[], aliases=[], modules=[]): array. LEGACY_INSTALLER_API.md.
 */
namespace MyVueFramework\Services\Installer;

class LegacyAnalyzer
{
    private const DIRECTORIES = ['resources', 'app', 'routes', 'config', 'bootstrap', 'database/migrations'];
    private const EXTENSIONS = ['vue', 'js', 'ts', 'mjs', 'cjs', 'jsx', 'tsx', 'php', 'css', 'scss'];
    private const IGNORED = ['vendor', 'node_modules', '.git', 'storage', 'cache', 'build', 'dist', 'Snapshots'];
    private const CORE = ['Auth', 'Session', 'Data', 'Events', 'Config', 'Theme'];
    public function __construct(private SafeFileWriter $files, private EnvironmentInspector $environment,
        private DependencyCatalog $catalog, private FrontendIntegrator $frontend, private LegacySourceInspector $reader) {}

    public function analyze(array $manualRoots = [], array $manualAliases = [], array $requested = [], array $overrides = [], bool $plannedAlias = false): array
    {
        $issues = []; $paths = $this->scan($issues); $roots = [];
        $index = json_decode(file_get_contents(dirname(__DIR__, 3).'/resources/installer/legacy-signatures.json'), true, 64, JSON_THROW_ON_ERROR);
        $signatures = []; $normalized = [];
        foreach ($index['records'] as $record) { $signatures[$record['sha256']][] = $record; $normalized[$record['path']][$record['token_sha256']][] = $record; }

        foreach ($paths as $path) {
            $parts = explode('/', dirname($path));
            foreach ($parts as $i => $part) if (strcasecmp($part, 'MyFramework') === 0) {
                $root = implode('/', array_slice($parts, 0, $i + 1));
                if (isset($parts[$i + 1]) && preg_match('/^v?\d+\.\d+(?:\.\d+)?(?:[-\w.]*)$/D', $parts[$i + 1])) $root .= '/'.$parts[$i + 1];
                $roots[$root] = ['path' => $root, 'discovery' => 'directory-name', 'directory_version' => $this->pathVersion($root)];
            }
        }
        // Directory rinominate: almeno due firme esatte a percorsi logici coerenti.
        // Non promuovere resources/js o app interi a radice sulla base di file sparsi.
        $inferred = [];
        foreach ($paths as $path) {
            if (!in_array(pathinfo($path, PATHINFO_EXTENSION), ['vue', 'js'], true) || $this->rootFor($path, array_values($roots)) !== null) continue;
            $sha = hash_file('sha256', $this->files->path($path));
            foreach ($signatures[$sha] ?? [] as $record) {
                if (!str_ends_with($path, '/'.$record['path']) || $sha === hash('sha256', '')) continue;
                $candidate = substr($path, 0, -strlen('/'.$record['path']));
                if (in_array($candidate, ['resources', 'resources/js', 'resources/ts', 'app'], true) || !preg_match('~^(resources|app)/~', $candidate)) continue;
                $inferred[$candidate][$record['path']] = true;
            }
        }
        foreach ($inferred as $root => $matches) if (count($matches) >= 2) $roots[$root] = ['path' => $root, 'discovery' => 'multiple-exact-signatures',
            'directory_version' => $this->pathVersion($root), 'matched_paths' => array_keys($matches), 'evidence' => 'Radice candidata da firme e percorsi, non identità dell’intera directory'];
        foreach ($manualRoots as $root) {
            $root = $this->allowed($root);
            if (!is_dir($this->files->path($root))) throw new \InvalidArgumentException('Radice LEGACY non disponibile nelle directory consentite.');
            $roots[$root] = ['path' => $root, 'discovery' => 'explicit', 'directory_version' => $this->pathVersion($root)];
        }
        ksort($roots); $roots = array_values($roots);
        [$aliases, $aliasIssues, $packageAlias] = $this->aliases($paths, $manualAliases);
        $packageAlias = $packageAlias || $plannedAlias;
        array_push($issues, ...$aliasIssues);
        $parsed = []; $contents = []; $backend = []; $components = [];
        foreach ($paths as $path) {
            $source = $overrides[$path] ?? file_get_contents($this->files->path($path));
            if ($source === false) { $issues[] = 'File non leggibile: '.$path; continue; }
            $extension = pathinfo($path, PATHINFO_EXTENSION);
            if ($extension === 'php') {
                $backend[] = $this->backend($path, $source);
                if (!str_ends_with($path, '.blade.php') || !str_contains($source, '<script')) continue;
                $extension = 'vue'; // Soltanto script inline, nessuna esecuzione Blade/PHP.
            }
            if (in_array($extension, ['css', 'scss'], true)) {
                $imports = [];
                $clean = preg_replace_callback('~/\*[\s\S]*?\*/~', fn ($m) => preg_replace('/[^\r\n]/', ' ', $m[0]), $source);
                preg_match_all('/@(?:import|use)\s+([\'"])([^\'"\r\n]+)\1/', $clean, $matches, PREG_OFFSET_CAPTURE);
                foreach ($matches[2] as [$specifier, $offset]) $imports[] = ['kind' => 'css', 'specifier' => $specifier, 'names' => [], 'start' => $offset - 1, 'end' => $offset + strlen($specifier) + 1, 'line' => 1 + substr_count(substr($source, 0, $offset), "\n")];
                $cssIssues = preg_match_all('/@(?:import|use)\b/', $clean) > count($imports) ? ['Import CSS non letterale: analisi incompleta'] : [];
                $data = ['imports' => $imports, 'contract' => [], 'issues' => $cssIssues, 'tokens' => [], 'header_version' => null, 'token_sha256' => null];
            } else $data = $this->reader->inspect($source, $extension);
            $hasTokens = !empty($data['tokens']);
            unset($data['tokens']);
            $parsed[$path] = $data; $contents[$path] = $source;
            foreach ($data['issues'] as $issue) $issues[] = $path.': '.$issue;
            $root = $this->rootFor($path, $roots);
            if ($root === null) continue;
            $logical = substr($path, strlen($root['path']) + 1); $sha = hash('sha256', $source);
            $known = $signatures[$sha] ?? [];
            $exact = array_values(array_filter($known, fn ($r) => $r['path'] === $logical));
            if (!$exact && count(array_unique(array_column($known, 'path'))) === 1) $exact = $known;
            $base = $exact[0] ?? null;
            $sameCode = $normalized[$logical][$data['token_sha256'] ?? ''] ?? [];
            $classification = 'UNKNOWN'; $evidence = []; $customizations = [];
            if ($base) { $logical = $base['path']; $evidence[] = 'SHA-256 identico a una base censita'; }
            elseif ($sameCode && $hasTokens) {
                $classification = 'CUSTOMIZED';
                $customizations[] = 'Variante accertata rispetto a una firma censita: contenuto completo differente a parità di token script. Origine e differenze markup/stili da verificare; nessuna equivalenza funzionale presunta.';
                $evidence[] = 'Firma token uguale, hash completo differente: non prova equivalenza funzionale SFC';
            } else $evidence[] = 'Nessuna base certa: differenze funzionali non attribuibili automaticamente a personalizzazioni';
            $target = $this->target($logical); $comparison = null;
            if ($target !== null) {
                $targetData = $this->reader->inspect(file_get_contents($target), pathinfo($target, PATHINFO_EXTENSION));
                $missing = [];
                foreach (['exports', 'props', 'emits', 'slots'] as $field) $missing[$field] = array_values(array_diff($data['contract'][$field] ?? [], $targetData['contract'][$field] ?? []));
                $comparison = ['checked' => 'nomi export/props/emits/slot letterali', 'missing_in_package' => $missing,
                    'complete' => !$data['issues'] && !$targetData['issues'], 'runtime' => 'NOT_VERIFIED',
                    'not_checked' => ['firme funzioni/valori default', 'callback e semantica', 'rendering e side effect']];
                if ($base) {
                    $hasMissing = (bool) array_filter($missing);
                    $classification = $hasMissing ? 'ADAPTER_REQUIRED' : (($data['issues'] || $targetData['issues']) ? 'UNKNOWN' : 'COMPATIBLE');
                    $evidence[] = $classification === 'COMPATIBLE' ? 'Compatibilità statica dei soli nomi letterali esaminati; nessuna attestazione runtime' : 'Contratto incompleto o differenze: revisione manuale necessaria';
                }
            } elseif ($base) $classification = 'UNAVAILABLE';
            $components[$path] = ['file' => $path, 'root' => $root['path'], 'logical_path' => $logical,
                'versions' => ['directory' => $root['directory_version'], 'header' => $data['header_version'], 'signature_candidates' => $base ? $base['directory_versions'] : []],
                'sha256' => $sha, 'classification' => $classification, 'compatibility_scope' => 'STATIC_NAMES_ONLY_NOT_RUNTIME',
                'evidence' => $evidence, 'customizations' => $customizations, 'contract' => $comparison,
                'target' => $target === null ? null : '@MyVueFramework/'.$logical, 'usage' => 'UNKNOWN', 'references' => []];
        }
        $imports = []; $edges = []; $seeds = []; $packageUses = []; $externals = []; $unresolved = false;
        try { $npm = $this->environment->json('package.json'); $declaredPackages = array_keys(($npm['dependencies'] ?? []) + ($npm['devDependencies'] ?? [])); }
        catch (\Throwable) { $declaredPackages = []; $issues[] = 'Manifest NPM non leggibile: possibili alias/dipendenze non risolti'; }
        foreach ($parsed as $file => $data) foreach ($data['imports'] as $import) {
            $specifier = $import['specifier'];
            if (!$this->safeSpecifier($specifier)) { $issues[] = $file.': import non riportato perché remoto/non sicuro'; $unresolved = true; continue; }
            if ($import['kind'] === 'glob') {
                $matches = $this->globMatches($file, $specifier, array_keys($parsed));
                if ($matches === null) { $issues[] = $file.': glob non risolto'; $unresolved = true; continue; }
                foreach ($matches as $match) {
                    $edges[$file][] = $match;
                    if (!isset($components[$file]) && isset($components[$match])) $seeds[$match][] = $file;
                }
                $imports[] = ['file' => $file, 'line' => $import['line'], 'specifier' => $specifier, 'kind' => 'glob', 'targets' => $matches, 'evidence' => 'pattern letterale; candidati potenzialmente caricabili, non esecuzione provata'];
                continue;
            }
            $resolution = $this->resolve($file, $specifier, $aliases, array_keys($parsed), $packageAlias, $declaredPackages);
            $row = ['file' => $file, 'line' => $import['line'], 'specifier' => $specifier, 'kind' => $import['kind'], 'names' => $import['names'], 'resolution' => $resolution['kind'], 'target' => $resolution['path']];
            if ($resolution['kind'] === 'unresolved') { $unresolved = true; $issues[] = $file.': import non risolto '.$specifier; }
            if ($resolution['kind'] === 'external') $externals[$specifier] = true;
            if ($resolution['kind'] === 'package') $packageUses[$resolution['path']][] = $file;
            if ($resolution['kind'] === 'local') {
                $edges[$file][] = $resolution['path'];
                if (!isset($components[$file]) && isset($components[$resolution['path']])) $seeds[$resolution['path']][] = $file;
            }
            $imports[] = $row + ['offset' => ['start' => $import['start'], 'end' => $import['end']]];
        }
        $incoming = [];
        foreach ($imports as $import) foreach (isset($import['target']) ? [$import['target']] : ($import['targets'] ?? []) as $target) if ($target !== null) $incoming[$target][] = $import['file'];
        $queue = array_keys($seeds); $used = [];
        while ($queue) {
            $file = array_pop($queue); if (isset($used[$file])) continue; $used[$file] = true;
            foreach ($edges[$file] ?? [] as $target) $queue[] = $target;
        }
        $coverageComplete = !$issues && !$unresolved;
        foreach ($components as $file => &$component) {
            $component['usage'] = isset($used[$file]) ? 'STATIC_REFERENCE_OBSERVED' : ($coverageComplete ? 'NO_STATIC_REFERENCE_IN_SCOPE' : 'UNKNOWN_INCOMPLETE_SCOPE');
            $component['references'] = array_values(array_unique($incoming[$file] ?? []));
            if (!isset($used[$file]) && $coverageComplete) { $component['base_classification'] = $component['classification']; $component['classification'] = 'UNUSED'; }
            elseif (isset($used[$file]) && $component['classification'] === 'COMPATIBLE' && (in_array(explode('/', $component['logical_path'])[0], ['Auth', 'Session', 'Data', 'Layout', 'Wiki'], true))) $component['classification'] = 'HOST_DEPENDENT';
        } unset($component);
        $diffs = []; $conflicts = [];
        foreach ($aliasIssues as $issue) if (str_contains($issue, 'discordanti')) $conflicts[] = ['classification' => 'BLOCKED', 'type' => 'ALIAS_CONFLICT', 'evidence' => $issue];
        foreach ($imports as &$import) {
            $file = $import['target'] ?? null;
            if (!isset($components[$file]) || !isset($used[$file]) || !isset($import['offset']) || isset($components[$import['file']])) continue;
            $component = $components[$file];
            if ($component['target'] === null) continue;
            $raw = substr($contents[$import['file']], $import['offset']['start'], $import['offset']['end'] - $import['offset']['start']);
            $quote = substr($raw, 0, 1);
            if (!in_array($quote, ['"', "'"], true) || substr($raw, -1) !== $quote || str_contains($import['specifier'], '\\')) continue;
            $diffs[] = ['file' => $import['file'], 'line' => $import['line'], 'before_sha256' => hash('sha256', $contents[$import['file']]),
                'range_bytes' => $import['offset'], 'before' => $raw, 'after' => $quote.$component['target'].$quote,
                'diff' => '- '.$raw."\n".'+ '.$quote.$component['target'].$quote,
                'status' => $component['classification'] === 'COMPATIBLE' && $packageAlias ? 'CANDIDATE_STATIC_ONLY' : 'CONDITIONAL_MANUAL_REVIEW',
                'conditions' => ['Verificare il contratto runtime', $packageAlias ? 'Alias Package riconosciuto staticamente' : 'Predisporre/verificare alias Package con piano HOST separato'],
                'apply' => false];
        } unset($import);
        $core = [];
        foreach ($components as $file => $component) if (isset($used[$file]) && $this->isCore($component['logical_path'])) $core[$component['logical_path']][] = $file;
        foreach ($core as $logical => $occurrences) if (count($occurrences) > 1 || isset($packageUses[$logical])) $conflicts[] = ['classification' => 'BLOCKED', 'type' => 'CORE_DUPLICATION_RISK', 'component' => $logical,
            'files' => $occurrences, 'package_consumers' => $packageUses[$logical] ?? [], 'evidence' => 'Riferimenti a definizioni distinte; duplicazione runtime non provata. Migrare il gruppo intero, mai avviare nuovi singleton.'];
        if ($used && !$packageAlias) $conflicts[] = ['classification' => 'BLOCKED', 'type' => 'PACKAGE_ALIAS_NOT_VERIFIED', 'evidence' => 'Riferimenti nuovi condizionati alla predisposizione/verifica dell’alias ufficiale, senza riscrivere Vite nel lotto A.'];
        $modules = $this->modules($components, $used, $requested);
        $dependencies = $this->dependencies($modules, (bool) $used || (bool) $packageUses);
        foreach ($dependencies as $dependency) if ($dependency['status'] === 'INCOMPATIBLE') $conflicts[] = ['classification' => 'BLOCKED', 'type' => 'DEPENDENCY_INCOMPATIBLE', 'dependency' => $dependency['name']];
        foreach ($packageUses as $logical => $consumers) {
            $components['@MyVueFramework/'.$logical] = ['file' => '@MyVueFramework/'.$logical, 'root' => null, 'logical_path' => $logical,
                'classification' => 'MIGRATED', 'usage' => 'STATIC_REFERENCE_OBSERVED', 'evidence' => ['Alias Package riconosciuto e destinazione ufficiale presente; non certifica l’intera applicazione'],
                'versions' => ['header' => $this->reader->version(file_get_contents($this->target($logical)))], 'references' => array_values(array_unique($consumers))];
        }
        $manual = ['Rapporto in lettura; lotto B solo con --legacy-apply e consenso. Conversioni backend manuali.',
            'Verificare contratti runtime, default, slot, route e backend prima di approvare qualsiasi conversione.',
            'Mantenere auth/User/dati/personalizzazioni HOST e non attivare nuovi singleton Core.',
            'Isolamento grafico MyTheme rinviato; nessun adattamento automatico dei colori HOST.'];
        if (!$roots) $manual[] = 'Nessuna radice storica rilevata: indicare --legacy-root se il nome/percorso non è convenzionale.';
        if (!$coverageComplete) $manual[] = 'Copertura incompleta: nessuna dichiarazione UNUSED per assenza di riferimenti. Risolvere import/alias/costrutti indicati.';
        if ($backend) $manual[] = 'Integrazioni PHP rilevate solo lessicalmente: verificare binding, guard, payload, Gate, schema e middleware nell’HOST senza sostituirli.';
        return ['scenario' => 'legacy', 'lot' => 'A', 'read_only' => true, 'execution' => 'ANALYSIS_ONLY_USE_EXPLICIT_APPLY', 'target' => $this->catalog->all()['target'],
            'scope' => ['directories' => self::DIRECTORIES, 'files_analyzed' => count($paths), 'root_configuration_files' => $this->configurationFiles(),
                'package_alias_verified_statically' => $packageAlias && !$plannedAlias, 'package_alias_planned' => $plannedAlias, 'manual_alias_mapping_supplied' => (bool) $manualAliases,
                'reference_analysis' => 'static imports in allowed HOST source directories, not runtime reachability',
                'coverage_complete_for_supported_syntax' => $coverageComplete, 'limits' => ['Nessuna esecuzione config JS/PHP o accesso DB/rete', 'Nessuna prova di uso runtime o di compatibilità semantica', 'File esclusi, symlink, costrutti dinamici e parser conservativo limitano UNUSED']],
            'roots' => $roots, 'aliases' => $aliases, 'components' => array_values($components), 'imports' => $imports,
            'module_plan' => ['selection' => $modules, 'direct_dependencies' => array_intersect_key(array_map(fn ($module) => $module['requires'], $this->catalog->modules()), array_flip($modules)), 'activate' => false],
            'dependencies' => $dependencies, 'observed_external_imports' => array_keys($externals), 'conflicts' => $conflicts,
            'backend' => $backend, 'groups' => $this->groups($components, $used, $edges, $imports),
            'diffs' => $diffs, 'diff_format' => 'exact import token replacements with byte ranges and file hash; not an executable whole-file patch',
            'issues' => array_values(array_unique($issues)), 'manual' => $manual];
    }

    private function scan(array &$issues): array
    {
        $result = []; $bytes = 0;
        $walk = function (string $relative) use (&$walk, &$result, &$issues, &$bytes): void {
            try { $absolute = $this->files->path($relative); } catch (\Throwable) { $issues[] = 'Contenitore non consentito: '.$relative; return; }
            if (!is_dir($absolute)) return;
            try {
                foreach (new \DirectoryIterator($absolute) as $entry) {
                    if ($entry->isDot() || in_array($entry->getFilename(), self::IGNORED, true) || str_starts_with($entry->getFilename(), '.')) continue;
                    $path = $relative.'/'.$entry->getFilename();
                    if ($entry->isLink()) { $issues[] = 'Symlink escluso: '.$path; continue; }
                    if (count($result) >= 10000) { $issues[] = 'Limite 10000 sorgenti raggiunto: analisi incompleta'; return; }
                    if ($entry->isDir()) $walk($path);
                    elseif (in_array($entry->getExtension(), self::EXTENSIONS, true)) {
                        if (!$entry->isReadable() || $entry->getSize() > 262144 || $bytes + $entry->getSize() > 8388608) $issues[] = 'File escluso (dimensione/lettura): '.$path;
                        else { $result[] = $path; $bytes += $entry->getSize(); }
                    }
                }
            } catch (\Throwable) { $issues[] = 'Directory non leggibile: '.$relative; }
        };
        foreach (self::DIRECTORIES as $directory) {
            // Anche il contenitore può essere un symlink: non risolverlo al di fuori dell’HOST.
            if (is_link(base_path($directory))) { $issues[] = 'Contenitore symlink escluso: '.$directory; continue; }
            $walk($directory);
        }
        foreach ($this->configurationFiles() as $file) {
            if (is_link(base_path($file))) { $issues[] = 'Configurazione symlink esclusa: '.$file; continue; }
            $path = $this->files->path($file);
            if (is_file($path)) {
                if (is_readable($path) && filesize($path) <= 1048576) $result[] = $file;
                else $issues[] = 'Configurazione esclusa (dimensione/lettura): '.$file;
            }
        }
        $result = array_values(array_unique($result)); sort($result); return $result;
    }
    private function configurationFiles(): array { return ['vite.config.js', 'vite.config.mjs', 'vite.config.ts', 'vite.config.mts', 'vite.config.cjs', 'vite.config.cts', 'myvue.vite.mjs']; }
    private function allowed(string $path): string
    {
        if (str_starts_with($path, '/') || str_contains($path, '\\')) throw new \InvalidArgumentException('Le radici LEGACY devono essere relative e senza symlink.');
        $path = rtrim($path, '/');
        if ($path === '' || !preg_match('~^(resources|app|routes|config|bootstrap)(/|$)~D', $path) || str_contains($path, '..') || preg_match('/[\x00-\x1f\x7f]/', $path)) throw new \InvalidArgumentException('Percorso LEGACY non consentito: usare directory relative sotto resources/app/routes/config/bootstrap.');
        $this->files->path($path); return $path;
    }
    private function pathVersion(string $path): ?string { return preg_match('~(?:^|/)v?(\d+\.\d+(?:\.\d+)?(?:-[\w.]+)?)(?:/|$)~', $path, $m) ? $m[1] : null; }
    private function rootFor(string $path, array $roots): ?array
    {
        $matches = array_filter($roots, fn ($root) => str_starts_with($path, $root['path'].'/'));
        usort($matches, fn ($a, $b) => strlen($b['path']) <=> strlen($a['path'])); return $matches[0] ?? null;
    }
    private function normalize(string $path): ?string
    {
        $out = [];
        foreach (explode('/', str_replace('\\', '/', $path)) as $part) {
            if ($part === '' || $part === '.') continue;
            if ($part === '..') { if (!$out) return null; array_pop($out); } else $out[] = $part;
        }
        return implode('/', $out);
    }
    private function target(string $logical): ?string
    {
        if ($logical === '' || str_contains($logical, '..') || str_starts_with($logical, '/')) return null;
        $root = realpath(dirname(__DIR__, 3).'/resources/js');
        $path = $root.'/'.$logical; $real = realpath($path);
        return $real !== false && str_starts_with($real, $root.'/') && is_file($real) && !is_link($path) ? $real : null;
    }
    private function aliases(array $paths, array $manual): array
    {
        $aliases = []; $issues = []; $package = false; $ambiguous = [];
        foreach ($this->configurationFiles() as $file) {
            if ($file === 'myvue.vite.mjs' || !in_array($file, $paths, true)) continue;
            $source = file_get_contents($this->files->path($file));
            $tokens = $this->reader->tokens($source)['tokens']; $values = array_column($tokens, 'value');
            if (str_starts_with($file, 'vite.config.')) {
                $hasPackageConfiguration = false;
                foreach ($values as $i => $value) {
                    if ($value === '@MyVueFramework' && (($values[$i + 1] ?? '') === ':' || (($values[$i - 1] ?? '') === ':' && ($values[$i - 2] ?? '') === 'find'))) $hasPackageConfiguration = true;
                    if ($value === 'export' && ($values[$i + 1] ?? '') === 'default' && ($values[$i + 2] ?? '') === 'withMyVueFramework' && ($values[$i + 3] ?? '') === '(') {
                        foreach ($this->reader->inspect($source, pathinfo($file, PATHINFO_EXTENSION))['imports'] as $import) if ($import['specifier'] === './myvue.vite.mjs' && in_array('withMyVueFramework', $import['names'], true)) $hasPackageConfiguration = true;
                    }
                }
                try { $this->files->path('myvue.vite.mjs'); $package = $package || ($hasPackageConfiguration && in_array($this->frontend->aliasState($this->files->path($file)), ['managed', 'existing'], true)); } catch (\Throwable) { $issues[] = 'Alias Package non verificabile: '.$file; }
            }
            for ($i = 0, $n = count($tokens); $i < $n; $i++) {
                if ($values[$i] !== 'alias' || ($values[$i + 1] ?? '') !== ':') continue;
                if (($values[$i + 2] ?? '') !== '{') { $issues[] = 'Alias non letterali in '.$file; continue; }
                $depth = 1;
                for ($j = $i + 3; $j < $n && $depth > 0; $j++) {
                    if ($depth === 1 && ($values[$j + 1] ?? '') === ':' && in_array($tokens[$j]['type'], ['id', 'string'], true)) {
                        $name = $values[$j]; $k = $j + 2; $target = null;
                        if (($tokens[$k]['type'] ?? '') === 'string') $target = $values[$k];
                        elseif (($values[$k] ?? '') === 'fileURLToPath' && ($values[$k + 2] ?? '') === 'new' && ($values[$k + 3] ?? '') === 'URL' && ($tokens[$k + 5]['type'] ?? '') === 'string') $target = $values[$k + 5];
                        if ($name === '@MyVueFramework' && $package) continue;
                        if ($target === null || str_starts_with($target, '/') || str_contains($target, '\\')) { $issues[] = 'Alias dinamico/non relativo da verificare in '.$file; continue; }
                        try { $target = $this->allowed($this->normalize($target) ?? ''); }
                        catch (\Throwable) { $issues[] = 'Alias fuori dalle directory sorgenti consentite in '.$file; continue; }
                        if (isset($aliases[$name]) && $aliases[$name] !== $target) { $issues[] = 'Alias con destinazioni discordanti: '.$name; $ambiguous[$name] = true; }
                        else $aliases[$name] = $target;
                    }
                    if ($values[$j] === '{') $depth++;
                    if ($values[$j] === '}') $depth--;
                    if ($depth === 1 && $values[$j] === '.' && ($values[$j + 1] ?? '') === '.') $issues[] = 'Alias con spread: configurazione parziale';
                }
            }
        }
        foreach (['jsconfig.json', 'tsconfig.json'] as $file) {
            try {
                $path = $this->files->path($file); if (!is_file($path)) continue;
                if (filesize($path) > 1048576) { $issues[] = 'Configurazione percorsi troppo grande: '.$file; continue; }
                $config = $this->reader->jsonc(file_get_contents($path));
                if (isset($config['extends'])) $issues[] = 'Configurazione TS ereditata non eseguita: '.$file;
                foreach ($config['compilerOptions']['paths'] ?? [] as $name => $targets) {
                    if (!is_array($targets) || count($targets) !== 1 || !str_ends_with($name, '/*') || !str_ends_with($targets[0], '/*')) { $issues[] = 'Mapping TS non univoco: '.$file; continue; }
                    $target = $this->normalize(($config['compilerOptions']['baseUrl'] ?? '.').'/'.substr($targets[0], 0, -2));
                    $name = substr($name, 0, -2); $target = $this->allowed($target ?? '');
                    if (isset($aliases[$name]) && $aliases[$name] !== $target) { $issues[] = 'Alias Vite/TS discordanti: '.$name; $ambiguous[$name] = true; }
                    else $aliases[$name] = $target;
                }
            } catch (\Throwable) { $issues[] = 'Mapping JSON/TS non riconosciuto senza esecuzione: '.$file; }
        }
        foreach (array_keys($ambiguous) as $name) unset($aliases[$name]);
        foreach ($manual as $entry) {
            if (!preg_match('~^(@|@?[A-Za-z0-9_./-]+)=(.+)$~D', $entry, $m)) throw new \InvalidArgumentException('--legacy-alias richiede ALIAS=directory-relativa.');
            $directory = $this->allowed($m[2]);
            if (!is_dir($this->files->path($directory))) throw new \InvalidArgumentException('Destinazione alias LEGACY non disponibile.');
            $aliases[$m[1]] = $directory;
        }
        uksort($aliases, fn ($a, $b) => strlen($b) <=> strlen($a));
        return [$aliases, array_values(array_unique($issues)), $package];
    }
    private function resolve(string $from, string $specifier, array $aliases, array $paths, bool $packageAlias, array $declaredPackages): array
    {
        if (preg_match('~^node:[a-z0-9_/]+$~D', $specifier)) return ['kind' => 'external', 'path' => null];
        if (str_starts_with($specifier, '@MyVueFramework/')) {
            $logical = substr($specifier, strlen('@MyVueFramework/'));
            foreach ([$logical, $logical.'.js', $logical.'.vue', $logical.'/index.js'] as $candidate) if ($this->target($candidate) !== null) return ['kind' => $packageAlias ? 'package' : 'unresolved', 'path' => $candidate];
            return ['kind' => 'unresolved', 'path' => null];
        }
        $path = null;
        if (str_starts_with($specifier, '.')) $path = $this->normalize(dirname($from).'/'.$specifier);
        else foreach ($aliases as $alias => $target) if ($specifier === $alias || str_starts_with($specifier, $alias.'/')) { $path = $this->normalize($target.substr($specifier, strlen($alias))); break; }
        if ($path === null) {
            $parts = explode('/', $specifier); $package = str_starts_with($specifier, '@') ? implode('/', array_slice($parts, 0, 2)) : $parts[0];
            $isPackage = in_array($package, $declaredPackages, true);
            return ['kind' => $isPackage ? 'external' : 'unresolved', 'path' => null];
        }
        foreach ([$path, $path.'.js', $path.'.vue', $path.'.ts', $path.'.mjs', $path.'.css', $path.'/index.js', $path.'/index.ts'] as $candidate) if (in_array($candidate, $paths, true)) return ['kind' => 'local', 'path' => $candidate];
        return ['kind' => 'unresolved', 'path' => null];
    }
    private function globMatches(string $from, string $pattern, array $paths): ?array
    {
        if (!str_starts_with($pattern, './') || str_contains($pattern, '..') || str_contains($pattern, '{') || str_contains($pattern, '[')) return null;
        $pattern = dirname($from).'/'.substr($pattern, 2);
        $quoted = preg_quote($pattern, '~');
        $quoted = str_replace(['\\*\\*/', '\\*\\*', '\\*', '\\?'], ['(?:.*/)?', '.*', '[^/]*', '[^/]'], $quoted);
        return array_values(array_filter($paths, fn ($path) => preg_match('~^'.$quoted.'$~D', $path)));
    }
    private function safeSpecifier(string $specifier): bool
    {
        if (preg_match('~^node:[a-z0-9_/]+$~D', $specifier)) return true;
        return strlen($specifier) < 512 && !preg_match('~[\x00-\x20\x7f:?\#]|://~', $specifier) && !str_contains($specifier, '..\\');
    }
    private function backend(string $path, string $source): array
    {
        $tokens = token_get_all($source); $symbols = []; $namespace = null; $declared = []; $methods = []; $sensitive = false;
        foreach ($tokens as $i => $token) {
            if (!is_array($token)) continue;
            if ($token[0] === T_NAME_QUALIFIED || $token[0] === T_NAME_FULLY_QUALIFIED) $symbols[] = $token[1];
            if ($token[0] === T_NAMESPACE) {
                for ($j = $i + 1; $j < count($tokens); $j++) { if ($tokens[$j] === ';' || $tokens[$j] === '{') break; if (is_array($tokens[$j]) && in_array($tokens[$j][0], [T_STRING, T_NAME_QUALIFIED], true)) $namespace = $tokens[$j][1]; }
            }
            if ($token[0] === T_FUNCTION) {
                for ($j = $i + 1; $j < count($tokens); $j++) { if (is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) continue; if (is_array($tokens[$j]) && $tokens[$j][0] === T_STRING) $methods[] = $tokens[$j][1]; break; }
            }
            if ($token[0] === T_CLASS) {
                for ($j = $i + 1; $j < count($tokens); $j++) { if (is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) continue; if (is_array($tokens[$j]) && $tokens[$j][0] === T_STRING) $declared[] = $tokens[$j][1]; break; }
            }
            if ($token[0] === T_VARIABLE && preg_match('/password|credential|secret|token/i', $token[1])) $sensitive = true;
        }
        $symbols = array_values(array_unique($symbols)); sort($symbols);
        $topics = [];
        foreach (['auth' => '/Auth|User|Login|Guard/', 'session' => '/Session|UserActivity/', 'documentazione' => '/Documentazione|DocCapitolo|DocSezione|DocDocument/', 'ldap' => '/Ldap|LDAP/', 'authorization' => '/Gate|Policy|Abilitation/', 'application' => '/Missioni|Sipec|Lifm/'] as $topic => $pattern) if (preg_match($pattern, implode(' ', [...$symbols, ...$declared]))) $topics[] = $topic;
        return ['file' => $path, 'classification' => 'HOST_DEPENDENT', 'namespace' => $namespace, 'classes' => $declared, 'declared_functions' => array_values(array_unique($methods)), 'header_version' => $this->reader->version($source),
            'referenced_symbols' => $symbols, 'topics' => $topics, 'sensitive_identifiers_present' => $sensitive,
            'evidence' => 'Simboli lessicali, non prova dei binding o delle rotte effettive; nessun valore, query o esecuzione PHP', 'manual' => 'Preservare auth/User/providers/schema e verificare contratti nell’HOST.'];
    }
    private function isCore(string $logical): bool { return in_array(explode('/', $logical)[0], self::CORE, true); }
    private function modules(array $components, array $used, array $requested): array
    {
        $modules = $requested;
        foreach ($components as $file => $component) {
            if (!isset($used[$file])) continue;
            $prefix = explode('/', $component['logical_path'])[0];
            $candidate = ['Layout' => 'layout', 'Session' => 'session', 'Auth' => 'inertia', 'Wiki' => 'wiki_frontend', 'File' => 'files', 'HeroIcons' => 'heroicons', 'HeroIcons.js' => 'heroicons'][$prefix] ?? null;
            if ($candidate !== null && isset($this->catalog->modules()[$candidate]) && $this->catalog->modules()[$candidate]['available']) $modules[] = $candidate;
        }
        // Nessuna attivazione auth dedotta dal solo uso del frontend MyAuth/MyLogin.
        return $this->catalog->expand(array_values(array_unique($modules)));
    }
    private function dependencies(array $modules, bool $hasFrontend): array
    {
        $all = $this->catalog->all(); $result = [];
        foreach (['PHP' => [PHP_VERSION, $all['compatibility']['php']], 'Laravel' => [app()->version(), $all['compatibility']['laravel']]] as $name => [$version, $constraint]) $result[] = ['manager' => 'platform', 'name' => $name, 'required' => $constraint, 'installed' => $version, 'status' => $this->catalog->satisfies($version, $constraint) === true ? 'INSTALLED' : 'INCOMPATIBLE'];
        foreach (['composer', 'npm'] as $manager) {
            try { $manifest = $this->environment->json($manager === 'composer' ? 'composer.json' : 'package.json'); }
            catch (\Throwable) { $result[] = ['manager' => $manager, 'name' => 'manifest', 'status' => 'UNKNOWN']; continue; }
            $entries = $manager === 'composer' ? array_filter($all['composer'], fn ($e) => (bool) array_intersect($modules, $e['modules'])) : $this->catalog->npm($hasFrontend, $modules);
            foreach ($entries as $name => $entry) {
                $version = $manager === 'composer' ? $this->environment->backendVersion($name) : $this->environment->npmVersion($name);
                $declared = $manager === 'composer' ? isset($manifest['require'][$name]) || isset($manifest['require-dev'][$name]) : isset($manifest['dependencies'][$name]) || isset($manifest['devDependencies'][$name]);
                $matches = $version ? $this->catalog->satisfies($version, $entry['version']) : null;
                $result[] = ['manager' => $manager, 'name' => $name, 'required' => $entry['version'], 'declared' => $declared, 'installed' => $version,
                    'status' => !$version ? 'ABSENT' : ($matches === false ? 'INCOMPATIBLE' : ($matches === true && $declared ? 'INSTALLED' : 'UNKNOWN'))];
            }
        }
        foreach ($all['platform_extensions'] as $extension) $result[] = ['manager' => 'platform', 'name' => 'ext-'.$extension, 'status' => extension_loaded($extension) ? 'INSTALLED' : 'ABSENT'];
        foreach ($all['extensions'] as $extension => $entry) if (array_intersect($modules, $entry['modules'])) $result[] = ['manager' => 'platform', 'name' => 'ext-'.$extension, 'status' => extension_loaded($extension) ? 'INSTALLED' : 'ABSENT'];
        $result[] = ['manager' => 'platform', 'name' => 'node', 'required' => $all['compatibility']['node'], 'status' => 'NOT_EXECUTED', 'manual' => 'Verificare Node/NPM e lock; lotto A non esegue processi.'];
        return $result;
    }
    private function groups(array $components, array $used, array $edges, array $imports): array
    {
        $parent = [];
        foreach ($components as $file => $component) if (isset($used[$file])) $parent[$file] = $file;
        $find = function ($file) use (&$find, &$parent) { return $parent[$file] === $file ? $file : ($parent[$file] = $find($parent[$file])); };
        $join = function ($a, $b) use (&$parent, &$find) { if (isset($parent[$a], $parent[$b])) $parent[$find($b)] = $find($a); };
        foreach ($edges as $from => $targets) {
            $members = array_values(array_filter([$from, ...$targets], fn ($file) => isset($parent[$file])));
            foreach ($members as $member) $join($members[0], $member);
        }
        $core = array_keys(array_filter($parent, fn ($unused, $file) => $this->isCore($components[$file]['logical_path']), ARRAY_FILTER_USE_BOTH));
        foreach ($core as $file) $join($core[0], $file);
        $groups = [];
        foreach (array_keys($parent) as $file) $groups[$find($file)][] = $file;
        ksort($groups); $out = [];
        foreach (array_values($groups) as $i => $members) {
            sort($members); $consumers = [];
            foreach ($imports as $import) if (in_array($import['target'] ?? '', $members, true) || array_intersect($import['targets'] ?? [], $members)) $consumers[] = $import['file'];
            $out[] = ['id' => 'G-'.substr(hash('sha256', implode("\n", $members)), 0, 10), 'members' => $members, 'consumers' => array_values(array_unique($consumers)),
                'core_coherent_group' => (bool) array_intersect($members, $core), 'classification' => 'PLANNED_READ_ONLY',
                'manual_review' => array_values(array_filter($members, fn ($file) => $components[$file]['classification'] !== 'COMPATIBLE')),
                'steps' => ['Verificare contratti e risolvere conflitti', 'Approvare tutti i consumatori del gruppo e un solo insieme di singleton', 'Lotto B: diff/hash, backup e conversione solo dopo nuova autorizzazione'], 'apply' => false];
        }
        return $out;
    }
}
