/* File: resources/js/Busy/useMyBusy.js — 0.1.0 — 2026-12-07.
 * Proiezioni del solo registro MyBusy. Nessun contatore/store/polling aggiuntivo. BUSY_API.md. */
import { computed, watch, nextTick, getCurrentScope, onScopeDispose } from 'vue'
import MyBusy from './MyBusy.js'
export function useMyBusy(scope=null,action=null,options={}){
  const operations=computed(()=>MyBusy.state.operations.filter(o=>(!scope||o.scope===scope)&&(!action||o.action===action)))
  const blocking=computed(()=>operations.value.some(o=>o.mode==='blocking'&&(!options.blockingScope||o.scope===options.blockingScope)))
  let previousFocus=null
  if(options.areaRef&&options.focusRef&&getCurrentScope()){
    const stop=watch(blocking,async value=>{
      if(value&&typeof document!=='undefined'&&options.areaRef.value?.contains(document.activeElement))previousFocus=document.activeElement
      await nextTick()
      if(value&&previousFocus&&options.focusRef.value&&!document.querySelector('[aria-modal="true"]'))options.focusRef.value.focus()
      else if(!value){if(previousFocus?.isConnected&&(document.activeElement===options.focusRef.value||document.activeElement===document.body))previousFocus.focus();previousFocus=null}
    },{flush:'pre'})
    onScopeDispose(stop)
  }
  const latest=computed(()=>operations.value[0]??MyBusy.state.recent.find(o=>(!scope||o.scope===scope)&&(!action||o.action===action)))
  return {status:computed(()=>latest.value?.status??'idle'),state:MyBusy.state,operations,busy:computed(()=>MyBusy.state.enabled&&operations.value.length>0),blocking,message:computed(()=>operations.value.find(o=>o.mode!=='silent')?.message??''),run:(work,options={})=>MyBusy.run(work,{scope,action,...options}),begin:options=>MyBusy.begin({scope,action,...options})}
}
