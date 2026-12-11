<!-- File: resources/js/UI/MyQuickHelp.vue — Versione componente: 0.3.0 — 2026-12-07.
Microguida generica da catalogo azioni condiviso, adattiva e ancorabile al pannello.
Props: instanceId, actions, context, title, visible, defaultExpanded, persistent, maxSuggestions.
MyDataApp originale: preferenza user/app/istanza permanente; nessuno storage diretto o store nuovo.
Eventi toggled {expanded}, persistence-error {reason}; nessuna esecuzione dei comandi suggeriti.
API: QUICK_HELP_API.md. -->
<script setup>
import { computed, getCurrentInstance, nextTick, onBeforeUnmount, onMounted, ref, shallowRef, watch } from 'vue'
import { MyDataApp } from '../Data/MyDataApp.js'
const props=defineProps({
  instanceId:{type:String,required:true},
  actions:{type:Object,required:true},
  context:{type:Object,default:null},
  title:{type:String,default:'Comandi rapidi'},
  visible:{type:Boolean,default:true},
  defaultExpanded:{type:Boolean,default:true},
  persistent:{type:Boolean,default:true},
  maxSuggestions:{type:Number,default:5},
})
const emit=defineEmits(['toggled','persistence-error'])
const element=ref(null), toggleButton=ref(null), preference=shallowRef(null), localExpanded=ref(props.defaultExpanded)
const size=ref({height:600,width:400}), device=ref({keyboard:true,pointer:true,touch:false})
const contentId='my-quick-help-'+getCurrentInstance().uid
const expanded=computed(()=>typeof preference.value?.value==='boolean'?preference.value.value:localExpanded.value)
let observer, measureFrame=null, disposed=false, queries=[]
watch([()=>props.instanceId,()=>props.persistent,()=>props.defaultExpanded,()=>props.visible,()=>MyDataApp.getContext()],()=>{
  preference.value=null;localExpanded.value=props.defaultExpanded
  const context=MyDataApp.getContext()
  if(!props.persistent||!props.visible||typeof window==='undefined'||!context.initialized||context.userKey==='guest'||!/^[a-zA-Z0-9][a-zA-Z0-9._:-]{0,95}$/.test(props.instanceId))return
  const key='myvue.quickhelp.'+props.instanceId+'.expanded'
  try{
    if(!MyDataApp.keys().includes(key))MyDataApp.init({items:{[key]:{default:props.defaultExpanded,scope:'user',lifetime:'permanent',storage:'local',resetOnLogin:false,resetOnLogout:false}}})
    preference.value=MyDataApp.use(key)
  }catch{emit('persistence-error',{reason:'preference-unavailable'})}
},{immediate:true})
function toggle(){const focused=typeof document!=='undefined'&&document.activeElement===toggleButton.value;const next=!expanded.value;if(preference.value)preference.value.value=next;else localExpanded.value=next;emit('toggled',{expanded:next});if(focused)nextTick(()=>toggleButton.value?.focus())}
const limit=computed(()=>{
  const maximum=Number.isFinite(props.maxSuggestions)?Math.max(1,Math.min(8,Math.floor(props.maxSuggestions))):5
  // Lascia alla scheda almeno il 55% del pannello; non altera la preferenza espansa.
  return Math.max(0,Math.min(maximum,Math.floor((size.value.height*.45-(device.value.touch?56:40))/25),size.value.width<300?3:maximum))
})
const availableHints=computed(()=>typeof props.actions?.hints==='function'?props.actions.hints(props.context??undefined,device.value):[])
const hints=computed(()=>availableHints.value.slice(0,limit.value))
function keys(hint){return (hint.command??'').split('+').map(part=>part.trim()).map(part=>({label:part==='Delete'?'Canc':part,key:hint.input==='keyboard'||['Ctrl','Alt','Shift','Cmd','Meta'].includes(part)}))}
function media(){const fine=queries[0]?.matches??true,coarse=queries[1]?.matches??false;device.value={keyboard:fine||!coarse,pointer:fine||!coarse,touch:coarse}}
function measure(){
  if(disposed||measureFrame!==null)return
  measureFrame=requestAnimationFrame(()=>{
    measureFrame=null
    const panel=element.value?.parentElement
    if(!panel||disposed)return
    const height=panel.clientHeight,width=panel.clientWidth
    if(size.value.height!==height||size.value.width!==width)size.value={height,width}
  })
}
function observe(){observer?.disconnect();if(element.value?.parentElement){if(typeof ResizeObserver==='function'){observer=new ResizeObserver(measure);observer.observe(element.value.parentElement)}measure()}}
onMounted(()=>{if(typeof window.matchMedia==='function'){queries=[window.matchMedia('(any-pointer: fine)'),window.matchMedia('(any-pointer: coarse)')];for(const q of queries)q.addEventListener('change',media);media()}observe()})
watch(element,observe)
onBeforeUnmount(()=>{disposed=true;if(measureFrame!==null)cancelAnimationFrame(measureFrame);observer?.disconnect();for(const q of queries)q.removeEventListener('change',media)})
</script>
<template>
  <aside data-myvue-root v-if="visible" ref="element" class="my-quick-help shrink-0 border-t border-my-border bg-my-surface-alt px-3 py-1.5 text-my-text" :aria-label="title" :data-expanded="expanded" :data-instance="instanceId">
    <div v-if="expanded" class="flex min-h-7 items-center gap-2">
      <i class="fa-regular fa-circle-question my-icon text-xs" aria-hidden="true" /><h2 class="min-w-0 flex-1 truncate text-xs font-medium" :title="limit?title:availableHints[0]?.description??title"><span :class="!limit&&availableHints.length?'sr-only':''">{{ title }}</span><span v-if="!limit&&availableHints.length">{{ availableHints[0].command ? availableHints[0].command+' · ' : '' }}{{ availableHints[0].description }}</span></h2>
      <button ref="toggleButton" type="button" class="my-quick-help-toggle inline-flex h-7 w-7 shrink-0 items-center justify-center rounded hover:bg-my-surface-hover focus-visible:outline focus-visible:outline-my-focus" :aria-controls="contentId" :aria-expanded="true" :aria-label="'Riduci '+title" :title="'Riduci '+title" @click="toggle"><i class="fa-solid fa-minus my-icon text-xs" aria-hidden="true" /></button>
    </div>
    <button v-else ref="toggleButton" type="button" class="my-quick-help-toggle inline-flex h-7 w-7 items-center justify-center rounded hover:bg-my-surface-hover focus-visible:outline focus-visible:outline-my-focus" :aria-controls="contentId" :aria-expanded="false" :aria-label="'Mostra '+title" :title="'Mostra '+title" @click="toggle"><i class="fa-regular fa-circle-question my-icon text-sm" aria-hidden="true" /></button>
    <div :id="contentId" :hidden="!expanded" class="my-quick-help-content">
      <dl v-if="hints.length" class="grid grid-cols-[max-content_minmax(0,1fr)] items-center gap-x-3 gap-y-1 py-1 text-[11px] leading-5">
        <template v-for="hint in hints" :key="hint.id"><dt class="inline-flex items-center gap-1 whitespace-nowrap text-my-muted"><template v-for="(mode,modeIndex) in hint.alternatives??[hint]" :key="modeIndex"><span v-if="modeIndex" aria-hidden="true">/</span><i v-if="mode.icon" class="fa-solid my-action-icon text-[12px]" :data-tone="mode.tone" :class="mode.icon" :title="hint.description" aria-hidden="true" /><template v-else v-for="(part,index) in keys(mode)" :key="index"><span v-if="index" aria-hidden="true">+</span><kbd v-if="part.key" class="rounded border border-my-border-strong bg-my-surface px-1 font-sans text-[10px] leading-4 text-my-text">{{ part.label }}</kbd><span v-else>{{ part.label }}</span></template></template><span v-if="hint.alternatives?.some(mode=>mode.icon)" class="sr-only">Pulsante nella barra delle azioni</span></dt><dd class="min-w-0 truncate" :title="hint.description">{{ hint.description }}</dd></template>
      </dl>
      <p v-else-if="limit" class="py-1 text-[11px] text-my-muted">Nessun suggerimento disponibile per questa selezione.</p>
    </div>
  </aside>
</template>
<style scoped>
.my-quick-help { max-height:max(2.5rem,45%); overflow:hidden; }
.my-quick-help[data-expanded="false"] { align-self:flex-end; max-height:none; border-top:0; background:transparent; padding:.25rem .5rem; }
.my-quick-help-content { min-height:0; overflow:auto; }
@media (pointer:coarse) { .my-quick-help { max-height:max(3.5rem,45%); } .my-quick-help-toggle { min-width:2.75rem; min-height:2.75rem; } }
</style>
