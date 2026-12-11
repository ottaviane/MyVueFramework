<!-- File: Wiki/Documentation/Examples/IsolatedScenarios.vue — 0.2.1 — 2026-12-08.
Scenari documentali compilati da montare in un realm HOST isolato; componenti e fixture originali.
Nessun dato reale, provider duplicato nell’HOST, scrittura DB o passaggio di codice via messaggio. -->
<script setup>
import {ref,onMounted,onBeforeUnmount,defineAsyncComponent} from 'vue'
import {applyScopedTheme,themeCatalog,themeProfiles} from '../../../Theme/catalog.js'
import {router} from '@inertiajs/vue3'
import {useMyAuth} from '../../../Auth/useMyAuth.js'
import {useMySession} from '../../../Session/useMySession.js'
import MyLogin from '../../../Auth/MyLogin.vue'
import MyLayout from '../../../Layout/MyLayout.vue'
import MyModalContainer from '../../../Modal/MyModalContainer.vue'
import MyAlertContainer from '../../../Alert/MyAlertContainer.vue'
import MyDocumentViewerContainer from '../../../DocumentViewer/MyDocumentViewerContainer.vue'
import {documentationClient} from './administrativeFixtures.js'
import MyBusy from '../../../Busy/MyBusy.js'
import registry from '../../../../../documentation/Wiki/examples.json'
const props=defineProps({exampleName:String})
const username=ref('demo'),password=ref(''),loginResult=ref('Nessuna richiesta inviata'),auth=useMyAuth(),session=useMySession({observeOnly:true,autoStart:false})
const values=ref({}),http=documentationClient(props.exampleName),base='/__mywiki_example__/'+props.exampleName
const Mail=defineAsyncComponent(()=>import('../../../Mail/MyMail.vue'))
const Users=defineAsyncComponent(()=>import('../../../Users/MyUsers.vue'))
const Config=defineAsyncComponent(()=>import('../../../Config/MyConfig.vue'))
const Groups=defineAsyncComponent(()=>import('../../../Groups/MyGroups.vue'))
const Design=defineAsyncComponent(()=>import('../../../ApplicationDesign/ApplicationDesign.vue'))
const Wiki=defineAsyncComponent(()=>import('../../../Wiki/MyWiki.vue'))
const localGuide={book:{uuid:'4efab376-04d6-4f66-91cc-13adc3bb1705',title:'Opera dimostrativa'},nodes:{a:{title:'Un unico documento',content:{schema_version:'1.0.0',editor_schema:'mywiki-prosemirror-1',document:{type:'doc',content:[{type:'paragraph',attrs:{id:'e3b5cac5-a2d9-4ff5-b305-f7a1be55e5ca'},content:[{type:'text',text:'MyWiki originale, opera fittizia in memoria.'}]}]}}}},positions:[{uuid:'461b74fd-1e1d-4475-bfae-35a5a03803be',node_uuid:'a',parent_uuid:null,kind:'content'}]}
function receive(e){
 if(e.source!==window.parent||e.origin!==location.origin||e.data?.type!=='mywiki-example-controls'||e.data.name!==props.exampleName)return
 const d=Object.values(registry.examples).find(d=>d.component===props.exampleName)
 values.value=Object.fromEntries(Object.entries(e.data.values??{}).filter(([k,v])=>d?.props[k]&&(d.props[k].type==='boolean'?typeof v==='boolean':d.props[k].type==='enum'?d.props[k].values.includes(v):typeof v==='string'&&v.length<=256)))
 const theme=themeCatalog.themes.find(t=>t.id===e.data.theme?.id),profile=themeProfiles.find(p=>p.id===e.data.theme?.profile)
 if(theme&&profile)applyScopedTheme(theme,profile.id)
}

function stopNavigation(e){const a=e.target.closest('a,button');if(a&&(a.tagName==='A'||/logout|esci|profilo/i.test(a.textContent))){e.preventDefault();e.stopPropagation()}}
let off
onMounted(()=>{MyBusy.init();off=router.on('before',e=>e.preventDefault());window.addEventListener('message',receive);if(window.parent!==window)window.parent.postMessage({type:'mywiki-example-ready',name:props.exampleName},location.origin)})
onBeforeUnmount(()=>{off?.();window.removeEventListener('message',receive)})
</script>
<template>
 <section data-myvue-root class="h-screen min-h-0 overflow-auto bg-my-surface text-my-text" @click.capture="stopNavigation">
  <MyLayout v-if="exampleName==='MyLayout'" app-name="Applicazione dimostrativa" :debug="true" :manage-session="false" :show-admin="false" :show-session-timeout="false" :fixed-layout="false" :menu="[]" :user-menu="[]" :route-resolver="name=>name?'#esempio':{current:()=>false}" v-bind="values"><template #header>Layout originale</template><p class="p-4">Contenuto fittizio. Sessione e navigazione reale disattivate.</p></MyLayout>
  <template v-else><p class="p-2 text-sm">Esempio isolato · dati in memoria · nessuna scrittura HOST</p><div style="height:calc(100vh - 45px);min-height:0" data-admin-workspace="true"><section v-if="exampleName==='MyAuth'" class="p-4"><h1>MyAuth · proiezione fittizia</h1><p>Autenticato: {{ auth.isAuthenticated.value }}</p><p>Identità dimostrativa: {{ auth.username.value }}</p><p>Nessun login, logout o richiesta HOST viene eseguito.</p></section><section v-else-if="exampleName==='MySession'" class="p-4"><h1>MySession · osservatore originale</h1><p>Residuo: {{ session.formattedExpiresIn.value }}</p><p>Polling non avviato. Nessuna scadenza reale simulata come risposta Laravel.</p></section><section v-else-if="exampleName==='MyLogin'" @submit.capture.prevent.stop="password='';loginResult='Submit osservato: nessuna autenticazione reale'"><MyLogin v-model:username="username" v-model:password="password" :capabilities="{loginIdentifier:'both'}" app-name="Esempio isolato" @submit="password='';loginResult='Submit osservato: nessuna richiesta inviata'" /><p>{{ loginResult }}</p></section><Mail v-else-if="exampleName==='MyMail'" :endpoints="{checkUrl:base+'/check',testUrl:base+'/test'}" :http-client="http" /><Users v-else-if="exampleName==='MyUsers'" :endpoints="{baseUrl:base}" :http-client="http" /><Config v-else-if="exampleName==='MyConfig'" :readonly="true" :endpoints="{adminUrl:base}" :http-client="http" /><Groups v-else-if="exampleName==='MyGroups'" :endpoints="{baseUrl:base}" :http-client="http" /><Design v-else-if="exampleName==='ApplicationDesign'" :endpoints="{baseUrl:base}" :http-client="http" /><Wiki v-else-if="exampleName==='MyWiki'" contract="library-json-v1" :guide="localGuide" preferences-key="wiki.example.book" /></div><MyModalContainer /><MyAlertContainer /><MyDocumentViewerContainer /></template>
 </section>
</template>
