<!--
File: resources/js/UI/MySplit.vue — Versione componente: 0.3.0 — Aggiornamento: 2026-12-05
Scopo: Splitter a due pannelli, horizontal/vertical/auto, Pointer Events, tastiera e annidamento.
Compatibilità 0.2.2: leftWidth/collapseBreakpoint/reverse/gap e slot left/right conservati.
Nuove props/slot prevalgono sugli alias non nulli; default senza nuove funzioni mantiene il layout Legacy.
MyConfig: catalogo Layout unico. MyTheme: token semantici, nessuna palette o persistenza propria.
Eventi: resize-start/resize/resize-end (snapshot px, source, limiti/issues); update:firstSize (numero px).
Dipendenze: Vue 3, ResizeObserver/Pointer Events; nessuna libreria esterna o servizio Core avviato.
API, strategie di conflitto, esempi e collaudo: LAYOUT_COMPONENTS_API.md#mysplit.
-->
<script setup>
import { computed, getCurrentInstance, nextTick, onBeforeUpdate, onMounted, onBeforeUnmount, onUpdated, ref, shallowRef, watch } from 'vue'
import { useMyConfigProps } from '../Config/useMyConfig.js'

const raw = defineProps({
    leftWidth: { type: String, default: '320px' },
    collapseBreakpoint: { type: Number, default: 1024 },
    reverse: Boolean,
    gap: { type: [String,Number], default: '4' },
    orientation: { type: String, default: 'auto', validator: value => ['auto','horizontal','vertical'].includes(value) },
    resizable: { type: Boolean, default: false },
    firstSize: { type: [Number,String], default: null },
    minFirstSize: { type: [Number,String], default: null },
    maxFirstSize: { type: [Number,String], default: null },
    minSecondSize: { type: [Number,String], default: null },
    maxSecondSize: { type: [Number,String], default: null },
    preserveFirstSize: { type: Boolean, default: false },
    preserveSecondSize: { type: Boolean, default: false },
    resizerSize: { type: Number, default: 6 },
    breakpoint: { type: Number, default: null },
})
const props = useMyConfigProps(raw, {
    leftWidth:'layout.split_left_width', collapseBreakpoint:'layout.split_breakpoint_px', breakpoint:'layout.split_breakpoint_px',
    orientation:'layout.split_orientation', resizable:'layout.split_resizable', resizerSize:'layout.split_resizer_size_px',
    preserveFirstSize:'layout.split_preserve_first_size', preserveSecondSize:'layout.split_preserve_second_size',
})
const initialSize = raw.firstSize // Seed per asse: gli aggiornamenti successivi riguardano solo l'asse attivo.
const emit = defineEmits(['resize-start','resize','resize-end','update:firstSize'])
const root = ref(null), probe = ref(null), bar = ref(null), viewport = ref(1024), engaged = ref(false), drag = shallowRef(null)
const instance = getCurrentInstance(), id = 'my-split-'+instance.uid
const snapshot = shallowRef(null), memory = { horizontal:null, vertical:null }
const presence=shallowRef('')
onBeforeUpdate(()=>{presence.value=Object.keys(instance?.vnode.props??{}).sort().join('|')})
let observer, frame = null, mounted = false, disposed = false, lastModel = null, pendingRequest = false
const finite = value => typeof value === 'number' && Number.isFinite(value)
const clamp = (value,min,max) => Math.min(max,Math.max(min,value))
const has = name => { presence.value; return Object.prototype.hasOwnProperty.call(instance?.vnode.props??{},name) }
const threshold = computed(() => {
    const value = raw.breakpoint !== null ? props.breakpoint : props.collapseBreakpoint
    return finite(value) && value >= 0 ? value : 1024
})
const orientation = computed(() => ['horizontal','vertical'].includes(props.orientation) ? props.orientation : viewport.value < threshold.value ? 'vertical' : 'horizontal')
// Le sole props Legacy e i default generali originali mantengono il comportamento 0.2.2.
const legacy = computed(() => !engaged.value && !props.resizable && props.orientation === 'auto' && !has('orientation') &&
    raw.firstSize === null && [raw.minFirstSize,raw.maxFirstSize,raw.minSecondSize,raw.maxSecondSize].every(v=>v===null) &&
    !props.preserveFirstSize && !props.preserveSecondSize && raw.breakpoint === null)
