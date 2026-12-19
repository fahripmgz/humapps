<script setup>
import { onMounted, reactive, ref, watch } from 'vue'
import { state, muatData } from '../store.js'
import { api } from '../api.js'
import { rp, saldo, angka, formatAngka } from '../laporan.js'

/* Akun kas */
const akunBaru = reactive({ nama: '', jenis: 'tunai' })
const aMsg = ref({ t: '', ok: false })
const dipakai = (id) => state.trx.some((t) => t.akun === id || t.akunKe === id)
async function tambahAkun() {
  try { await api.post('/akun', akunBaru); akunBaru.nama = ''; await muatData(); aMsg.value = { t: 'Akun ditambahkan.', ok: true } }
  catch (e) { aMsg.value = { t: e.message, ok: false } }
}
async function hapusAkun(a) {
  try { await api.del(`/akun/${a.id}`); await muatData() } catch (e) { aMsg.value = { t: e.message, ok: false } }
}

/* Pengaturan umum */
const s = reactive({ nama: '', target: '', persetujuan: false, batas: '', publik: true })
let ubah = false
watch(() => state.pengaturan, (p) => {
  if (ubah) return
  Object.assign(s, { nama: p.nama, target: formatAngka(p.target), persetujuan: p.persetujuan, batas: formatAngka(p.batas), publik: p.publik })
}, { immediate: true, deep: true })
const sMsg = ref({ t: '', ok: false })
async function simpanSet() {
  try {
    await api.put('/pengaturan', { ...s, target: angka(s.target), batas: angka(s.batas) })
    ubah = false; await muatData(); sMsg.value = { t: 'Tersimpan.', ok: true }
  } catch (e) { sMsg.value = { t: e.message, ok: false } }
}

/* Pengguna */
const pengguna = ref([])
const pBaru = reactive({ nama: '', username: '', password: '', peran: 'ketua' })
const pMsg = ref({ t: '', ok: false })
const edit = ref(null)
async function muatPengguna() { try { pengguna.value = await api.get('/pengguna') } catch (e) { pMsg.value = { t: e.message, ok: false } } }
async function tambahPengguna() {
  try { await api.post('/pengguna', pBaru); Object.assign(pBaru, { nama: '', username: '', password: '', peran: 'ketua' }); await muatPengguna(); pMsg.value = { t: 'Pengguna ditambahkan.', ok: true } }
  catch (e) { pMsg.value = { t: e.message, ok: false } }
}
function mulaiEdit(u) { edit.value = { ...u, aktif: !!+u.aktif, password: '' } }
async function simpanPengguna() {
  try { await api.put(`/pengguna/${edit.value.id}`, edit.value); edit.value = null; await muatPengguna(); pMsg.value = { t: 'Perubahan tersimpan.', ok: true } }
  catch (e) { pMsg.value = { t: e.message, ok: false } }
}

/* Kata sandi sendiri */
const pw = reactive({ lama: '', baru: '' }), pwMsg = ref({ t: '', ok: false })
async function gantiPw() {
  try { await api.post('/password', pw); Object.assign(pw, { lama: '', baru: '' }); pwMsg.value = { t: 'Kata sandi diganti.', ok: true } }
  catch (e) { pwMsg.value = { t: e.message, ok: false } }
}

/* Log */
const log = ref([])
const AKSI = { setup: 'Menyiapkan aplikasi', akun_tambah: 'Menambah akun', akun_ubah: 'Mengubah akun', akun_hapus: 'Menghapus akun',
  trx_tambah: 'Mencatat transaksi', trx_ubah: 'Mengubah transaksi', trx_hapus: 'Menghapus transaksi',
  persetujuan_setuju: 'Menyetujui pengeluaran', persetujuan_tolak: 'Menolak pengeluaran', persetujuan_batal: 'Membatalkan keputusan',
  pengaturan: 'Mengubah pengaturan', pengguna_tambah: 'Menambah pengguna', pengguna_ubah: 'Mengubah pengguna', ganti_password: 'Mengganti kata sandi' }
async function muatLog() { try { log.value = await api.get('/log') } catch { /* abaikan */ } }

onMounted(() => { muatPengguna(); muatLog() })
</script>

