<script setup>
import { computed, ref } from 'vue'
import { state, isBendahara } from '../store.js'
import ProgramCard from '../components/ProgramCard.vue'
import Icon from '../components/Icon.vue'

const tab = ref('aktif')
const tetap = computed(() => state.pos.filter((p) => p.jenis === 'tetap'))
const kegiatan = computed(() => state.pos.filter((p) => p.jenis === 'kegiatan'))
const tampil = computed(() => kegiatan.value.filter((p) => p.status === tab.value))
const jml = (s) => kegiatan.value.filter((p) => p.status === s).length
</script>

<template>
  <section class="view">
    <div class="head">
      <div><h2>Program &amp; kegiatan</h2><p class="mute">Dana untuk kegiatan khusus seperti santunan anak yatim, qurban, atau bantuan bencana. Setiap program punya target, rencana alokasi, dan laporan sendiri.</p></div>
      <RouterLink v-if="isBendahara()" to="/program/baru" class="btn"><Icon n="plus" :s="18" />Buat program</RouterLink>
    </div>

    <div class="tabs-s" role="tablist">
      <button role="tab" :aria-selected="tab === 'aktif'" :class="{ on: tab === 'aktif' }" @click="tab = 'aktif'">Berjalan <b>{{ jml('aktif') }}</b></button>
      <button role="tab" :aria-selected="tab === 'ditutup'" :class="{ on: tab === 'ditutup' }" @click="tab = 'ditutup'">Selesai <b>{{ jml('ditutup') }}</b></button>
    </div>

    <div v-if="tampil.length" class="grid">
      <ProgramCard v-for="p in tampil" :key="p.kode" :p="p" />
    </div>
    <div v-else class="kosong">
      <span class="k-i"><Icon n="hand" :s="28" /></span>
      <h3>{{ tab === 'aktif' ? 'Belum ada program yang berjalan' : 'Belum ada program yang selesai' }}</h3>
      <p class="mute">{{ tab === 'aktif' ? 'Program kegiatan dan donasinya akan tampil di sini.' : 'Program yang sudah ditutup beserta laporannya akan tampil di sini.' }}</p>
      <RouterLink v-if="isBendahara() && tab === 'aktif'" to="/program/baru" class="btn">Buat program pertama</RouterLink>
    </div>

    <div class="sec">
      <div class="head"><div><h2>Pos tetap</h2><p class="mute">Dana rutin yang selalu berjalan.</p></div></div>
      <div class="grid"><ProgramCard v-for="p in tetap" :key="p.kode" :p="p" /></div>
    </div>
  </section>
</template>

<style scoped>
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,320px),1fr));gap:16px}
.tabs-s{display:inline-flex;gap:2px;padding:4px;border-radius:14px;background:var(--surface-2);margin-bottom:16px}
.tabs-s button{min-height:40px;padding:0 16px;border-radius:11px;background:none;color:var(--mute);box-shadow:none;font-size:14px}
.tabs-s button:hover{transform:none;box-shadow:none;color:var(--ink)}
.tabs-s button.on{background:var(--surface);color:var(--ink);box-shadow:var(--shadow)}
.tabs-s b{font-size:12px;padding:1px 8px;border-radius:999px;background:var(--surface-2);margin-left:4px}
.kosong{text-align:center;padding:40px 20px;border-radius:22px;border:2px dashed var(--line);display:flex;flex-direction:column;align-items:center;gap:8px}
.kosong p{margin:0 0 8px;max-width:420px}
.k-i{width:56px;height:56px;border-radius:18px;display:grid;place-items:center;background:var(--surface-2);color:var(--mute)}
</style>