const reversed = computed(() => orientation.value === 'horizontal' && props.reverse)
const explicitGap = computed(() => typeof props.gap === 'number' || props.gap === null || typeof props.gap === 'string' && /^(\d+(?:\.\d+)?|\.\d+)(px|%|rem|em|vh|vw)$/.test(props.gap.trim()))
const gapCss = computed(() => {
    if(props.gap===null)return '0px'
    if(typeof props.gap==='number')return finite(props.gap)&&props.gap>=0?`${props.gap}px`:undefined
    if(explicitGap.value)return props.gap.trim()
    return /^\d+(?:\.\d+)?$/.test(props.gap)?`calc(var(--spacing, 0.25rem) * ${props.gap})`:props.gap==='px'?'1px':undefined
})
const gapClass = computed(() => gapCss.value===undefined&&typeof props.gap==='string'?`gap-${props.gap}`:undefined)

const current = computed(() => snapshot.value?.orientation === orientation.value ? snapshot.value : null)
const panelStyle = which => legacy.value ? which === 'first'
    ? { width:orientation.value === 'horizontal' ? props.leftWidth : undefined, flexShrink:orientation.value === 'vertical'?1:0 }
    : { flex:orientation.value === 'vertical'?'1 1 auto':'1 1 0%' }
    : { flex:`0 0 ${current.value?.[which]??0}px` }
const rootStyle = computed(() => ({
    flexDirection:orientation.value === 'horizontal' ? reversed.value?'row-reverse':'row' : 'column',
    gap:legacy.value ? gapCss.value : `${current.value?.pairGap??0}px`,
    userSelect:drag.value?'none':undefined,
}))
const barStyle = computed(() => ({ flex:`0 0 ${current.value?.bar??0}px`, cursor:orientation.value==='horizontal'?'col-resize':'row-resize' }))
const interactive = computed(() => !!current.value && current.value.useful > 0 && current.value.high-current.value.low > 0)

