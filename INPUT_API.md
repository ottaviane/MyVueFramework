<!-- Generato da documentation/Wiki/manual/INPUT_API.md; modificare la fonte, poi build-guide.py. -->
# MySmartSelect — API

Aggiornamento 2026-12-07. `resources/js/Input/MySmartSelect.vue` **1.3.0**.
Selezione ricercabile strict/smart/fuzzy. Dipendenze Vue e useMyConfigProps;
nessun fetch remoto automatico. Stato Da collaudare, token semantici, root circoscritta e profili ergonomici MyTheme integrati.

Model `v-model`: String/Number/Boolean, default null; il nome visualizzato non
sostituisce valueKey. Il confronto dei valori delle opzioni usa String(value).

| Prop | Tipo e default dichiarati |
| --- | --- |
| `options` | `{ type: Array, default: () => [], }` |
| `valueKey` | `{ type: String, default: 'id', }` |
| `labelKey` | `{ type: String, default: 'label', }` |
| `searchKeys` | `{ type: Array, default: () => [], }` |
| `placeholder` | `{ type: String, default: 'Seleziona...', }` |
| `disabled` | `{ type: Boolean, default: false, }` |
| `readonly` | `{ type: Boolean, default: false, }` |
| `clearable` | `{ type: Boolean, default: true, }` |
| `maxResults` | `{ type: Number, default: 30, }` |
| `minSearchLength` | `{ type: Number, default: 0, }` |
| `searchMode` | `{ type: String, default: 'smart', validator: value => ['strict', 'smart', 'fuzzy'].includes(value), }` |
| `error` | `{ type: [String, Array], default: null, }` |
| `name` | `{ type: String, default: null, }` |
| `creatable` | `{ type: Boolean, default: false, }` |
| `createTransform` | `{ type: Function, default: null, }` |
| `createLabel` | `{ type: [String, Function], default: 'Usa "{value}" come nuovo valore', }` |
| `showSelectedInfo` | `{ type: Boolean, default: true, }` |
| `flat` | `{ type: Boolean, default: false, }` |
| `autofocus` | `{ type: Boolean, default: false, }` |

Eventi: selected(item), created(value), search(testo); cleared/opened/closed senza payload. v-model emette
update:modelValue. Slot: default, create, empty, footer, selected.
Payload slot default: item/selected/highlighted/score; create: value; empty: search;
selected: item/value/custom; footer senza payload.
Metodi esposti al ref: focus(), open(), close().

MyConfig risolve maxResults, minSearchLength, searchMode e clearable attraverso
components.smart_select.*; le props esplicite mantengono precedenza. Creatable
consente un valore fuori catalogo solo se abilitato; createTransform e createLabel
restano HOST. La patch cancella il timeout blur a nuovo focus, altro blur e unmount;
non cambia ricerca, eventi o convalida. Non crea un secondo motore asincrono.

```vue
<MySmartSelect v-model="value" :options="[{id:1,label:'Prima opzione'}]" />
```

Collaudo: digitare, scegliere, cancellare; uscire e rientrare entro 120ms per
verificare che un blur precedente non chiuda la nuova apertura; cambiare pagina
prima del timeout. Le integrazioni HOST con tastiere/lettori schermo richiedono
collaudo dedicato; la compilazione non lo certifica.

## MyTheme — 2026-12-07

Input/background/placeholder, riepilogo, menu, evidenziazione e hover usano le coppie
semantiche. Nessuna opacità globale sul disabilitato. Il controllo standard consuma
i profili; Normale conserva la geometria. Contrasti e modalità scoped in THEME_API.md.
