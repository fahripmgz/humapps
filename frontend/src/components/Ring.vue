<script setup>
import { computed, onMounted, ref } from 'vue'

const props = defineProps({ pct: { type: Number, default: 0 }, size: { type: Number, default: 168 }, stroke: { type: Number, default: 14 }, color: { type: String, default: 'var(--bang)' } })
const r = computed(() => (props.size - props.stroke) / 2)
const C = computed(() => 2 * Math.PI * r.value)
const siap = ref(false)
onMounted(() => requestAnimationFrame(() => { siap.value = true }))
const offset = computed(() => C.value * (1 - (siap.value ? Math.max(0, Math.min(100, props.pct)) : 0) / 100))
</script>

<template>
  <div class="ring" :style="{ width: size + 'px', height: size + 'px' }">
    <svg :viewBox="`0 0 ${size} ${size}`" :width="size" :height="size" role="img" :aria-label="`${pct.toFixed(0)} persen`">
      <circle :cx="size / 2" :cy="size / 2" :r="r" fill="none" stroke="var(--surface-2)" :stroke-width="stroke" />
      <circle :cx="size / 2" :cy="size / 2" :r="r" fill="none" :stroke="color" :stroke-width="stroke" stroke-linecap="round"
        :stroke-dasharray="C" :stroke-dashoffset="offset" :transform="`rotate(-90 ${size / 2} ${size / 2})`" class="arc" />
    </svg>
    <div class="ring-c"><slot /></div>
  </div>
</template>

<style scoped>
.ring{position:relative;flex:none}
.ring .arc{transition:stroke-dashoffset 1.4s var(--ease)}
.ring-c{position:absolute;inset:0;display:grid;place-content:center;text-align:center}
</style>
