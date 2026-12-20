<script setup>
import { computed, ref } from 'vue'
import { state } from '../store.js'
import { rp, fBln, months, uraian, dihitung } from '../laporan.js'
import TabelTrx from '../components/TabelTrx.vue'
import Icon from '../components/Icon.vue'

const pos = ref(''), jenis = ref(''), bln = ref(''), cari = ref('')
const daftar = computed(() => months(state.trx))
const rows = computed(() => {
  const q = cari.value.trim().toLowerCase()
  return state.trx.filter((t) => (!pos.value || t.pos === pos.value || t.posKe === pos.value)
    && (!jenis.value || t.jenis === jenis.value) && (!bln.value || t.tgl.startsWith(bln.value))
    && (!q || uraian(t, state.akun).toLowerCase().includes(q)))
})
const total = computed(() => {
  let i = 0, o = 0
  for (const t of rows.value) { if (!dihitung(t)) continue; if (t.jenis === 'masuk') i += t.jumlah; if (t.jenis === 'keluar') o += t.jumlah }
  return { i, o }
})
const adaFilter = computed(() => pos.value || jenis.value || bln.value || cari.value)
function reset() { pos.value = ''; jenis.value = ''; bln.value = ''; cari.value = '' }
import LaporanTabs from '../components/LaporanTabs.vue'
</script>

<template>
  <section class="view">
    <LaporanTabs />
    <div class="head"><div><h2>Riwayat transaksi</h2><p class="mute">Semua pemasukan, pengeluaran, dan perpindahan dana.</p></div></div>

    <div class="filters">
      <label class="search"><Icon n="search" :s="18" /><input v-model="cari" type="search" placeholder="Cari uraian atau kategori" aria-label="Cari"></label>
      <select v-model="pos" aria-label="Filter dana"><option value="">Dana</option><option v-for="p in state.pos" :key="p.kode" :value="p.kode">{{ p.nama }}{{ p.status === 'ditutup' ? ' (selesai)' : '' }}</option></select>
      <select v-model="jenis" aria-label="Filter jenis"><option value="">Jenis</option><option value="masuk">Pemasukan</option><option value="keluar">Pengeluaran</option><option value="pindah">Pindah dana</option></select>
      <select v-model="bln" aria-label="Filter bulan"><option value="">Bulan</option><option v-for="m in daftar" :key="m" :value="m">{{ fBln(m) }}</option></select>
    </div>

    <div class="tot">
      <span><b class="num">{{ rows.length }}</b> transaksi</span>
      <span class="in">Masuk <b class="num">{{ rp(total.i) }}</b></span>
      <span class="out">Keluar <b class="num">{{ rp(total.o) }}</b></span>
      <button v-if="adaFilter" class="link k" @click="reset">Hapus filter</button>
    </div>

    <TabelTrx :rows="rows" />
  </section>
</template>

<style scoped>
.filters{display:grid;grid-template-columns:minmax(0,2fr) repeat(3,minmax(0,1fr));gap:10px;margin-bottom:12px}
.filters select,.search{min-height:46px;border:1px solid var(--line);border-radius:12px;background:var(--surface);box-shadow:var(--shadow)}
.filters select{padding:0 12px;font-weight:600;font-size:14px}
.search{display:flex;align-items:center;gap:8px;padding:0 12px;color:var(--mute)}
.search input{flex:1;border:0;background:none;min-height:44px;outline:none;color:var(--ink)}
.search:focus-within{border-color:var(--ops)}
.tot{display:flex;flex-wrap:wrap;gap:6px 18px;align-items:center;margin:4px 2px 12px;font-size:14px;color:var(--mute)}
.tot .in b{color:var(--in)}.tot .out b{color:var(--out)}.tot b{color:var(--ink)}
@media(max-width:760px){
  .filters{grid-template-columns:repeat(3,minmax(0,1fr))}
  .search{grid-column:1/-1}
  .filters select{font-size:13px;padding:0 8px}
}
</style>
