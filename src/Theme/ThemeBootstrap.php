<?php
/**
 * File: src/Theme/ThemeBootstrap.php — Versione componente: 0.1.0 — Aggiornamento: 2026-12-04
 * @myvueTheme nel head: CSS pubblico prima di Vite e JSON inerte per il singleton.
 * Non autentica, non avvia sessioni, non usa cookie/storage; nonce CSP HOST facoltativo.
 */
namespace MyVueFramework\Theme;

use MyVueFramework\Config\MyConfigService;

final class ThemeBootstrap
{
    public function __construct(private ThemeCatalog $catalog, private MyConfigService $config) {}

    public function render(?string $nonce = null): string
    {
        $catalog = $this->catalog->all(); $saved = $this->config->get('theme.active');
        $themes = array_column($catalog['themes'], null, 'id');
        $active = isset($themes[$saved]) ? $saved : $catalog['default']; $theme = $themes[$active];
        $css = implode('', array_map(fn ($key, $value) => '--my-'.$key.':'.$value.';', array_keys($theme['tokens']), $theme['tokens']));
        $nonceAttr = $nonce === null ? '' : ' nonce="'.htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8').'"';
        $json = json_encode(['catalog' => $catalog, 'active' => $active], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
        return '<style id="myvue-theme-early"'.$nonceAttr.'>:root{'.$css.'color-scheme:'.$theme['mode'].';}@layer base{html,body{background-color:var(--my-background);color:var(--my-text);}}</style>'
            .'<script type="application/json" id="myvue-theme-bootstrap"'.$nonceAttr.'>'.$json.'</script>';
    }
}
