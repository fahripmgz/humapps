<script setup>
import { computed, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { state, muatData, isBendahara } from '../store.js'
import { api } from '../api.js'
import { fTgl } from '../laporan.js'
import ProgramCard from '../components/ProgramCard.vue'
import KabarCard from '../components/KabarCard.vue'
import Lightbox from '../components/Lightbox.vue'
import Icon from '../components/Icon.vue'

const route = useRoute(), router = useRouter()
const k = computed(() => state.kegiatan.find((x) => x.id === +route.params.id))
const paragraf = computed(() => (k.value?.isi || '').split(/\n\s*\n/).map((p) => p.trim()).filter(Boolean))
const program = computed(() => (k.value?.pos ? state.pos.find((p) => p.kode === k.value.pos) : null))
const lainnya = computed(() => state.kegiatan.filter((x) => x.id !== k.value?.id && (x.status === 'terbit' || isBendahara())).slice(0, 3))
const lihat = ref(-1)
const konfirmasi = ref(false), err = ref('')
async function hapus() {
  try { await api.del(`/kegiatan/${k.value.id}`); await muatData(); router.push('/kegiatan') } catch (e) { err.value = e.message }
}
</script>

<template>
  <section v-if="k" class="view">
    <RouterLink to="/kegiatan" class="back"><Icon n="arrow" :s="16" style="transform:rotate(180deg)" />Semua kabar</RouterLink>
    <article class="art">
      <header>
        <span class="meta"><span v-if="k.status === 'draf'" class="draf">Draf, belum tampil ke publik</span><Icon n="calendar" :s="15" />{{ fTgl(k.tanggal) }}<template v-if="k.penulis"> · {{ k.penulis }}</template></span>
        <h1>{{ k.judul }}</h1>
        <p v-if="k.ringkasan" class="lead">{{ k.ringkasan }}</p>
        <div v-if="isBendahara()" class="acts">
          <RouterLink :to="`/kegiatan/${k.id}/ubah`" class="btn ghost"><Icon n="edit" :s="16" />Ubah</RouterLink>
          <template v-if="konfirmasi"><button class="danger" @click="hapus">Ya, hapus kabar</button><button class="ghost" @click="konfirmasi = false">Batal</button></template>
          <button v-else class="ghost" @click="konfirmasi = true"><Icon n="trash" :s="16" />Hapus</button>
          <span class="msg err">{{ err }}</span>
        </div>
      </header>

      <button v-if="k.foto.length" class="cover" type="button" aria-label="Perbesar foto" @click="lihat = 0">
        <img :src="api.fotoUrl(k.foto[0])" :alt="k.judul">
      </button>

      <div v-if="paragraf.length" class="isi">
        <p v-for="(p, i) in paragraf" :key="i">{{ p }}</p>
      </div>

      <div v-if="k.foto.length > 1" class="galeri">
        <h3>Galeri <span class="mute small">{{ k.foto.length }} foto</span></h3>
        <div class="g-grid">
          <button v-for="(f, i) in k.foto" :key="f" type="button" :aria-label="`Foto ${i + 1}`" @click="lihat = i"><img :src="api.fotoUrl(f)" alt="" loading="lazy"></button>
        </div>
      </div>
    </article>

    <div v-if="program" class="sec rel">
      <h3>Program terkait</h3>
      <div class="pg"><ProgramCard :p="program" /></div>
    </div>

    <div v-if="lainnya.length" class="sec">
      <div class="head"><div><h2>Kabar lainnya</h2></div></div>
      <div class="grid3"><KabarCard v-for="x in lainnya" :key="x.id" :k="x" /></div>
    </div>

    <Lightbox v-if="lihat >= 0" :judul="k.judul" :bukti="k.foto.map((id) => ({ id, tipe: 'img' }))" :url="api.fotoUrl" :mulai="lihat" @tutup="lihat = -1" />
  </section>
  <section v-else class="view"><p class="empty">{{ state.dimuat ? 'Kabar tidak ditemukan.' : 'Memuat…' }}</p></section>
</template>

<style scoped>
.back{display:inline-flex;align-items:center;gap:6px;font-size:14px;font-weight:600;color:var(--mute);text-decoration:none;margin-bottom:14px}
.art{max-width:820px;margin:0 auto}
.meta{display:flex;flex-wrap:wrap;align-items:center;gap:6px;font-size:14px;color:var(--mute)}
.draf{font-size:12px;font-weight:800;padding:3px 10px;border-radius:999px;background:var(--warn);color:#fff;margin-right:6px}
h1{font-size:clamp(28px,4.4vw,44px);letter-spacing:-.03em;margin:12px 0 10px}
.lead{font-size:clamp(17px,1.9vw,20px);color:var(--mute);margin:0}
.danger{background:var(--out)}
.cover{all:unset;cursor:zoom-in;display:block;margin:24px 0;border-radius:22px;overflow:hidden;box-shadow:var(--shadow)}
.cover img{width:100%;max-height:560px;object-fit:cover;display:block}
.isi{font-size:17px;line-height:1.8}
.isi p{margin:0 0 16px;white-space:pre-line}
.galeri{margin-top:24px}
.galeri h3{margin-bottom:12px}
.g-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px}
.g-grid button{all:unset;cursor:zoom-in;aspect-ratio:1;border-radius:14px;overflow:hidden;background:var(--surface-2)}
.g-grid img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .4s var(--ease)}
.g-grid button:hover img{transform:scale(1.06)}
.g-grid button:focus-visible{outline:3px solid var(--ops)}
.rel{max-width:820px;margin-left:auto;margin-right:auto}
.rel h3{margin-bottom:12px}
.pg{max-width:420px}
.grid3{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,320px),1fr));gap:16px}
</style>
