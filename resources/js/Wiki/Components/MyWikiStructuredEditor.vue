<!-- File: resources/js/Wiki/Components/MyWikiStructuredEditor.vue — 0.1.0 — 2026-12-07.
Motore Tiptap caricato dal ramo opt-in della facciata VisualEditor; nessun HTML autorevole.
Props modelValue=envelope, assetUrl callback HOST, editable. Eventi update:modelValue/upload-files. -->
<script setup>
import '../wiki-library.css'
import { onBeforeUnmount, watch, ref } from 'vue'
import { Editor, EditorContent } from '@tiptap/vue-3'
import { Node, mergeAttributes } from '@tiptap/core'
import StarterKit from '@tiptap/starter-kit'
import { TableKit } from '@tiptap/extension-table'
import { TextStyleKit } from '@tiptap/extension-text-style'
import TextAlign from '@tiptap/extension-text-align'
import Highlight from '@tiptap/extension-highlight'
import Subscript from '@tiptap/extension-subscript'
import Superscript from '@tiptap/extension-superscript'
import UniqueID from '@tiptap/extension-unique-id'
import MyButton from '../../UI/MyButton.vue'
import MyModal from '../../Modal/MyModal.vue'
const linkOpen=ref(false), linkHref=ref('https://')
const props = defineProps({ modelValue: { type: Object, required: true }, editable: { type: Boolean, default: true }, assetUrl: Function, previews: { type: Object, default: () => ({}) } })
const emit = defineEmits(['update:modelValue', 'upload-files'])
const media = ['myWikiImage','myWikiAttachment','myWikiPdf','myWikiAudio','myWikiVideo'].map(name => Node.create({
  name, group: 'block', atom: true, draggable: true,
  addAttributes: () => Object.fromEntries((name === 'myWikiImage' ? ['asset_uuid','alt','caption','width','alignment'] : ['asset_uuid','label','caption']).map(key => [key, { default: null }])),
  parseHTML: () => [{ tag: `figure[data-wiki-type="${name}"]` }],
  renderHTML: ({ HTMLAttributes }) => ['figure', mergeAttributes({ 'data-wiki-type': name }, HTMLAttributes), name === 'myWikiImage' ? 'Immagine' : 'Allegato'],
  addNodeView() { return ({ node }) => {
    const dom = document.createElement('figure')
    const render = value => {
      dom.replaceChildren(); dom.dataset.wikiType = name
      const label = document.createElement('figcaption'); label.textContent = value.attrs.caption || value.attrs.label || value.attrs.alt || 'Allegato'
      const src = props.previews[value.attrs.asset_uuid] || props.assetUrl?.(value.attrs.asset_uuid, name)
      if (name === 'myWikiImage' && src) { const image = document.createElement('img'); image.src = src; image.alt = value.attrs.alt || ''; image.loading = 'lazy'; dom.append(image) }
      dom.append(label)
    }
    render(node); return { dom, update(next) { if (next.type.name !== name) return false; render(next); return true } }
  } }
}))
const Example = Node.create({name:'myWikiExample',group:'block',atom:true,addAttributes:()=>({example_key:{default:null},contract_version:{default:'1.0.0'},props:{default:{}}}),parseHTML:()=>[{tag:'figure[data-wiki-example]'}],renderHTML:({node,HTMLAttributes})=>['figure',mergeAttributes(HTMLAttributes,{'data-wiki-example':node.attrs.example_key}),'Esempio interattivo: '+(node.attrs.example_key??'')]})
const PageBreak = Node.create({ name: 'myWikiPageBreak', group: 'block', atom: true, parseHTML: () => [{tag:'div[data-wiki-page-break]'}], renderHTML: () => ['div', {'data-wiki-page-break':'',class:'wiki-page-break'},'Interruzione di pagina'] })
const Callout = Node.create({ name:'myWikiCallout',group:'block',content:'block+', addAttributes:()=>({tone:{default:'info'}}),parseHTML:()=>[{tag:'aside[data-wiki-callout]'}],renderHTML:({HTMLAttributes})=>['aside',mergeAttributes(HTMLAttributes,{'data-wiki-callout':''}),0] })
const types = ['paragraph','heading','blockquote','bulletList','orderedList','listItem','codeBlock','horizontalRule','table','tableRow','tableCell','tableHeader',...media.map(x=>x.name),'myWikiPageBreak','myWikiCallout','myWikiExample']
const editor = new Editor({
  content: props.modelValue.document, editable: props.editable,
  extensions: [StarterKit.configure({ link: { openOnClick: false, protocols: ['https','http','mailto'] } }), TableKit, TextStyleKit, TextAlign.configure({types:['heading','paragraph']}), Highlight, Subscript, Superscript, UniqueID.configure({types}), ...media, PageBreak, Callout, Example],
  editorProps: { attributes: { class: 'wiki-content wiki-paper', 'aria-label':'Contenuto del documento' },
    handlePaste: (_, event) => { const files = [...(event.clipboardData?.files ?? [])]; if (!files.length) return false; event.preventDefault(); emit('upload-files', files); return true },
    handleDrop: (_, event) => { const files = [...(event.dataTransfer?.files ?? [])]; if (!files.length) return false; event.preventDefault(); emit('upload-files', files); return true } },
  onUpdate: ({editor}) => emit('update:modelValue',{schema_version:'1.0.0',editor_schema:'mywiki-prosemirror-1',document:editor.getJSON()})
})
watch(() => props.modelValue, value => { if (JSON.stringify(value.document) !== JSON.stringify(editor.getJSON())) editor.commands.setContent(value.document,{emitUpdate:false}) },{deep:true})
watch(() => props.editable, value => editor.setEditable(value))
const commands = [
 ['Grassetto','bold',()=>editor.chain().focus().toggleBold().run()],['Corsivo','italic',()=>editor.chain().focus().toggleItalic().run()],['Sottolineato','underline',()=>editor.chain().focus().toggleUnderline().run()],
 ['Elenco puntato','bulletList',()=>editor.chain().focus().toggleBulletList().run()],['Elenco numerato','orderedList',()=>editor.chain().focus().toggleOrderedList().run()],['Citazione','blockquote',()=>editor.chain().focus().toggleBlockquote().run()],
 ['Rimuovi formattazione','clear',()=>editor.chain().focus().unsetAllMarks().clearNodes().run()],
 ['Tabella','table',()=>editor.chain().focus().insertTable({rows:3,cols:3,withHeaderRow:true}).run()],['Codice','codeBlock',()=>editor.chain().focus().toggleCodeBlock().run()]
]
function link() { linkOpen.value=true }
function applyLink() { if (/^(https?:\/\/|mailto:)/i.test(linkHref.value)) { editor.chain().focus().setLink({href:linkHref.value}).run(); linkOpen.value=false } }
function insertAsset(asset) { editor.chain().focus().insertContent({type:asset.kind==='image'?'myWikiImage':asset.kind==='document'?'myWikiPdf':asset.kind==='audio'?'myWikiAudio':asset.kind==='video'?'myWikiVideo':'myWikiAttachment',attrs:{asset_uuid:asset.asset_uuid,alt:asset.name,label:asset.name,caption:asset.name}}).run() }
defineExpose({ insertAsset })
onBeforeUnmount(()=>editor.destroy())
</script>
<template>
  <div data-myvue-root class="wiki-editor">
    <div role="toolbar" aria-label="Formattazione" class="wiki-editor-tools">
      <MyButton v-for="[label,type,action] in commands" :key="type" size="sm" :variant="editor.isActive(type)?'primary':'ghost'" :disabled="!editable" :title="label" @click="action">{{ label }}</MyButton>
      <select aria-label="Stile del paragrafo" :disabled="!editable" @change="$event.target.value==='p'?editor.chain().focus().setParagraph().run():editor.chain().focus().toggleHeading({level:Number($event.target.value)}).run()"><option value="p">Testo</option><option v-for="n in 6" :key="n" :value="n">Titolo {{ n }}</option></select>
      <MyButton size="sm" variant="ghost" :disabled="!editable" @click="link">Collegamento</MyButton>
      <MyButton size="sm" variant="ghost" :disabled="!editable || !editor.can().undo()" @click="editor.chain().focus().undo().run()">Annulla</MyButton>
      <MyButton size="sm" variant="ghost" :disabled="!editable || !editor.can().redo()" @click="editor.chain().focus().redo().run()">Ripristina</MyButton>
    </div>
    <EditorContent :editor="editor" />
    <MyModal v-if="linkOpen" title="Inserisci collegamento" confirm-text="Inserisci" show-cancel @confirm="applyLink" @close="linkOpen=false" @cancel="linkOpen=false"><label>Indirizzo completo<input v-model="linkHref" type="url" placeholder="https://esempio.it" /></label></MyModal>
  </div>
</template>
