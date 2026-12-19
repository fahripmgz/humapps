<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { state, muatData, isBendahara } from '../store.js'
import { api } from '../api.js'
import { POS, rp, fTgl, uraian, namaAkun, dihitung } from '../laporan.js'
import StatusTag from './StatusTag.vue'
import Lightbox from './Lightbox.vue'
import Icon from './Icon.vue'

const props = defineProps({ rows: { type: Array, required: true }, ringkas: Boolean })
const router = useRouter()
const konfirmasi = ref(null)
const lihat = ref(null)
const err = ref('')

const dana = (t) => (t.jenis === 'pindah' && t.pos !== t.posKe ? 'Antar dana' : POS[t.pos])
const akunTxt = (t) => (t.jenis === 'pindah' ? `${namaAkun(state.akun, t.akun)} → ${namaAkun(state.akun, t.akunKe)}` : namaAkun(state.akun, t.akun))

async function hapus(t) {
  err.value = ''
  try { await api.del(`/transaksi/${t.id}`); konfirmasi.value = null; await muatData() }
  catch (e) { err.value = e.message }
}
</script>

<template>
  <div class="card">
    <table class="stack">
      <thead>
        <tr v-if="ringkas"><th>Tanggal</th><th>Dana</th><th>Uraian</th><th class="r">Jumlah</th></tr>
        <tr v-else><th>Tanggal</th><th>Dana</th><th>Uraian</th><th>Akun</th><th class="r">Masuk</th><th class="r">Keluar</th><th>Bukti</th><th v-if="isBendahara()"></th></tr>
      </thead>
      <tbody>
        <tr v-for="t in rows" :key="t.id">
          <td data-l="Tanggal" class="num">{{ fTgl(t.tgl) }}</td>
          <td data-l="Dana">{{ dana(t) }}</td>
          <td data-l="Uraian"><span class="u-row"><span class="u-i" :class="t.jenis"><Icon :n="t.jenis === 'masuk' ? 'in' : t.jenis === 'keluar' ? 'out' : 'swap'" :s="15" /></span><span>{{ uraian(t, state.akun) }}<StatusTag :t="t" /></span></span></td>
          <template v-if="ringkas">
            <td data-l="Jumlah" class="r num" :class="{ in: t.jenis === 'masuk', out: t.jenis === 'keluar' }">
              <s v-if="!dihitung(t)" class="mute">{{ rp(t.jumlah) }}</s>
              <template v-else>{{ t.jenis === 'masuk' ? '+' : t.jenis === 'keluar' ? '−' : '' }}{{ rp(t.jumlah) }}</template>
            </td>
          </template>
          <template v-else>
            <td data-l="Akun">{{ akunTxt(t) }}</td>
            <td data-l="Masuk" class="r num in">
              <template v-if="t.jenis === 'masuk'">{{ rp(t.jumlah) }}</template>
              <span v-else-if="t.jenis === 'pindah'" class="mute">{{ rp(t.jumlah) }}</span>
            </td>
            <td data-l="Keluar" class="r num out">
              <template v-if="t.jenis === 'keluar'"><s v-if="!dihitung(t)" class="mute">{{ rp(t.jumlah) }}</s><template v-else>{{ rp(t.jumlah) }}</template></template>
            </td>
            <td data-l="Bukti"><button v-if="t.bukti.length" class="link k bk" @click="lihat = t"><Icon n="image" :s="15" />{{ t.bukti.length }}</button></td>
            <td v-if="isBendahara()" class="r" style="white-space:nowrap">
              <template v-if="konfirmasi === t.id">
                <button class="link" @click="hapus(t)">Ya, hapus</button><button class="link k" @click="konfirmasi = null">Batal</button>
              </template>
              <template v-else>
                <button class="link k" @click="router.push(`/catat/${t.id}`)">Ubah</button><button class="link" @click="konfirmasi = t.id">Hapus</button>
              </template>
            </td>
          </template>
        </tr>
        <tr v-if="!rows.length"><td :colspan="ringkas ? 4 : 8" class="empty">{{ state.dimuat ? 'Belum ada transaksi.' : 'Memuat…' }}</td></tr>
      </tbody>
    </table>
    <p v-if="err" class="msg err">{{ err }}</p>
  </div>
  <Lightbox v-if="lihat" :judul="`${uraian(lihat, state.akun)} · ${rp(lihat.jumlah)}`" :bukti="lihat.bukti" @tutup="lihat = null" />
</template>

<style>
.u-row{display:inline-flex;gap:10px;align-items:center}
.u-i{width:30px;height:30px;border-radius:9px;display:grid;place-items:center;flex:none}
.u-i.masuk{background:var(--in-soft);color:var(--in)}.u-i.keluar{background:var(--out-soft);color:var(--out)}.u-i.pindah{background:var(--surface-2);color:var(--mute)}
.bk{gap:5px}
</style>
