<script setup>
import { computed, onMounted, ref } from 'vue'
import { rp } from '../laporan.js'

// items: [[label, nilai], ...] sudah terurut menurun
const props = defineProps({ items: { type: Array, default: () => [] } })
const WARNA = ['var(--out)', 'var(--bang)', 'var(--ops)', 'var(--warn)', 'var(--in)', 'var(--mute)']
const data = computed(() => {
  const top = props.items.slice(0, 5)
  const sisa = props.items.slice(5).reduce((a, [, v]) => a + v, 0)
  if (sisa) top.push(['Lainnya', sisa])
  return top
})
const singkat = (n) => n >= 1e9 ? 'Rp ' + (n / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' M' : n >= 1e6 ? 'Rp ' + (n / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt' : rp(n)
const total = computed(() => data.value.reduce((a, [, v]) => a + v, 0))
const R = 52, C = 2 * Math.PI * R
const siap = ref(false)
onMounted(() => requestAnimationFrame(() => { siap.value = true }))
const seg = computed(() => {
  let acc = 0
  return data.value.map(([k, v], i) => {
    const frac = total.value ? v / total.value : 0
    const s = { k, v, frac, color: WARNA[i % WARNA.length], dash: `${siap.value ? Math.max(0, frac * C - 2) : 0} ${C}`, off: -acc * C }
    acc += frac
    return s
  })
})
</script>

<template>
  <div class="donut">
    <div class="d-chart">
      <svg viewBox="0 0 140 140" role="img" aria-label="Komposisi pengeluaran">
        <circle cx="70" cy="70" :r="R" fill="none" stroke="var(--surface-2)" stroke-width="18" />
        <circle v-for="s in seg" :key="s.k" cx="70" cy="70" :r="R" fill="none" :stroke="s.color" stroke-width="18"
          :stroke-dasharray="s.dash" :stroke-dashoffset="s.off" transform="rotate(-90 70 70)" class="d-seg" />
      </svg>
      <div class="d-c"><span class="mute small">Total</span><b class="num">{{ singkat(total) }}</b></div>
    </div>
    <ul class="d-leg">
      <li v-for="s in seg" :key="s.k">
        <i :style="{ background: s.color }"></i><span class="d-k">{{ s.k }}</span>
        <span class="mute small">{{ Math.round(s.frac * 100) }}%</span><b class="num">{{ rp(s.v) }}</b>
      </li>
    </ul>
  </div>
</template>

<style scoped>
.donut{display:flex;gap:24px;align-items:center;flex-wrap:wrap}
.d-chart{position:relative;width:180px;height:180px;flex:none;margin:0 auto}
.d-chart svg{width:100%;height:100%}
.d-seg{transition:stroke-dasharray 1.1s var(--ease)}
.d-c{position:absolute;inset:0;display:grid;place-content:center;text-align:center;line-height:1.25}.d-c b{font-size:18px;letter-spacing:-.02em}
.d-leg{list-style:none;margin:0;padding:0;flex:1 1 220px;display:grid;gap:8px}
.d-leg li{display:grid;grid-template-columns:auto minmax(0,1fr) auto auto;gap:10px;align-items:center;font-size:14px;padding:6px 0;border-bottom:1px solid var(--line)}
.d-leg li:last-child{border-bottom:0}
.d-leg i{width:10px;height:10px;border-radius:3px}.d-k{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
</style>
