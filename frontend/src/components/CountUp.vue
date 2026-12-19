<script setup>
import { onBeforeUnmount, ref, watch } from 'vue'
import { rp } from '../laporan.js'

const props = defineProps({
  value: { type: Number, default: 0 },
  format: { type: Function, default: rp },
  duration: { type: Number, default: 1100 },
})
const shown = ref(0)
let raf = 0
const reduce = typeof matchMedia !== 'undefined' && matchMedia('(prefers-reduced-motion: reduce)').matches

watch(() => props.value, (to) => {
  cancelAnimationFrame(raf)
  if (reduce) { shown.value = to; return }
  const from = shown.value, start = performance.now()
  const step = (now) => {
    const k = Math.min(1, (now - start) / props.duration)
    shown.value = from + (to - from) * (1 - Math.pow(1 - k, 4))
    if (k < 1) raf = requestAnimationFrame(step)
  }
  raf = requestAnimationFrame(step)
}, { immediate: true })
onBeforeUnmount(() => cancelAnimationFrame(raf))
</script>

<template><span class="num">{{ format(shown) }}</span></template>
