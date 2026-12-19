<script setup>
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { state, muatData, posAktif, posInfo } from '../store.js'
import { api } from '../api.js'
import { kategoriUntuk, today, angka, formatAngka } from '../laporan.js'
import Icon from '../components/Icon.vue'

const route = useRoute(), router = useRouter()
const kosong = () => ({ jenis: 'masuk', tgl: today(), pos: 'ops', akun: '', posKe: 'bang', akunKe: '', kategori: '', alokasi: '', jumlah: '', ket: '' })
const f = reactive(kosong())
const lama = ref([])      // bukti yang sudah tersimpan
const dilepas = ref([])   // id bukti lama yang dilepas
const baru = ref([])      // { file, prev }
const msg = ref(''), ok = ref(false), sibuk = ref(false)
const editId = computed(() => (route.params.id ? +route.params.id : null))

function isiDari(id) {
  const t = state.trx.find((x) => x.id === id)
  if (!t) { if (state.dimuat) msg.value = 'Transaksi tidak ditemukan.'; return }
  Object.assign(f, { jenis: t.jenis, tgl: t.tgl, pos: t.pos, akun: t.akun, posKe: t.posKe || 'bang', akunKe: t.akunKe || '',
    kategori: t.kategori || '', alokasi: t.alokasi || '', jumlah: formatAngka(t.jumlah), ket: t.ket || '' })
  if (posInfo(t.pos)?.status === 'ditutup' || (t.posKe && posInfo(t.posKe)?.status === 'ditutup')) msg.value = 'Transaksi ini milik program yang sudah ditutup, jadi tidak bisa diubah. Buka kembali programnya terlebih dahulu.'
  lama.value = [...t.bukti]; dilepas.value = []
}
watch([editId, () => state.dimuat], () => {
  bersihkanBaru()
  if (editId.value) isiDari(editId.value)
  else {
    Object.assign(f, kosong()); lama.value = []; dilepas.value = []
    // Dibuka dari halaman program: /catat?pos=kode
    const q = route.query.pos
    if (q && posAktif().some((p) => p.kode === q)) f.pos = q
  }
}, { immediate: true })
// Pilih akun pertama secara otomatis
watch(() => state.akun, (a) => { if (!f.akun && a.length) f.akun = a[0].id; if (!f.akunKe && a.length) f.akunKe = a[0].id }, { immediate: true })

const tetapList = computed(() => posAktif().filter((p) => p.jenis === 'tetap'))
const programList = computed(() => posAktif().filter((p) => p.jenis === 'kegiatan'))
const alokasiList = computed(() => posInfo(f.pos)?.alokasi || [])
const kategoriList = computed(() => kategoriUntuk(f.jenis, f.pos, alokasiList.value))
// Ganti pos: alokasi lama tidak berlaku lagi
watch(() => f.pos, () => { if (!alokasiList.value.some((a) => a.id === +f.alokasi)) f.alokasi = '' })
// Pilih alokasi: isi kategori otomatis bila masih kosong / sama dengan alokasi sebelumnya
watch(() => f.alokasi, (id, lamaId) => {
  const a = alokasiList.value.find((x) => x.id === +id), b = alokasiList.value.find((x) => x.id === +lamaId)
  if (a && (!f.kategori || f.kategori === b?.nama)) f.kategori = a.nama
})
const perluApv = computed(() => f.jenis === 'keluar' && state.pengaturan.persetujuan && angka(f.jumlah) >= state.pengaturan.batas)
const labelAkun = computed(() => ({ masuk: 'Masuk ke akun', keluar: 'Dibayar dari akun', pindah: 'Dari akun' }[f.jenis]))

function onJumlah(e) { f.jumlah = formatAngka(angka(e.target.value)) }
function pilihFile(e) {
  for (const file of e.target.files) baru.value.push({ file, prev: file.type.startsWith('image/') ? URL.createObjectURL(file) : null })
  e.target.value = ''
}
function lepasBaru(i) { const [x] = baru.value.splice(i, 1); if (x?.prev) URL.revokeObjectURL(x.prev) }
function lepasLama(i) { const [x] = lama.value.splice(i, 1); dilepas.value.push(x.id) }
function bersihkanBaru() { baru.value.forEach((x) => x.prev && URL.revokeObjectURL(x.prev)); baru.value = [] }
onBeforeUnmount(bersihkanBaru)

