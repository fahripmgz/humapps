<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { state, muatData, isBendahara, posInfo } from '../store.js'
import { api } from '../api.js'
import { POS, WARNA, rp, fTgl, fTglPendek, uraian, namaAkun, dihitung } from '../laporan.js'
import StatusTag from './StatusTag.vue'
import Lightbox from './Lightbox.vue'
import Icon from './Icon.vue'

defineProps({ rows: { type: Array, required: true } })
const router = useRouter()
const konfirmasi = ref(null)
const lihat = ref(null)
const err = ref('')

const dana = (t) => (t.jenis === 'pindah' && t.pos !== t.posKe ? 'Antar dana' : POS[t.pos])
const akunTxt = (t) => (t.jenis === 'pindah' ? `${namaAkun(state.akun, t.akun)} → ${namaAkun(state.akun, t.akunKe)}` : namaAkun(state.akun, t.akun))
const ikon = (t) => (t.jenis === 'masuk' ? 'in' : t.jenis === 'keluar' ? 'out' : 'swap')
// Transaksi program yang sudah ditutup terkunci
const terkunci = (t) => posInfo(t.pos)?.status === 'ditutup' || (t.posKe && posInfo(t.posKe)?.status === 'ditutup')
const tanda = (t) => (t.jenis === 'masuk' ? '+' : t.jenis === 'keluar' ? '−' : '')

async function hapus(t) {
  err.value = ''
  try { await api.del(`/transaksi/${t.id}`); konfirmasi.value = null; await muatData() }
  catch (e) { err.value = e.message }
}
</script>

<template>
  <div class="card tt">
    <!-- Desktop: tabel -->
    <table class="desk">
      <thead><tr><th>Tanggal</th><th>Dana</th><th>Uraian</th><th>Akun</th><th class="r">Masuk</th><th class="r">Keluar</th><th>Bukti</th><th v-if="isBendahara()"></th></tr></thead>
      <tbody>
        <tr v-for="t in rows" :key="t.id">
          <td class="num">{{ fTgl(t.tgl) }}</td>
          <td><span class="dn" :title="dana(t)"><i :style="{ background: WARNA[t.pos] }"></i>{{ dana(t) }}</span></td>
          <td><span class="u-row"><span class="u-i" :class="t.jenis"><Icon :n="ikon(t)" :s="15" /></span><span>{{ uraian(t, state.akun) }}<StatusTag :t="t" /></span></span></td>
          <td>{{ akunTxt(t) }}</td>
          <td class="r num in">
            <template v-if="t.jenis === 'masuk'">{{ rp(t.jumlah) }}</template>
            <span v-else-if="t.jenis === 'pindah'" class="mute">{{ rp(t.jumlah) }}</span>
          </td>
          <td class="r num out">
            <template v-if="t.jenis === 'keluar'"><s v-if="!dihitung(t)" class="mute">{{ rp(t.jumlah) }}</s><template v-else>{{ rp(t.jumlah) }}</template></template>
          </td>
          <td><button v-if="t.bukti.length" class="link k bk" @click="lihat = t"><Icon n="image" :s="15" />{{ t.bukti.length }}</button></td>
          <td v-if="isBendahara()" class="r" style="white-space:nowrap">
            <span v-if="terkunci(t)" class="mute small lk" title="Program sudah ditutup"><Icon n="lock" :s="14" />Terkunci</span>
            <template v-else-if="konfirmasi === t.id">
              <button class="link" @click="hapus(t)">Ya, hapus</button><button class="link k" @click="konfirmasi = null">Batal</button>
            </template>
            <template v-else>
              <button class="link k" @click="router.push(`/catat/${t.id}`)">Ubah</button><button class="link" @click="konfirmasi = t.id">Hapus</button>
            </template>
          </td>
        </tr>
      </tbody>
    </table>

    <!-- HP: daftar ringkas -->
    <ul class="mob">
      <li v-for="t in rows" :key="t.id" :class="{ dim: !dihitung(t) }">
        <div class="m-row">
          <span class="u-i lg" :class="t.jenis"><Icon :n="ikon(t)" :s="18" /></span>
          <div class="m-b">
            <b class="m-t">{{ uraian(t, state.akun) }}</b>
            <span class="mute small">{{ fTglPendek(t.tgl) }} · {{ dana(t) }} · {{ akunTxt(t) }}</span>
          </div>
          <b class="num m-n" :class="{ in: t.jenis === 'masuk', out: t.jenis === 'keluar' }">
            <s v-if="!dihitung(t)">{{ rp(t.jumlah) }}</s><template v-else>{{ tanda(t) }}{{ rp(t.jumlah) }}</template>
          </b>
        </div>
        <div v-if="t.status !== 'ok' || t.bukti.length || isBendahara()" class="m-f">
          <StatusTag v-if="t.status !== 'ok'" :t="t" class="m-tag" />
          <button v-if="t.bukti.length" class="chipb" @click="lihat = t"><Icon n="image" :s="15" />Bukti ({{ t.bukti.length }})</button>
          <span class="sp"></span>
          <span v-if="isBendahara() && terkunci(t)" class="mute small lk"><Icon n="lock" :s="14" />Terkunci</span>
          <template v-else-if="isBendahara()">
            <template v-if="konfirmasi === t.id">
              <button class="chipb danger" @click="hapus(t)">Ya, hapus</button><button class="chipb" @click="konfirmasi = null">Batal</button>
            </template>
            <template v-else>
              <button class="chipb" @click="router.push(`/catat/${t.id}`)">Ubah</button><button class="chipb" aria-label="Hapus" @click="konfirmasi = t.id"><Icon n="x" :s="15" /></button>
            </template>
          </template>
        </div>
      </li>
    </ul>

    <p v-if="!rows.length" class="empty">{{ state.dimuat ? 'Tidak ada transaksi.' : 'Memuat…' }}</p>
    <p v-if="err" class="msg err">{{ err }}</p>
  </div>
  <Lightbox v-if="lihat" :judul="`${uraian(lihat, state.akun)} · ${rp(lihat.jumlah)}`" :bukti="lihat.bukti" @tutup="lihat = null" />
