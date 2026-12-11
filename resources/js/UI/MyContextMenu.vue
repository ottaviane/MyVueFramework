<!-- File: resources/js/UI/MyContextMenu.vue — 0.2.2 — 2026-12-07.
Menu generico da catalogo azioni. Props open,position,actions,label; action/close.
Focus, Escape, frecce, click esterno, limiti viewport. Nessun dato Wiki o MyGroups. -->
<script setup>
import { themePortal } from '../Theme/catalog.js'
const portalTarget = themePortal()

import { ref, watch, nextTick, onMounted, onBeforeUnmount } from 'vue'
const props = defineProps({ open: Boolean, position: { type: Object, default: () => ({ x: 0, y: 0 }) }, actions: { type: Array, default: () => [] }, label: { type: String, default: 'Azioni disponibili' } })
const emit = defineEmits(['action', 'close']), menu = ref(null), point = ref({ x: 0, y: 0 })
let previous = null
const buttons = () => [...(menu.value?.querySelectorAll('button:not(:disabled)') ?? [])]
watch(() => props.open, async open => {
  if (!open) return
  previous = document.activeElement; point.value = { ...props.position }; await nextTick()
  const rect = menu.value?.getBoundingClientRect()
  point.value = { x: Math.max(8, Math.min(props.position.x, window.innerWidth - (rect?.width ?? 240) - 8)), y: Math.max(8, Math.min(props.position.y, window.innerHeight - (rect?.height ?? 300) - 8)) }
  buttons()[0]?.focus()
}, { immediate: true })
function close(restore = true) { emit('close'); if (restore) previous?.focus?.() }
function outside(event) { if (props.open && !menu.value?.contains(event.target)) close(false) }
function keyboard(event) {
  const list = buttons(), index = list.indexOf(document.activeElement)
  if (event.key === 'Escape') { event.preventDefault(); close() }
  else if (event.key === 'Tab') close(false)
  else if (['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
    event.preventDefault(); const next = event.key === 'Home' ? 0 : event.key === 'End' ? list.length - 1 : (index + (event.key === 'ArrowDown' ? 1 : -1) + list.length) % list.length; list[next]?.focus()
  }
}
onMounted(() => document.addEventListener('pointerdown', outside))
onBeforeUnmount(() => document.removeEventListener('pointerdown', outside))
</script>
<template>
  <Teleport :to="portalTarget"><div data-myvue-root v-if="open" ref="menu" role="menu" :aria-label="label" class="my-context-menu fixed z-[9990] max-h-[85dvh] w-64 overflow-auto rounded-xl border border-my-border bg-my-surface p-1.5 text-my-text shadow-lg" :style="{ left: point.x + 'px', top: point.y + 'px' }" @keydown.stop="keyboard" @contextmenu.prevent>
    <p class="px-2 py-1 text-xs font-semibold text-my-muted">{{ label }}</p>
    <template v-for="(action,index) in actions" :key="action.id">
      <div v-if="index && actions[index-1].group !== action.group" role="separator" class="my-1 border-t border-my-border" />
      <button type="button" role="menuitem" :disabled="!action.enabled" :title="action.enabled ? action.description || action.label : action.reason || 'Operazione non disponibile'" class="flex w-full items-center gap-2 rounded-lg px-2 py-2 text-left text-sm hover:bg-my-surface-alt focus-visible:outline focus-visible:outline-2 focus-visible:outline-my-primary disabled:cursor-not-allowed disabled:text-my-text-disabled" @click="emit('action',action.id); close()"><i class="fa-solid my-action-icon text-[13px]" :data-tone="action.tone" :data-disabled="!action.enabled" :class="action.icon" aria-hidden="true" /><span class="flex-1">{{ action.label }}<small v-if="!action.enabled && action.reason" class="mt-0.5 block text-[11px] leading-snug">{{ action.reason }}</small></span><kbd v-if="action.shortcut" class="text-[10px]">{{ action.shortcut }}</kbd></button>
    </template>
  </div></Teleport>
</template>