// Tutte le lunghezze hanno la stessa risoluzione, indipendentemente dall'asse.
function length(value,basis,fonts,fallback,label,issues) {
    if(value === null || value === undefined) return fallback
    if(finite(value) && value >= 0) return value
    if(typeof value === 'string') {
        const m = /^(\d+(?:\.\d+)?|\.\d+)(px|%|rem|em|vh|vw)?$/.exec(value.trim())
        if(m) {
            const n = Number(m[1]), factors = { px:1, '%':basis/100, rem:fonts.rem, em:fonts.em, vh:fonts.vh, vw:fonts.vw }
            const result = n*factors[m[2]??'px']
            if(Number.isFinite(result)) return result
        }
    }
    issues.push('invalid:'+label)
    return fallback
}
function metrics() {
    const node = root.value, style = getComputedStyle(node), horizontal = orientation.value === 'horizontal'
    const axis = Math.max(0,(horizontal?node.clientWidth:node.clientHeight)-
        (parseFloat(horizontal?style.paddingLeft:style.paddingTop)||0)-(parseFloat(horizontal?style.paddingRight:style.paddingBottom)||0))
    const fonts = { em:parseFloat(style.fontSize)||16, rem:parseFloat(getComputedStyle(document.documentElement).fontSize)||16, vh:window.innerHeight/100, vw:window.innerWidth/100 }
    const probeStyle = getComputedStyle(probe.value), issues=[]
    const requestedBreakpoint=raw.breakpoint!==null?props.breakpoint:props.collapseBreakpoint
    if(!finite(requestedBreakpoint)||requestedBreakpoint<0)issues.push('invalid:breakpoint')
    let desiredGap = explicitGap.value ? length(props.gap,axis,fonts,0,'gap',issues) : gapCss.value ? parseFloat(probeStyle.width) : length(horizontal?probeStyle.columnGap:probeStyle.rowGap,axis,fonts,0,'gap',issues)
    if(!Number.isFinite(desiredGap)||desiredGap<0) desiredGap=0
    const gap = Math.min(axis,desiredGap)
    if(desiredGap>axis) issues.push('gap-clamped')
    let barSize = props.resizable ? props.resizerSize : 0
    if(!finite(barSize)||barSize<0) {barSize=6;issues.push('invalid:resizerSize')}
    const actualBar = Math.min(barSize,Math.max(0,axis-gap))
    if(actualBar<barSize)issues.push('resizer-clamped')
    return { axis,fonts,gap,bar:actualBar,useful:Math.max(0,axis-gap-actualBar),pairGap:gap/(props.resizable?2:1),issues }
}
function solve(useful,desired,fonts,issues) {
    const min1=length(props.minFirstSize,useful,fonts,0,'minFirstSize',issues)
    const min2=length(props.minSecondSize,useful,fonts,0,'minSecondSize',issues)
    let max1=length(props.maxFirstSize,useful,fonts,Infinity,'maxFirstSize',issues)
    let max2=length(props.maxSecondSize,useful,fonts,Infinity,'maxSecondSize',issues)
    if(min1>max1){max1=min1;issues.push('first:min-above-max')}
    if(min2>max2){max2=min2;issues.push('second:min-above-max')}
    const constraints={minFirst:min1,minSecond:min2,maxFirst:finite(max1)?max1:null,maxSecond:finite(max2)?max2:null}
    if(min1+min2>useful) {
        if(min1+min2-useful>0.000001)issues.push('minimums-exceed-space')
        const largest=Math.max(min1,min2)
        const first=useful*((min1/largest)/(min1/largest+min2/largest))
        return {first,second:useful-first,low:first,high:first,unused:0,constraints}
    }
    if(max1+max2<useful) {
        if(useful-max1-max2>0.000001)issues.push('maximums-leave-space')
        return {first:max1,second:max2,low:max1,high:max1,unused:useful-max1-max2,constraints}
    }
    const low=Math.max(min1,useful-max2),high=Math.min(max1,useful-min2)
    // Stabilizza i round-trip proporzionali senza spostare i limiti esatti.
    const requested=Number.isFinite(desired)?desired:useful/2
    const first=requested<=low?low:requested>=high?high:clamp(Math.round(requested*10000)/10000,low,high)
    return {first,second:Math.max(0,useful-first),low,high,unused:0,constraints}
}
function payload(source,cancelled=false) {
    const s=snapshot.value
    return {orientation:s?.orientation??orientation.value,requestedOrientation:props.orientation,firstSize:s?.first??0,secondSize:s?.second??0,
        containerSize:s?.axis??0,usefulSize:s?.useful??0,gapSize:s?.gap??0,resizerSize:s?.bar??0,
        unusedSpace:s?.unused??0,barPosition:props.resizable&&s?s.first+s.pairGap:null,limits:{min:s?.low??0,max:s?.high??0},constraints:s?.constraints??{},issues:[...(s?.issues??[])],
        preserveFirstSize:props.preserveFirstSize,preserveSecondSize:props.preserveSecondSize,
        dragging:!!drag.value,source,cancelled}
}
function publish(next,source,model=true,correctRequest=false) {
    next={...next,preserveFirst:props.preserveFirstSize,preserveSecond:props.preserveSecondSize,requestedOrientation:props.orientation}
    const previous=snapshot.value
    const changed=!previous||JSON.stringify({...previous,fonts:undefined})!==JSON.stringify({...next,fonts:undefined})
    if(JSON.stringify(previous)!==JSON.stringify(next))snapshot.value=next
    if(changed)emit('resize',payload(source))
    const value=next.first
    if(model&&(!lastModel||lastModel.value!==value||lastModel.orientation!==next.orientation||correctRequest)) {
        lastModel={value,orientation:next.orientation}
        emit('update:firstSize',value)
    }
}
function reconcile(source='container',desiredOverride) {
    if(!mounted||disposed||!root.value||!probe.value)return
    if(legacy.value)return
    engaged.value=true // Disabilitare la barra non perde le misure già raggiunte.
    const m=metrics(),axis=orientation.value,previous=memory[axis]
    if(m.useful<=0) {
        publish({...m,...solve(0,0,m.fonts,m.issues),orientation:axis},source,false)
        return // Non distruggere le misure ricordate quando il contenitore è nascosto.
    }
    const requested=pendingRequest
    let desired
    if(desiredOverride!==undefined)desired=desiredOverride
    else if(pendingRequest || !previous) {
        const request=pendingRequest?raw.firstSize:initialSize
        const initial=request!==null?request:axis==='horizontal'?props.leftWidth:null
        desired=length(initial,m.useful,m.fonts,m.useful/2,'firstSize',m.issues)
    } else if(props.preserveFirstSize)desired=previous.first
    else if(props.preserveSecondSize)desired=m.useful-previous.second
    else desired=previous.available>0 ? previous.first/previous.available*m.useful : m.useful/2
    pendingRequest=false
    const result=solve(m.useful,desired,m.fonts,m.issues)
    memory[axis]={first:result.first,second:result.second,available:result.first+result.second}
    publish({...m,...result,orientation:axis},source,true,requested&&(!finite(raw.firstSize)||Math.abs(raw.firstSize-result.first)>0.000001))
}
function schedule(source='container') {
    if(!mounted||disposed||frame!==null)return
    frame=requestAnimationFrame(()=>{frame=null;reconcile(source)})
}
function finish(cancelled=false) {
    const active=drag.value
    if(!active)return
    drag.value=null
    try{if(active.element.hasPointerCapture?.(active.id))active.element.releasePointerCapture(active.id)}catch{/* Nodo rimosso o capture già persa. */}
    emit('resize-end',payload('pointer',cancelled))
}
function pointerDown(event) {
    if(!props.resizable||!interactive.value||event.isPrimary===false||event.button!==0)return
    event.preventDefault();event.stopPropagation()
    const node=root.value,r=node.getBoundingClientRect(),horizontal=orientation.value==='horizontal'
    const scale=horizontal?r.width/node.offsetWidth:r.height/node.offsetHeight
    drag.value={id:event.pointerId,element:event.currentTarget,start:horizontal?event.clientX:event.clientY,
        first:snapshot.value.first,scale:finite(scale)&&scale>0?scale:1,
        orientation:orientation.value,sign:reversed.value?-1:1}
    try{event.currentTarget.setPointerCapture(event.pointerId)}catch{finish(true);return}
    emit('resize-start',payload('pointer'))
}
function pointerMove(event) {
    const active=drag.value
    if(!active||active.id!==event.pointerId)return
    if(active.orientation!==orientation.value||!props.resizable){finish(true);return}
    event.preventDefault();event.stopPropagation()
    const point=active.orientation==='horizontal'?event.clientX:event.clientY
    reconcile('pointer',active.first+(point-active.start)/active.scale*active.sign)
}
function pointerEnd(event,cancelled=false) {if(drag.value?.id===event.pointerId){event.stopPropagation();finish(cancelled)}}
function keydown(event) {
    if(!props.resizable||!interactive.value||event.target!==event.currentTarget)return
    const horizontal=orientation.value==='horizontal',step=event.shiftKey?50:10
    let desired
    if(event.key==='Home')desired=snapshot.value.low
    else if(event.key==='End')desired=snapshot.value.high
    else if(horizontal&&['ArrowLeft','ArrowRight'].includes(event.key))desired=snapshot.value.first+(event.key==='ArrowRight'?step:-step)*(reversed.value?-1:1)
    else if(!horizontal&&['ArrowUp','ArrowDown'].includes(event.key))desired=snapshot.value.first+(event.key==='ArrowDown'?step:-step)
    else return
    event.preventDefault();event.stopPropagation()
    desired=clamp(desired,snapshot.value.low,snapshot.value.high)
    if(Math.abs(desired-snapshot.value.first)<0.000001)return
    emit('resize-start',payload('keyboard'));reconcile('keyboard',desired);emit('resize-end',payload('keyboard'))
}
function windowResize(){viewport.value=window.innerWidth;schedule()}
watch(()=>raw.firstSize,value=>{
    const echo=lastModel&&finite(value)&&Math.abs(value-lastModel.value)<=0.000001
    if(echo)return
    finish(true);pendingRequest=true;schedule('props')
})
watch(()=>props.leftWidth,()=>{if(raw.firstSize===null&&orientation.value==='horizontal')pendingRequest=true;schedule('props')})
watch(()=>[orientation.value,props.resizable],()=>{finish(true);nextTick(()=>schedule('orientation'))})
watch(()=>[props.leftWidth,threshold.value,props.gap,props.resizerSize,props.minFirstSize,props.maxFirstSize,props.minSecondSize,props.maxSecondSize,props.preserveFirstSize,props.preserveSecondSize,legacy.value],()=>schedule('props'))
onMounted(()=>{
    mounted=true;viewport.value=window.innerWidth
    window.addEventListener('resize',windowResize)
    if(typeof ResizeObserver!=='undefined'){observer=new ResizeObserver(()=>schedule());observer.observe(root.value)}
    nextTick(()=>reconcile('init'))
})
onUpdated(()=>schedule('layout'))
onBeforeUnmount(()=>{disposed=true;finish(true);observer?.disconnect();window.removeEventListener('resize',windowResize);if(frame!==null)cancelAnimationFrame(frame)})
</script>
<template>
    <div ref="root" class="my-split" :class="legacy?gapClass:undefined" :style="rootStyle" :data-orientation="orientation" :data-dragging="!!drag">
        <component :is="legacy?'aside':'div'" :id="id+'-first'" class="my-split-panel" :style="panelStyle('first')" :role="legacy?undefined:'group'" :aria-label="legacy?undefined:'Primo pannello'">
            <slot v-if="$slots.first" name="first" /><slot v-else name="left" />
        </component>
        <div v-if="props.resizable" ref="bar" class="my-split-resizer" :style="barStyle" role="separator" :tabindex="interactive?0:-1"
            :aria-disabled="!interactive||undefined" aria-label="Ridimensiona i pannelli" :aria-controls="id+'-first'"
            :aria-orientation="orientation==='horizontal'?'vertical':'horizontal'" :aria-valuemin="current?.low??0" :aria-valuemax="current?.high??0" :aria-valuenow="current?.first??0"
            @pointerdown="pointerDown" @pointermove="pointerMove" @pointerup="pointerEnd($event)" @pointercancel="pointerEnd($event,true)" @lostpointercapture="pointerEnd($event,true)" @keydown="keydown" />
        <div :id="id+'-second'" class="my-split-panel" :style="panelStyle('second')"><slot v-if="$slots.second" name="second" /><slot v-else name="right" /></div>
        <span aria-hidden="true" class="my-split-probe-box"><span ref="probe" class="my-split-probe" :class="gapClass" :style="{width:gapCss}" /></span>
    </div>
