<script setup>
import { computed } from 'vue'
import { state } from '../store.js'
import { rp, fTglPendek, statPos } from '../laporan.js'
import Icon from './Icon.vue'

const props = defineProps({ p: { type: Object, required: true } })
const st = computed(() => statPos(state.trx, props.p.kode))
const pct = computed(() => (props.p.target > 0 ? Math.min(100, (st.value.kum / props.p.target) * 100) : 0))
const anggaran = computed(() => props.p.alokasi.reduce((a, x) => a + x.jumlah, 0))
const periode = computed(() => {
  const { mulai, selesai } = props.p
  if (mulai && selesai) return `${fTglPendek(mulai)} – ${fTglPendek(selesai)}`
  if (mulai) return `Mulai ${fTglPendek(mulai)}`
  if (selesai) return `Sampai ${fTglPendek(selesai)}`
  return ''
})
</script>

<template>
  <RouterLink :to="`/program/${p.kode}`" class="pc" :class="{ tutup: p.status === 'ditutup' }" :style="{ '--c': p.warna }">
    <div class="pc-h">
      <span class="pc-i"><Icon :n="p.kode === 'ops' ? 'heart' : p.kode === 'bang' ? 'build' : 'hand'" :s="20" /></span>
      <span class="st" :class="p.status">{{ p.status === 'aktif' ? 'Berjalan' : 'Selesai' }}</span>
    </div>
    <h3>{{ p.nama }}</h3>
    <p v-if="p.deskripsi" class="mute small desc">{{ p.deskripsi }}</p>
    <p v-if="periode" class="mute small per"><Icon n="calendar" :s="14" />{{ periode }}</p>

    <div class="pc-n">
      <span class="mute small">Terkumpul</span>
      <b class="num">{{ rp(st.kum) }}</b>
    </div>
    <template v-if="p.target > 0">
      <div class="bar"><i :style="{ width: pct + '%' }"></i></div>
      <div class="pc-t mute small"><span>{{ pct.toFixed(0) }}% dari {{ rp(p.target) }}</span><span v-if="st.donasi">{{ st.donasi }} donasi</span></div>
    </template>

    <dl class="pc-s">
      <div><dt>Terpakai</dt><dd class="num">{{ rp(st.pakai) }}</dd></div>
      <div v-if="p.status === 'aktif'"><dt>Saldo</dt><dd class="num">{{ rp(st.saldo) }}</dd></div>
      <div v-else><dt>Sisa dialihkan</dt><dd class="num">{{ rp(st.penutupan) }}</dd></div>
      <div v-if="p.alokasi.length"><dt>Anggaran</dt><dd class="num">{{ rp(anggaran) }}</dd></div>
    </dl>
    <span class="go">Lihat rincian <Icon n="arrow" :s="15" /></span>
  </RouterLink>
</template>

<style scoped>
.pc{position:relative;display:flex;flex-direction:column;gap:8px;padding:22px;border-radius:22px;background:var(--surface);border:1px solid var(--line);box-shadow:var(--shadow);text-decoration:none;color:var(--ink);overflow:hidden;transition:transform .25s var(--ease),box-shadow .25s}
.pc::before{content:"";position:absolute;left:0;right:0;top:0;height:4px;background:var(--c)}
.pc:hover{transform:translateY(-3px);box-shadow:0 18px 40px -20px rgba(15,26,23,.35)}
.pc.tutup{opacity:.85}
.pc-h{display:flex;justify-content:space-between;align-items:center}
.pc-i{width:42px;height:42px;border-radius:13px;display:grid;place-items:center;color:var(--c);background:color-mix(in srgb,var(--c) 14%,transparent)}
.st{font-size:12px;font-weight:700;padding:3px 10px;border-radius:999px}
.st.aktif{color:var(--in);background:var(--in-soft)}.st.ditutup{color:var(--mute);background:var(--surface-2)}
h3{font-size:18px;margin-top:4px}
.desc{margin:0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.per{margin:0;display:flex;align-items:center;gap:6px}
.pc-n{display:flex;flex-direction:column;margin-top:6px}
.pc-n b{font-size:26px;letter-spacing:-.03em;line-height:1.15}
.bar{height:8px;border-radius:999px;background:var(--surface-2);overflow:hidden}
.bar i{display:block;height:100%;border-radius:999px;background:var(--c);transform-origin:left;animation:gx 1s var(--ease) both}
@keyframes gx{from{transform:scaleX(0)}}
.pc-t{display:flex;justify-content:space-between;gap:8px}
.pc-s{display:grid;grid-template-columns:repeat(auto-fit,minmax(90px,1fr));gap:8px;margin:8px 0 0;padding-top:12px;border-top:1px solid var(--line)}
.pc-s div{display:flex;flex-direction:column}.pc-s dt{font-size:12px;color:var(--mute)}.pc-s dd{margin:0;font-weight:700;font-size:14px}
.go{display:inline-flex;align-items:center;gap:6px;margin-top:auto;padding-top:8px;font-size:14px;font-weight:700;color:var(--c)}
</style>
