<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { state, isBendahara } from '../store.js'
import { api } from '../api.js'
import { saldo, bulanIni, arusBulan, dihitung, seriBulanan } from '../laporan.js'
import { nomorWa } from '../gambar.js'
import { useGeser } from '../geser.js'
import CountUp from '../components/CountUp.vue'
import ProgramCard from '../components/ProgramCard.vue'
import KabarCard from '../components/KabarCard.vue'
import BarTrend from '../components/BarTrend.vue'
import Icon from '../components/Icon.vue'
import Lightbox from '../components/Lightbox.vue'

const s = computed(() => state.pengaturan)
const m = bulanIni(), tahun = m.slice(0, 4)
const total = computed(() => saldo(state.trx))
const program = computed(() => state.pos.filter((p) => p.jenis === 'kegiatan' && p.status === 'aktif'))
const programSelesai = computed(() => state.pos.filter((p) => p.jenis === 'kegiatan' && p.status === 'ditutup').length)
const kabar = computed(() => state.kegiatan.filter((k) => k.status === 'terbit' || isBendahara()))
const logoRusak = ref('')
const logo = computed(() => (s.value.logo && s.value.logo !== logoRusak.value ? api.logoUrl(s.value.logo) : ''))
const qris = computed(() => s.value.qris || '')
const lihatQris = ref(false)

/* ---- Angka ---- */
const masukBulan = computed(() => { const a = arusBulan(state.trx, m); return a.masuk - a.saldoAwal })
const tahunIni = computed(() => {
  let masuk = 0, keluar = 0
  for (const t of state.trx) {
    if (!t.tgl.startsWith(tahun) || !dihitung(t)) continue
    if (t.jenis === 'masuk' && t.kategori !== 'Saldo awal') masuk += t.jumlah
    if (t.jenis === 'keluar') keluar += t.jumlah
  }
  return { masuk, keluar }
})
const jmlTrx = computed(() => state.trx.filter(dihitung).length)
const seri = computed(() => seriBulanan(state.trx, 6))

/* ---- Slideshow foto kegiatan di hero ---- */
const slides = computed(() => state.kegiatan.filter((k) => k.status === 'terbit' && k.foto.length).slice(0, 5))
const aktif = ref(0)
let timer
const reduce = typeof matchMedia !== 'undefined' && matchMedia('(prefers-reduced-motion: reduce)').matches
function mulaiSlide() {
  clearInterval(timer)
  if (reduce || slides.value.length < 2) return
  timer = setInterval(() => { aktif.value = (aktif.value + 1) % slides.value.length }, 6000)
}
function pilihSlide(i) { aktif.value = i; mulaiSlide() }
watch(() => slides.value.length, () => { aktif.value = 0; mulaiSlide() })
onMounted(mulaiSlide)
onBeforeUnmount(() => clearInterval(timer))

/* ---- Carousel program ---- */
const car = useGeser()

