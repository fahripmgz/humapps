<script setup>
import { computed, ref, watchEffect } from 'vue'
import { state } from '../store.js'
import { POS, rp, fBln, months, rekap, bulanIni } from '../laporan.js'
import { eksporExcel, eksporPdf } from '../ekspor.js'

const daftar = computed(() => months(state.trx))
const bln = ref(bulanIni())
const exBln = ref(bulanIni())
watchEffect(() => { if (!daftar.value.includes(bln.value)) bln.value = daftar.value[0] })

const blok = computed(() => ['ops', 'bang'].map((p) => {
  const r = rekap(state.trx, p, bln.value)
  const mx = Math.max(1, ...Object.values(r.inK), ...Object.values(r.outK))
  const urut = (o) => Object.entries(o).sort((a, b) => b[1] - a[1])
  return { p, r, mx, masuk: urut(r.inK), keluar: urut(r.outK) }
}))

const sibuk = ref(''), msg = ref('')
async function ekspor(jenis) {
  sibuk.value = jenis; msg.value = ''
  try { await (jenis === 'pdf' ? eksporPdf : eksporExcel)(state, exBln.value) }
  catch (e) { console.error(e); msg.value = 'Gagal membuat file. Coba lagi.' }
  sibuk.value = ''
}
</script>

<template>
  <section class="view">
    <h2>Rekap bulanan</h2>
    <div class="ctl"><label for="rk-bln">Bulan</label>
      <select id="rk-bln" v-model="bln"><option v-for="m in daftar" :key="m" :value="m">{{ fBln(m) }}</option></select>
    </div>
    <div class="rk">
      <div v-for="b in blok" :key="b.p" class="card" :class="b.p">
        <h3>Dana {{ POS[b.p].toLowerCase() }}</h3>
        <div class="ln"><span>Saldo awal {{ fBln(bln) }}</span><span class="num">{{ rp(b.r.awal) }}</span></div>
        <div class="grp">Pemasukan · <span class="num in">{{ rp(b.r.ti) }}</span></div>
        <div v-for="[k, v] in b.masuk" :key="'i' + k" class="kb"><span>{{ k }}</span><span class="tr"><i :style="{ width: (v / b.mx) * 100 + '%', background: 'var(--in)' }"></i></span><span class="num">{{ rp(v) }}</span></div>
        <div v-if="!b.masuk.length" class="mute none">Tidak ada</div>
        <div class="grp">Pengeluaran · <span class="num out">{{ rp(b.r.to) }}</span></div>
        <div v-for="[k, v] in b.keluar" :key="'o' + k" class="kb"><span>{{ k }}</span><span class="tr"><i :style="{ width: (v / b.mx) * 100 + '%', background: 'var(--out)' }"></i></span><span class="num">{{ rp(v) }}</span></div>
        <div v-if="!b.keluar.length" class="mute none">Tidak ada</div>
        <div class="ln b"><span>Saldo akhir</span><span class="num">{{ rp(b.r.akhir) }}</span></div>
      </div>
    </div>

    <div class="ex">
      <h3>Unduh laporan</h3>
      <select v-model="exBln" aria-label="Periode">
        <option value="">Seluruh periode</option>
        <option v-for="m in daftar" :key="m" :value="m">{{ fBln(m) }}</option>
      </select>
      <button :disabled="!!sibuk" @click="ekspor('pdf')">{{ sibuk === 'pdf' ? 'Menyiapkan…' : 'Unduh PDF' }}</button>
      <button :disabled="!!sibuk" @click="ekspor('xlsx')">{{ sibuk === 'xlsx' ? 'Menyiapkan…' : 'Unduh Excel' }}</button>
      <span>{{ msg }}</span>
    </div>
  </section>
</template>

<style>
.rk{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,460px),1fr));gap:16px}
.rk .card{padding:22px;border-radius:22px}.rk h3{padding-bottom:12px;border-bottom:4px solid}.rk .ops h3{border-color:var(--ops)}.rk .bang h3{border-color:var(--bang)}
.ln{display:flex;justify-content:space-between;gap:10px;padding:8px 0;border-bottom:1px solid var(--line)}
.ln.b{font-weight:800;border-bottom:0;margin-top:12px;border-top:2px solid var(--ink)}
.grp{margin:16px 0 4px;font-size:13px;font-weight:600;color:var(--mute)}
.kb{display:grid;grid-template-columns:minmax(0,9em) minmax(0,1fr) auto;gap:10px;align-items:center;padding:5px 0;font-size:15px}
.kb .tr{height:10px;background:var(--surface-2);border-radius:5px;overflow:hidden}.kb .tr i{display:block;height:100%;border-radius:5px;transform-origin:left;animation:growx .9s var(--ease) both}
@keyframes growx{from{transform:scaleX(0)}to{transform:scaleX(1)}}
.none{font-size:15px;padding:4px 0}
.ex{background:var(--hero);color:#f1f6f4;border-radius:22px;padding:18px 20px;margin-top:24px;display:flex;flex-wrap:wrap;gap:12px;align-items:center}
.ex h3{flex:1 1 100%;font-size:17px}.ex select{min-height:44px;padding:0 12px;border-radius:12px;border:0;background:rgba(255,255,255,.1);color:#fff}.ex select option{color:#000}.ex button{background:#fff;color:#0f1a17}
</style>
