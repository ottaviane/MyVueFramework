/* File: resources/js/Theme/surfaceForeground.js
 * Versione componente: 0.1.0 — Aggiornamento: 2026-12-04.
 * Foreground per badgeColor semantici: classi complete statiche, nessuna palette o colore calcolato nel componente.
 * Rispetta foreground HOST espliciti; classi sfondo non riconosciute conservano il bianco storico.
 */
const foreground = {
    'bg-my-primary': 'text-my-on-primary',
    'bg-my-secondary': 'text-my-on-secondary',
    'bg-my-accent': 'text-my-on-accent',
    'bg-my-success': 'text-my-on-success',
    'bg-my-warning': 'text-my-on-warning',
    'bg-my-danger': 'text-my-on-danger',
    'bg-my-info': 'text-my-on-info',
    'bg-my-success-surface': 'text-my-on-success-surface',
    'bg-my-warning-surface': 'text-my-on-warning-surface',
    'bg-my-danger-surface': 'text-my-on-danger-surface',
    'bg-my-info-surface': 'text-my-on-info-surface',
    'bg-my-background': 'text-my-text',
    'bg-my-surface': 'text-my-text',
    'bg-my-surface-alt': 'text-my-text',
    'bg-my-surface-hover': 'text-my-text',
    'bg-my-surface-active': 'text-my-text',
    'bg-my-header': 'text-my-header-text',
    'bg-my-footer': 'text-my-footer-text',
    'bg-my-sidebar': 'text-my-sidebar-text',
    'bg-my-selection': 'text-my-on-selection',
    'bg-my-input-background': 'text-my-input-text',
}
export function surfaceForeground(classes) {
    const tokens = String(classes ?? '').trim().split(/\s+/)
    if (tokens.some(token => /^text-(?:my-|(?:white|black|current|inherit)(?:\/.*)?$|\[(?![0-9]|length:)|[a-z]+-\d)/.test(token))) return ''
    const backgrounds = tokens.filter(token => token.startsWith('bg-'))
    return backgrounds.length === 1 ? (foreground[backgrounds[0]] ?? 'text-white') : 'text-white'
}
