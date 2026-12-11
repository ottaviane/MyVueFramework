/* File: resources/js/Busy/MyBusy.js — 0.2.0 — 2026-12-07.
 * Registro Core volatile delle operazioni. Nessun payload HTTP, persistenza o retry.
 * Adapter espliciti Axios/Inertia; progress nativo fornito dall'HOST con ownership opt-in.
 * API, esiti incerti e lifecycle: BUSY_API.md. */
import { reactive, readonly, computed } from 'vue'
import MyEvents from '../Events/MyEvents.js'

const state=reactive({enabled:false,operations:[],recent:[],visible:false,longRunning:false,last:null})
const visitOwner=Symbol('myvue.busy.operation')
const controls=new Map(), clients=new Map(), stops=[]
let resolveAxiosAdapter=null
let restoreProgress=null
let sequence=0, generation=0, showTimer, hideTimer, shownAt=0, driver=null, settings={delay:150,minDuration:250,longAfter:5000}, detachInertia=null
const active=computed(()=>state.operations.filter(o=>o.mode!=='silent'))
const clean=value=>typeof value==='string'?value.replace(/[\x00-\x1f\x7f]/g,'').slice(0,200):''
const noop={id:null,request:{myBusy:false},finish(){},update(){},outcome(){},cancel(){return false}}
function announce(event,operation){MyEvents.emit('my-busy:'+event,{id:operation.id,scope:operation.scope,action:operation.action,mode:operation.mode,status:operation.status})}
function render(){
  clearTimeout(hideTimer);state.longRunning=active.value.some(o=>o.prolonged)
  if(active.value.length){
    if(!state.visible&&!showTimer)showTimer=setTimeout(()=>{showTimer=null;if(!active.value.length)return;state.visible=true;shownAt=Date.now();driver?.start();render()},settings.delay)
    if(state.visible){
      const measured=active.value.length===1?active.value[0].progress:null
      if(typeof document!=='undefined'){document.documentElement.dataset.myBusy='active';document.documentElement.dataset.myBusyMeasured=String(measured!==null)}
      if(measured!==null)driver?.set(Math.min(.994,measured/100))
    }
  }else{
    clearTimeout(showTimer);showTimer=null
    if(state.visible)hideTimer=setTimeout(()=>{if(active.value.length)return;state.visible=false;driver?.finish();if(typeof document!=='undefined'){delete document.documentElement.dataset.myBusy;delete document.documentElement.dataset.myBusyMeasured}},Math.max(0,settings.minDuration-(Date.now()-shownAt)))
  }
}
function classify(error,write=false){
  const status=error?.response?.status??error?.httpStatus
  if(['ERR_CANCELED','ABORT_ERR'].includes(error?.code)||error?.name==='AbortError')return write?'uncertain':'cancelled'
  if(write&&(!status||status>=500))return 'uncertain'
  return 'failed'
}
function begin(options={}){
  if(!state.enabled)return noop
  const scope=clean(options.scope)||'application',action=clean(options.action)
  if(action&&state.operations.some(o=>o.scope===scope&&o.action===action))return null
  const id='mybusy-'+generation+'-'+(++sequence),operation=reactive({id,scope,action,message:clean(options.message)||'Operazione in corso…',mode:['normal','blocking','silent'].includes(options.mode)?options.mode:'normal',status:'running',progress:null,startedAt:Date.now(),prolonged:false,cancellable:typeof options.cancel==='function'})
  const control={handle:null,promise:null,timer:null,cancel:options.cancel}
  const handle={id,request:{myBusy:{operationId:id}},
    update(value){if(!controls.has(id))return;if(value===null||Number.isFinite(value)&&value>=0&&value<=100){operation.progress=value;render()}},
    outcome(status){if(['completed','failed','cancelled','uncertain','saved-refresh-failed','unchanged'].includes(status))control.result=status},
    cancel(){if(!controls.has(id)||!control.cancel)return false;control.cancel();return true},
    finish(status=control.result??'completed'){
      if(!controls.has(id))return false
      controls.delete(id);clearTimeout(control.timer);operation.status=status;operation.cancellable=false
      state.operations=state.operations.filter(o=>o.id!==id);const summary={...operation,finishedAt:Date.now()};state.recent=[summary,...state.recent].slice(0,20);state.last=summary;announce('finish',summary);render();return true
    }}
  control.handle=handle;controls.set(id,control);state.operations.push(operation)
  control.timer=setTimeout(()=>{if(controls.has(id)){operation.prolonged=true;render();announce('prolonged',operation)}},settings.longAfter)
  announce('received',{...operation,status:'received'});announce('start',operation);render();return handle
}
function run(work,options={}){
  const existing=options.action&&state.operations.find(o=>o.scope===(options.scope||'application')&&o.action===options.action)
  if(existing)return controls.get(existing.id)?.promise??Promise.reject(Object.assign(new Error('Operazione già in corso.'),{code:'MYBUSY_PENDING'}))
  const operation=begin(options)
  if(!operation)return Promise.reject(Object.assign(new Error('Operazione già in corso.'),{code:'MYBUSY_PENDING'}))
  let result
  try{result=work(operation)}catch(error){operation.finish(classify(error,options.write===true));return Promise.reject(error)}
  const promise=Promise.resolve(result).then(value=>{operation.finish();return value},error=>{operation.finish(classify(error,options.write===true));throw error})
  if(operation.id&&controls.has(operation.id))controls.get(operation.id).promise=promise
  return promise
}
function registerAxios(client,options={}){
  if(!client?.interceptors?.request||!client?.interceptors?.response)return ()=>{}
  if(typeof client.getAdapter==='function')resolveAxiosAdapter=client.getAdapter
  if(clients.has(client))return clients.get(client)
  const requests=new Map()
  const requestId=client.interceptors.request.use(config=>{
    const inertia=config.headers?.get?.('X-Inertia')??config.headers?.['X-Inertia']
    if(!state.enabled||config.myBusy===false||config.myBusy?.operationId||inertia&&detachInertia)return config
    const resolver=options.getAdapter??resolveAxiosAdapter
    // Il lavoro nasce al dispatch reale: errori negli interceptor HOST antecedenti non lasciano token aperti.
    const adapter=typeof config.adapter==='function'?config.adapter:resolver?.(config.adapter)
    if(!adapter)return config // Client non standard: registrare il resolver del proprio trasporto, senza sostituirlo.
    config.adapter=async request=>{
      const polling=request.headers?.get?.('X-MySession-Polling')??request.headers?.['X-MySession-Polling']
      const handle=begin({mode:polling?'silent':request.myBusy?.mode,scope:'http',message:request.myBusy?.message||'Richiesta in corso…'})
      const write=!['get','head','options'].includes((request.method||'get').toLowerCase())
      if(handle?.id)requests.set(handle.id,{handle,write})
      try{const response=await adapter(request);handle?.finish();return response}
      catch(error){handle?.finish(classify(error,write));throw error}
      finally{if(handle?.id)requests.delete(handle.id)}
    }
    return config
  })
  const dispose=()=>{client.interceptors.request.eject(requestId);for(const {handle,write} of requests.values())handle.finish(write?'uncertain':'cancelled');requests.clear();clients.delete(client)}
  clients.set(client,dispose);return dispose
}
function bindVisit(visit,operation){if(visit&&operation?.id)visit[visitOwner]=operation.id}
function installInertia(router){
  if(detachInertia)return detachInertia
  const tracked=new Map()
  const off=[router.on('start',event=>{
    const visit=event.detail.visit;if(!state.enabled||visit[visitOwner])return
    const handle=begin({scope:'inertia',mode:visit.prefetch||visit.showProgress===false?'silent':'normal',message:'Caricamento della pagina…'})
    if(handle)tracked.set(visit,handle)
  }),router.on('progress',event=>{const h=tracked.get(event.detail.visit)??(tracked.size===1?[...tracked.values()][0]:null);if(h&&Number.isFinite(event.detail.progress?.percentage))h.update(event.detail.progress.percentage===100?null:event.detail.progress.percentage)}),router.on('finish',event=>{
    const visit=event.detail.visit,h=tracked.get(visit);if(!h)return
    const write=!['get','head','options'].includes(String(visit.method??'get').toLowerCase())
    // La conclusione del trasporto non prova un successo applicativo o un salvataggio.
    h.finish(visit.cancelled||visit.interrupted?(write?'uncertain':'cancelled'):!write?(visit.completed?'completed':'failed'):'uncertain');tracked.delete(visit)
  })]
  detachInertia=()=>{off.forEach(stop=>stop());for(const handle of tracked.values())handle.finish('uncertain');tracked.clear();detachInertia=null};return detachInertia
}
function reset(){generation++;for(const {handle} of [...controls.values()])handle.finish('uncertain');state.recent=[];state.last=null}
function dispose(){reset();detachInertia?.();for(const stop of [...clients.values()])stop();stops.splice(0).forEach(stop=>stop());clearTimeout(showTimer);clearTimeout(hideTimer);showTimer=hideTimer=null;driver?.remove();restoreProgress?.();restoreProgress=null;driver=null;state.visible=false;state.enabled=false;if(typeof document!=='undefined'){delete document.documentElement.dataset.myBusy;delete document.documentElement.dataset.myBusyMeasured;delete document.documentElement.dataset.myBusyOwner}}
const MyBusy={state:readonly(state),active:readonly(active),begin,run,registerAxios,bindVisit,installInertia,reset,dispose,classify,
  cancel(id){return controls.get(id)?.handle.cancel()??false},
  isBusy(scope,action){return state.enabled&&state.operations.some(o=>(!scope||o.scope===scope)&&(!action||o.action===action))},
  init(options={}){
    if(options.enabled===false){dispose();return MyBusy}
    state.enabled=options.enabled!==false
    for(const key of ['delay','minDuration','longAfter'])if(Number.isFinite(options[key])&&options[key]>=0)settings[key]=options[key]
    // Ownership esplicita: stesso renderer nativo, un solo scheduler, metodi pubblici ripristinati al cleanup.
    // Solo il collegamento del driver richiede il progress nativo già inizializzato.
    if(options.progress&&options.ownsInertiaProgress===true&&!driver){
      if(!['set','finish','remove'].every(key=>typeof options.progress[key]==='function'))throw new TypeError('Driver progress MyBusy non valido.')
      const native=options.progress,original={}
      for(const key of ['start','set','finish','reset','remove','hide','reveal'])if(typeof native[key]==='function'){original[key]=native[key];native[key]=()=>{}}
      driver={start:()=>original.set.call(native,0),set:n=>original.set.call(native,n),finish:()=>original.finish.call(native),remove:()=>original.remove.call(native)}
      restoreProgress=()=>{for(const [key,value] of Object.entries(original))native[key]=value}
      if(typeof document!=='undefined')document.documentElement.dataset.myBusyOwner='true'
      if(state.visible&&active.value.length){shownAt=Date.now();driver.start();render()}
    }
    if(options.router)installInertia(options.router)
    if(options.axios)registerAxios(options.axios)
    return MyBusy
  }}
export default MyBusy
if(import.meta.hot)import.meta.hot.dispose(dispose)
