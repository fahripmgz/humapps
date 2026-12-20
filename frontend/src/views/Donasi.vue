<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { state, posInfo } from '../store.js'
import DonasiBox from '../components/DonasiBox.vue'
import ProgramCard from '../components/ProgramCard.vue'
import Icon from '../components/Icon.vue'

const route = useRoute(), router = useRouter()
const program = computed(() => state.pos.filter((p) => p.jenis === 'kegiatan' && p.status === 'aktif'))
const pilihan = computed(() => [
  ...state.pos.filter((p) => p.jenis === 'tetap').map((p) => ({ kode: p.kode, nama: p.kode === 'ops' ? 'Operasional masjid' : p.nama })),
  ...program.value.map((p) => ({ kode: p.kode, nama: p.nama })),
])
const untuk = computed(() => (pilihan.value.some((p) => p.kode === route.query.untuk) ? route.query.untuk : ''))
const namaUntuk = computed(() => (untuk.value ? pilihan.value.find((p) => p.kode === untuk.value)?.nama || '' : ''))
const frasaUntuk = computed(() => (!untuk.value ? '' : (posInfo(untuk.value)?.jenis === 'kegiatan' ? 'program ' : 'dana ') + namaUntuk.value))
function pilih(kode) { router.replace({ query: kode && kode !== untuk.value ? { untuk: kode } : {} }) }

const langkah = [
  { i: 'grid', j: 'Scan QRIS atau transfer', t: 'Pindai QRIS dari aplikasi bank atau dompet digital, atau transfer ke rekening masjid.' },
  { i: 'share', j: 'Konfirmasi ke pengurus', t: 'Kirim bukti lewat WhatsApp dan sebutkan tujuan donasi Anda.' },
  { i: 'wallet', j: 'Pantau di laporan', t: 'Bendahara mencatat donasi Anda. Penggunaannya bisa dipantau di menu Laporan.' },
]
</script>

<template>
  <section class="view">
    <div class="head">
      <div><h2>Donasi</h2><p class="mute">Infaq, shodaqoh, dan donasi program. Setiap rupiah tercatat dan bisa dipantau bersama.</p></div>
    </div>

    <div v-if="pilihan.length" class="untuk-w">
      <span class="small mute">Donasi untuk</span>
      <div class="chips">
        <button v-for="p in pilihan" :key="p.kode" type="button" class="chip" :class="{ on: untuk === p.kode }" :aria-pressed="untuk === p.kode" @click="pilih(p.kode)">{{ p.nama }}</button>
      </div>
    </div>

    <DonasiBox :judul="namaUntuk ? `Donasi untuk ${namaUntuk}` : 'Salurkan kebaikan Anda'" :untuk="frasaUntuk" sembunyi-program />

    <h3 class="sub">Cara berdonasi</h3>
    <ol class="langkah">
      <li v-for="(l, i) in langkah" :key="i">
        <span class="no">{{ i + 1 }}</span>
        <div><b><Icon :n="l.i" :s="16" />{{ l.j }}</b><p class="mute">{{ l.t }}</p></div>
      </li>
    </ol>

    <template v-if="program.length">
      <div class="head" style="margin-top:36px">
        <div><h3 class="sub" style="margin:0">Program yang sedang berjalan</h3><p class="mute">Lihat target dan penggunaan dananya sebelum berdonasi.</p></div>
        <RouterLink to="/program" class="more">Semua program <Icon n="arrow" :s="16" /></RouterLink>
      </div>
      <div class="grid"><ProgramCard v-for="p in program" :key="p.kode" :p="p" /></div>
    </template>
  </section>
</template>

<style scoped>
.untuk-w{display:flex;flex-direction:column;gap:8px;margin-bottom:16px}
.chips{display:flex;flex-wrap:wrap;gap:8px}
.chip{min-height:38px;padding:0 14px;border-radius:999px;font-size:14px;font-weight:600;background:var(--surface);color:var(--ink);box-shadow:inset 0 0 0 1.5px var(--line)}
.chip.on{background:var(--ops);color:#fff;box-shadow:none}
.chip:hover{transform:none}
.sub{font-size:20px;letter-spacing:-.02em;margin:36px 0 14px}
.langkah{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:12px}
.langkah li{display:flex;gap:14px;padding:18px;border-radius:18px;background:var(--surface);border:1px solid var(--line)}
.no{flex:none;width:34px;height:34px;border-radius:50%;display:grid;place-items:center;font-weight:800;background:var(--ops-soft);color:var(--ops)}
.langkah b{display:flex;align-items:center;gap:6px}
.langkah p{margin:4px 0 0;font-size:14px}
.more{display:inline-flex;align-items:center;gap:6px;font-size:14px;font-weight:700;text-decoration:none;color:var(--ops)}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,320px),1fr));gap:16px}
</style>
