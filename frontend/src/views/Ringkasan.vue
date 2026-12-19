<script setup>
import { computed, ref } from 'vue'
import { state, isBendahara } from '../store.js'
import { saldo, rp, bulanIni, statPembangunan, laporanTeks, dihitung } from '../laporan.js'
import TabelTrx from '../components/TabelTrx.vue'

const T = () => state.trx
const m = bulanIni()
const sOps = computed(() => saldo(T(), (p) => p === 'ops'))
const sBang = computed(() => saldo(T(), (p) => p === 'bang'))
const opsBulan = computed(() => {
  let i = 0, o = 0
  for (const t of T()) if (t.tgl.startsWith(m) && t.pos === 'ops' && t.jenis !== 'pindah' && dihitung(t)) t.jenis === 'masuk' ? (i += t.jumlah) : (o += t.jumlah)
  return { i, o }
})
const bang = computed(() => statPembangunan(T()))
const persen = computed(() => (state.pengaturan.target > 0 ? Math.min(100, (bang.value.kum / state.pengaturan.target) * 100) : 0))
const pending = computed(() => T().filter((t) => t.status === 'menunggu'))
const perAkun = computed(() => state.akun.map((a) => {
  const o = saldo(T(), (p, x) => x === a.id && p === 'ops'), b = saldo(T(), (p, x) => x === a.id && p === 'bang')
  return { ...a, o, b }
}))

const salinMsg = ref(''), teks = ref('')
async function salin() {
  const t = laporanTeks(state)
  try { await navigator.clipboard.writeText(t); salinMsg.value = 'Tersalin. Tempel di grup WhatsApp.'; teks.value = '' }
  catch { teks.value = t; salinMsg.value = 'Salin teks di bawah ini.' }
}
</script>

<template>
  <section class="view">
    <div v-if="pending.length" class="alert">
      <span>{{ pending.length }} pengeluaran ({{ rp(pending.reduce((a, t) => a + t.jumlah, 0)) }}) menunggu persetujuan ketua dan belum mengurangi saldo.</span>
      <RouterLink to="/persetujuan">Lihat</RouterLink>
    </div>
    <div class="pos">
      <div class="pan ops">
        <span class="k">Dana operasional</span><span class="big num">{{ rp(sOps) }}</span>
        <div class="mini"><span>Masuk bulan ini<b class="num">{{ rp(opsBulan.i) }}</b></span><span>Keluar bulan ini<b class="num">{{ rp(opsBulan.o) }}</b></span></div>
        <p class="note">Untuk listrik, air, kebersihan, honor petugas, dan kegiatan rutin.</p>
      </div>
      <div class="pan bang">
        <span class="k">Dana pembangunan</span><span class="big num">{{ rp(sBang) }}</span>
        <div class="mini"><span>Terkumpul<b class="num">{{ rp(bang.kum) }}</b></span><span>Terpakai<b class="num">{{ rp(bang.pakai) }}</b></span></div>
        <div class="prog">
          <div class="lbl">
            <span v-if="state.pengaturan.target > 0">{{ persen.toFixed(persen < 10 ? 1 : 0) }}% dari target terkumpul</span>
            <span v-else>{{ isBendahara() ? 'Isi target di menu Akun & pengaturan' : 'Target belum ditetapkan' }}</span>
            <span v-if="state.pengaturan.target > 0" class="num">Target {{ rp(state.pengaturan.target) }}</span>
          </div>
          <div class="bar"><i :style="{ width: persen + '%' }"></i></div>
        </div>
      </div>
    </div>

    <div class="sec">
      <h2>Posisi uang per akun</h2>
      <p class="mute">Di mana uang masing-masing dana disimpan.</p>
      <div class="card">
        <table class="stack">
          <thead><tr><th>Akun</th><th class="r">Operasional</th><th class="r">Pembangunan</th><th class="r">Total</th></tr></thead>
          <tbody>
            <tr v-for="a in perAkun" :key="a.id">
              <td data-l="Akun">{{ a.nama }} <span class="mute">· {{ a.jenis === 'bank' ? 'Bank' : 'Tunai' }}</span></td>
              <td data-l="Operasional" class="r num">{{ rp(a.o) }}</td><td data-l="Pembangunan" class="r num">{{ rp(a.b) }}</td><td data-l="Total" class="r num"><b>{{ rp(a.o + a.b) }}</b></td>
            </tr>
            <tr v-if="!perAkun.length"><td colspan="4" class="empty">Belum ada akun.<template v-if="isBendahara()"> Tambahkan kas tunai dan rekening bank di menu Akun &amp; pengaturan.</template></td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="sec">
      <h2>Transaksi terakhir</h2>
      <TabelTrx :rows="state.trx.slice(0, 6)" ringkas />
      <div class="acts"><button class="ghost" @click="salin">Salin laporan untuk WhatsApp</button><span class="mute">{{ salinMsg }}</span></div>
      <textarea v-if="teks" class="fb" readonly rows="10" :value="teks"></textarea>
    </div>
  </section>
</template>

<style>
.pos{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr));gap:16px}
.pan{color:#fff;padding:26px;border-radius:10px;display:flex;flex-direction:column;gap:14px;min-height:260px}
.pan.ops{background:var(--ops)}.pan.bang{background:var(--bang)}
.pan .k{font-size:15px;font-weight:600;opacity:.85}.pan .big{font-size:clamp(34px,6vw,52px);font-weight:800;line-height:1.05}
.pan .mini{display:flex;gap:24px;flex-wrap:wrap;font-size:15px}.pan .mini b{display:block;font-size:18px}
.pan .note{margin:auto 0 0;opacity:.85;font-size:14px}
.bar{height:12px;background:rgba(255,255,255,.25);border-radius:6px;overflow:hidden}.bar i{display:block;height:100%;background:#fff}
.prog{margin-top:auto}.prog .lbl{display:flex;justify-content:space-between;gap:8px;font-size:14px;margin-bottom:6px;flex-wrap:wrap}
.alert{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px;padding:14px 18px;border-radius:10px;border:2px solid var(--warn);background:var(--card)}.alert a{font-weight:600}
.fb{width:100%;margin-top:12px;padding:10px;border-radius:6px;border:1px solid var(--line);background:var(--card)}
</style>
