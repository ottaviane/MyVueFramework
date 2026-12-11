<?php
/**
 * File: src/Theme/ThemeBootstrap.php — Versione componente: 0.2.0 — Aggiornamento: 2026-12-07
 * @myvueTheme nel head: CSS pubblico prima di Vite e JSON inerte per il singleton.
 * Non autentica, non avvia sessioni, non usa cookie/storage; nonce CSP HOST facoltativo.
 */
namespace MyVueFramework\Theme;

use MyVueFramework\Config\MyConfigService;

final class ThemeBootstrap
{
    public function __construct(private ThemeCatalog $catalog, private MyConfigService $config) {}

    public function render(?string $nonce = null, ?string $target = null): string
    {
        $catalog = $this->catalog->all(); $saved = $this->config->get('theme.active');
        $themes = array_column($catalog['themes'], null, 'id');
        $active = isset($themes[$saved]) ? $saved : $catalog['default']; $theme = $themes[$active];
        $css = implode('', array_map(fn ($key, $value) => '--my-'.$key.':'.$value.';', array_keys($theme['tokens']), $theme['tokens']));
        $target ??= config('myvue-framework.theme.target', 'document');
        if (!in_array($target, ['document', 'scoped'], true)) $target = 'document';
        $ergonomics = json_decode(file_get_contents(dirname(__DIR__, 2).'/resources/js/Theme/profiles.json'), true, 32, JSON_THROW_ON_ERROR);
        $profiles = array_column($ergonomics['profiles'], null, 'id');
        $profile = $this->config->get('theme.profile');
        if (!isset($profiles[$profile])) $profile = $ergonomics['default'];
        foreach ($profiles[$profile]['tokens'] as $key => $value) $css .= '--my-'.$key.':'.$value.';';
        $selector = ':where([data-myvue-root]):not(:where([data-myvue-root] [data-myvue-root]))';
        if ($target === 'document') $selector = ':root,'.$selector;
        $documentCss = $target === 'document' ? '@layer base{html,body{background-color:var(--my-background);color:var(--my-text);}}' : '';
        $nonceAttr = $nonce === null ? '' : ' nonce="'.htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8').'"';
        $json = json_encode(['catalog' => $catalog, 'active' => $active, 'target' => $target, 'profile' => $profile], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
        return '<style id="myvue-theme-early"'.$nonceAttr.'>'.$selector.'{'.$css.'color-scheme:'.$theme['mode'].';}'.$documentCss.'</style>'
            .'<script type="application/json" id="myvue-theme-bootstrap"'.$nonceAttr.'>'.$json.'</script>';
    }
}
