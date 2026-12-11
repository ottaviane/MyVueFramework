<!-- File: resources/js/Navigation/MyMenu.vue — 0.1.0 — 2026-12-06.
Menu gerarchico/multiplo: stessa struttura e filtro per desktop/mobile/sidebar/anteprima.
Props menu/items/resolvedItems/context/orientation/label; navigate. API MENU_API.md. -->
<script setup>
import { computed, onMounted, onBeforeUnmount, ref } from 'vue'
import { useMyMenu } from './useNavigation.js'
import { resolveMenu } from './Navigation.js'
import MenuBranch from './MenuBranch.vue'
const props = defineProps({ menu: { type: [String, Array], default: null }, items: { type: Array, default: null }, resolvedItems: { type: Array, default: null }, context: { type: Object, default: null }, orientation: { type: String, default: 'vertical' }, label: { type: String, default: 'Navigazione' } })
const emit = defineEmits(['navigate'])
const live = useMyMenu(() => props.items ?? props.menu), dismiss = ref(0), root = ref(null)
const resolved = computed(() => props.resolvedItems ?? (props.context ? resolveMenu(props.items ?? props.menu, props.context) : live.items.value))
const close = () => { dismiss.value++ }
function outside(event) { if (!root.value?.contains(event.target)) close() }
function escape(event) { if (event.key === 'Escape') { event.target.closest('details')?.querySelector('summary')?.focus(); close() } }
function leave(event) { if (props.orientation === 'horizontal' && event.pointerType === 'mouse' && !event.currentTarget.contains(event.relatedTarget)) close() }
onMounted(() => document.addEventListener('pointerdown', outside))
onBeforeUnmount(() => document.removeEventListener('pointerdown', outside))
</script>
<template><nav ref="root" class="my-menu" :class="'my-menu-' + orientation" :aria-label="label" @keydown="escape" @pointerleave="leave"><ul><MenuBranch v-for="item in resolved" :key="item.id" :item="item" :orientation="orientation" :dismiss="dismiss" @navigate="close(); emit('navigate', item.id)" /></ul></nav></template>
<style>
.my-menu { color:var(--my-text); background:var(--my-surface); }
.my-menu ul { list-style:none; margin:0; padding:.25rem; }
.my-menu-horizontal > ul { display:flex; flex-wrap:wrap; gap:.3rem; }
.my-menu li { position:relative; }
.my-menu a,.my-menu summary,.my-menu li>span { display:block; padding:.5rem .7rem; border-radius:.3rem; text-decoration:none; }
.my-menu summary { cursor:pointer; }
.my-menu a:hover,.my-menu summary:hover { background:var(--my-surface); color:var(--my-text); }
.my-menu .my-menu-active>a,.my-menu .my-menu-active>details>summary { background:var(--my-selection); color:var(--my-on-selection); }
.my-menu .my-menu-active>a:hover,.my-menu .my-menu-active>details>summary:hover { background:var(--my-selection); color:var(--my-on-selection); }
.my-menu a:focus-visible,.my-menu summary:focus-visible { outline:2px solid var(--my-primary); outline-offset:2px; }
.my-menu-popover { position:absolute; left:0; top:100%; min-width:14rem; z-index:60; border:1px solid var(--my-border); border-radius:.4rem; background:var(--my-surface); color:var(--my-text); box-shadow:0 6px 16px #0002; }
.my-menu-vertical details>ul { margin-left:.7rem; border-left:1px solid var(--my-border); }
.my-menu-divider { border-top:1px solid var(--my-border); margin:.4rem; }
.my-menu-label { font-weight:600; padding:.5rem; }
.my-menu-badge { background:var(--my-danger); color:var(--my-on-danger); border-radius:1rem; padding:.05rem .4rem; margin-left:.4rem; }
.my-menu [aria-disabled=true] { color:var(--my-text-disabled); }
</style>
