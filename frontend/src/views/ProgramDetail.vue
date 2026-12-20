<script setup>
import { computed, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { state, muatData, isBendahara, posAktif } from '../store.js'
import { api } from '../api.js'
import { rp, fTgl, statPos, realisasiAlokasi, saldo, namaAkun, POS, dihitung } from '../laporan.js'
import TabelTrx from '../components/TabelTrx.vue'
import Ring from '../components/Ring.vue'
import Icon from '../components/Icon.vue'
import KabarCard from '../components/KabarCard.vue'

const route = useRoute(), router = useRouter()
const p = computed(() => state.pos.find((x) => x.kode === route.params.kode))
const st = computed(() => (p.value ? statPos(state.trx, p.value.kode) : null))
const pct = computed(() => (p.value?.target > 0 ? Math.min(100, (st.value.kum / p.value.target) * 100) : 0))
const kabar = computed(() => state.kegiatan.filter((k) => k.pos === route.params.kode && (k.status === 'terbit' || isBendahara())))
const trx = computed(() => state.trx.filter((t) => t.pos === route.params.kode || t.posKe === route.params.kode))

const real = computed(() => realisasiAlokasi(state.trx, route.params.kode))
const alokasi = computed(() => (p.value?.alokasi || []).map((a) => {
  const r = real.value.per[a.id] || 0
  return { ...a, real: r, sisa: a.jumlah - r, pct: a.jumlah > 0 ? (r / a.jumlah) * 100 : (r > 0 ? 100 : 0) }
}))
const totAnggaran = computed(() => alokasi.value.reduce((s, a) => s + a.jumlah, 0))
const totReal = computed(() => alokasi.value.reduce((s, a) => s + a.real, 0) + real.value.tanpa)
const menunggu = computed(() => trx.value.filter((t) => t.status === 'menunggu' && t.pos === route.params.kode))

const periode = computed(() => {
  if (!p.value) return ''
  const { mulai, selesai } = p.value
  return [mulai && fTgl(mulai), selesai && fTgl(selesai)].filter(Boolean).join(' – ')
})

/* ---- Tutup program ---- */
const dialog = ref(false), tujuan = ref('ops'), catatan = ref(''), sibuk = ref(false), err = ref('')
const perAkun = computed(() => state.akun.map((a) => ({ ...a, v: saldo(state.trx, (x, y) => x === route.params.kode && y === a.id) })).filter((a) => a.v !== 0))
const sisa = computed(() => perAkun.value.reduce((s, a) => s + a.v, 0))
const tujuanList = computed(() => posAktif().filter((x) => x.kode !== route.params.kode))
async function tutup() {
  sibuk.value = true; err.value = ''
  try {
    await api.post(`/pos/${p.value.kode}/tutup`, { tujuan: tujuan.value, catatan: catatan.value })
    await muatData(); dialog.value = false
  } catch (e) { err.value = e.message }
  sibuk.value = false
}
async function buka() {
  err.value = ''
  try { await api.post(`/pos/${p.value.kode}/buka`); await muatData() } catch (e) { err.value = e.message }
}
async function hapus() {
  err.value = ''
  try { await api.del(`/pos/${p.value.kode}`); await muatData(); router.push('/program') } catch (e) { err.value = e.message }
}
const tutupInfo = computed(() => {
  if (!p.value || p.value.status !== 'ditutup') return null
  const t = state.trx.filter((x) => x.jenis === 'pindah' && (x.pos === p.value.kode || x.posKe === p.value.kode) && /\(penutupan program\)$/.test(x.ket || ''))
  const ke = t.find((x) => x.pos === p.value.kode)?.posKe || t.find((x) => x.posKe === p.value.kode)?.pos
  return { ke: ke ? POS[ke] : null }
})
</script>

<template>
  <section v-if="p" class="view" :style="{ '--c': p.warna }">
    <RouterLink to="/program" class="back"><Icon n="arrow" :s="16" style="transform:rotate(180deg)" />Semua program</RouterLink>

    <!-- Kepala -->
    <div class="ph">
      <div class="ph-main">
        <div class="ph-tags">
          <span class="st" :class="p.status">{{ p.status === 'aktif' ? 'Berjalan' : 'Selesai' }}</span>
          <span v-if="p.jenis === 'tetap'" class="st tetap">Pos tetap</span>
          <span v-if="periode" class="mute small per"><Icon n="calendar" :s="14" />{{ periode }}</span>
        </div>
        <h1>{{ p.nama }}</h1>
        <p v-if="p.deskripsi" class="mute">{{ p.deskripsi }}</p>
        <div v-if="!isBendahara() && p.status === 'aktif'" class="acts">
          <RouterLink :to="`/donasi?untuk=${p.kode}`" class="btn"><Icon n="heart" :s="17" />Donasi untuk program ini</RouterLink>
        </div>
        <div v-if="isBendahara()" class="acts">
          <template v-if="p.status === 'aktif'">
            <RouterLink :to="`/catat?pos=${p.kode}`" class="btn"><Icon n="plus" :s="17" />Catat transaksi</RouterLink>
            <RouterLink :to="`/program/${p.kode}/ubah`" class="btn ghost"><Icon n="edit" :s="16" />Ubah{{ p.jenis === 'kegiatan' ? ' & alokasi' : '' }}</RouterLink>
            <button v-if="p.jenis === 'kegiatan' && trx.length" class="ghost" @click="dialog = true; err = ''"><Icon n="lock" :s="16" />Tutup program</button>
            <button v-if="p.jenis === 'kegiatan' && !trx.length" class="ghost" @click="hapus"><Icon n="trash" :s="16" />Hapus</button>
          </template>
          <button v-else class="ghost" @click="buka"><Icon n="unlock" :s="16" />Buka kembali</button>
        </div>
        <p v-if="err && !dialog" class="msg err">{{ err }}</p>
      </div>
      <div class="ph-ring">
        <Ring :pct="pct" :size="150" :stroke="13" color="var(--c)">
          <b class="ring-p num">{{ p.target > 0 ? pct.toFixed(0) + '%' : '—' }}</b>
          <span class="mute small">{{ p.target > 0 ? 'dari target' : 'tanpa target' }}</span>
        </Ring>
      </div>
    </div>

    <div v-if="p.status === 'ditutup'" class="closed">
      <Icon n="lock" :s="20" />
      <div>
        <b>Program ditutup {{ fTgl((p.ditutupPada || '').slice(0, 10)) }}{{ p.ditutupOleh ? ' oleh ' + p.ditutupOleh : '' }}.</b>
        <span v-if="st.penutupan > 0"> Sisa dana {{ rp(st.penutupan) }} dialihkan ke {{ tutupInfo?.ke }}.</span>
        <span v-else-if="st.penutupan < 0"> Kekurangan {{ rp(-st.penutupan) }} ditutup dari {{ tutupInfo?.ke }}.</span>
        <span v-if="p.catatanTutup" class="mute"> “{{ p.catatanTutup }}”</span>
      </div>
    </div>

    <!-- Angka utama -->
    <div class="stats">
      <div><span class="mute small">Terkumpul</span><b class="num">{{ rp(st.kum) }}</b><span class="mute small">{{ st.donasi }} transaksi masuk</span></div>
      <div><span class="mute small">Terpakai</span><b class="num out">{{ rp(st.pakai) }}</b><span v-if="st.dialihkan" class="mute small">+ dialihkan {{ rp(st.dialihkan) }}</span></div>
      <div><span class="mute small">{{ p.status === 'aktif' ? 'Saldo' : 'Saldo akhir' }}</span><b class="num">{{ rp(st.saldo) }}</b></div>
      <div v-if="p.target > 0"><span class="mute small">Kekurangan target</span><b class="num">{{ rp(Math.max(0, p.target - st.kum)) }}</b></div>
    </div>

    <!-- Alokasi -->
    <article class="card pad sec">
      <header class="c-h">
        <div><h3>Rencana alokasi &amp; realisasi</h3><p class="mute small">Anggaran tiap pos pengeluaran dibanding dana yang sudah dipakai.</p></div>
        <RouterLink v-if="isBendahara() && p.status === 'aktif'" :to="`/program/${p.kode}/ubah`" class="more">Atur alokasi <Icon n="arrow" :s="15" /></RouterLink>
      </header>
      <ul v-if="alokasi.length || real.tanpa" class="alok">
        <li v-for="a in alokasi" :key="a.id">
          <div class="al-t"><b>{{ a.nama }}</b><span v-if="a.keterangan" class="mute small">{{ a.keterangan }}</span></div>
          <div class="al-n num"><b :class="{ over: a.sisa < 0 }">{{ rp(a.real) }}</b><span class="mute small"> / {{ rp(a.jumlah) }}</span></div>
          <div class="al-bar"><i :class="{ over: a.sisa < 0 }" :style="{ width: Math.min(100, a.pct) + '%' }"></i></div>
          <span class="al-s small" :class="a.sisa < 0 ? 'out' : 'mute'">{{ a.sisa < 0 ? 'Melebihi ' + rp(-a.sisa) : 'Sisa ' + rp(a.sisa) }}</span>
        </li>
        <li v-if="real.tanpa" class="tanpa">
          <div class="al-t"><b>Tanpa alokasi</b><span class="mute small">Pengeluaran yang tidak dikaitkan ke alokasi</span></div>
          <div class="al-n num"><b>{{ rp(real.tanpa) }}</b></div>
        </li>
      </ul>
      <p v-else class="empty">{{ p.jenis === 'kegiatan' ? 'Belum ada rencana alokasi.' : 'Pos ini tidak memakai rencana alokasi.' }}</p>
      <footer v-if="alokasi.length" class="al-tot">
        <span>Total anggaran <b class="num">{{ rp(totAnggaran) }}</b></span>
        <span>Realisasi <b class="num">{{ rp(totReal) }}</b></span>
        <span v-if="p.target > 0 && totAnggaran !== p.target" class="mute small">Target program {{ rp(p.target) }}</span>
      </footer>
    </article>

    <div v-if="kabar.length || (isBendahara() && p.jenis === 'kegiatan')" class="sec">
      <div class="head">
        <div><h2>Kabar kegiatan</h2><p class="mute">Dokumentasi program ini.</p></div>
        <RouterLink v-if="isBendahara()" :to="`/kegiatan/baru?pos=${p.kode}`" class="btn ghost"><Icon n="plus" :s="16" />Tulis kabar</RouterLink>
      </div>
      <div v-if="kabar.length" class="kgrid"><KabarCard v-for="k in kabar" :key="k.id" :k="k" /></div>
      <p v-else class="empty">Belum ada kabar untuk program ini.</p>
    </div>

    <div class="sec">
      <div class="head"><div><h2>Transaksi program</h2><p class="mute">{{ trx.length }} transaksi<template v-if="menunggu.length"> · {{ menunggu.length }} menunggu persetujuan</template></p></div></div>
      <TabelTrx :rows="trx" />
    </div>

    <!-- Dialog tutup program -->
    <Teleport to="body">
      <div v-if="dialog" class="dlg-bg" @click.self="dialog = false">
        <div class="dlg" role="dialog" aria-modal="true" aria-labelledby="dlg-t" @keydown.esc="dialog = false">
          <button type="button" class="x" aria-label="Tutup dialog" @click="dialog = false"><Icon n="x" :s="18" /></button>
          <h2 id="dlg-t">Tutup program</h2>
          <p class="mute">Setelah ditutup, program tidak bisa menerima transaksi baru dan transaksinya terkunci. Laporannya tetap bisa dilihat publik.</p>
          <template v-if="menunggu.length">
            <div class="warn">Masih ada {{ menunggu.length }} pengeluaran yang menunggu persetujuan ketua. Selesaikan dulu sebelum menutup program.</div>
            <div class="acts"><RouterLink to="/persetujuan" class="btn">Lihat persetujuan</RouterLink><button type="button" class="ghost" @click="dialog = false">Batal</button></div>
          </template>
          <template v-else>
            <div class="sisa">
              <span class="mute small">{{ sisa >= 0 ? 'Sisa dana program' : 'Kekurangan dana program' }}</span>
              <b class="num">{{ rp(Math.abs(sisa)) }}</b>
              <ul v-if="perAkun.length" class="mute small">
                <li v-for="a in perAkun" :key="a.id">{{ a.nama }}: <span class="num">{{ rp(a.v) }}</span></li>
              </ul>
            </div>
            <form class="f fl" @submit.prevent="tutup">
              <label v-if="perAkun.length">{{ sisa >= 0 ? 'Alihkan sisa dana ke' : 'Tutup kekurangan dari' }}
                <select v-model="tujuan" required><option v-for="x in tujuanList" :key="x.kode" :value="x.kode">{{ x.nama }}</option></select>
              </label>
              <p v-if="perAkun.length" class="mute small" style="margin:0">Dibuat otomatis sebagai transaksi pindah dana per akun, sehingga saldo program menjadi Rp 0.</p>
              <label>Catatan penutupan <input v-model="catatan" maxlength="500" placeholder="Contoh: Acara selesai 20 Desember, 50 anak menerima santunan"></label>
              <p v-if="err" class="msg err">{{ err }}</p>
              <div class="acts" style="margin:0">
                <button type="submit" :disabled="sibuk"><Icon n="lock" :s="16" />{{ sibuk ? 'Menutup…' : 'Tutup program' }}</button>
                <button type="button" class="ghost" @click="dialog = false">Batal</button>
              </div>
            </form>
          </template>
        </div>
      </div>
    </Teleport>
  </section>
  <section v-else class="view"><p class="empty">{{ state.dimuat ? 'Program tidak ditemukan.' : 'Memuat…' }}</p></section>
</template>

<style scoped>
.kgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,300px),1fr));gap:16px}
.back{display:inline-flex;align-items:center;gap:6px;font-size:14px;font-weight:600;color:var(--mute);text-decoration:none;margin-bottom:14px}
.back:hover{color:var(--ink)}
.ph{display:flex;gap:24px;align-items:center;justify-content:space-between;flex-wrap:wrap;padding:26px;border-radius:24px;background:var(--surface);border:1px solid var(--line);box-shadow:var(--shadow);position:relative;overflow:hidden}
.ph::before{content:"";position:absolute;left:0;top:0;bottom:0;width:5px;background:var(--c)}
.ph-main{flex:1 1 380px}
.ph h1{font-size:clamp(26px,4vw,36px);margin:10px 0 6px}
.ph p{margin:0}
.ph-tags{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.st{font-size:12px;font-weight:700;padding:3px 10px;border-radius:999px}
.st.aktif{color:var(--in);background:var(--in-soft)}.st.ditutup{color:var(--mute);background:var(--surface-2)}.st.tetap{color:var(--c);background:color-mix(in srgb,var(--c) 14%,transparent)}
.per{display:inline-flex;align-items:center;gap:5px}
.ph-ring{flex:none;margin:0 auto}
.ring-p{font-size:28px;font-weight:800;letter-spacing:-.03em;line-height:1}
.closed{display:flex;gap:12px;align-items:flex-start;margin-top:14px;padding:14px 18px;border-radius:16px;background:var(--surface-2);font-size:15px}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,200px),1fr));gap:12px;margin-top:16px}
.stats>div{display:flex;flex-direction:column;gap:2px;padding:18px;border-radius:18px;background:var(--surface);border:1px solid var(--line);box-shadow:var(--shadow)}
.stats b{font-size:22px;letter-spacing:-.02em}
.card.pad{padding:22px}
.c-h{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:12px}.c-h p{margin:2px 0 0}
.more{display:inline-flex;align-items:center;gap:6px;font-size:14px;font-weight:700;text-decoration:none;color:var(--c)}
.alok{list-style:none;margin:0;padding:0}
.alok li{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:6px 16px;padding:14px 0;border-bottom:1px solid var(--line)}
.alok li:last-child{border-bottom:0}
.al-t{display:flex;flex-direction:column;min-width:0}
.al-n{text-align:right}
.al-bar{grid-column:1/-1;height:8px;border-radius:999px;background:var(--surface-2);overflow:hidden}
.al-bar i{display:block;height:100%;border-radius:999px;background:var(--c);transform-origin:left;animation:gx 1s var(--ease) both}
.al-bar i.over,.over{color:var(--out)}.al-bar i.over{background:var(--out)}
@keyframes gx{from{transform:scaleX(0)}}
.al-s{grid-column:1/-1}
.tanpa{opacity:.8}
.al-tot{display:flex;flex-wrap:wrap;gap:6px 20px;align-items:center;padding-top:14px;margin-top:4px;border-top:2px solid var(--ink);font-size:15px}
.dlg-bg{position:fixed;inset:0;z-index:100;background:rgba(6,12,10,.55);backdrop-filter:blur(4px);display:grid;place-items:center;padding:16px;animation:fi .2s}
@keyframes fi{from{opacity:0}}
.dlg{width:min(520px,100%);max-height:90vh;overflow:auto;background:var(--surface);border-radius:22px;padding:24px;box-shadow:0 30px 60px -20px rgba(0,0,0,.5)}
.dlg{position:relative}.x{position:absolute;top:14px;right:14px;min-height:36px;width:36px;padding:0;border-radius:10px;background:var(--surface-2);color:var(--ink);box-shadow:none}
.dlg h2{font-size:24px;padding-right:40px}.dlg>p{margin:8px 0 14px}
.sisa{padding:16px;border-radius:16px;background:var(--surface-2);display:flex;flex-direction:column}
.sisa b{font-size:26px;letter-spacing:-.02em}.sisa ul{margin:6px 0 0;padding-left:18px}
.fl{box-shadow:none;border:0;padding:16px 0 0;grid-template-columns:1fr}
.warn{padding:14px;border-radius:14px;background:var(--warn-soft);color:var(--warn);font-weight:600}
@media(max-width:640px){.ph{padding:20px}}
</style>
