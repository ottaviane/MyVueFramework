<?php
/**
 * File: src/Theme/ThemeCatalog.php — Versione componente: 0.3.0 — Aggiornamento: 2026-12-07
 * Catalogo pubblico unico JSON, estensioni HOST additive e validate; nessuna persistenza alternativa.
 * Collisioni e token/contrasti incompleti rifiutati. Nessun valore CSS arbitrario o URL.
 */
namespace MyVueFramework\Theme;

final class ThemeCatalog
{
    private ?array $catalog = null;

    public function all(): array
    {
        if ($this->catalog !== null) return $this->catalog;
        $source = json_decode(file_get_contents(dirname(__DIR__, 2).'/resources/js/Theme/themes.json'), true, 512, JSON_THROW_ON_ERROR);
        $themes = [];
        $groups = [$source['themes']];
        foreach (config('myvue-framework.theme.catalogs', []) as $path) {
            $groups[] = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR)['themes'];
        }
        foreach ($groups as $group) foreach ($group as $theme) {
            $id = $theme['id'] ?? '';
            if (!is_string($id) || !preg_match('/\A[a-z][a-z0-9]*(?:-[a-z0-9]+)*\z/D', $id) || strlen($id) > 64 || isset($themes[$id])
                || !is_string($theme['name'] ?? null) || mb_strlen($theme['name']) > 80 || trim($theme['name']) === ''
                || !in_array($theme['mode'] ?? null, ['light', 'dark'], true)) throw new \LogicException('Metadati tema o identificativo non validi/collisione.');
            $tokens = $theme['tokens'] ?? [];
            // Compatibilità cataloghi HOST precedenti: fallback dal JSON, senza sovrascrivere valori espliciti.
            foreach ($source['tokenFallbacks'] ?? [] as $token => $fallback) {
                if (!array_key_exists($token, $tokens) && array_key_exists($fallback, $tokens)) $tokens[$token] = $tokens[$fallback];
            }
            if (array_diff($source['requiredTokens'], array_keys($tokens)) || array_diff(array_keys($tokens), $source['requiredTokens'])) throw new \LogicException('Token tema incompleti o sconosciuti.');
            foreach ($tokens as $key => $value) if (!is_string($value) || !preg_match($key === 'overlay' ? '/\A#[0-9a-f]{6}(?:[0-9a-f]{2})?\z/iD' : '/\A#[0-9a-f]{6}\z/iD', $value)) throw new \LogicException('Colore tema non valido.');
            foreach ($this->pairs() as [$a, $b, $minimum]) if ($this->contrast($tokens[$a], $tokens[$b]) < $minimum) throw new \LogicException('Contrasto insufficiente nei token del tema.');
            $themes[$id] = ['id' => $id, 'name' => $theme['name'], 'mode' => $theme['mode'], 'tokens' => $tokens];
        }
        return $this->catalog = ['default' => $source['default'], 'requiredTokens' => $source['requiredTokens'], 'themes' => array_values($themes)];
    }

    public function ids(): array { return array_column($this->all()['themes'], 'id'); }

    /** Coppie effettivamente usate dai consumer; bordi decorativi esclusi, controlli/focus >=3. */
    private function pairs(): array
    {
        $pairs = [];
        foreach (['background', 'surface', 'surface-alt', 'surface-hover', 'surface-active', 'header', 'footer', 'sidebar', 'navigation-hover', 'navigation-active'] as $surface) {
            foreach (['text', 'text-muted', 'link', 'link-hover'] as $text) $pairs[] = [$text, $surface, 4.5];
            foreach (['focus', 'input-border', 'border-strong'] as $control) $pairs[] = [$control, $surface, 3];
        }
        foreach (['primary', 'primary-hover', 'primary-active'] as $bg) $pairs[] = ['on-primary', $bg, 4.5];
        foreach (['secondary', 'secondary-hover'] as $bg) $pairs[] = ['on-secondary', $bg, 4.5];
        foreach (['accent', 'selection', 'success', 'warning', 'danger', 'info'] as $bg) {
            $pairs[] = ['on-'.$bg, $bg, 4.5];
            if (isset(['success'=>1,'warning'=>1,'danger'=>1,'info'=>1][$bg])) {
                $pairs[] = ['on-'.$bg.'-surface', $bg.'-surface', 4.5];
                $pairs[] = [$bg, $bg.'-surface', 3]; // Bordi/icone degli avvisi.
            }
        }
        foreach (['primary', 'folder', 'developer'] as $family) $pairs[] = ['on-'.$family.'-surface', $family.'-surface', 4.5];
        foreach (['header', 'footer', 'sidebar'] as $bg) $pairs[] = [$bg.'-text', $bg, 4.5];
        $pairs[] = ['input-focus', 'input-background', 3]; $pairs[] = ['input-text', 'input-background', 4.5]; $pairs[] = ['input-placeholder', 'input-background', 4.5];
        $pairs[] = ['danger', 'input-background', 3];
        $pairs[] = ['text-disabled', 'disabled', 4.5];
        $pairs[] = ['input-text', 'input-disabled', 4.5];
        $pairs[] = ['input-placeholder', 'input-disabled', 4.5];
        return $pairs;
    }

    private function contrast(string $a, string $b): float
    {
        $luminance = function ($hex) {
            $rgb = array_map(fn ($i) => hexdec(substr($hex, $i, 2)) / 255, [1, 3, 5]);
            $linear = array_map(fn ($v) => $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4, $rgb);
            return $linear[0] * 0.2126 + $linear[1] * 0.7152 + $linear[2] * 0.0722;
        };
        $x = $luminance($a); $y = $luminance($b);
        return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
    }
}
