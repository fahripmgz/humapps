<script setup>
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { state, muatData } from '../store.js'
import { api } from '../api.js'
import { today } from '../laporan.js'
import { kecilkan } from '../gambar.js'
import Icon from '../components/Icon.vue'

const route = useRoute(), router = useRouter()
const id = computed(() => (route.params.id ? +route.params.id : null))
const k = computed(() => (id.value ? state.kegiatan.find((x) => x.id === id.value) : null))
const f = reactive({ judul: '', tanggal: today(), pos: '', ringkasan: '', isi: '', status: 'terbit' })
// Daftar foto gabungan: { lama: id } atau { baru: File, prev }; foto pertama menjadi sampul
const foto = ref([])
const dilepas = ref([])
const msg = ref(''), sibuk = ref(false)
let terisi = false

watch(k, (x) => {
  if (terisi || !x) return
  terisi = true
  Object.assign(f, { judul: x.judul, tanggal: x.tanggal, pos: x.pos || '', ringkasan: x.ringkasan || '', isi: x.isi || '', status: x.status })
  foto.value = x.foto.map((fid) => ({ key: 'l' + fid, lama: fid }))
}, { immediate: true })
// Dibuka dari halaman program: /kegiatan/baru?pos=kode
if (!id.value && route.query.pos) f.pos = String(route.query.pos)

let n = 0
function pilih(e) {
  for (const file of e.target.files) {
    if (!file.type.startsWith('image/')) { msg.value = `${file.name} bukan foto.`; continue }
    foto.value.push({ key: 'b' + ++n, baru: file, prev: URL.createObjectURL(file) })
  }
  e.target.value = ''
}
function lepas(i) {
  const [x] = foto.value.splice(i, 1)
  if (x.lama) dilepas.value.push(x.lama)
  if (x.prev) URL.revokeObjectURL(x.prev)
}
function geser(i, d) { const j = i + d; if (j < 0 || j >= foto.value.length) return; const a = foto.value; [a[i], a[j]] = [a[j], a[i]] }
function jadikanSampul(i) { const [x] = foto.value.splice(i, 1); foto.value.unshift(x) }
onBeforeUnmount(() => foto.value.forEach((x) => x.prev && URL.revokeObjectURL(x.prev)))

async function simpan() {
  msg.value = ''
  if (!f.judul.trim()) return (msg.value = 'Judul belum diisi.')
  if (foto.value.length > 12) return (msg.value = 'Maksimal 12 foto per kabar.')
  // Foto baru diletakkan setelah foto lama oleh server; bila foto baru dipilih sebagai sampul, unggah ulang urutannya setelah simpan
  sibuk.value = true
  try {
    const fd = new FormData()
    for (const key of ['judul', 'tanggal', 'pos', 'ringkasan', 'isi', 'status']) fd.append(key, f[key] ?? '')
    for (const x of dilepas.value) fd.append('hapus_foto[]', x)
    const lama = foto.value.filter((x) => x.lama), baru = foto.value.filter((x) => x.baru)
    // Server menaruh foto baru di belakang; agar urutan sesuai pilihan, foto lama yang berada setelah foto baru diurutkan ulang di simpan kedua
    for (const x of lama) fd.append('urutan_foto[]', x.lama)
    for (const x of baru) fd.append('foto[]', await kecilkan(x.baru))
    const r = await api.post(id.value ? `/kegiatan/${id.value}` : '/kegiatan', fd)
    const kid = r.id
    // Urutkan sesuai tampilan: ambil id foto baru dari server lalu kirim urutan lengkap
    if (baru.length && foto.value.findIndex((x) => x.baru) < foto.value.length - baru.length) {
      await muatData()
      const ids = state.kegiatan.find((x) => x.id === kid)?.foto || []
      const baruIds = ids.slice(ids.length - baru.length)
      let bi = 0
      const urut = foto.value.map((x) => (x.lama ? x.lama : baruIds[bi++]))
      const fd2 = new FormData()
      for (const key of ['judul', 'tanggal', 'pos', 'ringkasan', 'isi', 'status']) fd2.append(key, f[key] ?? '')
      for (const u of urut) fd2.append('urutan_foto[]', u)
      await api.post(`/kegiatan/${kid}`, fd2)
    }
    await muatData()
    router.push(`/kegiatan/${kid}`)
  } catch (e) { msg.value = e.message }
  sibuk.value = false
}
</script>

