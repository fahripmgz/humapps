<script setup>
import { computed, ref, watchEffect } from 'vue'
import { state } from '../store.js'
import { rp, fBln, months, rekap, bulanIni, arusBulan } from '../laporan.js'
import { eksporExcel, eksporPdf } from '../ekspor.js'
import Icon from '../components/Icon.vue'

const daftar = computed(() => months(state.trx))
const bln = ref(bulanIni())
const exBln = ref(bulanIni())
watchEffect(() => { if (!daftar.value.includes(bln.value)) bln.value = daftar.value[0] })

// Pos tetap + program yang aktif atau punya transaksi di bulan ini
const posTampil = computed(() => state.pos.filter((p) => p.jenis === 'tetap' || p.status === 'aktif'
  || state.trx.some((t) => t.tgl.startsWith(bln.value) && (t.pos === p.kode || t.posKe === p.kode))))
const blok = computed(() => posTampil.value.map((ps) => {
  const p = ps.kode
  const r = rekap(state.trx, p, bln.value)
  const mx = Math.max(1, ...Object.values(r.inK), ...Object.values(r.outK))
  const urut = (o) => Object.entries(o).sort((a, b) => b[1] - a[1])
  return { p, nama: ps.jenis === 'tetap' ? 'Dana ' + ps.nama.toLowerCase() : ps.nama, warna: ps.warna, tutup: ps.status === 'ditutup', r, mx, masuk: urut(r.inK), keluar: urut(r.outK), selisih: r.ti - r.to, icon: p === 'ops' ? 'heart' : p === 'bang' ? 'build' : 'hand' }
}))
// Total seluruh dana: pindahan antar dana saling meniadakan, jadi tidak dihitung sebagai pemasukan/pengeluaran
const total = computed(() => { const a = arusBulan(state.trx, bln.value); return { awal: a.awal, ti: a.masuk, to: a.keluar, akhir: a.akhir } })

const sibuk = ref(''), msg = ref('')
async function ekspor(jenis) {
  sibuk.value = jenis; msg.value = ''
  try { await (jenis === 'pdf' ? eksporPdf : eksporExcel)(state, exBln.value) }
  catch (e) { console.error(e); msg.value = 'Gagal membuat file. Coba lagi.' }
  sibuk.value = ''
}
import LaporanTabs from '../components/LaporanTabs.vue'
</script>

<template>
  <section class="view">
    <LaporanTabs />
    <div class="head">
      <div><h2>Rekap bulanan</h2><p class="mute">Saldo awal, pemasukan, pengeluaran, dan saldo akhir tiap dana.</p></div>
      <label class="pick"><span class="mute small">Bulan</span>
        <select v-model="bln"><option v-for="m in daftar" :key="m" :value="m">{{ fBln(m) }}</option></select>
      </label>
    </div>

    <!-- Ringkasan semua dana -->
    <div class="sum">
      <div><span class="mute small">Saldo awal</span><b class="num">{{ rp(total.awal) }}</b></div>
      <div><span class="mute small">Pemasukan</span><b class="num in">+{{ rp(total.ti) }}</b></div>
      <div><span class="mute small">Pengeluaran</span><b class="num out">−{{ rp(total.to) }}</b></div>
      <div class="hl"><span class="small">Saldo akhir {{ fBln(bln) }}</span><b class="num">{{ rp(total.akhir) }}</b></div>
    </div>

    <div class="rk">
      <article v-for="b in blok" :key="b.p" class="rk-c" :style="{ '--c': b.warna }">
        <header class="rk-h">
          <span class="rk-i"><Icon :n="b.icon" :s="20" /></span>
          <h3>{{ b.nama }}<span v-if="b.tutup" class="mute small"> · selesai</span></h3>
          <span class="delta num" :class="b.selisih >= 0 ? 'in' : 'out'">{{ b.selisih >= 0 ? '+' : '−' }}{{ rp(Math.abs(b.selisih)) }}</span>
        </header>

        <div class="row"><span class="mute">Saldo awal</span><b class="num">{{ rp(b.r.awal) }}</b></div>

        <div class="grp"><span>Pemasukan</span><b class="num in">{{ rp(b.r.ti) }}</b></div>
        <ul class="bars">
          <li v-for="[k, v] in b.masuk" :key="'i' + k">
            <span class="k">{{ k }}</span><span class="track"><i class="fill in-f" :style="{ width: (v / b.mx) * 100 + '%' }"></i></span><b class="num">{{ rp(v) }}</b>
          </li>
          <li v-if="!b.masuk.length" class="none">Belum ada pemasukan</li>
        </ul>

        <div class="grp"><span>Pengeluaran</span><b class="num out">{{ rp(b.r.to) }}</b></div>
        <ul class="bars">
          <li v-for="[k, v] in b.keluar" :key="'o' + k">
            <span class="k">{{ k }}</span><span class="track"><i class="fill out-f" :style="{ width: (v / b.mx) * 100 + '%' }"></i></span><b class="num">{{ rp(v) }}</b>
          </li>
          <li v-if="!b.keluar.length" class="none">Belum ada pengeluaran</li>
        </ul>

        <footer class="akhir"><span>Saldo akhir</span><b class="num">{{ rp(b.r.akhir) }}</b></footer>
      </article>
    </div>

    <div class="ex">
      <div class="ex-t">
        <span class="ex-i"><Icon n="download" :s="20" /></span>
        <div><h3>Unduh laporan</h3><p class="small">PDF untuk dicetak atau dibagikan, Excel untuk diolah.</p></div>
      </div>
      <div class="ex-a">
        <select v-model="exBln" aria-label="Periode">
          <option value="">Seluruh periode</option>
          <option v-for="m in daftar" :key="m" :value="m">{{ fBln(m) }}</option>
        </select>
        <button :disabled="!!sibuk" @click="ekspor('pdf')">{{ sibuk === 'pdf' ? 'Menyiapkan…' : 'Unduh PDF' }}</button>
        <button :disabled="!!sibuk" @click="ekspor('xlsx')">{{ sibuk === 'xlsx' ? 'Menyiapkan…' : 'Unduh Excel' }}</button>
      </div>
      <span v-if="msg" class="small">{{ msg }}</span>
    </div>
  </section>