<template>
  <section class="view">
    <h2>Akun kas</h2>
    <p class="mute">Tempat uang disimpan: kas tunai dan rekening bank. Nama akun tampil di laporan publik, jadi cukup tulis nama bank tanpa nomor rekening lengkap.</p>
    <div class="card">
      <table class="stack">
        <thead><tr><th>Nama akun</th><th>Jenis</th><th class="r">Saldo</th><th></th></tr></thead>
        <tbody>
          <tr v-for="a in state.akun" :key="a.id">
            <td data-l="Nama akun">{{ a.nama }}</td><td data-l="Jenis">{{ a.jenis === 'bank' ? 'Rekening bank' : 'Tunai' }}</td>
            <td data-l="Saldo" class="r num">{{ rp(saldo(state.trx, (p, x) => x === a.id)) }}</td>
            <td class="r"><span v-if="dipakai(a.id)" class="mute small">Dipakai di transaksi</span><button v-else class="link" @click="hapusAkun(a)">Hapus</button></td>
          </tr>
          <tr v-if="!state.akun.length"><td colspan="4" class="empty">Belum ada akun. Tambahkan minimal satu, misalnya "Kas tunai".</td></tr>
        </tbody>
      </table>
    </div>
    <form class="f" @submit.prevent="tambahAkun">
      <label>Nama akun baru<input v-model="akunBaru.nama" placeholder="Contoh: Rekening BSI" required maxlength="100"></label>
      <label>Jenis<select v-model="akunBaru.jenis"><option value="tunai">Tunai</option><option value="bank">Rekening bank</option></select></label>
      <div class="acts" style="margin:0;align-self:end"><button type="submit">Tambah akun</button><span class="msg" :class="aMsg.ok ? 'ok' : 'err'">{{ aMsg.t }}</span></div>
    </form>

    <h2 class="sec">Pengaturan</h2>
    <form class="f" @submit.prevent="simpanSet" @input="ubah = true">
      <label>Nama lembaga<input v-model="s.nama" placeholder="Contoh: Masjid Al-Ikhlas" maxlength="150"></label>
      <label>Target dana pembangunan (Rp)<input :value="s.target" inputmode="numeric" placeholder="0" @input="s.target = formatAngka(angka($event.target.value))"></label>
      <label class="full chk"><input v-model="s.publik" type="checkbox"> Laporan bisa dilihat publik tanpa login</label>
      <label class="full chk"><input v-model="s.persetujuan" type="checkbox"> Pengeluaran perlu persetujuan ketua</label>
      <label v-if="s.persetujuan">Hanya untuk pengeluaran mulai dari (Rp)<input :value="s.batas" inputmode="numeric" placeholder="0 = semua pengeluaran" @input="s.batas = formatAngka(angka($event.target.value))"></label>
      <p class="full mute small" style="margin:0">Jika persetujuan aktif, pengeluaran baru berstatus <b>menunggu</b> dan belum mengurangi saldo sampai disetujui oleh pengguna berperan <b>ketua</b>. Bendahara tidak bisa menyetujui pengeluarannya sendiri.</p>
      <div class="full acts" style="margin:0"><button type="submit">Simpan pengaturan</button><span class="msg" :class="sMsg.ok ? 'ok' : 'err'">{{ sMsg.t }}</span></div>
    </form>

    <h2 class="sec">Pengguna</h2>
    <p class="mute">Bendahara mencatat transaksi dan mengatur aplikasi. Ketua menyetujui pengeluaran. Jamaah tidak perlu akun untuk melihat laporan.</p>
    <div class="card">
      <table class="stack">
        <thead><tr><th>Nama</th><th>Username</th><th>Peran</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <tr v-for="u in pengguna" :key="u.id">
            <td data-l="Nama">{{ u.nama }}</td><td data-l="Username">{{ u.username }}</td><td data-l="Peran">{{ u.peran }}</td>
            <td data-l="Status">{{ +u.aktif ? 'Aktif' : 'Nonaktif' }}</td>
            <td class="r"><button class="link k" @click="mulaiEdit(u)">Ubah</button></td>
          </tr>
        </tbody>
      </table>
    </div>
    <form v-if="edit" class="f" @submit.prevent="simpanPengguna">
      <h3 class="full">Ubah {{ edit.username }}</h3>
      <label>Nama<input v-model="edit.nama" required maxlength="100"></label>
      <label>Peran<select v-model="edit.peran"><option value="bendahara">Bendahara</option><option value="ketua">Ketua</option></select></label>
      <label>Kata sandi baru<input v-model="edit.password" type="password" autocomplete="new-password" placeholder="Kosongkan jika tidak diganti"></label>
      <label class="chk"><input v-model="edit.aktif" type="checkbox"> Aktif</label>
      <div class="full acts" style="margin:0"><button type="submit">Simpan</button><button type="button" class="ghost" @click="edit = null">Batal</button></div>
    </form>
    <form class="f" @submit.prevent="tambahPengguna">
      <h3 class="full">Tambah pengguna</h3>
      <label>Nama<input v-model="pBaru.nama" required maxlength="100"></label>
      <label>Username<input v-model="pBaru.username" required autocomplete="off" pattern="[a-z0-9._\-]{3,50}" title="Huruf kecil, angka, titik, garis bawah atau strip"></label>
      <label>Kata sandi awal<input v-model="pBaru.password" type="password" required minlength="8" autocomplete="new-password"></label>
      <label>Peran<select v-model="pBaru.peran"><option value="ketua">Ketua</option><option value="bendahara">Bendahara</option></select></label>
      <div class="full acts" style="margin:0"><button type="submit">Tambah pengguna</button><span class="msg" :class="pMsg.ok ? 'ok' : 'err'">{{ pMsg.t }}</span></div>
    </form>

    <h2 class="sec">Ganti kata sandi Anda</h2>
    <form class="f" @submit.prevent="gantiPw">
      <label>Kata sandi lama<input v-model="pw.lama" type="password" required autocomplete="current-password"></label>
      <label>Kata sandi baru<input v-model="pw.baru" type="password" required minlength="8" autocomplete="new-password"></label>
      <div class="acts" style="margin:0;align-self:end"><button type="submit">Ganti</button><span class="msg" :class="pwMsg.ok ? 'ok' : 'err'">{{ pwMsg.t }}</span></div>
    </form>

    <h2 class="sec">Log aktivitas</h2>
    <p class="mute">200 aktivitas terakhir: siapa mencatat, mengubah, menghapus, atau menyetujui.</p>
    <div class="card scroll">
      <table>
        <thead><tr><th>Waktu</th><th>Oleh</th><th>Aktivitas</th><th>Ref</th></tr></thead>
        <tbody>
          <tr v-for="l in log" :key="l.id"><td class="num">{{ l.dibuat }}</td><td>{{ l.oleh || '-' }}</td><td>{{ AKSI[l.aksi] || l.aksi }}</td><td class="num">{{ l.ref_id ? '#' + l.ref_id : '' }}</td></tr>
          <tr v-if="!log.length"><td colspan="4" class="empty">Belum ada aktivitas.</td></tr>
        </tbody>
      </table>
    </div>
  </section>
</template>
