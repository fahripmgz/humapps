<script setup>
/* Kotak cara berdonasi: QRIS, rekening (bisa disalin), dan konfirmasi WhatsApp. Dipakai di Beranda dan halaman Donasi. */
import { computed, ref } from 'vue'
import { state, isBendahara } from '../store.js'
import { api } from '../api.js'
import { nomorWa } from '../gambar.js'
import Icon from './Icon.vue'
import Lightbox from './Lightbox.vue'

const props = defineProps({
  judul: { type: String, default: 'Salurkan kebaikan Anda' },
  untuk: { type: String, default: '' },          // tujuan donasi untuk pesan WhatsApp, mis. "program Qurban"
  sembunyiProgram: { type: Boolean, default: false },
})
const s = computed(() => state.pengaturan)
const program = computed(() => state.pos.filter((p) => p.jenis === 'kegiatan' && p.status === 'aktif'))
const qris = computed(() => s.value.qris || '')
const lihatQris = ref(false)

const baris = computed(() => (s.value.info_donasi || '').split('\n').map((t) => t.trim()).filter(Boolean).map((t) => {
  const no = (t.match(/\d[\d\s.-]{5,}\d/) || [])[0]
  return { t, no: no ? no.replace(/[^\d]/g, '') : '' }
}))
const disalin = ref('')
async function salin(no) {
  try { await navigator.clipboard.writeText(no); disalin.value = no }
  catch { disalin.value = 'gagal:' + no }
  setTimeout(() => { if (disalin.value.endsWith(no)) disalin.value = '' }, 2500)
}
const wa = computed(() => nomorWa(s.value.kontak))
const waLink = computed(() => {
  const tujuan = props.untuk ? ` untuk ${props.untuk}` : ''
  return `https://wa.me/${wa.value}?text=${encodeURIComponent(`Assalamu'alaikum, saya ingin mengonfirmasi donasi${tujuan} ke ${s.value.nama || 'lembaga'}.`)}`
})
</script>

<template>
<div class="dbox">
  <section v-if="baris.length || wa || qris || isBendahara()" class="donasi" :class="{ ada: qris }">
    <div class="dn-kiri">
      <span class="d-i"><Icon n="heart" :s="26" /></span>
      <h2>{{ judul }}</h2>
      <p class="op">Donasi Anda langsung tercatat di laporan dan bisa dipantau penggunaannya.</p>
      <div v-if="!sembunyiProgram && program.length" class="untuk">
        <span class="small op">Bisa untuk:</span>
        <RouterLink v-for="p in program.slice(0, 4)" :key="p.kode" :to="`/program/${p.kode}`" class="chip-p">{{ p.nama }}</RouterLink>
        <RouterLink to="/program/ops" class="chip-p">Operasional</RouterLink>
      </div>
    </div>
    <div v-if="qris" class="qris">
      <button type="button" class="q-img" aria-label="Perbesar QRIS" @click="lihatQris = true">
        <img :src="api.qrisUrl(qris)" alt="Kode QRIS untuk donasi" loading="lazy">
        <span class="zoom"><Icon n="search" :s="16" />Perbesar</span>
      </button>
      <div class="q-ket">
        <b>Scan QRIS</b>
        <span>Bisa dari semua aplikasi bank & dompet digital (GoPay, OVO, DANA, ShopeePay, m-banking).</span>
        <a :href="api.qrisUrl(qris, true)" class="btn q-unduh" download><Icon n="download" :s="16" />Unduh QRIS</a>
      </div>
    </div>
    <div class="dn-kanan">
      <ul v-if="baris.length" class="info">
        <li v-for="(b, i) in baris" :key="i">
          <span>{{ b.t }}</span>
          <button v-if="b.no" type="button" class="salin" @click="salin(b.no)">
            <Icon :n="disalin === b.no ? 'check' : 'copy'" :s="15" />{{ disalin === b.no ? 'Tersalin' : disalin === 'gagal:' + b.no ? b.no : 'Salin no.' }}
          </button>
        </li>
      </ul>
      <p v-else-if="!qris" class="op">Informasi rekening belum diisi. <RouterLink to="/pengaturan">Isi di Pengaturan</RouterLink>.</p>
      <a v-if="wa" :href="waLink" target="_blank" rel="noopener" class="btn putih wa"><Icon n="share" :s="17" />Konfirmasi donasi lewat WhatsApp</a>
      <span v-if="s.kontak" class="small op">Kontak pengurus: {{ s.kontak }}</span>
    </div>
  </section>

    <Lightbox v-if="lihatQris" judul="QRIS donasi" :bukti="[{ id: qris, tipe: 'img' }]" :url="(v) => api.qrisUrl(v)" @tutup="lihatQris = false" />
