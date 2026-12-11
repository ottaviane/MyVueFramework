<!-- File: Wiki/Documentation/Examples/MyWikiScenarios.vue — 0.3.0 — 2026-12-08.
Composizioni documentali compilate di componenti originali. Dati fittizi, nessuna rete HOST.
Non è un nuovo playground: controlli, codice/eventi appartengono a MyWikiExample/DemoPlayground. -->
<script setup>
import {ref,computed,reactive,onMounted,onBeforeUnmount,inject,useId,watch,defineAsyncComponent} from 'vue'
import MyIcon from '../../../Icon/MyIcon.vue'
import CheckIcon from '../../../Icons/CheckIcon.vue'
import CloseIcon from '../../../Icons/CloseIcon.vue'
import DownloadIcon from '../../../Icons/DownloadIcon.vue'
import EyeIcon from '../../../Icons/EyeIcon.vue'
import PencilIcon from '../../../Icons/PencilIcon.vue'
import TrashIcon from '../../../Icons/TrashIcon.vue'
import UploadIcon from '../../../Icons/UploadIcon.vue'
import MyForm from '../../../Form/MyForm.vue'
import MyModalForm from '../../../Form/MyModalForm.vue'
import MyTable from '../../../Table/MyTable.vue'
import MyAlert from '../../../Alert/MyAlert.vue'
import MyDnD from '../../../DragDrop/MyDnD.vue'
import MyFilePicker from '../../../File/MyFilePicker.vue'
import MyFileDropField from '../../../File/MyFileDropField.vue'
import pdfFixture from '../../../../../documentation/Wiki/pdf-fixtures/technical-sample.pdf?url'
import pdfFixtureMeta from '../../../../../documentation/Wiki/pdf-fixtures/technical-sample.json'
import MyPdfConfigurator from '../../../Pdf/MyPdfConfigurator.vue'
import MyPdfViewer from '../../../Pdf/MyPdfViewer.vue'
import MyInputAutocomplete from '../../../UI/MyInputAutocomplete.vue'
import MyMenu from '../../../Navigation/MyMenu.vue'
import MyPages from '../../../Navigation/MyPages.vue'
import MyButton from '../../../UI/MyButton.vue'
import MyLabel from '../../../Label/MyLabel.vue'
import MyCard from '../../../UI/MyCard.vue'
import MyPanel from '../../../UI/MyPanel.vue'
import MyToolbar from '../../../UI/MyToolbar.vue'
import MyInput from '../../../UI/MyInput.vue'
import MySmartSelect from '../../../Input/MySmartSelect.vue'
import MyTree from '../../../UI/MyTree.vue'
import MySplit from '../../../UI/MySplit.vue'
import MyQuickHelp from '../../../UI/MyQuickHelp.vue'
import MyContextMenu from '../../../UI/MyContextMenu.vue'
import Dropdown from '../../../Layout/Dropdown.vue'
import NavLink from '../../../Layout/NavLink.vue'
import ResponsiveNavLink from '../../../Layout/ResponsiveNavLink.vue'
import DropdownLink from '../../../Layout/DropdownLink.vue'
import ApplicationLogo from '../../../Layout/ApplicationLogo.vue'
import MyFileUploader from '../../../File/MyFileUploader.vue'
import {createActionCatalog} from '../../../UI/actionCatalog.js'
import {useMyModal} from '../../../Modal/useMyModal.js'
import {useMyDocumentViewer} from '../../../DocumentViewer/useMyDocumentViewer.js'
import MyBusy from '../../../Busy/MyBusy.js'
import {MyDataApp} from '../../../Data/MyDataApp.js'
import MyEvents from '../../../Events/MyEvents.js'
import {contextValue} from '../../../Inertia/useMyInertia.js'
import MyTheme from '../../../Theme/MyTheme.js'
import {themeCatalog,themeVariables,themeProfiles} from '../../../Theme/catalog.js'
import {isolatedNames} from './scenarios.js'
const props=defineProps({name:String,values:{type:Object,default:()=>({})}}),emit=defineEmits(['report'])
const host=inject('myvue.wiki.examples',null),id=useId(),frame=ref(null),value=ref(''),selected=ref(null),expanded=reactive(new Set(['root'])),message=ref('Pronto'),menu=reactive({open:false,x:0,y:0}),operation=ref(null),progress=ref(0)
const modal=useMyModal(),viewer=useMyDocumentViewer(),isolated=computed(()=>isolatedNames.has(props.name))
const formOpen=ref(false),rows=[{id:1,name:'Vue'},{id:2,name:'Laravel'}],columns=[{key:'name',label:'Tecnologia'}]
const options=[{id:'vue',label:'Vue'},{id:'laravel',label:'Laravel'},{id:'inertia',label:'Inertia'}]
const nodes=[{id:'root',label:'Manuale',hasChildren:true},{id:'chapter',parentId:'root',label:'Capitolo',hasChildren:true},{id:'paragraph',parentId:'chapter',label:'Paragrafo'},{id:'shared-position',parentId:'root',label:'Seconda posizione'}]
const actions=createActionCatalog([{id:'save',label:'Salva esempio',shortcut:'Ctrl+S',icon:'fa-floppy-disk',run:()=>report('save')},{id:'copy',label:'Copia riferimento',icon:'fa-copy',run:()=>report('copy-reference')}],()=>({}))
const report=(name,payload=null)=>{message.value=name+(payload==null?'':': '+(typeof payload==='object'?String(payload.message??''):String(payload)).slice(0,256));emit('report',{name,payload})}
const themeStyle=computed(()=>({...themeVariables(themeCatalog.themes.find(t=>t.id===props.values.theme)??themeCatalog.themes[0]),...Object.fromEntries(Object.entries(themeProfiles.find(p=>p.id===(props.values.profile??'normal'))?.tokens??{}).map(([k,v])=>['--my-'+k,v]))}))
const demoData={counter:null}
const pdfUrl=['MyPdfViewer','MyPdfConfigurator'].includes(props.name)?pdfFixture:null
let timer=null,blobUrl=null,unsubscribe=null,ownedViewer=false
const ownScope='wiki.example.'+id.replace(/[^\w]/g,'')
const dataKey='wiki.examples.counter'
if(props.name==='MyDataApp'){MyDataApp.init({items:{[dataKey]:{default:0,storage:'memory',scope:'user'}}});demoData.counter=MyDataApp.use(dataKey)}
if(props.name==='MyEvents')unsubscribe=MyEvents.on(ownScope+':hello',data=>report('evento ricevuto',data))
function startBusy(){if(operation.value)return;progress.value=0;operation.value=MyBusy.begin({scope:ownScope,action:'work',mode:props.values.silent?'silent':'normal',message:'Operazione dimostrativa locale…'});timer=setInterval(()=>{progress.value+=20;operation.value?.update(progress.value);if(progress.value>=100){clearInterval(timer);operation.value?.finish('completed');operation.value=null;report('completed')}},250)}
function cancelBusy(){clearInterval(timer);operation.value?.finish('cancelled');operation.value=null;report('cancelled')}
async function openModal(){const ok=await modal.confirm({title:'Conferma esempio',message:'Nessun dato reale sarà modificato.',showCancel:true});report(ok?'confirmed':'cancelled')}
function showDocument(){if(!blobUrl){const canvas=document.createElement('canvas');canvas.width=600;canvas.height=250;const c=canvas.getContext('2d');c.fillStyle='white';c.fillRect(0,0,600,250);c.fillStyle='black';c.font='28px sans-serif';c.fillText('Documento dimostrativo locale',30,100);blobUrl=canvas.toDataURL('image/png')}ownedViewer=viewer.open({title:'Documento locale',url:blobUrl,mime:'image/png',allowDownload:false});report('viewer.open')}

