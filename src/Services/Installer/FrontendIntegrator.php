<?php
/**
 * File: src/Services/Installer/FrontendIntegrator.php
 * Versione componente: 0.3.1
 * Aggiornamento: 2026-12-05
 * Scopo: Riconoscimento e integrazione circoscritta Vite/Tailwind/MyTheme CSS/Blade/bootstrap JS, senza eseguire JavaScript.
 * Config JS/TS ambigue, regex o template literal: nessuna riscrittura; predisposizione manuale documentata.
 * Destinazione framework: 1.2.0 in sviluppo; collaudo manuale da eseguire.
 */

namespace MyVueFramework\Services\Installer;

class FrontendIntegrator
{
    /** Maschera commenti/stringhe preservando gli offset; template e regex richiedono revisione manuale. */
    private function mask(string $source): ?string
    {
        $mask = $source; $length = strlen($source);
        for ($i = 0; $i < $length; $i++) {
            $start = $i; $c = $source[$i];
            if ($c === '`') return null;
            if ($c === "'" || $c === '"') {
                $quote = $c;
                for ($i++; $i < $length; $i++) {
                    if ($source[$i] === '\\') { $i++; continue; }
                    if ($source[$i] === $quote) break;
                }
                if ($i >= $length) return null;
            } elseif ($c === '/' && ($source[$i + 1] ?? '') === '/') {
                while ($i + 1 < $length && $source[$i + 1] !== "\n") $i++;
            } elseif ($c === '/' && ($source[$i + 1] ?? '') === '*') {
                $end = strpos($source, '*/', $i + 2); if ($end === false) return null; $i = $end + 1;
            } elseif ($c === '/') return null;
            else continue;
            for ($j = $start; $j <= $i; $j++) if ($mask[$j] !== "\n" && $mask[$j] !== "\r") $mask[$j] = ' ';
        }
        return $mask;
    }

    public function wrapVite(string $source): ?string
    {
        $mask = $this->mask($source);
        if ($mask === null || !preg_match('/export\s+default\s+defineConfig\s*\(/', $mask, $match, PREG_OFFSET_CAPTURE)) return null;
        if (!preg_match('/import\s*\{[^}]*\bdefineConfig\b[^}]*\}\s*from\s*[\'"]vite[\'"]/', $source)) return null;
        if (str_contains($mask, 'withMyVueFramework')) return null; // nome già occupato
        $start = $match[0][1]; $open = $start + strlen($match[0][0]) - 1; $depth = 1; $close = null;
        for ($i = $open + 1; $i < strlen($mask); $i++) {
            if ($mask[$i] === '(') $depth++;
            elseif ($mask[$i] === ')' && --$depth === 0) { $close = $i; break; }
        }
        if ($close === null || trim(substr($mask, $close + 1), " \r\n\t;") !== '') return null;
        $call = strpos($mask, 'defineConfig', $start);
        $result = substr($source, 0, $call).'withMyVueFramework('.substr($source, $call, $close - $call + 1).')'.substr($source, $close + 1);
        return "import { withMyVueFramework } from './myvue.vite.mjs'\n".$result;
    }

