<script setup>
import { computed } from 'vue'
import { state, isBendahara } from '../store.js'
import { api } from '../api.js'
import { saldo, rp, bulanIni, arusBulan, dihitung } from '../laporan.js'
import { nomorWa } from '../gambar.js'
import CountUp from '../components/CountUp.vue'
import ProgramCard from '../components/ProgramCard.vue'
import KabarCard from '../components/KabarCard.vue'
import Icon from '../components/Icon.vue'

const s = computed(() => state.pengaturan)
const m = bulanIni()
const total = computed(() => saldo(state.trx))
const program = computed(() => state.pos.filter((p) => p.jenis === 'kegiatan' && p.status === 'aktif'))
const kabar = computed(() => state.kegiatan.filter((k) => k.status === 'terbit' || isBendahara()))
const sorotan = computed(() => kabar.value[0])
const lain = computed(() => kabar.value.slice(1, 4))
const fotoHero = computed(() => state.kegiatan.find((k) => k.status === 'terbit' && k.foto.length))
const masukBulan = computed(() => { const a = arusBulan(state.trx, m); return a.masuk - a.saldoAwal })
// Dana tersalurkan tahun ini: seluruh pengeluaran yang sudah dihitung
const tersalur = computed(() => state.trx.filter((t) => t.jenis === 'keluar' && dihitung(t) && t.tgl.startsWith(m.slice(0, 4))).reduce((a, t) => a + t.jumlah, 0))
const wa = computed(() => nomorWa(s.value.kontak))
const waLink = computed(() => `https://wa.me/${wa.value}?text=${encodeURIComponent(`Assalamu'alaikum, saya ingin berdonasi untuk ${s.value.nama || 'lembaga'}.`)}`)
</script>

<template>
  <section class="view home">
    <template v-if="!state.dimuat">
      <div class="skel" style="height:420px"></div>
      <div class="skel" style="height:120px;margin-top:16px"></div>
    </template>

    <template v-else>
      <!-- Sambutan -->
      <div class="welcome rise">
        <div class="w-text">
          <span class="eyebrow">Selamat datang</span>
          <h1>{{ s.nama || 'Kas Donasi' }}</h1>
          <p class="tagline">{{ s.tagline || 'Laporan keuangan terbuka: setiap rupiah donasi tercatat dan bisa dipantau bersama.' }}</p>
          <p v-if="s.alamat" class="alamat"><Icon n="home" :s="16" />{{ s.alamat }}</p>
          <div class="acts">
            <RouterLink to="/program" class="btn">Dukung program</RouterLink>
            <RouterLink to="/laporan" class="btn ghost">Lihat laporan keuangan</RouterLink>
          </div>
          <p v-if="isBendahara() && !s.tagline" class="hint small"><Icon n="edit" :s="14" />Isi kalimat sambutan, alamat, dan cara berdonasi di <RouterLink to="/pengaturan">Pengaturan</RouterLink>.</p>
        </div>
        <RouterLink v-if="fotoHero" :to="`/kegiatan/${fotoHero.id}`" class="w-foto">
          <img :src="api.fotoUrl(fotoHero.foto[0])" :alt="fotoHero.judul">
          <span class="cap"><span class="small">Kegiatan terbaru</span><b>{{ fotoHero.judul }}</b></span>
        </RouterLink>
        <div v-else class="w-panel">
          <span class="small">Saldo seluruh dana</span>
          <b class="big"><CountUp :value="total" /></b>
          <span class="small">{{ program.length }} program sedang berjalan</span>
        </div>
      </div>

      <!-- Angka transparansi -->
      <div class="nums rise" style="animation-delay:.08s">
        <div><span class="mute small">Saldo seluruh dana</span><b><CountUp :value="total" /></b></div>
        <div><span class="mute small">Donasi masuk bulan ini</span><b><CountUp :value="masukBulan" /></b></div>
        <div><span class="mute small">Dana tersalurkan tahun ini</span><b><CountUp :value="tersalur" /></b></div>
        <div><span class="mute small">Program berjalan</span><b class="num">{{ program.length }}</b></div>
      </div>

      <!-- Program -->
      <div class="sec">
        <div class="head">
          <div><h2>Program yang sedang berjalan</h2><p class="mute">Pilih program yang ingin Anda dukung. Penggunaan dananya bisa dipantau langsung.</p></div>
          <RouterLink to="/program" class="more">Semua program <Icon n="arrow" :s="16" /></RouterLink>
        </div>
        <div v-if="program.length" class="grid3"><ProgramCard v-for="p in program.slice(0, 3)" :key="p.kode" :p="p" /></div>
        <div v-else class="kosong">
          <p class="mute">Belum ada program yang berjalan saat ini.</p>
          <RouterLink v-if="isBendahara()" to="/program/baru" class="btn">Buat program</RouterLink>
        </div>
      </div>

      <!-- Kabar kegiatan -->
      <div class="sec">
        <div class="head">
          <div><h2>Kabar kegiatan</h2><p class="mute">Dokumentasi dan informasi kegiatan terbaru.</p></div>
          <div class="acts" style="margin:0">
            <RouterLink v-if="isBendahara()" to="/kegiatan/baru" class="btn sm-btn"><Icon n="plus" :s="16" />Tulis kabar</RouterLink>
            <RouterLink v-if="kabar.length" to="/kegiatan" class="more">Semua kabar <Icon n="arrow" :s="16" /></RouterLink>
          </div>
        </div>
        <!-- Bila foto kabar terbaru sudah tampil di sambutan, tampilkan sebagai kartu biasa agar tidak berulang -->
        <div v-if="sorotan && fotoHero" class="grid3"><KabarCard v-for="k in kabar.slice(0, 3)" :key="k.id" :k="k" /></div>
        <template v-else-if="sorotan">
          <KabarCard :k="sorotan" besar />
          <div v-if="lain.length" class="grid3" style="margin-top:16px"><KabarCard v-for="k in lain" :key="k.id" :k="k" /></div>
        </template>
        <div v-else class="kosong">
          <p class="mute">Belum ada kabar kegiatan.</p>
          <RouterLink v-if="isBendahara()" to="/kegiatan/baru" class="btn">Tulis kabar pertama</RouterLink>
        </div>
      </div>

      <!-- Cara berdonasi -->
      <div v-if="s.info_donasi || wa || isBendahara()" class="donasi sec">
        <div class="d-l">
          <span class="d-i"><Icon n="heart" :s="24" /></span>
          <h2>Cara berdonasi</h2>
          <p v-if="s.info_donasi" class="info">{{ s.info_donasi }}</p>
          <p v-else class="info op">Informasi rekening dan cara berdonasi belum diisi. <RouterLink to="/pengaturan">Isi di Pengaturan</RouterLink>.</p>
        </div>
        <div class="d-r">
          <a v-if="wa" :href="waLink" target="_blank" rel="noopener" class="btn wa">Konfirmasi lewat WhatsApp</a>
          <span v-if="s.kontak" class="small op">Kontak: {{ s.kontak }}</span>
          <RouterLink to="/laporan" class="more light">Lihat laporan keuangan <Icon n="arrow" :s="16" /></RouterLink>
        </div>
      </div>

      <footer class="foot">
        <b>{{ s.nama || 'Kas Donasi' }}</b>
        <span v-if="s.alamat">{{ s.alamat }}</span>
        <span v-if="s.kontak">Kontak {{ s.kontak }}</span>
        <span class="mute small">Laporan keuangan terbuka · diperbarui otomatis setiap ada transaksi</span>
      </footer>
    </template>
  </section>
</template>

<style scoped>
.welcome{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(0,1fr);gap:clamp(20px,4vw,48px);align-items:center;padding:clamp(24px,4vw,44px);border-radius:28px;background:var(--surface);border:1px solid var(--line);box-shadow:var(--shadow);position:relative;overflow:hidden}
.welcome::before{content:"";position:absolute;inset:0;background:radial-gradient(50% 70% at 0% 0%,color-mix(in srgb,var(--ops) 14%,transparent),transparent 70%),radial-gradient(40% 60% at 100% 100%,color-mix(in srgb,var(--bang) 10%,transparent),transparent 70%);pointer-events:none}
.welcome>*{position:relative}
.eyebrow{display:inline-block;font-size:13px;font-weight:700;color:var(--ops);background:var(--ops-soft);padding:5px 12px;border-radius:999px}
h1{font-size:clamp(34px,5.4vw,60px);letter-spacing:-.035em;margin:14px 0 12px}
.tagline{font-size:clamp(17px,1.8vw,20px);margin:0;color:var(--mute);max-width:560px}
.alamat{display:flex;gap:8px;align-items:flex-start;margin:14px 0 0;font-size:15px}
.alamat .ico{margin-top:3px;color:var(--ops)}
.welcome .acts{margin-top:24px}
.hint{display:flex;align-items:center;gap:6px;margin:14px 0 0;color:var(--warn)}
.w-foto{position:relative;display:block;border-radius:22px;overflow:hidden;aspect-ratio:4/3;box-shadow:0 24px 48px -24px rgba(0,0,0,.45)}
.w-foto img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .8s var(--ease)}
.w-foto:hover img{transform:scale(1.04)}
.cap{position:absolute;left:0;right:0;bottom:0;padding:40px 18px 16px;background:linear-gradient(transparent,rgba(0,0,0,.72));color:#fff;display:flex;flex-direction:column}
.cap b{font-size:17px}
.w-panel{border-radius:22px;padding:28px;background:var(--hero);color:#f1f6f4;display:flex;flex-direction:column;gap:6px;min-height:240px;justify-content:center}
.w-panel .big{font-size:clamp(30px,4vw,44px);letter-spacing:-.03em}
@media(max-width:820px){.welcome{grid-template-columns:1fr}}

.nums{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-top:16px}
.nums>div{display:flex;flex-direction:column;gap:2px;padding:18px;border-radius:18px;background:var(--surface);border:1px solid var(--line);box-shadow:var(--shadow)}
.nums b{font-size:clamp(18px,2.2vw,24px);letter-spacing:-.02em}
@media(max-width:820px){.nums{grid-template-columns:1fr 1fr}}

.grid3{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,320px),1fr));gap:16px}
.more{display:inline-flex;align-items:center;gap:6px;font-size:14px;font-weight:700;text-decoration:none;color:var(--ops)}
.more:hover{gap:9px}
.sm-btn{min-height:40px;padding:0 14px;font-size:14px}
.kosong{padding:30px;border-radius:22px;border:2px dashed var(--line);text-align:center;display:flex;flex-direction:column;align-items:center;gap:8px}
.kosong p{margin:0}

.donasi{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,1fr);gap:24px;align-items:end;padding:clamp(22px,4vw,36px);border-radius:26px;background:#0d7680;color:#fff;box-shadow:0 24px 48px -28px rgba(13,118,128,.9)}
.d-i{width:48px;height:48px;border-radius:15px;display:grid;place-items:center;background:rgba(255,255,255,.16);margin-bottom:12px}
.donasi h2{color:#fff}
.info{white-space:pre-line;margin:10px 0 0;font-size:16px;line-height:1.7}
.op{opacity:.85}.op a,.info a{color:#fff}
.d-r{display:flex;flex-direction:column;gap:10px;align-items:flex-start}
.wa{background:#fff;color:#0f1a17}
.more.light{color:#fff}
@media(max-width:820px){.donasi{grid-template-columns:1fr}}

.foot{margin-top:40px;padding:24px 0 8px;border-top:1px solid var(--line);display:flex;flex-direction:column;gap:2px;font-size:14px}
</style>