/** Perkecil foto di browser sebelum diunggah (hemat kuota dan cepat di jaringan lambat). */
async function kecilkan(file) {
  if (!file.type.startsWith('image/') || file.type === 'image/gif') return file
  try {
    const bm = await createImageBitmap(file)
    const s = Math.min(1, 1600 / Math.max(bm.width, bm.height))
    const c = document.createElement('canvas')
    c.width = Math.round(bm.width * s); c.height = Math.round(bm.height * s)
    c.getContext('2d').drawImage(bm, 0, 0, c.width, c.height)
    const blob = await new Promise((r) => c.toBlob(r, 'image/jpeg', 0.82))
    return blob && blob.size < file.size ? new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : file
  } catch { return file }
}

async function simpan() {
  msg.value = ''; ok.value = false
  if (!f.akun) return (msg.value = 'Tambahkan akun kas dulu di menu Akun & pengaturan.')
  if (!angka(f.jumlah)) return (msg.value = 'Jumlah belum diisi.')
  if (!f.tgl) return (msg.value = 'Tanggal belum diisi.')
  if (f.tgl > today()) return (msg.value = 'Tanggal transaksi tidak boleh melewati hari ini.')
  if (f.jenis === 'pindah' && f.pos === f.posKe && +f.akun === +f.akunKe) return (msg.value = 'Asal dan tujuan tidak boleh sama.')
  sibuk.value = true
  try {
    const fd = new FormData()
    for (const k of ['jenis', 'tgl', 'pos', 'akun', 'ket']) fd.append(k, f[k] ?? '')
    fd.append('jumlah', angka(f.jumlah))
    if (f.jenis === 'pindah') { fd.append('posKe', f.posKe); fd.append('akunKe', f.akunKe) }
    else fd.append('kategori', f.kategori || alokasiList.value.find((a) => a.id === +f.alokasi)?.nama || '')
    if (f.jenis === 'keluar' && f.alokasi) fd.append('alokasi', f.alokasi)
    for (const id of dilepas.value) fd.append('hapus_bukti[]', id)
    for (const x of baru.value) fd.append('bukti[]', await kecilkan(x.file))
    const res = await api.post(editId.value ? `/transaksi/${editId.value}` : '/transaksi', fd)
    await muatData()
    ok.value = true
    msg.value = res.perlu ? 'Tersimpan, menunggu persetujuan ketua.' : 'Tersimpan.'
    bersihkanBaru()
    if (editId.value) router.push('/transaksi')
    else { const { jenis, tgl, pos, akun } = f; Object.assign(f, kosong(), { jenis, tgl, pos, akun }) }
  } catch (e) { msg.value = e.message }
  sibuk.value = false
}
</script>

