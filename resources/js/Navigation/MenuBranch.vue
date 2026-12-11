<!-- File: resources/js/Navigation/MenuBranch.vue — 0.1.0 — 2026-12-06.
Rendering ricorsivo condiviso; struttura già filtrata centralmente, nessuna autorizzazione. -->
<script setup>
import { ref, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
const props = defineProps({ item: { type: Object, required: true }, dismiss: Number, depth: { type: Number, default: 0 }, orientation: String })
const open = ref(props.item.activeBranch)
watch(() => [props.item.activeBranch, props.item.contextKey], ([value]) => { open.value = value })
watch(() => props.dismiss, () => { open.value = false })
const emit = defineEmits(['navigate'])
</script>
<template>
  <li v-if="item.type === 'DIVIDER'" role="separator" class="my-menu-divider" />
  <li v-else-if="item.type === 'LABEL'" class="my-menu-label">{{ item.title }}</li>
  <li v-else :class="{ 'my-menu-active': item.activeBranch }">
    <details v-if="item.children.length" :open="open" @toggle="open = $event.target.open">
      <summary :title="item.tooltip ?? item.description"><i v-if="typeof item.icon === 'string'" :class="item.icon" aria-hidden="true" /><component :is="item.icon" v-else-if="item.icon" /> {{ item.title }} <span aria-hidden="true">▾</span></summary>
      <ul :class="{ 'my-menu-popover': orientation === 'horizontal' }" :style="orientation === 'horizontal' && depth > 0 ? { top: '0', left: '100%' } : {}">
        <li v-if="item.href"><component :is="item.external || item.target === '_blank' ? 'a' : Link" :href="item.href" :target="item.target === '_blank' ? '_blank' : undefined" :rel="item.target === '_blank' ? 'noopener noreferrer' : undefined" @click="emit('navigate')">{{ item.title }}</component></li>
        <MenuBranch v-for="child in item.children" :key="child.id" :item="child" :dismiss="dismiss" :depth="depth + 1" :orientation="orientation" @navigate="emit('navigate')" />
      </ul>
    </details>
    <component :is="item.href ? item.type === 'URL' || item.external || item.target === '_blank' ? 'a' : Link : 'span'" v-else :href="item.href ?? undefined" :target="item.target === '_blank' ? '_blank' : undefined" :rel="item.target === '_blank' ? 'noopener noreferrer' : undefined" :aria-current="item.active ? 'page' : undefined" :aria-disabled="item.unavailable || !item.href" :title="item.tooltip ?? item.description" @click="emit('navigate')"><i v-if="typeof item.icon === 'string'" :class="item.icon" aria-hidden="true" /><component :is="item.icon" v-else-if="item.icon" /> {{ item.title }}<span v-if="item.badge" class="my-menu-badge">{{ item.badge }}</span></component>
  </li>
</template>
