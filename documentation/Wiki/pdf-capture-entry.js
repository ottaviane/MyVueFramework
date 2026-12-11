/* File: documentation/Wiki/pdf-capture-entry.js — 0.2.0 — 2026-12-08.
 * Fixture documentale compilata, Inertia nativa e componenti/adapter readonly esistenti.
 * Nessun endpoint HOST, identità reale o renderer alternativo. Solo build documentale locale.
 */
import {createApp,ref,h,nextTick,provide} from 'vue'
import {createInertiaApp} from '@inertiajs/vue3'
import Example from '../../resources/js/Wiki/Documentation/MyWikiExample.vue'
import Isolated from '../../resources/js/Wiki/Documentation/Examples/IsolatedScenarios.vue'
import MyModalContainer from '../../resources/js/Modal/MyModalContainer.vue'
import MyAlertContainer from '../../resources/js/Alert/MyAlertContainer.vue'
import MyDocumentViewerContainer from '../../resources/js/DocumentViewer/MyDocumentViewerContainer.vue'
import registry from './examples.json'
import {applyScopedTheme,themeCatalog} from '../../resources/js/Theme/catalog.js'
applyScopedTheme(themeCatalog.themes.find(t=>t.id===themeCatalog.default),'normal')
const example=ref(null),configuration=ref({}),query=new URL(location.href).searchParams
window.exampleRegistry=registry
window.showExample=async(key,props={})=>{if(!registry.examples[key])throw new Error('Esempio non registrato');example.value=null;window.scrollTo(0,0);await nextTick();configuration.value=props;example.value=key;await nextTick()}
const allowed=['MyMail','MyUsers','MyLayout','MyConfig','MyGroups','ApplicationDesign','MyWiki','MyAuth','MySession','MyLogin']
const Main={setup(){provide('myvue.wiki.examples',{frameUrl:location.pathname+'?frame=1'});return ()=>query.get('frame')==='1'&&allowed.includes(query.get('example'))?h(Isolated,{exampleName:query.get('example')}):h('main',{'data-myvue-root':''},[example.value?h(Example,{key:example.value+JSON.stringify(configuration.value),exampleKey:example.value,configuration:configuration.value}):h('p','Fixture documentale pronta'),h(MyModalContainer),h(MyAlertContainer),h(MyDocumentViewerContainer)])}}
createInertiaApp({id:'app',page:{component:'PdfCapture',props:{auth:{user:{id:'fixture',name:'Utente documentale',email:'demo@example.invalid'}},myvueContext:{version:1,providers:[]},myvueGroups:{uuids:[],isAdmin:false,isDeveloper:false}},url:location.pathname,version:null},resolve:()=>Main,progress:false,setup:({el,App,props,plugin})=>createApp({render:()=>h(App,props)}).use(plugin).mount(el)})
