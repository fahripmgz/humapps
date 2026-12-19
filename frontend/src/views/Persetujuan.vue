<script setup>
import { computed, ref } from 'vue'
import { state, muatData, isKetua, isBendahara } from '../store.js'
import { api } from '../api.js'
import { POS, rp, fTgl, uraian } from '../laporan.js'
import Lightbox from '../components/Lightbox.vue'

const pending = computed(() => state.trx.filter((t) => t.status === 'menunggu').sort((a, b) => a.tgl.localeCompare(b.tgl)))
const selesai = computed(() => state.trx.filter((t) => t.status === 'setuju' || t.status === 'tolak')
  .sort((a, b) => (b.apv?.at || '').localeCompare(a.apv?.at || '')).slice(0, 50))
const catatan = ref({}), sibuk = ref(null), err = ref(''), lihat = ref(null)

async function putus(t, status) {
  sibuk.value = t.id; err.value = ''
  try { await api.post(`/persetujuan/${t.id}`, { status, catatan: catatan.value[t.id] || '' }); await muatData() }
  catch (e) { err.value = e.message }
  sibuk.value = null
}
async function batalkan(t) {
  err.value = ''
  try { await api.del(`/persetujuan/${t.id}`); await muatData() } catch (e) { err.value = e.message }
}
const info = computed(() => {
  if (!state.pengaturan.persetujuan) return 'Persetujuan ketua sedang tidak aktif. Pengeluaran yang masih menunggu tetap ditampilkan di sini.'
  if (isKetua()) return 'Setujui atau tolak pengeluaran di bawah ini. Pengeluaran baru mengurangi saldo setelah disetujui.'
  if (isBendahara()) return 'Pengeluaran ini menunggu keputusan ketua dan belum mengurangi saldo.'
  return 'Pengeluaran yang menunggu keputusan ketua.'
})
</script>

<template>
  <section class="view">
    <h2>Persetujuan pengeluaran</h2>
    <p class="mute">{{ info }}</p>
    <p v-if="err" class="msg err">{{ err }}</p>
    <div class="card">
      <table class="stack">
        <thead><tr><th>Tanggal</th><th>Dana</th><th>Uraian</th><th class="r">Jumlah</th><th>Bukti</th><th>Keputusan</th></tr></thead>
        <tbody>
          <tr v-for="t in pending" :key="t.id">
            <td data-l="Tanggal" class="num">{{ fTgl(t.tgl) }}</td>
            <td data-l="Dana">{{ POS[t.pos] }}</td>
            <td data-l="Uraian">{{ uraian(t, state.akun) }}
              <div v-if="t.apv && t.apv.jumlah !== t.jumlah" class="mute small">Jumlah diubah setelah diputuskan ({{ rp(t.apv.jumlah) }} → {{ rp(t.jumlah) }})</div></td>
            <td data-l="Jumlah" class="r num out">{{ rp(t.jumlah) }}</td>
            <td data-l="Bukti"><button v-if="t.bukti.length" class="link k" @click="lihat = t">Lihat ({{ t.bukti.length }})</button><span v-else class="mute small">Tanpa bukti</span></td>
            <td data-l="Keputusan">
              <template v-if="isKetua()">
                <input v-model="catatan[t.id]" class="cat" placeholder="Catatan (opsional)" maxlength="500">
                <div class="acts" style="margin-top:6px">
                  <button class="sm" :disabled="sibuk === t.id" @click="putus(t, 'setuju')">Setujui</button>
                  <button class="sm ghost" :disabled="sibuk === t.id" @click="putus(t, 'tolak')">Tolak</button>
                </div>
              </template>
              <span v-else class="tag w" style="margin:0">Menunggu</span>
            </td>
          </tr>
          <tr v-if="!pending.length"><td colspan="6" class="empty">Tidak ada pengeluaran yang menunggu.</td></tr>
        </tbody>
      </table>
    </div>

    <h3 class="sec" style="margin-bottom:10px">Riwayat keputusan</h3>
    <div class="card">
      <table class="stack">
        <thead><tr><th>Tanggal</th><th>Uraian</th><th class="r">Jumlah</th><th>Keputusan</th></tr></thead>
        <tbody>
          <tr v-for="t in selesai" :key="t.id">
            <td data-l="Tanggal" class="num">{{ fTgl(t.tgl) }}</td>
            <td data-l="Uraian">{{ uraian(t, state.akun) }}</td>
            <td data-l="Jumlah" class="r num">{{ rp(t.jumlah) }}</td>
            <td data-l="Keputusan">
              <span :class="['tag', t.status === 'setuju' ? 'o' : 'x']" style="margin:0">{{ t.status === 'setuju' ? 'Disetujui' : 'Ditolak' }}</span>
              <span class="mute small"> oleh {{ t.apv.oleh || 'Ketua' }}, {{ fTgl(t.apv.at.slice(0, 10)) }}</span>
              <div v-if="t.apv.catatan" class="small">“{{ t.apv.catatan }}”</div>
              <button v-if="isKetua()" class="link k" @click="batalkan(t)">Batalkan keputusan</button>
            </td>
          </tr>
          <tr v-if="!selesai.length"><td colspan="4" class="empty">Belum ada keputusan.</td></tr>
        </tbody>
      </table>
    </div>
    <Lightbox v-if="lihat" :judul="`${uraian(lihat, state.akun)} · ${rp(lihat.jumlah)}`" :bukti="lihat.bukti" @tutup="lihat = null" />
  </section>
</template>

<style scoped>
.small{font-size:13px}
.cat{width:100%;min-height:40px;padding:6px 10px;border:1.5px solid var(--line);border-radius:6px;background:var(--bg)}
</style>
