<script setup>
import { computed } from 'vue'

const props = defineProps({ values: { type: Array, default: () => [] }, color: { type: String, default: 'currentColor' } })
const pts = computed(() => {
  const v = props.values.length ? props.values : [0, 0]
  const min = Math.min(...v), max = Math.max(...v), span = max - min || 1
  return v.map((x, i) => [(i / (v.length - 1 || 1)) * 100, 28 - ((x - min) / span) * 24])
})
const line = computed(() => pts.value.map(([x, y], i) => `${i ? 'L' : 'M'}${x.toFixed(2)} ${y.toFixed(2)}`).join(' '))
const area = computed(() => `${line.value} L100 32 L0 32 Z`)
</script>

<template>
  <svg class="spark" viewBox="0 0 100 32" preserveAspectRatio="none" aria-hidden="true">
    <path :d="area" :fill="color" opacity=".14" />
    <path :d="line" fill="none" :stroke="color" stroke-width="2" vector-effect="non-scaling-stroke" stroke-linejoin="round" stroke-linecap="round" />
  </svg>
</template>

<style scoped>
.spark{display:block;width:100%;height:48px}
</style>
