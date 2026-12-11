/* File: Wiki/Documentation/Examples/scenarios.js — 0.3.0 — 2026-12-08.
 * Descrittori compilati degli esempi di dominio; nessun import/template dal JSON.
 * Codice di uso originale; fixture e renderer sono separati dal codice da copiare. */
export const scenarioNames=['MyPdfConfigurator','MyMail', 'MyIcon', 'CheckIcon', 'CloseIcon', 'DownloadIcon', 'EyeIcon', 'PencilIcon', 'TrashIcon', 'UploadIcon','MyUsers','MyAuth','MySession','MyLogin','MyMenu','MyPages','MyForm','MyModalForm','MyTable','MyAlert','MyDnD','MyFilePicker','MyFileDropField','MyPdfViewer','MyInputAutocomplete','MyLabel','MyCard','MyPanel','MyToolbar','MyInput','MySmartSelect','MyTree','MySplit','MyQuickHelp','MyContextMenu','MyModal','MyDocumentViewer','MyFileUploader','MyTheme','MyBusy','MyDataApp','MyEvents','MyInertia','MyConfig','MyGroups','MyLayout','MyWiki','ApplicationDesign','ApplicationLogo','Dropdown','NavLink','ResponsiveNavLink','DropdownLink']
export const isolatedNames=new Set(['MyMail','MyUsers','MyLayout','MyConfig','MyGroups','ApplicationDesign','MyWiki','MyAuth','MySession','MyLogin'])
const paths={MyPdfConfigurator:'Pdf',CheckIcon:'Icons',CloseIcon:'Icons',DownloadIcon:'Icons',EyeIcon:'Icons',PencilIcon:'Icons',TrashIcon:'Icons',UploadIcon:'Icons',MyIcon:'Icon',MyMail:'Mail',MyUsers:'Users',MyForm:'Form',MyModalForm:'Form',MyTable:'Table',MyAlert:'Alert',MyDnD:'DragDrop',MyFilePicker:'File',MyFileDropField:'File',MyPdfViewer:'Pdf',MyLabel:'Label',MySmartSelect:'Input',MyModal:'Modal',MyDocumentViewer:'DocumentViewer',MyFileUploader:'File',MyTheme:'Theme',MyLayout:'Layout',MyGroups:'Groups',MyConfig:'Config',MyWiki:'Wiki',ApplicationDesign:'ApplicationDesign',ApplicationLogo:'Layout',Dropdown:'Layout',DropdownLink:'Layout',NavLink:'Layout',ResponsiveNavLink:'Layout'}
const literal=v=>JSON.stringify(v).replaceAll('<','\\u003c')
export function scenarioCode(name,p={}) {
 const attrs=Object.entries(p).map(([k,v])=>` :${k}='${literal(v).replaceAll("'",'&#39;')}'`).join('')
 const tags={MyLabel:'Testo copiabile',MyCard:'<h4>Scheda originale</h4><p>Seleziona, disabilita e modifica il padding.</p>',MyPanel:'<p>Corpo del pannello originale.</p><template #footer>Footer tramite slot</template>',MyToolbar:'<template #left><MyButton>Salva</MyButton><MyButton variant="ghost">Annulla</MyButton></template><template #right>3 elementi</template>',MySplit:'<template #first>Indice</template><template #second>Documento</template>',MyTree:'',MyQuickHelp:'',MySmartSelect:'',MyInput:'',MyWiki:''}
 const special={
 MyPdfConfigurator:`<MyPdfConfigurator :generate-preview="generatePreview" :download-artifact="downloadArtifact" />\n<!-- Callback HOST: autorizzazione, profilo e artefatto effettivo; nessun renderer nel componente. -->`,
 MyMail:`<MyMail :endpoints="{checkUrl:checkUrl,testUrl:testUrl}" :http-client="http" />
<!-- Endpoint autorizzati e client Axios HOST; ogni invio reale richiede conferma. -->`,
 MyUsers:`<MyUsers :endpoints="{baseUrl:usersUrl}" :http-client="http" />
<!-- usersUrl e http provengono dall’HOST; Laravel verifica le autorizzazioni. -->`,
 MyAuth:`import { useMyAuth } from '@MyVueFramework/Auth/useMyAuth.js'
const auth = useMyAuth()
// Computed Inertia, nessuna copia dell’identità:
const authenticated = auth.isAuthenticated
// Non interpretare logout() === true come successo: osserva onLogoutSuccess.`,
 MySession:`import { useMySession } from '@MyVueFramework/Session/useMySession.js'
const session = useMySession({ observeOnly: true, autoStart: false })
// Riusa il monitor del layout: non avviare un secondo polling.
const remaining = session.formattedExpiresIn`,
 MyLogin:`<MyLogin v-model:username="username" v-model:password="password" @submit="submit" />
<!-- Il wrapper delega a MyAuth e pulisce la password in finally; nessun selettore provider. -->`,
 MyMenu:`<MyMenu :resolved-items="[{id:'demo',type:'URL',title:'Pagina',href:'#demo',children:[],active:true,activeBranch:true}]" @navigate="observe" />`,
 MyPages:`<MyPages :pages="[{key:'demo',label:'Pagina',action:()=>{}}]" active="demo" />`,

 MyContextMenu:`<MyContextMenu :open="open" :position="{x:100,y:100}" :actions="actions.list()" @action="id => actions.execute(id)" @close="open=false" />`,
 MyForm:`<MyForm title="Scheda dimostrativa" @save="save" @cancel="cancel"><MyInput v-model="value" label="Nome" /></MyForm>
<!-- save e cancel sono callback HOST, non invii HTTP automatici. -->`,
 MyModalForm:`<MyModalForm v-model="open" title="Scheda dimostrativa" @save="save"><MyInput v-model="value" label="Nome" /></MyModalForm>`,
 MyTable:`<MyTable :rows="[{id:1,name:'Vue'},{id:2,name:'Laravel'}]" :columns="[{key:'name',label:'Tecnologia'}]" />`,
 MyAlert:`<MyAlert type="good" title="Operazione locale" message="Dati dimostrativi, nessuna scrittura HOST." />`,
 MyDnD:`<MyDnD drop-mode="data" :draggable="true" :drag-data="{id:'demo'}">Trascina un elemento dimostrativo</MyDnD>`,
 MyFilePicker:`<MyFilePicker caption="Seleziona un file locale" @file_selected="observeSelection" />
<!-- Nessun invio remoto: l’HOST decide come usare la selezione. -->`,
 MyFileDropField:`<MyFileDropField title="Acquisizione locale" @dropped="observeSelection" />
<!-- Acquisizione senza upload automatico. -->`,
 MyPdfViewer:`<MyPdfViewer src="/documenti/autorizzati/esempio.pdf" title="Documento dimostrativo" />`,

 MyBusy:`import MyBusy from '@MyVueFramework/Busy/MyBusy.js'\nconst operation = MyBusy.begin({ scope: 'demo', action: 'work', mode: ${literal(p.silent?'silent':'normal')}, message: 'Elaborazione…' })\noperation?.update(50)\n// Alla conclusione del tuo lavoro, anche in caso di errore:\noperation?.finish('completed')`,
 MyDataApp:`import { MyDataApp } from '@MyVueFramework/Data/MyDataApp.js'\n// Il contesto app/utente è già inizializzato dal bootstrap HOST.\nMyDataApp.init({ items: { 'demo.counter': { default: 0, storage: 'memory', scope: 'user' } } })\nconst counter = MyDataApp.use('demo.counter')\ncounter.value += 1`,
 MyEvents:`import MyEvents from '@MyVueFramework/Events/MyEvents.js'\nconst stop = MyEvents.on('demo:hello', value => console.log(value))\nMyEvents.emit('demo:hello', { message: 'Ciao' })\nstop() // cleanup allo smontaggio`,
 MyInertia:`import { contextValue } from '@MyVueFramework/Inertia/useMyInertia.js'\n// Dati dimostrativi; in una pagina usa useMyInertia('app').\nconst props = { app: { title: 'Esempio' } }\nconst app = contextValue(props, 'app')`,
 MyTheme:`import { themeCatalog, themeVariables, themeProfiles } from '@MyVueFramework/Theme/catalog.js'\nconst theme = themeCatalog.themes.find(t => t.id === ${literal(p.theme??'classic')})\nconst profile = themeProfiles.find(p => p.id === ${literal(p.profile??'normal')})\nconst style = { ...themeVariables(theme), ...Object.fromEntries(Object.entries(profile.tokens).map(([k,v]) => ['--my-'+k,v])) }\n// <section :style="style"><MyButton>Anteprima locale</MyButton></section>`,
 MyModal:`import { useMyModal } from '@MyVueFramework/Modal/useMyModal.js'\nconst modal = useMyModal()\nconst confirmed = await modal.confirm({ title: 'Conferma esempio', message: 'Nessun dato reale sarà modificato.', showCancel: true })`,
 MyDocumentViewer:`import { useMyDocumentViewer } from '@MyVueFramework/DocumentViewer/useMyDocumentViewer.js'\nconst viewer = useMyDocumentViewer()\n// URL affidabile autorizzato dall’HOST.\nviewer.open({ title: 'Documento', url: '/documenti/preview', mime: 'image/png', allowDownload: false })`,
 MyConfig:`import MyConfig from '@MyVueFramework/Config/MyConfig.js'\nconst value = MyConfig.resolve('layout.show_session_timeout')\nconst source = MyConfig.explain('layout.show_session_timeout')\n// Pagina amministrativa: <MyConfig :endpoints="{ adminUrl: '/myvue/config/admin' }" />\n// Endpoint e Gate devono essere predisposti dall’HOST.`,
 MyGroups:`<MyGroups :endpoints="{ baseUrl: '/myvue/groups' }" />\n<!-- Il backend autorizza ogni operazione. Nessuna eredità di appartenenze. -->`,
 ApplicationDesign:`<ApplicationDesign :endpoints="{ baseUrl: '/myvue/application-design' }" />\n<!-- Confronto/preparazione web; applicazione protetta dalla CLI. -->`,
 MyLayout:`<MyLayout app-name="Applicazione" :debug="true" :manage-session="false" :fixed-layout="false">\n  <template #header>Pagina dimostrativa</template>\n  <p>Contenuto applicativo</p>\n</MyLayout>\n<!-- manageSession=false solo per anteprima; il bootstrap HOST gestisce l’integrazione reale. -->`,
 MyFileUploader:`<MyFileUploader url="/upload-autorizzato" :enabled="false" caption="Acquisizione dimostrativa disattivata" />\n<!-- La guida non invia file. L’HOST deve fornire endpoint autorizzato e validazione. -->`,
 MyWiki:`<MyWiki contract="library-json-v1" :guide="guide" preferences-key="docs.example" />\n<!-- guide: indice e caricatore chiusi; nessun DB richiesto per la consultazione. -->`,
 Dropdown:`<Dropdown><template #trigger><MyButton>Apri menu</MyButton></template><template #content><button type="button">Comando locale</button></template></Dropdown>`,
 NavLink:`<NavLink href="#esempio" :active="true" @click.prevent>Pagina corrente</NavLink>`,
 ResponsiveNavLink:`<ResponsiveNavLink href="#esempio" :active="true" @click.prevent>Pagina corrente</ResponsiveNavLink>`,
 DropdownLink:`<DropdownLink href="#esempio" @click.prevent>Voce del menu</DropdownLink>`,
 }
 if(special[name])return special[name]
 const extra=['CheckIcon','CloseIcon','DownloadIcon','EyeIcon','PencilIcon','TrashIcon','UploadIcon'].includes(name)?` class="h-8 w-8"`:name==='MyInputAutocomplete'?` v-model="value" :items="['Vue','Laravel','Inertia']"`:name==='MyTree'?` :nodes="nodes" :expanded="expanded" :selected="selected" @toggle="node => expanded.has(node.id) ? expanded.delete(node.id) : expanded.add(node.id)" @select="node => selected = node.id"`:name==='MySmartSelect'?` v-model="value" :options="[{id:'vue',label:'Vue'},{id:'laravel',label:'Laravel'}]"`:name==='MyInput'?` v-model="value"`:name==='MyQuickHelp'?` instance-id="demo.help" :persistent="false" :actions="actions"`:''
 const setup=name==='MyTree'?`import { ref, reactive } from 'vue'\nconst expanded = reactive(new Set(['root']))\nconst selected = ref(null)\nconst nodes = [{id:'root',label:'Manuale',hasChildren:true},{id:'chapter',parentId:'root',label:'Capitolo',hasChildren:true},{id:'paragraph',parentId:'chapter',label:'Paragrafo'},{id:'shared-position',parentId:'root',label:'Seconda posizione'}]\n`:name==='MyInput'||name==='MySmartSelect'||name==='MyInputAutocomplete'?`import { ref } from 'vue'\nconst value = ref('')\n`:name==='MyQuickHelp'?`import { createActionCatalog } from '@MyVueFramework/UI/actionCatalog.js'\nconst actions = createActionCatalog([{id:'save',label:'Salva',shortcut:'Ctrl+S',run:()=>{}}],()=>({}))\n`:''
 return `<script setup>\nimport ${name} from '@MyVueFramework/${paths[name]??'UI'}/${name}.vue'\n${name==='MyToolbar'?"import MyButton from '@MyVueFramework/UI/MyButton.vue'\n":''}${setup}</`+`script>\n<template>\n  <${name}${attrs}${extra}${tags[name]?`>${tags[name]}</${name}>`:' />'}\n</template>`
}
