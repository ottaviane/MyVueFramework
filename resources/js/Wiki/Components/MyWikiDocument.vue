<!-- File: resources/js/Wiki/Components/MyWikiDocument.vue — 0.3.0 — 2026-12-08.
Viewer JSON condiviso per biblioteca/guida, media autorizzati, nessun editor scrivibile.
Nessun template da DB, v-html arbitrario o componente scelto dal contenuto. WIKI_API.md. -->
<script setup>
import '../wiki-library.css'
import MyButton from '../../UI/MyButton.vue'
import MyLabel from '../../Label/MyLabel.vue'
import { useMyDocumentViewer } from '../../DocumentViewer/useMyDocumentViewer.js'
const viewer=useMyDocumentViewer()
import { h, computed, defineComponent, defineAsyncComponent } from 'vue'
const props = defineProps({ content: { type:Object,required:true }, assetUrl:Function, anchorPrefix:{type:String,default:'wiki'}, typography:{type:Object,default:()=>({})} })
const emit=defineEmits(['navigate'])
const Example=defineAsyncComponent(()=>import('../Documentation/MyWikiExample.vue'))
const style = computed(()=>({fontFamily:props.typography.font ?? 'serif',fontSize:(props.typography.font_size??17)+'px',lineHeight:props.typography.line_height??1.7,maxWidth:(props.typography.measure??72)+'ch'}))
function render(n) {
 if(n.type==='text') {
  let value=n.text
  for(const m of n.marks??[]) {
   const tag={bold:'strong',italic:'em',underline:'u',strike:'s',code:'code',subscript:'sub',superscript:'sup'}[m.type]
   if(tag)value=h(tag,{},[value])
   else if(m.type==='link'&&/^#mywiki-join-[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/i.test(m.attrs?.href??''))value=h('a',{href:m.attrs.href,'data-wiki-internal':m.attrs.href.slice(13),onClick:event=>{event.preventDefault();emit('navigate',m.attrs.href.slice(13))}},[value])
   else if(m.type==='link'&&/^(https?:\/\/|mailto:)/i.test(m.attrs?.href??''))value=h('a',{href:m.attrs.href,rel:'noopener noreferrer nofollow'},[value])
   else if(['textStyle','highlight'].includes(m.type)) {
    const allowed={};for(const [k,v] of Object.entries(m.attrs??{}))if(v!==null&&['color','backgroundColor','fontFamily','fontSize','lineHeight'].includes(k))allowed[k]=v
    if(m.type==='highlight'&&m.attrs?.color)allowed.backgroundColor=m.attrs.color
    value=h('span',{style:allowed},[value])
   }
  }
  return value
 }
 const a=n.attrs??{},id=a.id?props.anchorPrefix+'-'+a.id:undefined
 if(n.type==='myWikiExample')return h(Example,{exampleKey:a.example_key,configuration:a.props??{}})
 if(a.asset_uuid) {
  const url=props.assetUrl?.(a.asset_uuid,n.type),label=a.caption||a.label||a.alt||'Allegato'
  if(!url)return h('figure',{id},[h('figcaption',{},label)])
  if(n.type==='myWikiImage')return h('figure',{id},[h('img',{src:url,alt:a.alt??'',width:a.width,loading:'lazy'}),h('figcaption',{},label)])
  if(n.type==='myWikiAudio'||n.type==='myWikiVideo')return h('figure',{id},[h(n.type==='myWikiAudio'?'audio':'video',{src:url,controls:true,preload:'metadata'}),h('figcaption',{},label)])
  if(n.type==='myWikiPdf')return h('figure',{id},[h(MyButton,{size:'sm',variant:'ghost',onClick:()=>viewer.open({title:label,url,mime:'application/pdf',allowDownload:false})},()=> 'Anteprima PDF'),h('a',{href:url,rel:'noopener',target:'_blank'},'Apri PDF in una nuova scheda'),h('figcaption',{},label)])
  return h('p',{id},[h('a',{href:url,rel:'noopener',target:'_blank'},label)])
 }
 if(n.type==='hardBreak')return h('br')
 if(n.type==='horizontalRule')return h('hr',{id})
 if(n.type==='myWikiPageBreak')return h('div',{id,class:'wiki-page-break'})
 const tags={doc:'div',paragraph:'p',heading:'h'+Math.max(1,Math.min(6,a.level??2)),blockquote:'blockquote',bulletList:'ul',orderedList:'ol',listItem:'li',codeBlock:'pre',table:'table',tableRow:'tr',tableCell:'td',tableHeader:'th',myWikiCallout:'aside'}
 const tag=tags[n.type];if(!tag)return h('p',{role:'note'},'Contenuto non supportato da questa versione.')
 const attrs={id};if(n.type==='orderedList')attrs.start=a.start??1
 if(['tableCell','tableHeader'].includes(n.type)){attrs.colspan=a.colspan??1;attrs.rowspan=a.rowspan??1;if(['left','right','center'].includes(a.align))attrs.style={textAlign:a.align}}
 if(['paragraph','heading'].includes(n.type)&&['left','right','center','justify'].includes(a.textAlign))attrs.style={textAlign:a.textAlign}
 if(n.type==='table')return h('div',{class:'wiki-table-scroll',tabindex:0,role:'region','aria-label':'Tabella documentale scorrevole'},[h(tag,attrs,(n.content??[]).map(render))])
 if(n.type==='codeBlock')return h('div',{class:'wiki-code'},[h(tag,{...attrs,'data-language':a.language??'text'},[h('code',{},(n.content??[]).map(render))]),h(MyLabel,{copyable:true,copyText:(n.content??[]).map(c=>c.text??'').join(''),successMessage:'Codice copiato',errorMessage:'Copia automatica non disponibile: usa un contesto sicuro e consenti Clipboard, oppure seleziona il codice.',class:'wiki-code-copy wiki-no-print'},()=> 'Copia codice')])
 return h(tag,attrs,(n.content??[]).map(render))
}
const Document = defineComponent({setup:()=>()=>render(props.content.document)})
</script>
<template><article class="wiki-paper wiki-content" :style="style"><Document /></article></template>
