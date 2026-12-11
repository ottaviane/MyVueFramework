/* File: resources/js/Wiki/Composables/useWikiReading.js — 0.1.1 — 2026-12-08.
 * Lettura Wiki per posizione join: carico progressivo, finestre di contenuto,
 * observer del pannello, cancellazione e ancoraggio. Interno al contratto library-json-v1.
 * Nessuna persistenza di documenti: onPosition riceve soltanto join e offset.
 */
import { shallowRef, ref, nextTick, watch, onBeforeUnmount } from 'vue'

export function useWikiReading({ root, rows, continuous, editing, fetchDocument, onCurrent, onPosition, onError }) {
    const sections = shallowRef([]), loading = ref(false)
    const edges = new Map(), elements = new Map(), pending = new Map(), near = new Set()
    let epoch = 0, disposed = false, currentId = null, programmatic = false, starting = false, allowPrevious = false, lastTop = 0, extending = false
    let vicinity, currentObserver, sizes, frame = null, persistTimer = null
    let requests = 0, pumpScheduled = false, pumpFrame = null, stopScroll = null, releaseFrame = null
    const controllers = new Set(), projectionWaits = new Set()
    const MAX_BODIES = 18
    const ordered = () => rows.value.filter(row => row.kind === 'content')
    const active = () => !disposed && !editing.value && !!root.value

    function reset() {
        epoch++; projectionWaits.forEach(stop=>stop()); projectionWaits.clear(); controllers.forEach(c => c.abort()); controllers.clear(); pending.clear()
        vicinity?.disconnect(); currentObserver?.disconnect(); sizes?.disconnect()
        vicinity = currentObserver = sizes = null; starting = false; allowPrevious = false; lastTop = 0; extending = false;
        near.clear(); elements.clear(); sections.value = []; currentId = null
        if (frame !== null) cancelAnimationFrame(frame)
        if (releaseFrame !== null) cancelAnimationFrame(releaseFrame)
        if (pumpFrame !== null) cancelAnimationFrame(pumpFrame)
        pumpFrame=null;pumpScheduled=false
        clearTimeout(persistTimer); frame = releaseFrame = null; programmatic = false
        requests = 0; loading.value = false
    }
    function position() {
        const el = elements.get(currentId), panel = root.value
        if (el && panel) onPosition?.(currentId, Math.max(0, panel.getBoundingClientRect().top - el.getBoundingClientRect().top))
    }
    function selectCurrent(id, explicit = false) {
        const item = sections.value.find(s => s.id === id)
        if (!item?.data) return
        const changed = currentId !== id; currentId = id
        if (changed || explicit) { onCurrent(item.data, explicit); position() }
    }
    function detectCurrent() {
        frame = null
        if (!active() || programmatic || starting) return
        const top = root.value.getBoundingClientRect().top + 24
        let chosen = null
        for (const section of sections.value) {
            const el = elements.get(section.id)
            if (!el) continue
            const rect = el.getBoundingClientRect()
            if (rect.top <= top && rect.bottom > top) { chosen = section; break }
            if (!chosen && rect.top > top && rect.top < root.value.getBoundingClientRect().bottom) chosen = section
        }
        if (chosen?.data) selectCurrent(chosen.id)
    }
    function scheduleCurrent() {
        if (frame === null) frame = requestAnimationFrame(detectCurrent)
    }
    function projection(id) {
        const el = elements.get(id)
        if (!el || el.dataset.wikiHasBody !== 'true' || el.querySelector('.wiki-content')) return Promise.resolve()
        return new Promise(resolve => {
            let timer
            const finish = () => { observer.disconnect(); clearTimeout(timer); projectionWaits.delete(finish); resolve() }
            const observer = new MutationObserver(() => { if(el.querySelector('.wiki-content'))finish() })
            observer.observe(el,{childList:true,subtree:true}); projectionWaits.add(finish)
            timer=setTimeout(finish,3000)
        })
    }
    async function scrollTo(id, offset = 0) {
        const version = epoch
        programmatic = true
        await nextTick(); await projection(id)
        const panel = root.value, el = elements.get(id)
        if (!panel || !el || version !== epoch) { programmatic = false; return }
        panel.scrollTop += el.getBoundingClientRect().top - panel.getBoundingClientRect().top + Math.min(Math.max(0, offset), Math.max(0, el.offsetHeight - 24))
        lastTop = panel.scrollTop; selectCurrent(id, true)
        releaseFrame = requestAnimationFrame(() => { releaseFrame = requestAnimationFrame(() => {
            releaseFrame = null
            if (version === epoch) { programmatic = false; scheduleCurrent(); pump() }
        }) })
    }
    function trim() {
        const loaded = sections.value.filter(s => s.data)
        if (loaded.length <= MAX_BODIES) return
        const center = sections.value.findIndex(s => s.id === currentId)
        const candidates = loaded.filter(s => s.id !== currentId && !near.has(s.id))
            .sort((a,b) => Math.abs(sections.value.indexOf(b)-center)-Math.abs(sections.value.indexOf(a)-center))
        for (const item of candidates.slice(0, loaded.length - MAX_BODIES)) {
            const el = elements.get(item.id)
            if (!el) continue
            item.height = el.getBoundingClientRect().height
            item.data = null
        }
        sections.value = [...sections.value]
    }
    async function ensure(id) {
        const entry = sections.value.find(s => s.id === id)
        if (entry?.data) return entry.data
        if (pending.has(id)) return pending.get(id)
        const version = epoch, controller = new AbortController(); controllers.add(controller)
        requests++; loading.value = true
        const request = (async () => {
            try {
                const data = await fetchDocument(id, controller.signal)
                if (version !== epoch || disposed) return null
                const target = sections.value.find(s => s.id === id)
                if (target) { target.data = data; target.failed = false; sections.value = [...sections.value]; await nextTick(); await projection(id); if(version!==epoch)return null; observeElements(); trim() }
                return data
            } catch (e) {
                if (version === epoch && e.code !== 'ERR_CANCELED' && e.name !== 'AbortError') {
                    const target = sections.value.find(s => s.id === id)
                    if (target) { target.failed = true; sections.value = [...sections.value] }
                    onError?.(e)
                }
                return null
            } finally {
                controllers.delete(controller)
                if (version === epoch) { pending.delete(id); requests--; loading.value = requests > 0 }
            }
        })()
        pending.set(id, request)
        return request
    }
    async function extend(direction) {
        if (!active() || starting || extending || !continuous.value || requests >= 2 || !sections.value.length) return
        const list = ordered(), edge = direction < 0 ? sections.value[0] : sections.value.at(-1)
        if (!edge.data) return // Errori o staging non provocano una cascata di richieste.
        const index = list.findIndex(row => row.id === edge.id), row = list[index + direction]
        if (!row) return
        const version = epoch, panel = root.value, before = panel.scrollHeight, top = panel.scrollTop
        extending = true
        try {
            const item = { id: row.id, data: null, height: 100, failed: false }
            sections.value = direction < 0 ? [item, ...sections.value] : [...sections.value, item]
            await nextTick()
            if (version !== epoch) return
            if (direction < 0) panel.scrollTop = top + panel.scrollHeight - before
            const anchor = direction < 0 ? {height:panel.scrollHeight,top:panel.scrollTop} : null
            await ensure(row.id)
            if (version !== epoch) return
            await nextTick()
            if (anchor) {panel.scrollTop = anchor.top + panel.scrollHeight - anchor.height;lastTop=panel.scrollTop}
            scheduleCurrent()
        } finally { if(version===epoch){extending=false;schedulePump()} }
    }
    function schedulePump() {
        if (pumpScheduled) return
        pumpScheduled = true
        pumpFrame=requestAnimationFrame(() => { pumpFrame=null; pumpScheduled = false; pump() })
    }
    function pump() {
        if (!active() || starting || !continuous.value || programmatic || !sections.value.length) return
        const rect = root.value.getBoundingClientRect()
        for (const id of near) {
            if (requests >= 2) break
            const item = sections.value.find(s => s.id === id)
            if (item && !item.data && !item.failed) void ensure(id)
        }
        const last = elements.get(sections.value.at(-1).id), first = elements.get(sections.value[0].id)
        if (last && last.getBoundingClientRect().bottom < rect.bottom + 480) void extend(1)
        else if (allowPrevious && first && first.getBoundingClientRect().top > rect.top - 240 && root.value.scrollTop < 160) void extend(-1)
    }
    function bindEdge(side, element) {
        const old=edges.get(side);if(old===element)return
        if(old)vicinity?.unobserve(old)
        if(element){edges.set(side,element);vicinity?.observe(element)}else edges.delete(side)
    }
    function observeElements() {
        for(const el of edges.values())vicinity?.observe(el)
        for (const [id,el] of elements) {
            vicinity?.observe(el); currentObserver?.observe(el); sizes?.observe(el)
        }
    }
    function bindSection(id, element) {
        const old = elements.get(id)
        if (old === element) return
        if (old) { vicinity?.unobserve(old); currentObserver?.unobserve(old); sizes?.unobserve(old) }
        if (element) { elements.set(id,element); vicinity?.observe(element); currentObserver?.observe(element); sizes?.observe(element) }
        else { elements.delete(id); near.delete(id) }
    }
    function observeCurrent() {
        currentObserver?.disconnect()
        const bottom=-Math.max(0,root.value.clientHeight-48)
        // Le percentuali di rootMargin dipendono dalla larghezza, non dall'altezza.
        currentObserver=new IntersectionObserver(scheduleCurrent,{root:root.value,rootMargin:'0px 0px '+bottom+'px 0px',threshold:[0,1]})
        for(const el of elements.values())currentObserver.observe(el)
    }
    function install() {
        vicinity?.disconnect(); currentObserver?.disconnect(); sizes?.disconnect()
        if (!active()) return
        vicinity = new IntersectionObserver(entries => {
            for (const entry of entries) if(entry.target.dataset.wikiJoin)entry.isIntersecting ? near.add(entry.target.dataset.wikiJoin) : near.delete(entry.target.dataset.wikiJoin)
            schedulePump()
        }, {root:root.value, rootMargin:'480px 0px',threshold:0})
        observeCurrent()
        sizes = new ResizeObserver(entries => {
            for (const entry of entries) {
                if(entry.target===root.value){observeCurrent();continue}
                const item = sections.value.find(s => s.id === entry.target.dataset.wikiJoin)
                if (item?.data) item.height = entry.target.getBoundingClientRect().height
            }
            schedulePump(); scheduleCurrent()
        })
        sizes.observe(root.value); observeElements(); schedulePump()
    }
    async function start(data, offset = 0) {
        reset(); starting = true; const version=epoch
        sections.value = [{id:data.join_uuid,data,height:100,failed:false}]
        await nextTick(); await projection(data.join_uuid)
        if(version!==epoch)return
        starting = false; programmatic = true; install()
        // Un bookmark vicino al fondo necessita anche dello spazio successivo:
        // evitare che il browser tronchi scrollTop prima del precaricamento.
        for(let i=0;i<24&&continuous.value&&offset>0&&root.value.scrollHeight-root.value.clientHeight<offset;i++){
            const length=sections.value.length;await extend(1)
            if(version!==epoch||sections.value.length===length)break
        }
        if(version===epoch)await scrollTo(data.join_uuid,offset)
    }
    async function navigate(id, offset = 0) {
        const item = sections.value.find(s => s.id === id)
        if (!item) return false
        const data = item.data ?? await ensure(id)
        if (!data) return false
        await scrollTo(id,offset); return true
    }
    watch(root, (panel) => {
        stopScroll?.(); stopScroll = null
        if (!panel) return
        const persist = () => {
            // IO può non cambiare rapporto quando due sezioni attraversano la linea 24px.
            // Riusa il listener passivo e una sola rAF; l’offset si salva al debounce.
            scheduleCurrent()
            if(!programmatic&&!starting&&panel.scrollTop<lastTop-2){allowPrevious=true;schedulePump()}
            lastTop=panel.scrollTop;clearTimeout(persistTimer);persistTimer=setTimeout(position,180)
        }
        const upward = event => {
            if(event.type==='wheel'&&event.deltaY<0||event.type==='keydown'&&['ArrowUp','PageUp','Home'].includes(event.key)){allowPrevious=true;schedulePump()}
        }
        let touchY=null
        const touchStart=event=>{touchY=event.touches[0]?.clientY??null}
        const touchMove=event=>{const y=event.touches[0]?.clientY;if(touchY!==null&&y>touchY+8){allowPrevious=true;schedulePump()}touchY=y??null}
        panel.addEventListener('touchstart',touchStart,{passive:true});panel.addEventListener('touchmove',touchMove,{passive:true})
        panel.addEventListener('scroll',persist,{passive:true});panel.addEventListener('wheel',upward,{passive:true});panel.addEventListener('keydown',upward)
        stopScroll = () => {panel.removeEventListener('touchstart',touchStart);panel.removeEventListener('touchmove',touchMove);panel.removeEventListener('scroll',persist);panel.removeEventListener('wheel',upward);panel.removeEventListener('keydown',upward)}
        install()
    }, {flush:'post'})
    watch([continuous,editing], () => { install() }, {flush:'post'})
    onBeforeUnmount(() => { position(); disposed = true; reset(); stopScroll?.() })
    return {sections,loading,bindSection,bindEdge,start,navigate,reset,position}
}
