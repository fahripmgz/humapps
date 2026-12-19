<script setup>
import { computed, ref } from 'vue'
import { state } from '../store.js'
import { rp, fBln, months, uraian, dihitung } from '../laporan.js'
import TabelTrx from '../components/TabelTrx.vue'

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
</script>

<template>
  <section class="view">
    <h2>Riwayat transaksi</h2>
    <div class="ctl">
      <select v-model="pos" aria-label="Dana"><option value="">Semua dana</option><option value="ops">Operasional</option><option value="bang">Pembangunan</option></select>
      <select v-model="jenis" aria-label="Jenis"><option value="">Semua jenis</option><option value="masuk">Pemasukan</option><option value="keluar">Pengeluaran</option><option value="pindah">Pindah dana</option></select>
      <select v-model="bln" aria-label="Bulan"><option value="">Semua bulan</option><option v-for="m in daftar" :key="m" :value="m">{{ fBln(m) }}</option></select>
      <input v-model="cari" type="search" placeholder="Cari uraian atau kategori">
    </div>
    <TabelTrx :rows="rows" />
    <p v-if="rows.length" class="mute">{{ rows.length }} transaksi · masuk {{ rp(total.i) }} · keluar {{ rp(total.o) }}</p>
  </section>
</template>