<template>
  <section class="view">
    <h2>{{ editId ? 'Ubah transaksi' : 'Catat transaksi' }}</h2>
    <form class="f" autocomplete="off" novalidate @submit.prevent="simpan">
      <div class="full seg" role="radiogroup" aria-label="Jenis transaksi">
        <label><input v-model="f.jenis" type="radio" value="masuk"> Pemasukan</label>
        <label><input v-model="f.jenis" type="radio" value="keluar"> Pengeluaran</label>
        <label><input v-model="f.jenis" type="radio" value="pindah"> Pindah dana / setor</label>
      </div>
      <label>Tanggal<input v-model="f.tgl" type="date" :max="today()" required></label>
      <label>{{ f.jenis === 'pindah' ? 'Dari dana' : 'Dana' }}
        <select v-model="f.pos">
          <optgroup label="Pos tetap"><option v-for="p in tetapList" :key="p.kode" :value="p.kode">{{ p.nama }}</option></optgroup>
          <optgroup v-if="programList.length" label="Program"><option v-for="p in programList" :key="p.kode" :value="p.kode">{{ p.nama }}</option></optgroup>
        </select></label>
      <label>{{ labelAkun }}
        <select v-model="f.akun" required>
          <option v-if="!state.akun.length" value="">Tambah akun dulu</option>
          <option v-for="a in state.akun" :key="a.id" :value="a.id">{{ a.nama }}</option>
        </select></label>
      <template v-if="f.jenis === 'pindah'">
        <label>Ke dana<select v-model="f.posKe">
          <optgroup label="Pos tetap"><option v-for="p in tetapList" :key="p.kode" :value="p.kode">{{ p.nama }}</option></optgroup>
          <optgroup v-if="programList.length" label="Program"><option v-for="p in programList" :key="p.kode" :value="p.kode">{{ p.nama }}</option></optgroup>
        </select></label>
        <label>Ke akun<select v-model="f.akunKe"><option v-for="a in state.akun" :key="a.id" :value="a.id">{{ a.nama }}</option></select></label>
      </template>
      <label v-if="f.jenis === 'keluar' && alokasiList.length">Alokasi
        <select v-model="f.alokasi"><option value="">Tanpa alokasi</option><option v-for="a in alokasiList" :key="a.id" :value="a.id">{{ a.nama }}</option></select></label>
      <label v-if="f.jenis !== 'pindah'">Kategori
        <input v-model="f.kategori" list="kat-list" placeholder="Pilih atau ketik" maxlength="100">
        <datalist id="kat-list"><option v-for="k in kategoriList" :key="k" :value="k" /></datalist></label>
      <label>Jumlah (Rp)<input :value="f.jumlah" inputmode="numeric" placeholder="0" required @input="onJumlah"></label>
      <label class="full">Keterangan<input v-model="f.ket" maxlength="500" placeholder="Contoh: Semen 50 sak, Toko Bangunan Jaya"></label>
      <div class="full up">
        <span class="up-l">Foto bukti / nota <span class="mute">(opsional)</span></span>
        <div class="thumbs">
          <div v-for="(b, i) in lama" :key="'l' + b.id" class="th">
            <img v-if="b.tipe === 'img'" :src="api.buktiUrl(b.id)" alt="Bukti"><span v-else>PDF</span>
            <button type="button" aria-label="Lepas bukti" @click="lepasLama(i)">×</button>
          </div>
          <div v-for="(b, i) in baru" :key="'b' + i" class="th">
            <img v-if="b.prev" :src="b.prev" alt="Bukti baru"><span v-else>PDF</span>
            <button type="button" aria-label="Lepas bukti" @click="lepasBaru(i)">×</button>
          </div>
          <label class="add" for="foto"><Icon n="camera" :s="22" /><span>Tambah</span></label>
        </div>
        <input id="foto" type="file" accept="image/*,application/pdf" multiple class="sr" @change="pilihFile">
        <span class="mute small">Foto nota atau kuitansi (bisa langsung dari kamera), atau file PDF. Boleh lebih dari satu.</span>
      </div>
      <p v-if="perluApv" class="full mute" style="margin:0">Pengeluaran ini perlu persetujuan ketua. Saldo baru berkurang setelah disetujui.</p>
      <div class="full acts" style="margin:0">
        <button type="submit" :disabled="sibuk">{{ sibuk ? 'Menyimpan…' : editId ? 'Simpan perubahan' : 'Simpan' }}</button>
        <button v-if="editId" type="button" class="ghost" @click="router.push('/transaksi')">Batal</button>
        <span class="msg" :class="ok ? 'ok' : 'err'">{{ msg }}</span>
      </div>
    </form>
    <p class="mute">Gunakan <b>Pindah dana / setor</b> untuk menyetor tunai ke bank, menarik tunai, atau memindah dana antar pos (misalnya meminjam dana operasional untuk pembangunan). Saldo awal dicatat sebagai pemasukan dengan kategori "Saldo awal".</p>
  </section>
</template>

<style scoped>
.seg{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;padding:4px;border-radius:14px;background:var(--surface-2)}
.seg label{flex-direction:row;justify-content:center;align-items:center;text-align:center;min-height:44px;padding:6px 10px;border-radius:11px;cursor:pointer;font-weight:700;color:var(--mute);transition:background .2s,color .2s,box-shadow .2s;line-height:1.2}
.seg input{position:absolute;opacity:0;pointer-events:none}
.seg label:has(input:checked){background:var(--surface);color:var(--ink);box-shadow:var(--shadow)}
.seg label:has(input[value=masuk]:checked){color:var(--in)}.seg label:has(input[value=keluar]:checked){color:var(--out)}.seg label:has(input[value=pindah]:checked){color:var(--ops)}
.seg label:has(input:focus-visible){outline:3px solid color-mix(in srgb,var(--ops) 60%,transparent)}
.up{display:flex;flex-direction:column;gap:8px}
.up-l{font-size:14px;font-weight:600}
.sr{position:absolute;width:1px;height:1px;opacity:0;overflow:hidden}
.thumbs{display:flex;gap:10px;flex-wrap:wrap}
.th,.add{position:relative;width:84px;height:84px;border-radius:14px;overflow:hidden;display:grid;place-items:center;font-size:12px;font-weight:700}
.th{border:1.5px solid var(--line);background:var(--bg)}
.th img{width:100%;height:100%;object-fit:cover}
.th button{position:absolute;top:4px;right:4px;min-height:24px;width:24px;padding:0;border-radius:12px;font-size:14px;line-height:1;background:rgba(0,0,0,.6);color:#fff}
.add{border:2px dashed var(--line);color:var(--ops);cursor:pointer;flex-direction:column;align-content:center;gap:4px;font-weight:700;transition:border-color .2s,background .2s}
.add:hover{border-color:var(--ops);background:var(--ops-soft)}
#foto:focus-visible+span,.up:focus-within .add{border-color:var(--ops)}
@media(max-width:480px){.seg label{font-size:13px;padding:6px}}
</style>
