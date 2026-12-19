<script setup>
import { computed, ref } from 'vue'
import { rp } from '../laporan.js'

const props = defineProps({ data: { type: Array, default: () => [] } })
const max = computed(() => Math.max(1, ...props.data.flatMap((d) => [d.masuk, d.keluar])))
const aktif = ref(null)
const singkat = (n) => n >= 1e9 ? (n / 1e9).toFixed(1).replace('.0', '') + ' M' : n >= 1e6 ? (n / 1e6).toFixed(1).replace('.0', '') + ' jt' : n >= 1e3 ? Math.round(n / 1e3) + ' rb' : String(n)
const fokus = computed(() => aktif.value ?? props.data.length - 1)
</script>

<template>
  <div class="trend">
    <div class="tr-info">
      <template v-if="data[fokus]">
        <span class="mute small">{{ data[fokus].label }} {{ data[fokus].m.slice(0, 4) }}</span>
        <span class="tr-v"><i class="dot in-bg"></i>Masuk <b class="num">{{ rp(data[fokus].masuk) }}</b></span>
        <span class="tr-v"><i class="dot out-bg"></i>Keluar <b class="num">{{ rp(data[fokus].keluar) }}</b></span>
      </template>
    </div>
    <div class="bars" @mouseleave="aktif = null">
      <button v-for="(d, i) in data" :key="d.m" class="col" :class="{ on: fokus === i }" type="button"
        :aria-label="`${d.label}: masuk ${rp(d.masuk)}, keluar ${rp(d.keluar)}`"
        @mouseenter="aktif = i" @focus="aktif = i" @click="aktif = i">
        <span class="pair">
          <span class="b in-bg" :style="{ height: (d.masuk / max) * 100 + '%', animationDelay: i * 60 + 'ms' }"></span>
          <span class="b out-bg" :style="{ height: (d.keluar / max) * 100 + '%', animationDelay: i * 60 + 30 + 'ms' }"></span>
        </span>
        <span class="lbl">{{ d.label }}</span>
      </button>
    </div>
    <div class="axis mute small"><span>0</span><span>{{ singkat(max) }}</span></div>
  </div>
</template>

<style scoped>
.trend{display:flex;flex-direction:column;gap:12px}
.tr-info{display:flex;flex-wrap:wrap;gap:6px 18px;align-items:center;min-height:24px;font-size:14px}
.tr-v{display:inline-flex;align-items:center;gap:6px}.dot{width:10px;height:10px;border-radius:3px;display:inline-block}
.in-bg{background:var(--in)}.out-bg{background:var(--out)}
.bars{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(0,1fr);gap:6px;height:180px;align-items:end}
.col{all:unset;cursor:pointer;height:100%;display:flex;flex-direction:column;align-items:center;gap:8px;border-radius:10px;padding:6px 0 0;transition:background .2s}
.col:hover,.col.on{background:var(--surface-2)}
.col:focus-visible{outline:3px solid color-mix(in srgb,var(--ops) 60%,transparent)}
.pair{flex:1;width:100%;display:flex;justify-content:center;align-items:flex-end;gap:4px;padding:0 6px}
.b{width:min(18px,40%);min-height:3px;border-radius:6px 6px 3px 3px;transform-origin:bottom;animation:grow .8s var(--ease) both}
@keyframes grow{from{transform:scaleY(0)}to{transform:scaleY(1)}}
.lbl{font-size:12px;font-weight:600;color:var(--mute);padding-bottom:6px}
.axis{display:flex;justify-content:space-between;border-top:1px dashed var(--line);padding-top:6px}
</style>
