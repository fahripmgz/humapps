<script setup>
import { onMounted, reactive, ref, watch } from 'vue'
import { state, muatData } from '../store.js'
import { api } from '../api.js'
import { rp, saldo, angka, formatAngka } from '../laporan.js'
import Icon from '../components/Icon.vue'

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
const s = reactive({ nama: '', target: '', persetujuan: false, batas: '', publik: true, tagline: '', alamat: '', kontak: '', info_donasi: '' })
let ubah = false
watch(() => state.pengaturan, (p) => {
  if (ubah) return
  Object.assign(s, { nama: p.nama, target: formatAngka(p.target), persetujuan: p.persetujuan, batas: formatAngka(p.batas), publik: p.publik, tagline: p.tagline || '', alamat: p.alamat || '', kontak: p.kontak || '', info_donasi: p.info_donasi || '' })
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
/* Logo & QRIS (gambar lembaga) */
const LABEL = { logo: 'Logo', qris: 'Gambar QRIS' }
const gMsg = ref({ logo: { t: '', ok: false }, qris: { t: '', ok: false } }), gSibuk = ref({ logo: false, qris: false })
async function unggahGambar(jenis, e) {
  const f = e.target.files[0]; e.target.value = ''
  if (!f) return
  if (!/^image\/(png|jpeg|webp)$/.test(f.type)) { gMsg.value[jenis] = { t: 'Gunakan file PNG, JPG, atau WEBP.', ok: false }; return }
  if (f.size > 3 * 1024 * 1024) { gMsg.value[jenis] = { t: 'Ukuran file maksimal 3 MB.', ok: false }; return }
  gSibuk.value[jenis] = true
  try { const fd = new FormData(); fd.append(jenis, f); await api.post('/' + jenis, fd); await muatData(); gMsg.value[jenis] = { t: LABEL[jenis] + ' diperbarui.', ok: true } }
  catch (err) { gMsg.value[jenis] = { t: err.message, ok: false } }
  gSibuk.value[jenis] = false
}
async function hapusGambar(jenis) {
  if (!confirm(`Hapus ${LABEL[jenis].toLowerCase()}?`)) return
  try { await api.del('/' + jenis); await muatData(); gMsg.value[jenis] = { t: LABEL[jenis] + ' dihapus.', ok: true } } catch (err) { gMsg.value[jenis] = { t: err.message, ok: false } }
}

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
  pengaturan: 'Mengubah pengaturan', program_tambah: 'Membuat program', program_ubah: 'Mengubah program', program_hapus: 'Menghapus program', program_tutup: 'Menutup program', program_buka: 'Membuka kembali program', kegiatan_tambah: 'Menulis kabar kegiatan', kegiatan_ubah: 'Mengubah kabar kegiatan', kegiatan_hapus: 'Menghapus kabar kegiatan', logo_ubah: 'Mengganti logo', logo_hapus: 'Menghapus logo', qris_ubah: 'Mengganti QRIS', qris_hapus: 'Menghapus QRIS', pengguna_tambah: 'Menambah pengguna', pengguna_ubah: 'Mengubah pengguna', ganti_password: 'Mengganti kata sandi' }
async function muatLog() { try { log.value = await api.get('/log') } catch { /* abaikan */ } }

onMounted(() => { muatPengguna(); muatLog() })
</script>

<template>
  <section class="view">
    <h2>Logo lembaga</h2>
    <p class="mute">Tampil di menu atas, ikon tab browser, Beranda, dan laporan PDF. Sebaiknya berbentuk persegi, PNG dengan latar transparan.</p>
    <div class="logo-box">
      <span class="lp" :class="{ kosong: !state.pengaturan.logo }">
        <img v-if="state.pengaturan.logo" :src="api.logoUrl(state.pengaturan.logo)" alt="Logo saat ini">
        <Icon v-else n="image" :s="28" />
      </span>
      <div class="acts" style="margin:0">
        <label class="btn" :class="{ dis: gSibuk.logo }"><Icon n="image" :s="16" />{{ gSibuk.logo ? 'Mengunggah…' : state.pengaturan.logo ? 'Ganti logo' : 'Unggah logo' }}
          <input type="file" accept="image/png,image/jpeg,image/webp" class="sr" :disabled="gSibuk.logo" @change="unggahGambar('logo', $event)"></label>
        <button v-if="state.pengaturan.logo" class="ghost" type="button" @click="hapusGambar('logo')">Hapus logo</button>
        <span class="msg" :class="gMsg.logo.ok ? 'ok' : 'err'">{{ gMsg.logo.t }}</span>
      </div>
    </div>

    <h2>QRIS donasi</h2>
    <p class="mute">Tampil di Beranda pada bagian donasi. Jamaah bisa memperbesar dan mengunduhnya untuk dipindai dari aplikasi bank atau dompet digital. Unggah gambar QRIS resmi yang utuh dan tajam (PNG atau JPG, maks. 3 MB).</p>
    <div class="logo-box">
      <span class="lp qp" :class="{ kosong: !state.pengaturan.qris }">
        <img v-if="state.pengaturan.qris" :src="api.qrisUrl(state.pengaturan.qris)" alt="QRIS saat ini">
        <Icon v-else n="grid" :s="28" />
      </span>
      <div class="acts" style="margin:0">
        <label class="btn" :class="{ dis: gSibuk.qris }"><Icon n="image" :s="16" />{{ gSibuk.qris ? 'Mengunggah…' : state.pengaturan.qris ? 'Ganti QRIS' : 'Unggah QRIS' }}
          <input type="file" accept="image/png,image/jpeg,image/webp" class="sr" :disabled="gSibuk.qris" @change="unggahGambar('qris', $event)"></label>
        <button v-if="state.pengaturan.qris" class="ghost" type="button" @click="hapusGambar('qris')">Hapus QRIS</button>
        <span class="msg" :class="gMsg.qris.ok ? 'ok' : 'err'">{{ gMsg.qris.t }}</span>
      </div>
    </div>

    <h2 class="sec">Akun kas</h2>
    <p class="mute">Tempat uang disimpan: kas tunai dan rekening bank. Nama akun tampil di laporan publik, jadi cukup tulis nama bank tanpa nomor rekening lengkap.</p>
    <ul class="card lst">
      <li v-for="a in state.akun" :key="a.id">
        <span class="li-i" :class="a.jenis"><Icon :n="a.jenis === 'bank' ? 'bank' : 'cash'" :s="18" /></span>
        <span class="li-b"><b>{{ a.nama }}</b><span class="mute small">{{ a.jenis === 'bank' ? 'Rekening bank' : 'Kas tunai' }}</span></span>
        <span class="li-r"><b class="num">{{ rp(saldo(state.trx, (p, x) => x === a.id)) }}</b>
          <span v-if="dipakai(a.id)" class="mute small">Dipakai di transaksi</span><button v-else class="link sm" @click="hapusAkun(a)">Hapus</button></span>
      </li>
      <li v-if="!state.akun.length" class="empty">Belum ada akun. Tambahkan minimal satu, misalnya "Kas tunai".</li>
    </ul>
    <form class="f" @submit.prevent="tambahAkun">
      <label>Nama akun baru<input v-model="akunBaru.nama" placeholder="Contoh: Rekening BSI" required maxlength="100"></label>
      <label>Jenis<select v-model="akunBaru.jenis"><option value="tunai">Tunai</option><option value="bank">Rekening bank</option></select></label>
      <div class="acts" style="margin:0;align-self:end"><button type="submit">Tambah akun</button><span class="msg" :class="aMsg.ok ? 'ok' : 'err'">{{ aMsg.t }}</span></div>
    </form>

    <h2 class="sec">Pengaturan</h2>
    <form class="f" @submit.prevent="simpanSet" @input="ubah = true">
      <label>Nama lembaga<input v-model="s.nama" placeholder="Contoh: Masjid Al-Ikhlas" maxlength="150"></label>
      <label class="full">Kalimat sambutan di Beranda<input v-model="s.tagline" maxlength="200" placeholder="Contoh: Bersama memakmurkan masjid, transparan dan amanah"></label>
      <label class="full">Alamat<input v-model="s.alamat" maxlength="300" placeholder="Jl. ... , Kelurahan, Kota"></label>
      <label>Nomor WhatsApp pengurus<input v-model="s.kontak" inputmode="tel" maxlength="30" placeholder="0812xxxxxxx"></label>
      <label class="full">Cara berdonasi <span class="mute" style="font-weight:400">(tampil di Beranda, boleh beberapa baris)</span>
        <textarea v-model="s.info_donasi" rows="5" maxlength="2000" placeholder="Transfer ke rekening BSI 1234567890 a.n. Masjid Al-Fatih&#10;Atau langsung ke kotak amal / bendahara setelah sholat Jumat"></textarea></label>
      <p class="mute small" style="margin:0;align-self:end">Target dana pembangunan dan program diatur di menu <RouterLink to="/program/bang">Program</RouterLink>.</p>
      <label class="full chk"><input v-model="s.publik" type="checkbox"> Laporan bisa dilihat publik tanpa login</label>
      <label class="full chk"><input v-model="s.persetujuan" type="checkbox"> Pengeluaran perlu persetujuan ketua</label>
      <label v-if="s.persetujuan">Hanya untuk pengeluaran mulai dari (Rp)<input :value="s.batas" inputmode="numeric" placeholder="0 = semua pengeluaran" @input="s.batas = formatAngka(angka($event.target.value))"></label>
      <p class="full mute small" style="margin:0">Jika persetujuan aktif, pengeluaran baru berstatus <b>menunggu</b> dan belum mengurangi saldo sampai disetujui oleh pengguna berperan <b>ketua</b>. Bendahara tidak bisa menyetujui pengeluarannya sendiri.</p>
      <div class="full acts" style="margin:0"><button type="submit">Simpan pengaturan</button><span class="msg" :class="sMsg.ok ? 'ok' : 'err'">{{ sMsg.t }}</span></div>
    </form>

    <h2 class="sec">Pengguna</h2>
    <p class="mute">Bendahara mencatat transaksi dan mengatur aplikasi. Ketua menyetujui pengeluaran. Jamaah tidak perlu akun untuk melihat laporan.</p>
    <ul class="card lst">
      <li v-for="u in pengguna" :key="u.id">
        <span class="li-i av">{{ u.nama.split(/\s+/).map((w) => w[0]).slice(0, 2).join('').toUpperCase() }}</span>
        <span class="li-b"><b>{{ u.nama }}</b><span class="mute small">@{{ u.username }} · <span class="cap">{{ u.peran }}</span><template v-if="!+u.aktif"> · nonaktif</template></span></span>
        <span class="li-r"><button class="ghost sm" @click="mulaiEdit(u)">Ubah</button></span>
      </li>
    </ul>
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
    <ul class="card lst log">
      <li v-for="l in log" :key="l.id">
        <span class="li-b"><b>{{ AKSI[l.aksi] || l.aksi }}<span v-if="l.ref_id" class="mute"> #{{ l.ref_id }}</span></b><span class="mute small">{{ l.oleh || 'Sistem' }} · {{ l.dibuat.slice(0, 16) }}</span></span>
      </li>
      <li v-if="!log.length" class="empty">Belum ada aktivitas.</li>
    </ul>
  </section>
</template>

<style scoped>
.qp{width:96px!important;height:128px!important;border-radius:14px!important}
.qp img{object-fit:contain}
.logo-box{display:flex;align-items:center;gap:18px;flex-wrap:wrap;padding:18px;border-radius:18px;background:var(--surface);border:1px solid var(--line);box-shadow:var(--shadow);margin-top:12px}
.lp{width:88px;height:88px;border-radius:20px;display:grid;place-items:center;background:repeating-conic-gradient(var(--surface-2) 0 25%,var(--surface) 0 50%) 0 0/16px 16px;border:1px solid var(--line);overflow:hidden;flex:none}
.lp img{width:100%;height:100%;object-fit:contain}
.lp.kosong{color:var(--mute)}
.sr{position:absolute;width:1px;height:1px;opacity:0;overflow:hidden}
.btn.dis{opacity:.6;pointer-events:none}
.btn:has(.sr:focus-visible){outline:3px solid color-mix(in srgb,var(--ops) 60%,transparent)}
.lst{list-style:none;margin:0;padding:4px 18px}
.lst li{display:flex;align-items:center;gap:12px;padding:14px 0;border-bottom:1px solid var(--line)}
.lst li:last-child{border-bottom:0}
.li-i{width:40px;height:40px;border-radius:12px;display:grid;place-items:center;flex:none;background:var(--surface-2)}
.li-i.bank{color:var(--ops)}.li-i.tunai{color:var(--warn)}
.li-i.av{border-radius:50%;background:var(--ops-soft);color:var(--ops);font-weight:800;font-size:13px}
.li-b{flex:1;display:flex;flex-direction:column;min-width:0;line-height:1.35}
.li-b b{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.li-r{display:flex;flex-direction:column;align-items:flex-end;gap:2px;text-align:right}
.cap{text-transform:capitalize}
.log{max-height:520px;overflow:auto}
.log li{padding:10px 0}
.log b{font-size:14px;font-weight:600}
</style>
