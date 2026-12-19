<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { state, muatData } from '../store.js'
import { api } from '../api.js'
import { rp, angka, formatAngka } from '../laporan.js'
import Icon from '../components/Icon.vue'

const route = useRoute(), router = useRouter()
const kode = computed(() => route.params.kode || null)
const pos = computed(() => (kode.value ? state.pos.find((p) => p.kode === kode.value) : null))
const tetap = computed(() => pos.value?.jenis === 'tetap')

const f = reactive({ nama: '', deskripsi: '', target: '', mulai: '', selesai: '' })
const alokasi = ref([])
const msg = ref(''), sibuk = ref(false)
let terisi = false
let uid = 0
const k = () => 'r' + ++uid

const CONTOH = [
  { label: 'Santunan anak yatim', nama: 'Santunan Anak Yatim', deskripsi: 'Santunan untuk anak yatim dan dhuafa di sekitar lingkungan.',
    alokasi: [['Uang santunan', 15000000, '50 anak × Rp 300.000'], ['Bingkisan / sembako', 3000000, ''], ['Konsumsi acara', 1500000, ''], ['Perlengkapan acara', 500000, '']] },
  { label: 'Qurban', nama: 'Qurban Idul Adha', deskripsi: 'Pengadaan dan penyembelihan hewan qurban.',
    alokasi: [['Pembelian hewan', 0, ''], ['Upah jagal', 0, ''], ['Kantong & distribusi', 0, ''], ['Konsumsi panitia', 0, '']] },
  { label: 'Bantuan bencana', nama: 'Donasi Bantuan Bencana', deskripsi: 'Penggalangan dana untuk korban bencana.',
    alokasi: [['Bantuan sembako', 0, ''], ['Bantuan tunai', 0, ''], ['Transportasi & distribusi', 0, '']] },
]

watch(pos, (p) => {
  if (terisi || !p) return
  terisi = true
  Object.assign(f, { nama: p.nama, deskripsi: p.deskripsi || '', target: formatAngka(p.target), mulai: p.mulai || '', selesai: p.selesai || '' })
  alokasi.value = p.alokasi.map((a) => ({ _k: k(), id: a.id, nama: a.nama, jumlah: formatAngka(a.jumlah), keterangan: a.keterangan || '' }))
}, { immediate: true })

const total = computed(() => alokasi.value.reduce((s, a) => s + angka(a.jumlah), 0))
const tambah = () => alokasi.value.push({ _k: k(), id: null, nama: '', jumlah: '', keterangan: '' })
const hapus = (i) => alokasi.value.splice(i, 1)
const geser = (i, d) => { const j = i + d; if (j < 0 || j >= alokasi.value.length) return; const a = alokasi.value; [a[i], a[j]] = [a[j], a[i]] }
function pakaiContoh(c) {
  if (!f.nama) f.nama = c.nama
  if (!f.deskripsi) f.deskripsi = c.deskripsi
  alokasi.value = c.alokasi.map(([nama, jumlah, keterangan]) => ({ _k: k(), id: null, nama, jumlah: formatAngka(jumlah), keterangan }))
  if (!angka(f.target) && total.value) f.target = formatAngka(total.value)
}
function targetDariAlokasi() { f.target = formatAngka(total.value) }

async function simpan() {
  msg.value = ''; sibuk.value = true
  const body = { ...f, target: angka(f.target), alokasi: alokasi.value.filter((a) => a.nama.trim()).map((a) => ({ ...a, jumlah: angka(a.jumlah) })) }
  try {
    if (kode.value) { await api.put(`/pos/${kode.value}`, body); await muatData(); router.push(`/program/${kode.value}`) }
    else { const r = await api.post('/pos', body); await muatData(); router.push(`/program/${r.kode}`) }
  } catch (e) { msg.value = e.message }
  sibuk.value = false
}
</script>

