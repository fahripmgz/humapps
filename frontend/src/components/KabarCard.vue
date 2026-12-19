<script setup>
import { computed } from 'vue'
import { api } from '../api.js'
import { fTgl, POS, WARNA } from '../laporan.js'
import Icon from './Icon.vue'

const props = defineProps({ k: { type: Object, required: true }, besar: Boolean })
const cuplikan = computed(() => props.k.ringkasan || (props.k.isi || '').replace(/\s+/g, ' ').slice(0, 180))
const warna = computed(() => (props.k.pos ? WARNA[props.k.pos] : '#0d7680'))
</script>

<template>
  <RouterLink :to="`/kegiatan/${k.id}`" class="kc" :class="{ besar }" :style="{ '--c': warna }">
    <div class="kc-img">
      <img v-if="k.foto.length" :src="api.fotoUrl(k.foto[0])" :alt="k.judul" loading="lazy">
      <span v-else class="kc-ph"><Icon n="image" :s="besar ? 40 : 28" /></span>
      <span v-if="k.status === 'draf'" class="draf">Draf</span>
      <span v-if="k.foto.length > 1" class="nfoto"><Icon n="image" :s="13" />{{ k.foto.length }}</span>
    </div>
    <div class="kc-b">
      <span class="meta">
        <span>{{ fTgl(k.tanggal) }}</span>
        <span v-if="k.pos" class="tag-p">{{ POS[k.pos] }}</span>
      </span>
      <h3>{{ k.judul }}</h3>
      <p v-if="cuplikan" class="mute">{{ cuplikan }}</p>
    </div>
  </RouterLink>
</template>

<style scoped>
.kc{display:flex;flex-direction:column;border-radius:22px;overflow:hidden;background:var(--surface);border:1px solid var(--line);box-shadow:var(--shadow);text-decoration:none;color:var(--ink);transition:transform .25s var(--ease),box-shadow .25s}
.kc:hover{transform:translateY(-3px);box-shadow:0 18px 40px -20px rgba(15,26,23,.35)}
.kc:hover img{transform:scale(1.04)}
.kc-img{position:relative;aspect-ratio:16/10;background:color-mix(in srgb,var(--c) 16%,var(--surface-2));overflow:hidden}
.kc-img img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .6s var(--ease)}
.kc-ph{position:absolute;inset:0;display:grid;place-items:center;color:var(--c)}
.draf{position:absolute;top:12px;left:12px;font-size:12px;font-weight:800;padding:3px 10px;border-radius:999px;background:var(--warn);color:#fff}
.nfoto{position:absolute;bottom:10px;right:10px;display:inline-flex;align-items:center;gap:4px;font-size:12px;font-weight:700;padding:3px 9px;border-radius:999px;background:rgba(0,0,0,.55);color:#fff}
.kc-b{padding:16px 18px 20px;display:flex;flex-direction:column;gap:6px}
.meta{display:flex;flex-wrap:wrap;gap:6px 10px;align-items:center;font-size:13px;color:var(--mute)}
.tag-p{font-weight:700;color:var(--c);background:color-mix(in srgb,var(--c) 12%,transparent);padding:2px 9px;border-radius:999px}
h3{font-size:18px;line-height:1.25}
p{margin:0;font-size:15px;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
.besar .kc-img{aspect-ratio:16/9}
.besar h3{font-size:clamp(20px,2.6vw,26px)}
@media(min-width:900px){
  .besar{display:grid;grid-template-columns:1.25fr 1fr}
  .besar .kc-img{aspect-ratio:auto;min-height:320px}
  .besar .kc-b{padding:28px;justify-content:center}
}
</style>