const frameUrl=computed(()=>{if(!host?.frameUrl)return null;const url=new URL(host.frameUrl,location.href);url.searchParams.set('example',props.name);return url.href})
function sendFrame(){if(frame.value?.contentWindow&&frameUrl.value)frame.value.contentWindow.postMessage({type:'mywiki-example-controls',name:props.name,values:JSON.parse(JSON.stringify(props.values)),theme:{id:MyTheme.get().id,profile:MyTheme.state.profile}},new URL(frameUrl.value).origin)}
watch(()=>props.values,sendFrame,{deep:true})
watch([()=>MyTheme.state.active,()=>MyTheme.state.profile],sendFrame)
function frameReady(e){if(frameUrl.value&&e.source===frame.value?.contentWindow&&e.origin===new URL(frameUrl.value).origin&&e.data?.type==='mywiki-example-ready'&&e.data.name===props.name)sendFrame()}
onMounted(()=>window.addEventListener('message',frameReady))
onBeforeUnmount(()=>{window.removeEventListener('message',frameReady);clearInterval(timer);operation.value?.finish('cancelled');unsubscribe?.();if(ownedViewer&&viewer.state.url===blobUrl)viewer.close();if(blobUrl)URL.revokeObjectURL(blobUrl);if(demoData.counter)MyDataApp.remove(dataKey)})
</script>
<template>
 <div class="wiki-scenario" @click.capture="e=>{if(e.target.closest('a')){e.preventDefault();e.stopPropagation();report('navigazione locale osservata')}}">
  <template v-if="isolated"><p>Originale in contesto isolato · fixture in memoria · nessun endpoint HOST.</p><iframe v-if="frameUrl" ref="frame" :src="frameUrl" :title="'Esempio isolato '+name" class="wiki-example-frame" sandbox="allow-scripts allow-same-origin" @load="sendFrame" /><p v-else>Il wrapper HOST può fornire il frame documentale tramite <code>myvue.wiki.examples.frameUrl</code>. Il codice di integrazione è disponibile sotto.</p></template>
  <MyForm v-else-if="name==='MyForm'" title="Scheda dimostrativa" v-bind="values" @save="report('save locale')" @cancel="report('cancel locale')"><MyInput v-model="value" label="Nome dimostrativo" /></MyForm>
  <template v-else-if="name==='MyModalForm'"><MyButton @click="formOpen=true">Apri scheda</MyButton><MyModalForm v-model="formOpen" title="Scheda dimostrativa" @save="report('save locale');formOpen=false"><MyInput v-model="value" label="Nome dimostrativo" /></MyModalForm></template>
  <MyTable v-else-if="name==='MyTable'" :rows="rows" :columns="columns" v-bind="values" @row-click="report('row-click')" />
  <MyAlert v-else-if="name==='MyAlert'" v-bind="values" title="Operazione locale" message="Dati dimostrativi, nessuna scrittura HOST." @close="report('close')" />
  <MyDnD v-else-if="name==='MyDnD'" drop-mode="data" :draggable="true" :drag-data="{id:'demo'}" @dropped="report('dropped')"><p class="p-4">Trascina questo elemento dimostrativo.</p></MyDnD>
  <MyFilePicker v-else-if="name==='MyFilePicker'" caption="Selezione locale senza invio" @file_selected="report('file_selected (metadati non registrati)')" />
  <MyFileDropField v-else-if="name==='MyFileDropField'" title="Acquisizione locale senza invio" @dropped="report('dropped (metadati non registrati)')" />
  <MyPdfConfigurator v-else-if="name==='MyPdfConfigurator'" style="height:760px;width:100%" :initial-overrides="{title:'Relazione dimostrativa'}" :generate-preview="async()=>({url:pdfUrl,downloadUrl:pdfUrl,pages:pdfFixtureMeta.pages,bytes:pdfFixtureMeta.bytes,sha256:pdfFixtureMeta.sha256,expiresAt:Date.now()+600000})" :download-artifact="async()=>report('download fixture osservato')" />
  <MyPdfViewer v-else-if="name==='MyPdfViewer'" :src="pdfUrl" title="PDF compilato locale" height="280px" />
  <MyInputAutocomplete v-else-if="name==='MyInputAutocomplete'" v-model="value" :items="['Vue','Laravel','Inertia']" v-bind="values" @select="report('select')" />
  <MyLabel v-else-if="name==='MyLabel'" v-bind="values" :copy-text="value||'Testo dimostrativo'" success-message="Testo copiato" error-message="Copia richiede contesto sicuro e permessi browser" @copied="report('copied')" @copy-error="report('clipboard non disponibile')">Testo dimostrativo copiabile</MyLabel>
  <MyCard v-else-if="name==='MyCard'" v-bind="values" @click="report('click scheda')"><h4>Scheda originale</h4><p>Seleziona, disabilita e modifica il padding.</p></MyCard>
  <MyPanel v-else-if="name==='MyPanel'" v-bind="values"><p>Corpo del pannello originale.</p><template #footer>Footer tramite slot</template></MyPanel>
  <MyToolbar v-else-if="name==='MyToolbar'"><template #left><MyButton @click="report('save')">Salva</MyButton><MyButton variant="ghost" @click="report('cancel')">Annulla</MyButton></template><template #right>3 elementi</template></MyToolbar>
  <MyInput v-else-if="name==='MyInput'" v-model="value" v-bind="values" @update:model-value="report('update:modelValue',$event)" />
  <template v-else-if="name==='MySmartSelect'"><MySmartSelect v-model="value" v-bind="values" :options="options" @selected="report('selected',$event.id)" @cleared="report('cleared')" /><output>Valore: {{ value||'nessuno' }}</output></template>
  <MyTree v-else-if="name==='MyTree'" v-bind="values" :nodes="nodes" :expanded="expanded" :selected="selected" @toggle="node=>{expanded.has(node.id)?expanded.delete(node.id):expanded.add(node.id);report('toggle',node.id)}" @select="node=>{selected=node.id;report('select',node.id)}" />
  <div v-else-if="name==='MySplit'" style="height:260px;width:100%;min-width:0"><MySplit v-bind="values" :persistent="false" :min-first-size="60" :min-second-size="60" @resize="report('resize')"><template #first><MyPanel title="Indice">Primo pannello</MyPanel></template><template #second><MyPanel title="Documento">Secondo pannello</MyPanel></template></MySplit></div>
  <MyQuickHelp v-else-if="name==='MyQuickHelp'" :instance-id="ownScope" :persistent="false" :actions="actions" v-bind="values" @toggled="report('toggled',$event.expanded)" />
  <template v-else-if="name==='MyContextMenu'"><MyButton @click="e=>Object.assign(menu,{open:true,x:e.clientX,y:e.clientY})">Apri menu contestuale</MyButton><MyContextMenu :open="menu.open" :position="{x:menu.x,y:menu.y}" :actions="actions.list()" @close="menu.open=false" @action="id=>{actions.execute(id);menu.open=false}" /></template>
  <MyButton v-else-if="name==='MyModal'" @click="openModal">Apri conferma originale</MyButton>
  <MyButton v-else-if="name==='MyDocumentViewer'" @click="showDocument">Apri documento locale</MyButton>
  <MyFileUploader v-else-if="name==='MyFileUploader'" url="/mywiki-example-disabled" :enabled="false" caption="Nessun invio nella guida" />
  <section v-else-if="name==='MyTheme'" :style="themeStyle" class="wiki-local-theme"><MyButton>Anteprima locale</MyButton><MyCard>Palette e geometria applicate soltanto a questa superficie.</MyCard></section>
  <template v-else-if="name==='MyBusy'"><MyButton :disabled="!!operation" @click="startBusy">Avvia operazione locale</MyButton><MyButton :disabled="!operation" variant="ghost" @click="cancelBusy">Annulla</MyButton><progress :value="progress" max="100" /><output>{{ progress }}%</output></template>
  <template v-else-if="name==='MyDataApp'"><MyButton @click="demoData.counter.value++;report('incremento',demoData.counter.value)">Incrementa</MyButton><MyButton variant="ghost" @click="MyDataApp.reset(dataKey);report('reset')">Ripristina</MyButton><output>{{ demoData.counter.value }}</output></template>
  <MyButton v-else-if="name==='MyEvents'" @click="MyEvents.emit(ownScope+':hello',{message:'Ciao'})">Emetti evento locale</MyButton>
  <template v-else-if="name==='MyInertia'"><MyButton @click="report('contextValue',contextValue({app:{title:'Esempio'}},'app').title)">Risolvi proiezione fittizia</MyButton><p>Nessun reload né lettura di identità HOST.</p></template>
  <MyMenu v-else-if="name==='MyMenu'" :resolved-items="[{id:'demo',type:'URL',title:'Pagina dimostrativa',href:'#demo',children:[],active:true,activeBranch:true}]" @navigate="report('navigate')" />
  <MyPages v-else-if="name==='MyPages'" :pages="[{key:'demo',label:'Pagina dimostrativa',action:()=>report('action')} ]" active="demo" @navigate="report('navigate')" />
  <MyIcon v-else-if="name==='MyIcon'" v-bind="values" /><component v-else-if="['CheckIcon','CloseIcon','DownloadIcon','EyeIcon','PencilIcon','TrashIcon','UploadIcon'].includes(name)" :is="{CheckIcon,CloseIcon,DownloadIcon,EyeIcon,PencilIcon,TrashIcon,UploadIcon}[name]" class="h-8 w-8" /><ApplicationLogo v-else-if="name==='ApplicationLogo'" class="h-10 max-w-full" />
  <Dropdown v-else-if="name==='Dropdown'"><template #trigger><MyButton>Apri menu originale</MyButton></template><template #content><button type="button" @click="report('comando menu')">Comando dimostrativo</button></template></Dropdown>
  <component v-else-if="['NavLink','ResponsiveNavLink','DropdownLink'].includes(name)" :is="{NavLink,ResponsiveNavLink,DropdownLink}[name]" href="#esempio" v-bind="values">Pagina dimostrativa</component>
  <p v-else>Esempio non previsto dal registro compilato.</p>
  <p role="status" class="wiki-scenario-result">{{ message }}</p>
 </div>
</template>
<style scoped>
.wiki-scenario{width:100%;min-width:0}.wiki-scenario output{display:block;margin:.5rem 0}.wiki-example-frame{width:100%;height:520px;border:1px solid var(--my-border);border-radius:.4rem;background:var(--my-surface)}.wiki-local-theme{padding:1rem;background:var(--my-surface);color:var(--my-text);display:grid;gap:1rem}.wiki-scenario-result{font-size:.8rem;color:var(--my-text-muted);margin-top:.75rem}
</style>
