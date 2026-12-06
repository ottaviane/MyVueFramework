/* File: resources/js/Config/catalog.js
 * Versione componente: 0.2.0 — Aggiornamento: 2026-12-04
 * Catalogo pubblico condiviso con PHP; import statici, nessuna duplicazione dei default.
 */
import { themeCatalog } from '../Theme/catalog.js'
import Session from './Definitions/Session.json'
import Auth from './Definitions/Auth.json'
import Notifications from './Definitions/Notifications.json'
import Modal from './Definitions/Modal.json'
import Layout from './Definitions/Layout.json'
import Components from './Definitions/Components.json'
import Theme from './Definitions/Theme.json'
import Files from './Definitions/Files.json'

export const definitions = Object.freeze([Session, Auth, Notifications, Modal, Layout, Components, Theme, Files].flatMap(group => group.definitions).map(d => d.rules.enum_from === 'mytheme' ? { ...d, rules: { ...d.rules, enum: themeCatalog.themes.map(t => t.id) } } : d))