</template>

<style scoped>
.u-row{display:inline-flex;gap:10px;align-items:center}
.u-i{width:30px;height:30px;border-radius:9px;display:grid;place-items:center;flex:none}
.u-i.lg{width:40px;height:40px;border-radius:12px}
.u-i.masuk{background:var(--in-soft);color:var(--in)}.u-i.keluar{background:var(--out-soft);color:var(--out)}.u-i.pindah{background:var(--surface-2);color:var(--mute)}
.bk{gap:5px}
.lk{display:inline-flex;align-items:center;gap:4px}
.dn{display:inline-flex;align-items:center;gap:7px;max-width:170px}.dn i{flex:none;width:8px;height:8px;border-radius:50%}
.desk td:nth-child(2){max-width:180px}
.mob{display:none;list-style:none;margin:0;padding:0}
@media(max-width:640px){
  .tt{padding:4px 14px}
  .desk{display:none}
  .mob{display:block}
  .mob li{padding:14px 0;border-bottom:1px solid var(--line)}
  .mob li:last-child{border-bottom:0}
  .mob li.dim .m-row{opacity:.65}
  .m-row{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:12px;align-items:start}
  .m-b{display:flex;flex-direction:column;min-width:0;line-height:1.35}
  .m-t{font-size:15px;overflow:hidden;text-overflow:ellipsis;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}
  .m-n{font-size:15px;padding-top:1px}
  .m-n s{color:var(--mute);font-weight:600}
  .m-f{display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin:10px 0 0 52px}
  .m-tag{margin-left:0}
  .sp{flex:1}
  .chipb{min-height:34px;padding:0 12px;border-radius:10px;background:var(--surface-2);color:var(--ink);font-size:13px;font-weight:600;gap:6px;box-shadow:none}
  .chipb:hover{transform:none;box-shadow:none}
  .chipb.danger{background:var(--out-soft);color:var(--out)}
}
</style>