</template>

<style scoped>
.pick{display:flex;align-items:center;gap:10px}
.pick select{min-height:44px;padding:0 14px;border:1px solid var(--line);border-radius:12px;background:var(--surface);box-shadow:var(--shadow);font-weight:600}

.sum{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:16px}
.sum>div{display:flex;flex-direction:column;gap:2px;padding:16px 18px;border-radius:16px;background:var(--surface);border:1px solid var(--line);box-shadow:var(--shadow)}
.sum b{font-size:20px;letter-spacing:-.02em}
.sum .hl{background:var(--hero);color:#f1f6f4;border-color:transparent}.sum .hl span{opacity:.75}
@media(max-width:760px){.sum{grid-template-columns:1fr 1fr;gap:10px}.sum>div{padding:14px}.sum b{font-size:16px}}

.rk{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,440px),1fr));gap:16px}
.rk-c{background:var(--surface);border:1px solid var(--line);border-radius:22px;box-shadow:var(--shadow);padding:22px;display:flex;flex-direction:column;position:relative;overflow:hidden}
.rk-c::before{content:"";position:absolute;left:0;right:0;top:0;height:4px}
.rk-c::before{background:var(--c)}
.rk-h{display:flex;align-items:center;gap:12px;margin-bottom:14px}
.rk-h h3{flex:1}
.rk-i{width:40px;height:40px;border-radius:12px;display:grid;place-items:center;flex:none}
.rk-i{background:color-mix(in srgb,var(--c) 14%,transparent);color:var(--c)}
.delta{font-size:13px;font-weight:700;padding:4px 10px;border-radius:999px;background:var(--surface-2)}

.row{display:flex;justify-content:space-between;gap:12px;padding:12px 14px;border-radius:12px;background:var(--surface-2)}
.grp{display:flex;justify-content:space-between;gap:12px;margin:18px 0 6px;font-size:13px;font-weight:700;color:var(--mute)}
.bars{list-style:none;margin:0;padding:0;display:grid;gap:4px}
.bars li{display:grid;grid-template-columns:minmax(0,9.5em) minmax(0,1fr) 8.5em;gap:12px;align-items:center;font-size:14px;padding:5px 0}
.bars li>b{text-align:right}
.k{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.track{height:8px;border-radius:999px;background:var(--surface-2);overflow:hidden}
.fill{display:block;height:100%;border-radius:999px;transform-origin:left;animation:growx .8s var(--ease) both}
.in-f{background:var(--in)}.out-f{background:var(--out)}
@keyframes growx{from{transform:scaleX(0)}to{transform:scaleX(1)}}
.none{display:block!important;color:var(--mute);font-size:14px;padding:8px 0}

.akhir{display:flex;justify-content:space-between;align-items:baseline;gap:12px;margin-top:auto;padding-top:16px;border-top:2px solid var(--ink);margin-block-start:20px;font-weight:700}
.akhir b{font-size:22px;letter-spacing:-.02em}

.ex{margin-top:24px;padding:22px;border-radius:22px;background:var(--hero);color:#f1f6f4;display:flex;flex-wrap:wrap;gap:16px;align-items:center;justify-content:space-between}
.ex-t{display:flex;gap:14px;align-items:center}.ex-t p{margin:2px 0 0;opacity:.75}
.ex-i{width:42px;height:42px;border-radius:13px;display:grid;place-items:center;background:rgba(255,255,255,.1);flex:none}
.ex-a{display:flex;gap:10px;flex-wrap:wrap}
.ex select{min-height:44px;padding:0 14px;border-radius:12px;border:0;background:rgba(255,255,255,.1);color:#fff;font-weight:600}
.ex select option{color:#000}
.ex button{background:#fff;color:#0f1a17}
@media(max-width:480px){.bars li{grid-template-columns:minmax(0,1fr) auto}.track{grid-column:1/-1;grid-row:2}}
</style>