/* ---- Donasi: baris info, nomor rekening bisa disalin ---- */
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
const waLink = computed(() => `https://wa.me/${wa.value}?text=${encodeURIComponent(`Assalamu'alaikum, saya ingin berdonasi untuk ${s.value.nama || 'lembaga'}.`)}`)
</script>

<template>
  <div class="home">
    <template v-if="!state.dimuat">
      <div class="skel" style="height:520px;margin-top:20px"></div>
    </template>

    <template v-else>
      <!-- ============ HERO ============ -->
      <section class="hero" :class="{ foto: slides.length }">
        <div class="bg" aria-hidden="true">
          <img v-for="(k, i) in slides" :key="k.id" :src="api.fotoUrl(k.foto[0])" :class="{ on: i === aktif }" alt="">
          <span class="pola"></span>
          <span class="gelap"></span>
        </div>
        <div class="hero-in">
          <div class="txt">
            <img v-if="logo" :src="logo" class="h-logo rise" alt="" @error="logoRusak = s.logo">
            <span class="eyebrow rise">Assalamu'alaikum, selamat datang di</span>
            <h1 class="rise" style="animation-delay:.06s">{{ s.nama || 'Kas Donasi' }}</h1>
            <p class="tagline rise" style="animation-delay:.12s">{{ s.tagline || 'Laporan keuangan terbuka: setiap rupiah donasi tercatat dan bisa dipantau bersama.' }}</p>
            <p v-if="s.alamat" class="alamat rise" style="animation-delay:.16s"><Icon n="home" :s="15" />{{ s.alamat }}</p>
            <div class="cta rise" style="animation-delay:.2s">
              <RouterLink to="/program" class="btn putih"><Icon n="heart" :s="18" />Dukung program</RouterLink>
              <RouterLink to="/laporan" class="btn kaca">Laporan keuangan<Icon n="arrow" :s="16" /></RouterLink>
            </div>
            <p v-if="isBendahara() && (!s.tagline || !logo)" class="hint"><Icon n="edit" :s="14" />Lengkapi logo, kalimat sambutan, dan cara berdonasi di <RouterLink to="/pengaturan">Pengaturan</RouterLink>.</p>
          </div>
          <RouterLink v-if="slides.length" :to="`/kegiatan/${slides[aktif].id}`" class="cap">
            <span class="small">Dokumentasi kegiatan</span><b>{{ slides[aktif].judul }}</b>
          </RouterLink>
          <div v-if="slides.length > 1" class="dots" role="tablist" aria-label="Foto kegiatan">
            <button v-for="(k, i) in slides" :key="k.id" type="button" role="tab" :aria-selected="i === aktif" :aria-label="`Foto ${i + 1}`" :class="{ on: i === aktif }" @click="pilihSlide(i)"></button>
          </div>
        </div>
      </section>

      <!-- Angka di bawah hero -->
      <div class="stats">
        <div class="st rise" style="animation-delay:.25s"><span class="si ops"><Icon n="wallet" :s="20" /></span><span><small>Saldo seluruh dana</small><b><CountUp :value="total" /></b></span></div>
        <div class="st rise" style="animation-delay:.3s"><span class="si masuk"><Icon n="in" :s="20" /></span><span><small>Donasi bulan ini</small><b><CountUp :value="masukBulan" /></b></span></div>
        <div class="st rise" style="animation-delay:.35s"><span class="si bang"><Icon n="hand" :s="20" /></span><span><small>Program berjalan</small><b class="num">{{ program.length }}</b></span></div>
      </div>

      <!-- ============ PROGRAM ============ -->
      <section class="blok">
        <div v-reveal class="judul">
          <div><span class="kicker">Program</span><h2>Mari ikut berkontribusi</h2><p class="mute">Pilih program yang ingin Anda dukung. Target, alokasi, dan penggunaan dananya terbuka untuk dipantau.</p></div>
          <div class="nav-car">
            <RouterLink to="/program" class="more">Semua program <Icon n="arrow" :s="16" /></RouterLink>
            <template v-if="program.length > 1">
              <button type="button" class="nb" :disabled="!car.kiri.value" aria-label="Program sebelumnya" @click="car.geser(-1)"><Icon n="arrow" :s="18" style="transform:rotate(180deg)" /></button>
              <button type="button" class="nb" :disabled="!car.kanan.value" aria-label="Program berikutnya" @click="car.geser(1)"><Icon n="arrow" :s="18" /></button>
            </template>
          </div>
        </div>
        <div v-show="program.length" :ref="car.el" v-reveal class="carousel">
          <div v-for="p in program" :key="p.kode" class="slide"><ProgramCard :p="p" /></div>
        </div>
        <div v-if="!program.length" v-reveal class="kosong">
          <span class="k-i"><Icon n="hand" :s="26" /></span>
          <p class="mute">Belum ada program yang berjalan saat ini.</p>
          <RouterLink v-if="isBendahara()" to="/program/baru" class="btn">Buat program</RouterLink>
        </div>
      </section>

      <!-- ============ DAMPAK / TRANSPARANSI ============ -->
      <section v-reveal class="dampak">
        <div class="d-kiri">
          <span class="kicker terang">Transparansi</span>
          <h2>Setiap rupiah tercatat dan bisa diperiksa siapa saja</h2>
          <p>Laporan diperbarui otomatis setiap kali bendahara mencatat transaksi, lengkap dengan bukti nota.</p>
          <div class="angka">
            <div><b><CountUp :value="tahunIni.masuk" /></b><span>donasi masuk tahun {{ tahun }}</span></div>
            <div><b><CountUp :value="tahunIni.keluar" /></b><span>dana tersalurkan tahun {{ tahun }}</span></div>
            <div><b class="num">{{ jmlTrx }}</b><span>transaksi tercatat</span></div>
            <div><b class="num">{{ programSelesai }}</b><span>program telah selesai</span></div>
          </div>
          <RouterLink to="/laporan" class="btn putih">Buka laporan lengkap<Icon n="arrow" :s="16" /></RouterLink>
        </div>
        <div class="d-kanan">
          <span class="small mute">Arus kas 6 bulan terakhir</span>
          <BarTrend :data="seri" />
        </div>
      </section>

      <!-- ============ KABAR ============ -->
      <section class="blok">
        <div v-reveal class="judul">
          <div><span class="kicker">Kabar kegiatan</span><h2>Cerita dari lapangan</h2><p class="mute">Dokumentasi kegiatan dan penyaluran dana.</p></div>
          <div class="nav-car">
            <RouterLink v-if="isBendahara()" to="/kegiatan/baru" class="btn sm-btn"><Icon n="plus" :s="16" />Tulis kabar</RouterLink>
            <RouterLink v-if="kabar.length" to="/kegiatan" class="more">Semua kabar <Icon n="arrow" :s="16" /></RouterLink>
          </div>
        </div>
        <template v-if="kabar.length">
          <div v-reveal><KabarCard :k="kabar[0]" besar /></div>
          <div v-if="kabar.length > 1" class="grid3">
            <div v-for="(k, i) in kabar.slice(1, 4)" :key="k.id" v-reveal="i * 80"><KabarCard :k="k" /></div>
          </div>
        </template>
        <div v-else v-reveal class="kosong">
          <span class="k-i"><Icon n="image" :s="26" /></span>
          <p class="mute">Belum ada kabar kegiatan.</p>
          <RouterLink v-if="isBendahara()" to="/kegiatan/baru" class="btn">Tulis kabar pertama</RouterLink>
        </div>
      </section>

      <!-- ============ DONASI ============ -->
      <section v-if="baris.length || wa || qris || isBendahara()" v-reveal class="donasi" :class="{ ada: qris }">
        <div class="dn-kiri">
          <span class="d-i"><Icon n="heart" :s="26" /></span>
          <h2>Salurkan kebaikan Anda</h2>
          <p class="op">Donasi Anda langsung tercatat di laporan dan bisa dipantau penggunaannya.</p>
          <div v-if="program.length" class="untuk">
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

      <!-- ============ FOOTER ============ -->
      <footer class="foot">
        <div class="f-brand">
          <img v-if="logo" :src="logo" class="f-logo" alt="" @error="logoRusak = s.logo">
          <span v-else class="f-mark"><i></i><i></i></span>
          <div><b>{{ s.nama || 'Kas Donasi' }}</b><span v-if="s.alamat" class="mute">{{ s.alamat }}</span></div>
        </div>
        <nav class="f-links">
          <RouterLink to="/program">Program</RouterLink><RouterLink to="/kegiatan">Kabar kegiatan</RouterLink>
          <RouterLink to="/laporan">Laporan</RouterLink><RouterLink to="/rekap">Rekap &amp; unduh</RouterLink>
        </nav>
        <span class="mute small">Laporan keuangan terbuka · diperbarui otomatis setiap ada transaksi<template v-if="s.kontak"> · Kontak {{ s.kontak }}</template></span>
      </footer>
    </template>
  </div>
</template>

<style scoped>
.home{padding-bottom:96px}
.kicker{display:inline-block;font-size:12px;font-weight:800;letter-spacing:.02em;color:var(--ops);background:var(--ops-soft);padding:4px 11px;border-radius:999px;margin-bottom:10px}
.kicker.terang{color:#fff;background:rgba(255,255,255,.14)}
.op{opacity:.85}

/* ---- Hero (melebar penuh) ---- */
.hero{position:relative;margin-inline:calc(50% - 50vw);min-height:min(82vh,640px);display:flex;color:#fff;overflow:hidden;background:#0d4f55}
.bg{position:absolute;inset:0}
.bg img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:0;transform:scale(1.08);transition:opacity 1.4s ease,transform 7s ease-out}
.bg img.on{opacity:1;transform:scale(1)}
.pola{position:absolute;inset:0;opacity:.13;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='72' height='72' viewBox='0 0 72 72'%3E%3Cg fill='none' stroke='%23fff' stroke-width='1.2'%3E%3Cpath d='M36 6l9 21 21 9-21 9-9 21-9-21-21-9 21-9z'/%3E%3Crect x='22' y='22' width='28' height='28' transform='rotate(45 36 36)'/%3E%3Ccircle cx='36' cy='36' r='6'/%3E%3C/g%3E%3C/svg%3E")}
.hero.foto .pola{opacity:0}
.gelap{position:absolute;inset:0;background:radial-gradient(120% 90% at 0% 100%,rgba(6,24,22,.92),rgba(6,24,22,.55) 55%,rgba(6,24,22,.2)),linear-gradient(180deg,rgba(6,24,22,.35),transparent 30%)}
.hero:not(.foto) .gelap{background:radial-gradient(70% 90% at 0% 0%,rgba(63,182,192,.45),transparent 60%),radial-gradient(60% 80% at 100% 100%,rgba(163,18,63,.5),transparent 60%),linear-gradient(135deg,#0d4f55,#0f201c)}
.hero-in{position:relative;width:100%;max-width:1200px;margin:0 auto;padding:clamp(48px,8vh,88px) clamp(16px,4vw,28px) 120px;display:flex;flex-direction:column;justify-content:flex-end}
.txt{max-width:680px}
.h-logo{width:76px;height:76px;object-fit:contain;border-radius:20px;background:rgba(255,255,255,.95);padding:8px;box-shadow:0 10px 30px rgba(0,0,0,.25);margin-bottom:18px}
.eyebrow{display:block;font-size:15px;font-weight:600;opacity:.85}
h1{font-size:clamp(40px,7vw,78px);line-height:1;letter-spacing:-.04em;margin:8px 0 16px;text-wrap:balance}
.tagline{font-size:clamp(17px,2vw,22px);line-height:1.5;margin:0;opacity:.92;max-width:600px}
.alamat{display:inline-flex;gap:8px;align-items:center;margin:16px 0 0;padding:7px 14px;border-radius:999px;background:rgba(255,255,255,.12);backdrop-filter:blur(8px);font-size:14px}
.cta{display:flex;flex-wrap:wrap;gap:12px;margin-top:26px}
.btn.putih{background:#fff;color:#0f1a17}
.btn.kaca{background:rgba(255,255,255,.14);color:#fff;box-shadow:inset 0 0 0 1.5px rgba(255,255,255,.35);backdrop-filter:blur(8px)}
.hint{display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin:16px 0 0;font-size:13px;opacity:.9}
.hint a{color:#fff}
.cap{position:absolute;right:clamp(16px,4vw,28px);bottom:128px;max-width:300px;display:flex;flex-direction:column;padding:12px 16px;border-radius:16px;background:rgba(0,0,0,.35);backdrop-filter:blur(10px);color:#fff;text-decoration:none;transition:background .2s}
.cap:hover{background:rgba(0,0,0,.5)}
.cap span{opacity:.8}
.dots{position:absolute;left:50%;transform:translateX(-50%);bottom:96px;display:flex;gap:8px}
.dots button{min-height:0;width:9px;height:9px;padding:0;border-radius:999px;background:rgba(255,255,255,.45);box-shadow:none;transition:width .3s var(--ease),background .3s}
.dots button.on{width:26px;background:#fff}
.dots button:hover{transform:none;box-shadow:none}
@media(max-width:760px){.cap{display:none}.hero{min-height:560px}.dots{bottom:88px}}

/* ---- Kartu angka menumpuk di bawah hero ---- */
.stats{position:relative;z-index:2;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-top:-64px}
.st{display:flex;gap:14px;align-items:center;padding:20px;border-radius:20px;background:var(--surface);border:1px solid var(--line);box-shadow:0 18px 40px -22px rgba(15,26,23,.45)}
.st>span:last-child{display:flex;flex-direction:column;min-width:0}
.st small{color:var(--mute);font-size:13px}
.st b{font-size:clamp(18px,2.2vw,26px);letter-spacing:-.02em;overflow:hidden;text-overflow:ellipsis}
.si{width:46px;height:46px;border-radius:14px;display:grid;place-items:center;flex:none}
.si.ops{background:var(--ops-soft);color:var(--ops)}.si.masuk{background:var(--in-soft);color:var(--in)}.si.bang{background:var(--bang-soft);color:var(--bang)}
@media(max-width:760px){.stats{grid-template-columns:1fr;gap:10px;margin-top:-56px}.st{padding:14px 16px}}

/* ---- Blok umum ---- */
.blok{margin-top:64px}
.judul{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap;margin-bottom:20px}
.judul h2{font-size:clamp(26px,3.6vw,38px);letter-spacing:-.03em}
.judul p{margin:6px 0 0;max-width:560px}
.nav-car{display:flex;align-items:center;gap:10px}
.nb{min-height:40px;width:40px;padding:0;border-radius:50%;background:var(--surface);color:var(--ink);box-shadow:inset 0 0 0 1.5px var(--line)}
.nb:disabled{opacity:.35;cursor:default;transform:none}
.more{display:inline-flex;align-items:center;gap:6px;font-size:14px;font-weight:700;text-decoration:none;color:var(--ops)}
.more:hover{gap:9px}
.sm-btn{min-height:40px;padding:0 14px;font-size:14px}
.carousel{display:flex;gap:16px;overflow-x:auto;scroll-snap-type:x mandatory;scrollbar-width:none;padding:4px 2px 18px;margin:0 -2px}
.carousel::-webkit-scrollbar{display:none}
.slide{flex:0 0 min(360px,86%);scroll-snap-align:start;display:flex}
.slide>*{flex:1}
.grid3{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,320px),1fr));gap:16px;margin-top:16px}
.kosong{padding:36px;border-radius:24px;border:2px dashed var(--line);text-align:center;display:flex;flex-direction:column;align-items:center;gap:10px}
.kosong p{margin:0}
.k-i{width:56px;height:56px;border-radius:18px;display:grid;place-items:center;background:var(--surface-2);color:var(--mute)}

/* ---- Dampak ---- */
.dampak{margin-top:64px;display:grid;grid-template-columns:minmax(0,1.1fr) minmax(0,1fr);gap:clamp(20px,4vw,48px);align-items:center;padding:clamp(24px,4vw,48px);border-radius:30px;background:var(--hero);color:#f1f6f4;position:relative;overflow:hidden}
.dampak::before{content:"";position:absolute;inset:0;background:radial-gradient(50% 80% at 100% 0%,rgba(63,182,192,.3),transparent 60%);pointer-events:none}
.dampak>*{position:relative}
.dampak h2{color:#fff;font-size:clamp(24px,3.2vw,36px);letter-spacing:-.03em}
.dampak p{opacity:.8;margin:10px 0 0}
.angka{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:24px 0}
.angka div{display:flex;flex-direction:column;padding:16px;border-radius:16px;background:rgba(255,255,255,.07)}
.angka b{font-size:clamp(18px,2.2vw,24px);letter-spacing:-.02em;color:#fff}
.angka span{font-size:13px;opacity:.75}
.d-kanan{padding:20px;border-radius:22px;background:var(--surface);color:var(--ink);display:flex;flex-direction:column;gap:12px}
@media(max-width:860px){.dampak{grid-template-columns:1fr}}

/* ---- Donasi ---- */
.donasi{margin-top:64px;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:clamp(20px,4vw,40px);padding:clamp(24px,4vw,44px);border-radius:30px;background:linear-gradient(135deg,#0d7680,#0b5d65);color:#fff;box-shadow:0 30px 60px -30px rgba(13,118,128,.9);position:relative;overflow:hidden}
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

/* ---- Footer ---- */
.foot{margin-top:56px;padding-top:28px;border-top:1px solid var(--line);display:grid;gap:14px}
.f-brand{display:flex;gap:12px;align-items:center}
.f-brand div{display:flex;flex-direction:column;font-size:14px}
.f-logo{width:44px;height:44px;object-fit:contain;border-radius:12px;background:var(--surface);border:1px solid var(--line)}
.f-mark{width:40px;height:40px;border-radius:12px;overflow:hidden;display:grid;grid-template-columns:1fr 1fr}
.f-mark i:first-child{background:var(--ops)}.f-mark i:last-child{background:var(--bang)}
.f-links{display:flex;flex-wrap:wrap;gap:6px 18px}
.f-links a{font-size:14px;font-weight:600;color:var(--mute);text-decoration:none}
.f-links a:hover{color:var(--ink)}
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
