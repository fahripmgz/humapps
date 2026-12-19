<script setup>
import { onMounted, onBeforeUnmount, ref } from 'vue'
import { api } from '../api.js'

defineProps({ judul: String, bukti: { type: Array, default: () => [] } })
const emit = defineEmits(['tutup'])
const btn = ref(null)
const esc = (e) => { if (e.key === 'Escape') emit('tutup') }
onMounted(() => { addEventListener('keydown', esc); btn.value?.focus() })
onBeforeUnmount(() => removeEventListener('keydown', esc))
</script>

<template>
  <div class="lb" role="dialog" aria-label="Bukti transaksi" @click.self="emit('tutup')">
    <div class="bar2"><span>{{ judul }}</span><button ref="btn" @click="emit('tutup')">Tutup</button></div>
    <div class="imgs">
      <div v-for="b in bukti" :key="b.id">
        <a v-if="b.tipe === 'pdf'" :href="api.buktiUrl(b.id)" target="_blank" rel="noopener">Buka nota PDF</a>
        <img v-else :src="api.buktiUrl(b.id)" alt="Bukti transaksi">
      </div>
    </div>
  </div>
</template>

<style>
.lb{position:fixed;inset:0;background:rgba(0,0,0,.85);display:flex;flex-direction:column;z-index:10;padding:16px}
.lb .bar2{display:flex;justify-content:space-between;align-items:center;color:#fff;gap:10px}.lb .bar2 button{background:#fff;color:#000}
.lb .imgs{flex:1;overflow:auto;display:flex;gap:16px;scroll-snap-type:x mandatory;margin-top:12px}
.lb .imgs>*{flex:0 0 100%;scroll-snap-align:center;display:grid;place-items:center}
.lb img{max-width:100%;max-height:100%;object-fit:contain}.lb a{color:#fff;font-weight:600;font-size:18px}
</style>
