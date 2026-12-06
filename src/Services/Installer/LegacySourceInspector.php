<?php
/**
 * File: src/Services/Installer/LegacySourceInspector.php
 * Versione componente: 0.2.0 — Aggiornamento: 2026-12-06
 * Scopo: lettura lessicale conservativa JS/Vue per LEGACY lotto A, senza esecuzione.
 * Distingue codice, commenti, stringhe, script SFC; conserva offset per diff di soli import.
 * Non è un parser JS/TS completo: costrutti non risolti restano evidenze incomplete.
 * API: inspect(source, extension), tokens(source, offset), version(source), jsonc(source). LEGACY_INSTALLER_API.md.
 */
namespace MyVueFramework\Services\Installer;

class LegacySourceInspector
{
    /** JSONC: commenti e virgole finali, senza alterare stringhe/URL o valutare codice. */
    public function jsonc(string $source): array
    {
        $source = str_starts_with($source, "\xEF\xBB\xBF") ? substr($source, 3) : $source;
        $clean = ''; $length = strlen($source); $quoted = false;
        for ($i = 0; $i < $length; $i++) {
            $c = $source[$i];
            if ($quoted) {
                $clean .= $c;
                if ($c === '\\' && $i + 1 < $length) $clean .= $source[++$i];
                elseif ($c === '"') $quoted = false;
                continue;
            }
            if ($c === '"') { $quoted = true; $clean .= $c; continue; }
            if (substr($source, $i, 2) === '//') {
                while ($i < $length && $source[$i] !== "\n") { $clean .= ' '; $i++; }
                $clean .= "\n"; continue;
            }
            if (substr($source, $i, 2) === '/*') {
                $end = strpos($source, '*/', $i + 2);
                if ($end === false) throw new \InvalidArgumentException('Commento JSONC non terminato.');
                $clean .= preg_replace('/[^\r\n]/', ' ', substr($source, $i, $end + 2 - $i)); $i = $end + 1; continue;
            }
            $clean .= $c;
        }
        $result = ''; $quoted = false; $length = strlen($clean);
        for ($i = 0; $i < $length; $i++) {
            $c = $clean[$i];
            if ($quoted) { $result .= $c; if ($c === '\\' && $i + 1 < $length) $result .= $clean[++$i]; elseif ($c === '"') $quoted = false; continue; }
            if ($c === '"') $quoted = true;
            if ($c === ',') { $j = $i + 1; while ($j < $length && ctype_space($clean[$j])) $j++; if (in_array($clean[$j] ?? '', [']', '}'], true)) continue; }
            $result .= $c;
        }
        $decoded = json_decode($result, true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) throw new \InvalidArgumentException('Configurazione JSONC non strutturata.');
        return $decoded;
    }

    public function version(string $source): ?string
    {
        return preg_match('/Versione(?:\s+(?:componente|storica))?\s*[:：]?\s*(\d+\.\d+\.\d+(?:-[\w.]+)?)/iu', substr($source, 0, 6000), $m) ? $m[1] : null;
    }

