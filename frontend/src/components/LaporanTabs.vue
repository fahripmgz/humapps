<script setup>
/* Sub-menu Laporan: Ringkasan, Rekap & unduh, Transaksi. */
import Icon from './Icon.vue'
const TABS = [
  { to: '/laporan', label: 'Ringkasan', icon: 'wallet' },
  { to: '/rekap', label: 'Rekap & unduh', icon: 'chart' },
  { to: '/transaksi', label: 'Transaksi', icon: 'list' },
]
</script>

<template>
  <nav class="lt" aria-label="Menu laporan">
    <RouterLink v-for="t in TABS" :key="t.to" :to="t.to" active-class="on"><Icon :n="t.icon" :s="16" />{{ t.label }}</RouterLink>
  </nav>
</template>

<style scoped>
.lt{display:flex;gap:4px;padding:4px;border-radius:14px;background:var(--surface-2);margin-bottom:18px;width:max-content;max-width:100%;overflow-x:auto;scrollbar-width:none}
.lt::-webkit-scrollbar{display:none}
.lt a{flex:none;display:inline-flex;align-items:center;gap:7px;padding:8px 14px;border-radius:10px;font-size:14px;font-weight:600;color:var(--mute);text-decoration:none;white-space:nowrap;transition:background .2s,color .2s}
.lt a:hover{color:var(--ink)}
.lt a.on{background:var(--surface);color:var(--ink);box-shadow:0 1px 3px rgba(0,0,0,.12)}
@media(max-width:560px){.lt{width:100%}.lt a{flex:1;justify-content:center;padding:8px 6px;font-size:13px}.lt a :deep(svg){display:none}}
</style>
