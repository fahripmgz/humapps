<script setup>
import { computed, ref } from 'vue'
import { state, isBendahara } from '../store.js'
import KabarCard from '../components/KabarCard.vue'
import Icon from '../components/Icon.vue'

const filter = ref('')
const programAda = computed(() => [...new Set(state.kegiatan.map((k) => k.pos).filter(Boolean))].map((kode) => state.pos.find((p) => p.kode === kode)).filter(Boolean))
const daftar = computed(() => state.kegiatan.filter((k) => (k.status === 'terbit' || isBendahara()) && (!filter.value || k.pos === filter.value)))
</script>

<template>
  <section class="view">
    <div class="head">
      <div><h2>Kabar kegiatan</h2><p class="mute">Dokumentasi dan informasi kegiatan.</p></div>
      <RouterLink v-if="isBendahara()" to="/kegiatan/baru" class="btn"><Icon n="plus" :s="18" />Tulis kabar</RouterLink>
    </div>
    <div v-if="programAda.length" class="chips">
      <button :class="{ on: !filter }" @click="filter = ''">Semua</button>
      <button v-for="p in programAda" :key="p.kode" :class="{ on: filter === p.kode }" @click="filter = p.kode">{{ p.nama }}</button>
    </div>
    <div v-if="daftar.length" class="grid"><KabarCard v-for="k in daftar" :key="k.id" :k="k" /></div>
    <p v-else class="empty">{{ state.dimuat ? 'Belum ada kabar kegiatan.' : 'Memuat…' }}</p>
  </section>
</template>

<style scoped>
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,320px),1fr));gap:16px}
.chips{display:flex;gap:8px;overflow-x:auto;padding-bottom:4px;margin-bottom:16px}
.chips button{flex:none;min-height:38px;padding:0 14px;border-radius:999px;background:var(--surface);color:var(--mute);box-shadow:inset 0 0 0 1.5px var(--line);font-size:14px}
.chips button:hover{transform:none;box-shadow:inset 0 0 0 1.5px var(--mute)}
.chips button.on{background:var(--ink);color:var(--bg);box-shadow:none}
</style>