    /** Aggiunge un entry soltanto a una lista input letterale non ambigua. */
    public function addEntry(string $source, string $entry): ?string
    {
        $mask = $this->mask($source);
        if ($mask === null || preg_match_all('/\binput\s*:\s*\[/', $mask, $matches, PREG_OFFSET_CAPTURE) !== 1) return null;
        $open = $matches[0][0][1] + strlen($matches[0][0][0]) - 1;
        $close = strpos($mask, ']', $open);
        if ($close === false) return null;
        $list = substr($source, $open + 1, $close - $open - 1);
        $plain = preg_replace('~/\*.*?\*/|//[^\r\n]*~s', '', $list);
        $literal = '/[\'"]([^\'"\\\\]+)[\'"]/';
        preg_match_all($literal, $plain, $values);
        if (trim(preg_replace($literal, '', $plain), " \t\r\n,") !== '') return null;
        if (in_array($entry, $values[1], true)) return $source;
        $separator = trim($plain) === '' || str_ends_with(rtrim($plain), ',') ? '' : ',';
        return substr($source, 0, $close).$separator.' '.json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR).substr($source, $close);
    }

    public function aliasState(string $vitePath): string
    {
        if (!is_file($vitePath)) return 'missing';
        $source = file_get_contents($vitePath);
        if (preg_match('/import\s*\{\s*withMyVueFramework\s*\}\s*from\s*[\'"]\.\/myvue\.vite\.mjs[\'"]/', $source)
            && preg_match('/export\s+default\s+withMyVueFramework\s*\(/', $source)) {
            $helper = dirname($vitePath).'/myvue.vite.mjs';
            return is_file($helper) && str_contains(file_get_contents($helper), "find: '@MyVueFramework'") ? 'managed' : 'ambiguous';
        }
        if (!preg_match('/[\'"]@MyVueFramework[\'"]\s*:/', $source) && !preg_match('/find\s*:\s*[\'"]@MyVueFramework[\'"]/', $source)) return 'missing';
        return str_contains($source, 'myvue/framework/resources/js') ? 'existing' : 'ambiguous';
    }

    public function tailwindState(string $cssPath, string $packageJs): string
    {
        if (!is_file($cssPath)) return 'missing';
        $source = preg_replace('~/\*.*?\*/~s', '', file_get_contents($cssPath));
        if (!preg_match('/@import\s+[\'"]tailwindcss[\'"]/', $source)) return 'ambiguous';
        preg_match_all('/@source\s+[\'"]([^\'"]+)[\'"]/', $source, $matches);
        foreach ($matches[1] as $path) {
            if (realpath(dirname($cssPath).'/'.$path) === realpath($packageJs) && realpath($packageJs) !== false) return 'existing';
        }
        return 'missing';
    }

    /** Solo lettura: import CSS del catalogo, senza eseguire Vite. */
    public function themeState(string $cssPath, string $packageCss): string
    {
        if (!is_file($cssPath)) return 'missing';
        $source = preg_replace('~/\*.*?\*/~s', '', file_get_contents($cssPath));
        preg_match_all('/@import\s+[\'"]([^\'"]+)[\'"]/', $source, $matches);
        foreach ($matches[1] as $path) if (realpath($packageCss) !== false && realpath(dirname($cssPath).'/'.$path) === realpath($packageCss)) return 'existing';
        return 'missing';
    }

    /** Evidenza statica Blade: direttiva nel head prima di @vite, non nei commenti. */
    public function themeViewState(string $path): array
    {
        if (!is_file($path)) return ['early' => false, 'entries' => []];
        $source = file_get_contents($path);
        $source = preg_replace(['~\{\{--.*?--\}\}~s', '~<!--.*?-->~s', '~@verbatim\b.*?@endverbatim\b~s', '~<\?(?:php|=).*?\?>~s', '~@php\b.*?@endphp\b~s', '~<script\b[^>]*>.*?</script\s*>~is'], '', $source);
        $early = false;
        if (preg_match('~<head\b[^>]*>(.*?)</head\s*>~is', $source, $head, PREG_OFFSET_CAPTURE)
            && preg_match('/(?<!@)@myvueTheme\b/', $head[1][0], $theme, PREG_OFFSET_CAPTURE)
            && preg_match('/(?<!@)@vite\b/', $source, $vite, PREG_OFFSET_CAPTURE)) {
            $early = $head[1][1] + $theme[0][1] < $vite[0][1];
        }
        $entries = [];
        preg_match_all('/(?<!@)@vite\s*\((.*?)\)/s', $source, $calls);
        foreach ($calls[1] as $call) {
            preg_match_all('~[\'"](resources/[A-Za-z0-9_./-]+\.(?:js|ts|mjs|mts))[\'"]~', $call, $paths);
            foreach ($paths[1] as $entry) if (!in_array('..', explode('/', $entry), true)) $entries[] = $entry;
        }
        return ['early' => $early, 'entries' => array_values(array_unique($entries))];
    }

    /** Presenza statica import/init: non prova esecuzione, raggiungibilità o correttezza del browser. */
    public function themeJavaScriptState(string $path): string
    {
        if (!is_file($path)) return 'missing';
        $source = file_get_contents($path); $tokens = []; $length = strlen($source);
        for ($i = 0; $i < $length; $i++) {
            $c = $source[$i];
            if (ctype_space($c)) continue;
            if ($c === '/' && ($source[$i + 1] ?? '') === '/') { while ($i + 1 < $length && $source[$i + 1] !== "\n") $i++; continue; }
            if ($c === '/' && ($source[$i + 1] ?? '') === '*') {
                $end = strpos($source, '*/', $i + 2); if ($end === false) return 'ambiguous'; $i = $end + 1; continue;
            }
            if ($c === '/') return 'ambiguous'; // regex/divisione: niente falsi riscontri nel contenuto di regex
            if ($c === "'" || $c === '"' || $c === '`') {
                $quote = $c; $value = ''; $closed = false;
                for ($i++; $i < $length; $i++) {
                    if ($source[$i] === '\\') { $value .= '\\'.($source[$i + 1] ?? ''); $i++; continue; }
                    if ($source[$i] === $quote) { $closed = true; break; }
                    $value .= $source[$i];
                }
                if (!$closed) return 'ambiguous';
                $tokens[] = [$quote === '`' ? 'template' : 'string', $value]; continue;
            }
            if (ctype_alpha($c) || $c === '_' || $c === '$') {
                $value = $c;
                while ($i + 1 < $length && (ctype_alnum($source[$i + 1]) || in_array($source[$i + 1], ['_', '$'], true))) $value .= $source[++$i];
                $tokens[] = ['id', $value]; continue;
            }
            $tokens[] = ['punctuation', $c];
        }
        $bindings = [];
        foreach ($tokens as $i => $token) {
            if ($token !== ['id', 'import']) continue;
            $next = $tokens[$i + 1] ?? null;
            if (($next[0] ?? null) === 'string' && preg_match('~/Theme/bootstrap(?:\.js)?$~', $next[1])) return 'existing';
            if (($next[0] ?? null) === 'id' && ($tokens[$i + 2] ?? null) === ['id', 'from']
                && ($tokens[$i + 3][0] ?? null) === 'string' && preg_match('~/Theme/MyTheme(?:\.js)?$~', $tokens[$i + 3][1])) $bindings[] = $next[1];
        }
        foreach ($tokens as $i => $token) {
            if ($token[0] === 'id' && in_array($token[1], $bindings, true)
                && ($tokens[$i - 1][1] ?? '') !== '.' && ($tokens[$i + 1][1] ?? '') === '.'
                && ($tokens[$i + 2] ?? null) === ['id', 'init'] && ($tokens[$i + 3][1] ?? '') === '(') return 'existing';
        }
        return 'missing';
    }

    public function relative(string $from, string $to): string
    {
        $a = explode('/', str_replace('\\', '/', $from)); $b = explode('/', str_replace('\\', '/', $to));
        while ($a && $b && $a[0] === $b[0]) { array_shift($a); array_shift($b); }
        $result = str_repeat('../', count($a)).implode('/', $b);
        return str_starts_with($result, '.') ? $result : './'.$result;
    }

    public function stub(string $name, array $tokens = []): string
    {
        $source = file_get_contents(dirname(__DIR__, 3).'/resources/stubs/'.$name);
        return strtr($source, $tokens);
    }
}
