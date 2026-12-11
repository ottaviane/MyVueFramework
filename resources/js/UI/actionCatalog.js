/* File: resources/js/UI/actionCatalog.js — 0.4.0 — 2026-12-07.
 * Azioni contestuali condivise da toolbar, menu, tastiera e DnD. Nessun comando arbitrario.
 */
import MyBusy from '../Busy/MyBusy.js'
export function createActionCatalog(definitions, current, options = {}) {
  const byId = new Map()
  for (const action of definitions) {
    if (!action.id || byId.has(action.id)) throw new Error('Azione duplicata o non valida.')
    byId.set(action.id, action)
  }
  const list = (context = current(), toolbar = false) => definitions.filter(a => toolbar ? a.toolbar : a.visible?.(context) !== false).map(a => ({ ...a, label: typeof a.label === 'function' ? a.label(context) : a.label, running: !!(a.busy?.scope??options.busyScope)&&MyBusy.isBusy(a.busy?.scope??options.busyScope,a.busy?.action??a.id), enabled: a.visible?.(context) !== false && a.enabled?.(context) !== false && (!(a.busy?.scope??options.busyScope)||!MyBusy.isBusy(a.busy?.scope??options.busyScope,a.busy?.action??a.id)), reason: a.reason?.(context) ?? '', shortcut: a.shortcut ?? '' }))
  const execute = async (id, context = current(), payload) => {
    const action = byId.get(id)
    if (!action || action.visible?.(context) === false || action.enabled?.(context) === false || (action.busy?.scope??options.busyScope)&&MyBusy.isBusy(action.busy?.scope??options.busyScope,action.busy?.action??action.id)) return false
    if(action.busy)await MyBusy.run(operation=>action.run(context,payload,operation),{scope:options.busyScope,action:action.id,...action.busy});else await action.run(context,payload); return true
  }
  function keydown(event) {
    if (event.defaultPrevented || event.target?.closest?.('input,textarea,select,[contenteditable=true]')) return
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'c' && globalThis.getSelection?.()?.toString()) return
    const key = (event.ctrlKey || event.metaKey ? 'Ctrl+' : '') + (event.key.length === 1 ? event.key.toUpperCase() : event.key)
    const action = list().find(a => a.shortcut === key && a.enabled)
    if (!action || event.altKey || event.shiftKey) return
    event.preventDefault(); execute(action.id)
  }
  function hints(context = current(), device = { keyboard:true,pointer:true,touch:false }) {
    const available=list(context).filter(action=>action.enabled), byAction=new Map(available.map(action=>[action.id,action]))
    const rows=[], groups=new Map(), actionRows=new Map()
    function add(key,row,mode){
      const existing=groups.get(key)
      if(existing){if(!existing.alternatives.some(a=>a.command===mode.command&&a.icon===mode.icon))existing.alternatives.push(mode);existing.priority=Math.max(existing.priority,row.priority);return existing}
      const result={...row,alternatives:[mode]};groups.set(key,result);rows.push(result);return result
    }
    for(const action of available) {
      const metadata=action.help
      if(metadata===false||metadata?.when?.(context)===false)continue
      if(!metadata&&!action.shortcut)continue
      // Il comando rimane disponibile da icona anche se non si suggerisce la tastiera.
      const keyboard=action.shortcut&&device.keyboard
      const command=keyboard?action.shortcut:metadata?.trigger??''
      const input=keyboard?'keyboard':'action',icon=command?'':action.icon
      const row=add(metadata?.group??'action:'+action.id,{id:'action:'+action.id,command,icon,description:typeof metadata?.description==='function'?metadata.description(context):metadata?.description??action.label,input,priority:metadata?.priority??0},{command,icon,input,tone:action.tone})
      actionRows.set(action.id,row)
    }
    for(const interaction of options.interactions??[]) {
      if(interaction.when?.(context)===false||interaction.requiresAction&&!byAction.has(interaction.requiresAction)||interaction.input&&!device[interaction.input])continue
      if(!available.length)continue
      const action=byAction.get(interaction.requiresAction), equivalent=interaction.description===undefined?actionRows.get(interaction.requiresAction):null
      const mode={command:interaction.command,input:interaction.input}
      if(equivalent){if(!equivalent.alternatives.some(a=>a.command===mode.command))equivalent.alternatives.push(mode);equivalent.priority=Math.max(equivalent.priority,interaction.priority??0);continue}
      add(interaction.group??'interaction:'+interaction.id,{id:'interaction:'+interaction.id,command:interaction.command,description:typeof interaction.description==='function'?interaction.description(context):interaction.description??action?.label??'',input:interaction.input,priority:interaction.priority??0},mode)
    }
    return rows.sort((a,b)=>b.priority-a.priority)
  }
  return { list, execute, keydown, hints }
}
