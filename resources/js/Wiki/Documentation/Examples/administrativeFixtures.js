/* File: Wiki/Documentation/Examples/administrativeFixtures.js — 0.2.0 — 2026-12-08.
 * Fixture pubbliche anonime per il solo frame documentale. Adapter HTTP chiuso:
 * letture in memoria, scritture rifiutate; non usa fetch/Axios, DB o endpoint reali. */
import {definitions} from '../../../Config/catalog.js'
const group={uuid:'4921c578-e9d8-468c-926e-c67661007872',name:'Redazione dimostrativa',slug:'REDAZIONE',enum_key:'REDAZIONE',path:'/REDAZIONE',parent_uuid:null,position:0,is_system:false,users_count:0,children_count:0}
const themeDefinitions=definitions.filter(d=>['theme.active','theme.badge_color','theme.button_variant'].includes(d.key))
export const configFixture={status:'ready',revision:'demo-revision-1',catalog:'demo-catalog',definitions:themeDefinitions,values:Object.fromEntries(themeDefinitions.map(d=>[d.key,d.default])),baseline:Object.fromEntries(themeDefinitions.map(d=>[d.key,d.default])),sources:Object.fromEntries(themeDefinitions.map(d=>[d.key,'package'])),locked:[],capabilities:{manage:false},consoleAllowed:false}
const appFixture={token:'documentazione-in-memoria',sources:{pages:{classification:'MANAGED',items:{WELCOME:{title:'Benvenuto',component:'Demo/Welcome',route:'demo.welcome',visibility:'AUTH'}}},menus:{classification:'MANAGED',items:{MAIN:[{id:'demo-welcome',title:'Benvenuto',type:'PAGE',page:'WELCOME'}]}},layouts:{classification:'MANAGED',items:{}}},groups:{groups:[group]},routes:[],routeInventory:{routes:[],files:[]},components:[],layouts:[],hostRules:[],branchBindings:{},pageBindings:{},navigation:{},context:{},writeEnabled:false,providers:[],coverage:{scope:'Fixture documentale in memoria',limitations:['Nessuna analisi di sorgenti HOST']}}
export function documentationClient(name) {
 const request=async options=>{
  const url=new URL(options.url,location.origin)
  if(url.origin!==location.origin||!url.pathname.startsWith('/__mywiki_example__/'))throw new Error('Endpoint non ammesso nella documentazione.')
  if(String(options.method??'get').toLowerCase()!=='get')throw {response:{status:403,data:{reason:'esempio-sola-lettura',errorFormat:'myvue.application',message:'La guida non applica modifiche.',resolution:'Usa un ambiente HOST autorizzato per il collaudo delle scritture.'}}}
  if(name==='MyMail')return {data:{ready:false,issues:['Esempio documentale: nessuna configurazione SMTP HOST letta.'],instructions:'La verifica usa una fixture locale. Invio reale non disponibile nella guida.'}}
  if(name==='MyUsers'){const person={id:'fictional-user',label:'Lettrice dimostrativa',fields:{name:'Lettrice dimostrativa',username:'lettrice',email:'reader@example.invalid'},enabled:true,mode:'LOCAL',canManage:false,groups:[],emailVerified:true,twoFactorEnabled:false};const q=(url.searchParams.get('search')??'').toLocaleLowerCase();return {data:{revision:1,page:1,hasMore:false,capabilities:{edit:['name','username','email'],create:false,status:false,delete:false},data:JSON.stringify(person.fields).toLocaleLowerCase().includes(q)?[person]:[]}}}
  if(name==='MyConfig')return {data:structuredClone(configFixture)}
  if(name==='ApplicationDesign')return {data:structuredClone(appFixture)}
  if(name==='MyGroups')return {data:structuredClone(url.pathname.endsWith('/explorer')?{revision:1,groups:[{...group,children_count:1},{...group,uuid:'c5dcf3bd-c5cb-4099-8e44-4a625ef1f521',name:'Documentazione',slug:'DOCUMENTAZIONE',enum_key:'DOCUMENTAZIONE',parent_uuid:group.uuid,path:'/REDAZIONE/DOCUMENTAZIONE',children_count:1},{...group,uuid:'f8a6da8e-710b-413f-b509-98a72a6e8aa1',name:'Manuali',slug:'MANUALI',enum_key:'MANUALI',parent_uuid:'c5dcf3bd-c5cb-4099-8e44-4a625ef1f521',path:'/REDAZIONE/DOCUMENTAZIONE/MANUALI'}],summary:{groups:3,memberships:0,users:0},capabilities:{},userFields:[]}:{revision:1,data:[],page:1,hasMore:false})}
  throw new Error('Fixture non registrata.')
 }
 const client={request,create:()=>client};return client
}