<template>
  <section class="view">
    <RouterLink :to="id ? `/kegiatan/${id}` : '/kegiatan'" class="back"><Icon n="arrow" :s="16" style="transform:rotate(180deg)" />Kembali</RouterLink>
    <div class="head"><div><h2>{{ id ? 'Ubah kabar kegiatan' : 'Tulis kabar kegiatan' }}</h2><p class="mute">Kabar yang diterbitkan tampil di halaman Beranda dan bisa dibaca siapa saja.</p></div></div>

    <form class="f" novalidate @submit.prevent="simpan">
      <label class="full">Judul<input v-model="f.judul" maxlength="150" required placeholder="Contoh: Santunan 50 anak yatim di bulan Muharram"></label>
      <label>Tanggal kegiatan<input v-model="f.tanggal" type="date"></label>
      <label>Program terkait (opsional)
        <select v-model="f.pos"><option value="">Tidak terkait program</option><option v-for="p in state.pos" :key="p.kode" :value="p.kode">{{ p.nama }}{{ p.status === 'ditutup' ? ' (selesai)' : '' }}</option></select>
      </label>
      <label class="full">Ringkasan <span class="mute" style="font-weight:400">(tampil di kartu, maks. 300 karakter)</span>
        <input v-model="f.ringkasan" maxlength="300" placeholder="Satu-dua kalimat inti kabar ini"></label>
      <label class="full">Isi kabar
        <textarea v-model="f.isi" rows="9" maxlength="20000" placeholder="Ceritakan kegiatannya. Pisahkan paragraf dengan baris kosong."></textarea></label>

      <div class="full up">
        <span class="up-l">Foto <span class="mute">(maks. 12, foto pertama menjadi sampul)</span></span>
        <TransitionGroup name="row" tag="div" class="thumbs">
          <div v-for="(x, i) in foto" :key="x.key" class="th" :class="{ sampul: i === 0 }">
            <img :src="x.lama ? api.fotoUrl(x.lama) : x.prev" alt="">
            <span v-if="i === 0" class="badge-s">Sampul</span>
            <span class="th-a">
              <button type="button" aria-label="Geser ke kiri" :disabled="i === 0" @click="geser(i, -1)">‹</button>
              <button v-if="i !== 0" type="button" class="txt" @click="jadikanSampul(i)">Sampul</button>
              <button type="button" aria-label="Geser ke kanan" :disabled="i === foto.length - 1" @click="geser(i, 1)">›</button>
              <button type="button" aria-label="Hapus foto" class="del" @click="lepas(i)">×</button>
            </span>
          </div>
          <label key="add" class="add" for="foto-k"><Icon n="camera" :s="24" /><span>Tambah foto</span></label>
        </TransitionGroup>
        <input id="foto-k" type="file" accept="image/*" multiple class="sr" @change="pilih">
      </div>

      <div class="full seg2" role="radiogroup" aria-label="Status">
        <label :class="{ on: f.status === 'terbit' }"><input v-model="f.status" type="radio" value="terbit"><b>Terbitkan</b><span class="mute small">Langsung tampil di Beranda</span></label>
        <label :class="{ on: f.status === 'draf' }"><input v-model="f.status" type="radio" value="draf"><b>Simpan sebagai draf</b><span class="mute small">Hanya terlihat oleh bendahara</span></label>
      </div>

      <div class="full acts" style="margin:0">
        <button type="submit" :disabled="sibuk">{{ sibuk ? 'Menyimpan…' : f.status === 'draf' ? 'Simpan draf' : id ? 'Simpan & terbitkan' : 'Terbitkan kabar' }}</button>
        <RouterLink :to="id ? `/kegiatan/${id}` : '/kegiatan'" class="btn ghost">Batal</RouterLink>
        <span class="msg err">{{ msg }}</span>
      </div>
    </form>
  </section>
</template>

<style scoped>
.back{display:inline-flex;align-items:center;gap:6px;font-size:14px;font-weight:600;color:var(--mute);text-decoration:none;margin-bottom:14px}
textarea{min-height:200px;line-height:1.6;resize:vertical}
.up{display:flex;flex-direction:column;gap:8px}
.up-l{font-size:14px;font-weight:600}
.sr{position:absolute;width:1px;height:1px;opacity:0;overflow:hidden}
.thumbs{display:flex;gap:10px;flex-wrap:wrap}
.th,.add{position:relative;width:132px;height:108px;border-radius:14px;overflow:hidden}
.th{border:2px solid transparent;background:var(--surface-2)}
.th.sampul{border-color:var(--ops)}
.th img{width:100%;height:100%;object-fit:cover;display:block}
.badge-s{position:absolute;top:6px;left:6px;font-size:11px;font-weight:800;padding:2px 8px;border-radius:999px;background:var(--ops);color:#fff}
.th-a{position:absolute;left:0;right:0;bottom:0;display:flex;justify-content:space-between;gap:2px;padding:4px;background:linear-gradient(transparent,rgba(0,0,0,.65))}
.th-a button{min-height:26px;min-width:26px;padding:0 6px;border-radius:8px;background:rgba(255,255,255,.92);color:#0f1a17;font-size:14px;box-shadow:none}
.th-a button:hover{transform:none;box-shadow:none}
.th-a button:disabled{opacity:.35}
.th-a .txt{font-size:11px;flex:1}
.th-a .del{color:var(--out)}
.add{border:2px dashed var(--line);color:var(--ops);cursor:pointer;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;font-size:13px;font-weight:700}
.add:hover{border-color:var(--ops);background:var(--ops-soft)}
.seg2{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.seg2 label{flex-direction:column;align-items:flex-start;gap:2px;padding:14px 16px;border-radius:14px;border:1.5px solid var(--line);cursor:pointer;position:relative}
.seg2 input{position:absolute;opacity:0}
.seg2 label.on{border-color:var(--ops);background:var(--ops-soft)}
.seg2 label:has(input:focus-visible){outline:3px solid color-mix(in srgb,var(--ops) 60%,transparent)}
.row-enter-active,.row-leave-active,.row-move{transition:all .25s var(--ease)}
.row-enter-from,.row-leave-to{opacity:0;transform:scale(.9)}
@media(max-width:520px){.seg2{grid-template-columns:1fr}.th,.add{width:calc(50% - 5px)}}
</style>