<template>
  <section class="view">
    <RouterLink :to="kode ? `/program/${kode}` : '/program'" class="back"><Icon n="arrow" :s="16" style="transform:rotate(180deg)" />Kembali</RouterLink>
    <div class="head"><div>
      <h2>{{ kode ? 'Ubah ' + (pos?.nama || 'program') : 'Buat program baru' }}</h2>
      <p class="mute">{{ tetap ? 'Ubah nama, keterangan, target, dan alokasi pos tetap.' : 'Program punya target, periode, dan rencana alokasi. Tutup program setelah kegiatan selesai.' }}</p>
    </div></div>

    <div v-if="!kode" class="contoh">
      <span class="mute small">Mulai dari contoh:</span>
      <button v-for="c in CONTOH" :key="c.label" type="button" class="ghost sm" @click="pakaiContoh(c)">{{ c.label }}</button>
    </div>

    <form class="f" @submit.prevent="simpan">
      <label class="full">Nama program<input v-model="f.nama" required maxlength="100" placeholder="Contoh: Santunan Anak Yatim Muharram 1448 H"></label>
      <label class="full">Keterangan<input v-model="f.deskripsi" maxlength="500" placeholder="Tujuan program, penerima manfaat, dan sebagainya"></label>
      <label>Target dana (Rp)<input :value="f.target" inputmode="numeric" placeholder="0 = tanpa target" @input="f.target = formatAngka(angka($event.target.value))"></label>
      <template v-if="!tetap">
        <label>Mulai<input v-model="f.mulai" type="date"></label>
        <label>Selesai (rencana)<input v-model="f.selesai" type="date"></label>
      </template>

      <div class="full al">
        <div class="al-h">
          <div><b>Rencana alokasi</b><p class="mute small">Rincian penggunaan dana. Saat mencatat pengeluaran, pilih alokasinya supaya realisasi terpantau.</p></div>
        </div>
        <TransitionGroup name="row" tag="ul" class="rows">
          <li v-for="(a, i) in alokasi" :key="a._k" class="row">
            <span class="no">{{ i + 1 }}</span>
            <input v-model="a.nama" class="n" placeholder="Nama alokasi, misal: Uang santunan" maxlength="100" :aria-label="`Nama alokasi ${i + 1}`">
            <input :value="a.jumlah" class="j" inputmode="numeric" placeholder="Rp 0" :aria-label="`Anggaran alokasi ${i + 1}`" @input="a.jumlah = formatAngka(angka($event.target.value))">
            <input v-model="a.keterangan" class="k" placeholder="Keterangan (opsional)" maxlength="300" :aria-label="`Keterangan alokasi ${i + 1}`">
            <span class="ctl-r">
              <button type="button" class="ic" aria-label="Naik" :disabled="i === 0" @click="geser(i, -1)">↑</button>
              <button type="button" class="ic" aria-label="Turun" :disabled="i === alokasi.length - 1" @click="geser(i, 1)">↓</button>
              <button type="button" class="ic del" aria-label="Hapus alokasi" @click="hapus(i)"><Icon n="x" :s="15" /></button>
            </span>
          </li>
        </TransitionGroup>
        <button type="button" class="ghost add" @click="tambah"><Icon n="plus" :s="16" />Tambah alokasi</button>
        <div v-if="alokasi.length" class="tot">
          <span>Total anggaran <b class="num">{{ rp(total) }}</b></span>
          <span v-if="angka(f.target) && total !== angka(f.target)" :class="total > angka(f.target) ? 'out' : 'mute'">
            {{ total > angka(f.target) ? 'Melebihi' : 'Kurang dari' }} target {{ rp(Math.abs(total - angka(f.target))) }}
            <button type="button" class="link k" @click="targetDariAlokasi">Samakan target</button>
          </span>
          <button v-else-if="!angka(f.target) && total" type="button" class="link k" @click="targetDariAlokasi">Jadikan target</button>
        </div>
        <p v-if="kode" class="mute small">Menghapus alokasi tidak menghapus transaksi. Pengeluaran yang memakainya menjadi "tanpa alokasi".</p>
      </div>

      <div class="full acts" style="margin:0">
        <button type="submit" :disabled="sibuk">{{ sibuk ? 'Menyimpan…' : kode ? 'Simpan perubahan' : 'Buat program' }}</button>
        <RouterLink :to="kode ? `/program/${kode}` : '/program'" class="btn ghost">Batal</RouterLink>
        <span class="msg err">{{ msg }}</span>
      </div>
    </form>
  </section>
</template>

<style scoped>
.back{display:inline-flex;align-items:center;gap:6px;font-size:14px;font-weight:600;color:var(--mute);text-decoration:none;margin-bottom:14px}
.contoh{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.al{display:flex;flex-direction:column;gap:10px;padding:18px;border-radius:16px;background:var(--surface-2)}
.al-h p{margin:2px 0 0}
.rows{list-style:none;margin:0;padding:0;display:grid;gap:8px}
.row{display:grid;grid-template-columns:28px minmax(0,2fr) minmax(0,1fr) minmax(0,2fr) auto;gap:8px;align-items:center;padding:8px;border-radius:14px;background:var(--surface);border:1px solid var(--line)}
.row input{min-height:42px;padding:8px 12px}
.no{font-weight:800;color:var(--mute);text-align:center;font-size:14px}
.ctl-r{display:flex;gap:4px}
.ic{min-height:36px;width:36px;padding:0;border-radius:10px;background:var(--surface-2);color:var(--ink);box-shadow:none;font-size:15px}
.ic:hover{transform:none;box-shadow:none}.ic:disabled{opacity:.35;cursor:default}
.ic.del{color:var(--out)}
.add{align-self:flex-start}
.tot{display:flex;flex-wrap:wrap;gap:6px 18px;align-items:center;font-size:15px}
.row-enter-active,.row-leave-active{transition:all .25s var(--ease)}
.row-enter-from,.row-leave-to{opacity:0;transform:translateY(-6px)}
@media(max-width:760px){
  .row{grid-template-columns:28px minmax(0,1fr) auto;grid-template-areas:"no n ctl" ". j j" ". k k"}
  .no{grid-area:no}.n{grid-area:n}.j{grid-area:j}.k{grid-area:k}.ctl-r{grid-area:ctl}
  .ctl-r .ic:not(.del){display:none}
}
</style>