</template>
<style scoped>
.my-split { position:relative;display:flex;height:100%;min-width:0;min-height:0;box-sizing:border-box; }
.my-split-panel { min-width:0;min-height:0;overflow:auto;box-sizing:border-box; }
.my-split-probe-box { position:absolute;width:0;height:0;overflow:hidden;visibility:hidden;pointer-events:none;contain:strict; }
.my-split-probe { display:block;height:0;max-width:none; }
.my-split-resizer { position:relative;align-self:stretch;min-width:0;min-height:0;background:var(--my-surface-alt);touch-action:none;user-select:none; }
.my-split-resizer::before { content:'';position:absolute;z-index:1; }
.my-split[data-orientation="horizontal"] > .my-split-resizer::before { width:max(24px,100%);height:100%;left:50%;transform:translateX(-50%); }
.my-split[data-orientation="vertical"] > .my-split-resizer::before { height:max(24px,100%);width:100%;top:50%;transform:translateY(-50%); }
.my-split-resizer::after { content:'';position:absolute;background:var(--my-text-muted);pointer-events:none; }
.my-split[data-orientation="horizontal"] > .my-split-resizer::after { width:2px;height:100%;left:50%;transform:translateX(-50%); }
.my-split[data-orientation="vertical"] > .my-split-resizer::after { height:2px;width:100%;top:50%;transform:translateY(-50%); }
.my-split-resizer:hover, .my-split[data-dragging="true"] > .my-split-resizer { background:var(--my-surface-active); }
.my-split-resizer:hover::after, .my-split[data-dragging="true"] > .my-split-resizer::after { background:var(--my-primary); }
.my-split-resizer:focus-visible { outline:2px solid var(--my-focus);outline-offset:2px;z-index:2; }
</style>