</div>
</template>

<style scoped>
.op{opacity:.85}
.btn.putih{background:#fff;color:#0f1a17}
/* ---- Donasi ---- */
.donasi{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:clamp(20px,4vw,40px);padding:clamp(24px,4vw,44px);border-radius:30px;background:linear-gradient(135deg,#0d7680,#0b5d65);color:#fff;box-shadow:0 30px 60px -30px rgba(13,118,128,.9);position:relative;overflow:hidden}
.donasi::after{content:"";position:absolute;right:-60px;top:-60px;width:240px;height:240px;border-radius:50%;background:rgba(255,255,255,.07)}
.donasi>*{position:relative;z-index:1}
.d-i{width:52px;height:52px;border-radius:16px;display:grid;place-items:center;background:rgba(255,255,255,.16);margin-bottom:14px}
.donasi h2{color:#fff;font-size:clamp(26px,3.4vw,36px);letter-spacing:-.03em}
.donasi p{margin:10px 0 0}
.untuk{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:20px}
.chip-p{font-size:13px;font-weight:700;padding:6px 12px;border-radius:999px;background:rgba(255,255,255,.14);color:#fff;text-decoration:none;transition:background .2s}
.chip-p:hover{background:rgba(255,255,255,.24)}
.dn-kanan{display:flex;flex-direction:column;gap:12px;align-items:flex-start}
.info{list-style:none;margin:0;padding:0;width:100%;display:grid;gap:8px}
.info li{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:14px 16px;border-radius:16px;background:rgba(255,255,255,.12);font-size:16px;line-height:1.5}
.salin{flex:none;min-height:36px;padding:0 12px;border-radius:10px;background:#fff;color:#0d7680;font-size:13px;gap:6px}
.wa{margin-top:4px}
.donasi a:not(.btn):not(.chip-p){color:#fff}
@media(max-width:860px){.donasi{grid-template-columns:1fr}}

/* QRIS */
.donasi.ada{grid-template-columns:minmax(0,1fr) auto minmax(0,1fr)}
.qris{display:flex;flex-direction:column;align-items:center;gap:12px;width:250px}
.q-img{position:relative;display:block;min-height:0;width:100%;padding:10px;border-radius:20px;background:#fff;box-shadow:0 18px 40px -18px rgba(0,0,0,.45)}
.q-img img{display:block;width:100%;height:auto;border-radius:10px}
.q-img:hover{transform:translateY(-2px)}
.zoom{position:absolute;right:16px;bottom:16px;display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:700;color:#fff;background:rgba(15,26,23,.78);padding:5px 10px;border-radius:999px}
.q-ket{display:flex;flex-direction:column;align-items:center;text-align:center;gap:4px;font-size:13px}
.q-ket b{font-size:15px}
.q-ket span{opacity:.85}
.q-unduh{margin-top:8px;min-height:38px;font-size:13px;background:rgba(255,255,255,.16);color:#fff;box-shadow:inset 0 0 0 1.5px rgba(255,255,255,.4)}
@media(max-width:1100px){.donasi.ada{grid-template-columns:minmax(0,1fr) auto}.donasi.ada .dn-kanan{grid-column:1/-1}}
@media(max-width:860px){.donasi.ada{grid-template-columns:1fr}.qris{width:min(300px,100%);margin:0 auto}}
</style>