    public function inspect(string $source, string $extension): array
    {
        $parts = []; $issues = []; $tokens = [];
        if ($extension === 'vue') {
            $clean = preg_replace_callback('/<!--[\s\S]*?-->/', fn ($m) => preg_replace('/[^\r\n]/', ' ', $m[0]), $source);
            preg_match_all('~<script\b([^>]*)>([\s\S]*?)</script\s*>~i', $clean, $matches, PREG_OFFSET_CAPTURE);
            if (preg_match('/<script\b[^>]*\bsrc\s*=/i', $clean)) $issues[] = 'SFC script src: contenuto esterno non risolto';
            foreach ($matches[2] as $i => $match) {
                if (preg_match('/\bsrc\s*=/', $matches[1][$i][0])) $issues[] = 'SFC script esterno: collegamento da verificare manualmente';
                $parts[] = [$match[0], $match[1]];
            }
        } else $parts[] = [$source, 0];
        if (in_array($extension, ['jsx', 'tsx'], true)) $issues[] = 'JSX/TSX: analisi conservativa, non attestata la completezza';
        foreach ($parts as [$code, $offset]) {
            $lexed = $this->tokens($code, $offset);
            array_push($tokens, ...$lexed['tokens']); array_push($issues, ...$lexed['issues']);
        }
        $imports = []; $exports = []; $props = []; $emits = []; $slots = [];
        $values = array_column($tokens, 'value');
        for ($i = 0, $n = count($tokens); $i < $n; $i++) {
            if ($tokens[$i]['type'] !== 'id') continue;
            $v = $values[$i];
            if ($v === 'require' && ($values[$i + 1] ?? '') === '.' && ($values[$i + 2] ?? '') === 'context') $issues[] = 'require.context non risolto';
            if (in_array($v, ['import', 'require'], true) && ($values[$i - 1] ?? '') === '.') continue;
            if ($v === 'import' && ($values[$i + 1] ?? '') === '.' && ($values[$i + 2] ?? '') === 'meta' && ($values[$i + 4] ?? '') === 'glob') {
                $args = []; $j = $i + 6;
                if (($values[$j] ?? '') === '[') {
                    $j++;
                    while ($j < $n && $values[$j] !== ']') { if ($tokens[$j]['type'] === 'string') $args[] = $tokens[$j]['value']; elseif ($values[$j] !== ',') $issues[] = 'Glob con espressione non letterale'; $j++; }
                } elseif (($tokens[$j]['type'] ?? '') === 'string') $args[] = $values[$j];
                else $issues[] = 'Glob non letterale: utilizzi dinamici non determinabili';
                foreach ($args as $pattern) $imports[] = ['kind' => 'glob', 'specifier' => $pattern, 'names' => ['*'], 'start' => $tokens[$i]['start'], 'end' => $tokens[$i]['end'], 'line' => 1 + substr_count(substr($source, 0, $tokens[$i]['start']), "\n")];
                continue;
            }
            $isImport = $v === 'import' && ($values[$i + 1] ?? '') !== '.';
            $isRequire = $v === 'require' && ($values[$i + 1] ?? '') === '(';
            $isReexport = $v === 'export' && in_array($values[$i + 1] ?? '', ['{', '*'], true);
            if ($isImport || $isRequire || $isReexport) {
                $literal = null; $names = []; $kind = $isRequire ? 'require' : ($isReexport ? 'reexport' : 'static');
                if (($values[$i + 1] ?? '') === '(') {
                    $kind = $isRequire ? 'require' : 'dynamic';
                    if (($tokens[$i + 2]['type'] ?? '') === 'string' && ($values[$i + 3] ?? '') === ')') { $literal = $i + 2; $names = ['*']; }
                    else $issues[] = 'Import/require dinamico non risolvibile staticamente';
                } elseif (($tokens[$i + 1]['type'] ?? '') === 'string') { $literal = $i + 1; $kind = 'side-effect'; }
                else {
                    for ($j = $i + 1; $j < min($n, $i + 120); $j++) {
                        if (in_array($values[$j], [';', 'import'], true)) break;
                        if ($values[$j] === 'from' && ($tokens[$j + 1]['type'] ?? '') === 'string') { $literal = $j + 1; break; }
                    }
                    if ($literal !== null) {
                        $clause = array_slice($values, $i + 1, $literal - $i - 2);
                        if (in_array('*', $clause, true)) $names[] = '*';
                        else {
                            $inside = false;
                            foreach ($clause as $k => $word) {
                                if ($word === '{') { $inside = true; continue; }
                                if ($word === '}') { $inside = false; continue; }
                                if (!preg_match('/^[A-Za-z_$][\w$]*$/D', $word) || in_array($word, ['as', 'type'], true) || ($clause[$k - 1] ?? '') === 'as') continue;
                                $names[] = $inside ? $word : 'default';
                            }
                        }
                    }
                }
                if ($literal !== null) {
                    $token = $tokens[$literal];
                    // Escape nel percorso: niente decodifica approssimata né diff arbitrario.
                    if (str_contains($token['value'], '\\')) $issues[] = 'Percorso import con escape: revisione manuale';
                    $imports[] = ['kind' => $kind, 'specifier' => $token['value'], 'names' => array_values(array_unique($names)), 'start' => $token['start'], 'end' => $token['end'], 'line' => 1 + substr_count(substr($source, 0, $token['start']), "\n")];
                }
            }
            if ($v === 'export') {
                $next = $values[$i + 1] ?? '';
                if ($next === 'default') $exports[] = 'default';
                elseif (in_array($next, ['const', 'let', 'var', 'function', 'class', 'async'], true)) {
                    $j = $i + ($next === 'async' ? 3 : 2);
                    if (preg_match('/^[A-Za-z_$][\w$]*$/D', $values[$j] ?? '')) $exports[] = $values[$j];
                    else $issues[] = 'Export strutturato non completamente riconosciuto';
                } elseif ($next === '{') {
                    for ($j = $i + 2; $j < $n && $values[$j] !== '}'; $j++) {
                        if ($tokens[$j]['type'] !== 'id' || $values[$j] === 'as') continue;
                        if (($values[$j + 1] ?? '') === 'as') continue;
                        $exports[] = $values[$j];
                    }
                } elseif ($next === '*') $issues[] = 'Export wildcard: contratto da verificare lungo il grafo';
            }
            if (in_array($v, ['defineProps', 'defineEmits'], true) && ($values[$i + 1] ?? '') === '(') {
                $j = $i + 2; $list = [];
                if (in_array($values[$j] ?? '', ['{', '['], true)) {
                    $open = $values[$j]; $depth = 1;
                    for ($j++; $j < $n && $depth > 0; $j++) {
                        if ($depth === 1 && (($open === '[' && $tokens[$j]['type'] === 'string') || ($open === '{' && ($values[$j + 1] ?? '') === ':' && in_array($tokens[$j]['type'], ['id', 'string'], true)))) $list[] = $values[$j];
                        if (in_array($values[$j], ['{', '[', '('], true)) $depth++;
                        if (in_array($values[$j], ['}', ']', ')'], true)) $depth--;
                    }
                } else $issues[] = 'Props/emits non letterali: contratto incompleto';
                if ($v === 'defineProps') array_push($props, ...$list); else array_push($emits, ...$list);
            }
            if ($v === 'defineModel') {
                $name = ($tokens[$i + 2]['type'] ?? '') === 'string' ? $values[$i + 2] : 'modelValue';
                $props[] = $name; $emits[] = 'update:'.$name;
            }
            if ($v === 'eval') $issues[] = 'eval: riferimenti dinamici non determinabili';
            if ($v === 'defineExpose') $issues[] = 'API esposta richiede revisione manuale';
            if ($v === 'defineProps' && ($values[$i + 1] ?? '') === '<') $issues[] = 'Props TypeScript: contratto non risolto';
        }
        if ($extension === 'vue') {
            $exports[] = 'default';
            preg_match_all('/<slot\b([^>]*)>/i', $clean, $matches);
            foreach ($matches[1] as $attrs) {
                if (preg_match('/(?:^|\s)name\s*=\s*[\'"]([^\'"]+)[\'"]/', $attrs, $m)) $slots[] = $m[1];
                elseif (str_contains($attrs, ':name')) $issues[] = 'Slot dinamico: contratto incompleto';
                else $slots[] = 'default';
            }
        }
        $contract = [];
        foreach (compact('exports', 'props', 'emits', 'slots') as $key => $items) {
            $items = array_values(array_unique($items)); sort($items); $contract[$key] = $items;
        }
        return ['imports' => $imports, 'contract' => $contract, 'issues' => array_values(array_unique($issues)),
            'tokens' => $tokens, 'token_sha256' => hash('sha256', json_encode(array_map(fn ($t) => [$t['type'], $t['value']], $tokens), JSON_THROW_ON_ERROR)), 'header_version' => $this->version($source)];
    }

    /** Lexer limitato: nessuna esecuzione JS. Offset byte, stringhe non decodificate. */
    public function tokens(string $source, int $offset = 0): array
    {
        $tokens = []; $issues = []; $length = strlen($source);
        for ($i = 0; $i < $length;) {
            $c = $source[$i]; $start = $i;
            if (ctype_space($c)) { $i++; continue; }
            if (substr($source, $i, 2) === '//') { $end = strpos($source, "\n", $i); $i = $end === false ? $length : $end; continue; }
            if (substr($source, $i, 2) === '/*') { $end = strpos($source, '*/', $i + 2); if ($end === false) $issues[] = 'Commento non terminato'; $i = $end === false ? $length : $end + 2; continue; }
            if ($c === '"' || $c === "'") {
                $quote = $c; $i++;
                while ($i < $length && $source[$i] !== $quote) { if ($source[$i] === '\\') $i++; $i++; }
                if ($i >= $length) $issues[] = 'Stringa non terminata';
                $value = substr($source, $start + 1, $i - $start - 1); $i = min($length, $i + 1); $type = 'string';
            } elseif ($c === '`') {
                $i++;
                while ($i < $length && $source[$i] !== '`') { if ($source[$i] === '\\') $i++; $i++; }
                if ($i >= $length) $issues[] = 'Template literal non terminato';
                $value = substr($source, $start, min($length, $i + 1) - $start); $i = min($length, $i + 1); $type = 'template';
                if (preg_match('/\b(?:import|require)\s*\(/', $value)) $issues[] = 'Codice/import in template literal non risolto';
            } elseif ($c === '/' && (empty($tokens) || in_array(end($tokens)['value'], ['=', '(', '[', '{', ':', ',', 'return', '=>', '!', '?', ';', '|', '&'], true) || (end($tokens)['value'] === '>' && ($tokens[count($tokens) - 2]['value'] ?? '') === '='))) {
                $i++; $class = false;
                while ($i < $length) {
                    if ($source[$i] === '\\') { $i += 2; continue; }
                    if ($source[$i] === '[') $class = true;
                    if ($source[$i] === ']') $class = false;
                    if ($source[$i] === '/' && !$class) break;
                    if ($source[$i] === "\n") break;
                    $i++;
                }
                if ($i >= $length || $source[$i] !== '/') $issues[] = 'Espressione regolare non determinabile';
                $i = min($length, $i + 1); while ($i < $length && ctype_alpha($source[$i])) $i++;
                $value = substr($source, $start, $i - $start); $type = 'regex';
            } elseif (preg_match('/[A-Za-z_$]/', $c)) {
                $i++; while ($i < $length && preg_match('/[A-Za-z0-9_$]/', $source[$i])) $i++;
                $value = substr($source, $start, $i - $start); $type = 'id';
            } else {
                $i++; $value = $c; $type = 'punct';
            }
            if (count($tokens) >= 20000) { $issues[] = 'Limite 20000 token per sorgente: analisi incompleta'; break; }
            $tokens[] = ['type' => $type, 'value' => $value, 'start' => $start + $offset, 'end' => $i + $offset];
        }
        return compact('tokens', 'issues');
    }
}
