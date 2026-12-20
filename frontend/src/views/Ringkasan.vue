<script setup>
import { computed, ref } from 'vue'
import { state, isBendahara, posInfo } from '../store.js'
import { saldo, rp, fTgl, today, bulanIni, statPembangunan, laporanTeks, dihitung, seriBulanan, kategoriKeluar, arusBulan, uraian, namaAkun, POS, WARNA } from '../laporan.js'
import CountUp from '../components/CountUp.vue'
import Ring from '../components/Ring.vue'
import Sparkline from '../components/Sparkline.vue'
import BarTrend from '../components/BarTrend.vue'
import Donut from '../components/Donut.vue'
import Icon from '../components/Icon.vue'
import ProgramCard from '../components/ProgramCard.vue'

const T = () => state.trx
const m = bulanIni()
const total = computed(() => saldo(T()))
const seri = computed(() => seriBulanan(T(), 6))

// Arus bulan ini: seluruh dana (hero) dan per dana (kartu)
const bulanIniStat = computed(() => { const a = arusBulan(T(), m); return { i: a.masuk, o: a.keluar, saldoAwal: a.saldoAwal } })

const dana = computed(() => ['ops', 'bang'].map((p) => ({
  p, nama: POS[p], saldo: saldo(T(), (x) => x === p),
  spark: seri.value.map((s) => s[p]),
  ...(() => { const a = arusBulan(T(), m, p); return { i: a.masuk, o: a.keluar, sa: a.saldoAwal, pm: a.pindahMasuk, pk: a.pindahKeluar } })(),
  icon: p === 'ops' ? 'heart' : 'build',
  ket: posInfo(p)?.deskripsi || '',
})))
// Pembagian saldo semua pos (pos tetap + program berjalan) untuk bilah di hero
const HERO_WARNA = { ops: '#3fb6c0', bang: '#f0668f' }
const segs = computed(() => {
  const list = state.pos.map((p) => ({ kode: p.kode, nama: p.nama, v: Math.max(0, saldo(T(), (x) => x === p.kode)), c: HERO_WARNA[p.kode] || p.warna })).filter((x) => x.v > 0)
  const tot = list.reduce((a, x) => a + x.v, 0)
  return list.map((x) => ({ ...x, pct: tot ? (x.v / tot) * 100 : 0 }))
})
const programJalan = computed(() => state.pos.filter((p) => p.jenis === 'kegiatan' && p.status === 'aktif'))

const bang = computed(() => statPembangunan(T()))
const target = computed(() => posInfo('bang')?.target || 0)
const persen = computed(() => (target.value > 0 ? Math.min(100, (bang.value.kum / target.value) * 100) : 0))

const periode = ref('tahun')
const PERIODE = { bulan: 'Bulan ini', tahun: 'Tahun ini', semua: 'Semua' }
const awalan = computed(() => ({ bulan: m, tahun: m.slice(0, 4), semua: '' }[periode.value]))
const kategori = computed(() => kategoriKeluar(T(), awalan.value))

const perAkun = computed(() => state.akun.map((a) => {
  const parts = state.pos.map((p) => ({ kode: p.kode, nama: p.nama, v: saldo(T(), (x, y) => y === a.id && x === p.kode) })).filter((x) => x.v !== 0)
  const t = parts.reduce((s, x) => s + x.v, 0), pos = parts.filter((x) => x.v > 0), tp = pos.reduce((s, x) => s + x.v, 0)
  return { ...a, t, parts: pos.map((x) => ({ ...x, pct: tp ? (x.v / tp) * 100 : 0 })) }
}))
const pending = computed(() => T().filter((t) => t.status === 'menunggu'))
// Data lama bisa berisi transaksi bertanggal di masa depan: ikut saldo, tapi tidak ikut angka bulan ini
const masaDepan = computed(() => T().filter((t) => t.tgl > today()))
const terbaru = computed(() => T().slice(0, 7))
const jmlTrx = computed(() => T().filter(dihitung).length)

const salinMsg = ref('')
async function salin() {
  const t = laporanTeks(state)
  try { await navigator.clipboard.writeText(t); salinMsg.value = 'Tersalin. Tempel di grup WhatsApp.' }
  catch { salinMsg.value = 'Browser tidak mengizinkan salin otomatis.' }
  setTimeout(() => { salinMsg.value = '' }, 3500)
}
const waLink = computed(() => 'https://wa.me/?text=' + encodeURIComponent(laporanTeks(state)))
import LaporanTabs from '../components/LaporanTabs.vue'
</script>

<template>
  <section class="view dash">
    <LaporanTabs />
    <!-- Kerangka saat memuat -->
    <template v-if="!state.dimuat">
      <div class="skel" style="height:240px"></div>
      <div class="g2" style="margin-top:16px"><div class="skel" style="height:200px"></div><div class="skel" style="height:200px"></div></div>
    </template>

    <template v-else>
      <!-- Hero -->
      <div class="hero rise">
        <div class="hero-glow" aria-hidden="true"></div>
        <div class="hero-main">
          <span class="eyebrow"><i class="live"></i>Diperbarui {{ fTgl(today()) }}</span>
          <h1 class="hero-t">Saldo seluruh dana</h1>
          <div class="hero-n"><CountUp :value="total" /></div>
          <div class="chips">
            <span class="chip"><Icon n="in" :s="16" />Masuk bulan ini <b class="num">{{ rp(bulanIniStat.i) }}</b></span>
            <span class="chip"><Icon n="out" :s="16" />Keluar bulan ini <b class="num">{{ rp(bulanIniStat.o) }}</b></span>
            <span v-if="bulanIniStat.saldoAwal" class="chip lite">termasuk saldo awal {{ rp(bulanIniStat.saldoAwal) }}</span>
          </div>
        </div>
        <div class="hero-side">
          <div class="split" role="img" :aria-label="segs.map((x) => `${x.nama} ${x.pct.toFixed(0)} persen`).join(', ')">
            <span v-for="x in segs" :key="x.kode" :style="{ width: x.pct + '%', background: x.c }"></span>
          </div>
          <div class="split-l">
            <span v-for="x in segs" :key="x.kode"><i class="sw" :style="{ background: x.c }"></i>{{ x.nama }} <b class="num">{{ x.pct.toFixed(0) }}%</b></span>
          </div>
          <div class="hero-stats">
            <div><b class="num">{{ jmlTrx }}</b><span>transaksi tercatat</span></div>
            <div><b class="num">{{ state.akun.length }}</b><span>akun kas</span></div>
          </div>
        </div>
      </div>

      <RouterLink v-if="pending.length" to="/persetujuan" class="alert rise">
        <span class="al-i"><Icon n="clock" :s="20" /></span>
        <span><b>{{ pending.length }} pengeluaran menunggu persetujuan ketua</b><br><span class="mute small">{{ rp(pending.reduce((a, t) => a + t.jumlah, 0)) }} belum mengurangi saldo</span></span>
        <Icon n="arrow" :s="18" />
      </RouterLink>

      <RouterLink v-if="isBendahara() && masaDepan.length" to="/transaksi" class="alert rise">
        <span class="al-i"><Icon n="calendar" :s="20" /></span>
        <span><b>{{ masaDepan.length }} transaksi bertanggal setelah hari ini</b><br><span class="mute small">Transaksi ini ikut dihitung di saldo, tetapi tidak di angka bulan ini. Periksa dan ubah tanggalnya (paling atas di Riwayat).</span></span>
        <Icon n="arrow" :s="18" />
      </RouterLink>

      <!-- Dua dana -->
      <div class="g2">
        <article v-for="(d, i) in dana" :key="d.p" class="fund rise" :class="d.p" :style="{ animationDelay: 80 + i * 70 + 'ms' }">
          <header class="fund-h">
            <span class="fund-i"><Icon :n="d.icon" :s="20" /></span>
            <div><h3>Dana {{ d.nama.toLowerCase() }}</h3><p class="mute small">{{ d.ket }}</p></div>
          </header>
          <div class="fund-n"><CountUp :value="d.saldo" /></div>
          <Sparkline :values="d.spark" :color="`var(--${d.p})`" />
          <div class="fund-f">
            <span><span class="mute small">Masuk bulan ini</span><b class="num in">+{{ rp(d.i) }}</b></span>
            <span><span class="mute small">Keluar bulan ini</span><b class="num out">−{{ rp(d.o) }}</b></span>
            <span v-if="d.sa || d.pm || d.pk" class="mute small rinci">
              <template v-if="d.sa">Termasuk saldo awal {{ rp(d.sa) }}</template><template v-if="d.sa && (d.pm || d.pk)"> · </template>
              <template v-if="d.pm">pindahan masuk {{ rp(d.pm) }}</template><template v-if="d.pm && d.pk"> · </template>
              <template v-if="d.pk">pindahan keluar {{ rp(d.pk) }}</template>
            </span>
          </div>
        </article>
      </div>

      <!-- Program berjalan -->
      <div v-if="programJalan.length || isBendahara()" class="sec">
        <div class="head">
          <div><h2>Program berjalan</h2><p class="mute">Donasi untuk kegiatan khusus beserta penggunaannya.</p></div>
          <RouterLink to="/program" class="more">Semua program <Icon n="arrow" :s="16" /></RouterLink>
        </div>
        <div v-if="programJalan.length" class="progs"><ProgramCard v-for="p in programJalan.slice(0, 3)" :key="p.kode" :p="p" /></div>
        <RouterLink v-else to="/program/baru" class="prog-cta"><Icon n="plus" :s="20" /><span><b>Buat program kegiatan</b><br><span class="mute small">Misalnya santunan anak yatim, qurban, atau bantuan bencana, lengkap dengan target dan alokasinya.</span></span></RouterLink>
      </div>

      <!-- Target pembangunan + arus kas -->
      <div class="g2 g-wide">
        <article class="card pad rise" style="animation-delay:.2s">
          <header class="c-h"><div><h3>Progres dana pembangunan</h3><p class="mute small">Dana terkumpul dibanding target</p></div></header>
          <div class="goal">
            <Ring :pct="persen">
              <b class="ring-p num">{{ target > 0 ? persen.toFixed(persen < 10 ? 1 : 0) + '%' : '—' }}</b>
              <span class="mute small">{{ target > 0 ? 'tercapai' : 'tanpa target' }}</span>
            </Ring>
            <dl class="goal-l">
              <div><dt>Terkumpul</dt><dd class="num">{{ rp(bang.kum) }}</dd></div>
              <div><dt>Terpakai</dt><dd class="num">{{ rp(bang.pakai) }}</dd></div>
              <div v-if="target > 0"><dt>Target</dt><dd class="num">{{ rp(target) }}</dd></div>
              <div v-if="target > 0"><dt>Kekurangan</dt><dd class="num bang-c">{{ rp(Math.max(0, target - bang.kum)) }}</dd></div>
              <div v-else-if="isBendahara()"><dt>Target</dt><dd><RouterLink to="/program/bang/ubah">Isi target</RouterLink></dd></div>
            </dl>
          </div>
        </article>
        <article class="card pad rise" style="animation-delay:.26s">
          <header class="c-h"><div><h3>Arus kas 6 bulan</h3><p class="mute small">Pemasukan dan pengeluaran seluruh dana</p></div></header>
          <BarTrend :data="seri" />
        </article>
      </div>

      <!-- Penggunaan dana -->
      <article class="card pad sec rise">
        <header class="c-h">
          <div><h3>Ke mana dana digunakan</h3><p class="mute small">Pengeluaran per kategori</p></div>
          <div class="seg-s" role="tablist">
            <button v-for="(l, k) in PERIODE" :key="k" role="tab" :aria-selected="periode === k" :class="{ on: periode === k }" @click="periode = k">{{ l }}</button>
          </div>
        </header>
        <Donut v-if="kategori.length" :key="periode" :items="kategori" />
        <p v-else class="empty">Belum ada pengeluaran pada periode ini.</p>
      </article>

      <!-- Akun -->
      <div class="sec">
        <div class="head"><div><h2>Posisi uang</h2><p class="mute">Tempat dana disimpan saat ini.</p></div></div>
        <div class="accs">
          <article v-for="a in perAkun" :key="a.id" class="acc">
            <span class="acc-i" :class="a.jenis"><Icon :n="a.jenis === 'bank' ? 'bank' : 'cash'" :s="20" /></span>
            <div class="acc-b">
              <span class="mute small">{{ a.jenis === 'bank' ? 'Rekening bank' : 'Kas tunai' }}</span>
              <b>{{ a.nama }}</b>
              <span class="acc-n num">{{ rp(a.t) }}</span>
              <div class="mini-split"><span v-for="x in a.parts" :key="x.kode" :style="{ width: x.pct + '%', background: WARNA[x.kode] }" :title="`${x.nama}: ${rp(x.v)}`"></span></div>
              <span class="mute small parts"><span v-for="x in a.parts" :key="x.kode"><i :style="{ background: WARNA[x.kode] }"></i>{{ x.nama }} {{ rp(x.v) }}</span></span>
            </div>
          </article>
          <p v-if="!perAkun.length" class="empty card">Belum ada akun kas.<template v-if="isBendahara()"> <RouterLink to="/pengaturan">Tambahkan sekarang</RouterLink>.</template></p>
        </div>
      </div>

      <!-- Aktivitas terbaru + bagikan -->
      <div class="g2 g-act sec">
        <article class="card pad">
          <header class="c-h"><div><h3>Aktivitas terbaru</h3></div><RouterLink to="/transaksi" class="more">Lihat semua <Icon n="arrow" :s="16" /></RouterLink></header>
          <ul class="feed">
            <li v-for="t in terbaru" :key="t.id" :class="{ dim: !dihitung(t) }">
              <span class="f-i" :class="t.jenis"><Icon :n="t.jenis === 'masuk' ? 'in' : t.jenis === 'keluar' ? 'out' : 'swap'" :s="18" /></span>
              <span class="f-b">
                <b>{{ uraian(t, state.akun) }}</b>
                <span class="mute small">{{ fTgl(t.tgl) }} · {{ t.jenis === 'pindah' && t.pos !== t.posKe ? 'Antar dana' : POS[t.pos] }} · {{ namaAkun(state.akun, t.akun) }}
                  <span v-if="t.status === 'menunggu'" class="tag w">Menunggu</span><span v-else-if="t.status === 'tolak'" class="tag x">Ditolak</span>
                  <span v-if="t.bukti.length" class="has-b"><Icon n="image" :s="13" />{{ t.bukti.length }}</span></span>
              </span>
              <b class="num f-n" :class="{ in: t.jenis === 'masuk', out: t.jenis === 'keluar' }">{{ t.jenis === 'masuk' ? '+' : t.jenis === 'keluar' ? '−' : '' }}{{ rp(t.jumlah) }}</b>
            </li>
            <li v-if="!terbaru.length" class="empty">Belum ada transaksi.</li>
          </ul>
        </article>
        <article class="share">
          <span class="share-i"><Icon n="share" :s="22" /></span>
          <h3>Bagikan laporan</h3>
          <p>Kirim ringkasan saldo dan rincian bulan ini ke grup jamaah atau donatur.</p>
          <div class="acts">
            <a :href="waLink" target="_blank" rel="noopener" class="btn">Kirim ke WhatsApp</a>
            <button class="ghost" @click="salin"><Icon n="copy" :s="16" />Salin teks</button>
          </div>
          <p class="small share-m" aria-live="polite">{{ salinMsg }}</p>
          <RouterLink to="/rekap" class="more">Unduh PDF atau Excel <Icon n="arrow" :s="16" /></RouterLink>
        </article>
      </div>
    </template>
  </section>
</template>

<style scoped>
.dash .g2{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr));gap:16px;margin-top:16px}
.dash .g-wide{grid-template-columns:repeat(auto-fit,minmax(min(100%,440px),1fr))}
.dash .g-act{grid-template-columns:minmax(0,1.6fr) minmax(0,1fr)}
@media(max-width:900px){.dash .g-act{grid-template-columns:1fr}}
.card.pad{padding:22px}
.c-h{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:18px}
.c-h p{margin:2px 0 0}

/* Hero */
.hero{position:relative;overflow:hidden;border-radius:26px;background:var(--hero);color:#f1f6f4;padding:clamp(24px,4vw,40px);display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,1fr);gap:28px;align-items:end;box-shadow:0 24px 48px -28px rgba(8,20,17,.7)}
.hero-glow{position:absolute;inset:0;background:radial-gradient(60% 90% at 0% 0%,rgba(13,118,128,.55),transparent 60%),radial-gradient(50% 80% at 100% 100%,rgba(163,18,63,.45),transparent 60%);pointer-events:none}
.hero>:not(.hero-glow){position:relative}
.eyebrow{display:inline-flex;align-items:center;gap:8px;font-size:13px;font-weight:600;color:rgba(241,246,244,.75);padding:5px 12px;border-radius:999px;background:rgba(255,255,255,.08)}
.live{width:8px;height:8px;border-radius:50%;background:#3ccf94;box-shadow:0 0 0 0 rgba(60,207,148,.6);animation:pulse 2s infinite}
@keyframes pulse{70%{box-shadow:0 0 0 8px rgba(60,207,148,0)}100%{box-shadow:0 0 0 0 rgba(60,207,148,0)}}
.hero-t{font-size:16px;font-weight:600;letter-spacing:0;margin-top:18px;color:rgba(241,246,244,.8)}
.hero-n{font-size:clamp(34px,5.6vw,64px);overflow-wrap:anywhere;font-weight:800;letter-spacing:-.035em;line-height:1.05;margin-top:4px}
.chips{display:flex;flex-wrap:wrap;gap:8px;margin-top:18px}
.chip{display:inline-flex;align-items:center;gap:8px;padding:8px 14px;border-radius:12px;background:rgba(255,255,255,.08);font-size:14px;color:rgba(241,246,244,.85)}
.chip b{color:#fff}
.chip.lite{background:none;padding-left:4px;font-size:13px;color:rgba(241,246,244,.65)}
.split{display:flex;height:12px;border-radius:999px;overflow:hidden;background:rgba(255,255,255,.1)}
.split span{transition:width 1.2s var(--ease)}
.split-l{display:flex;gap:6px 16px;flex-wrap:wrap;margin-top:10px;font-size:13px;color:rgba(241,246,244,.8)}
.split-l b{color:#fff;margin-left:4px}
.sw{display:inline-block;width:9px;height:9px;border-radius:3px;margin-right:6px}.sw.ops{background:#3fb6c0}.sw.bang{background:#f0668f}
.hero-stats{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:18px}
.hero-stats div{padding:14px;border-radius:14px;background:rgba(255,255,255,.06);display:flex;flex-direction:column}
.hero-stats b{font-size:22px}.hero-stats span{font-size:12px;color:rgba(241,246,244,.7)}
@media(max-width:760px){.hero{grid-template-columns:1fr;border-radius:22px}}

/* Program */
.progs{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,320px),1fr));gap:16px}
.prog-cta{display:flex;gap:14px;align-items:center;padding:20px;border-radius:20px;border:2px dashed var(--line);text-decoration:none;color:var(--ink);transition:border-color .2s,background .2s}
.prog-cta:hover{border-color:var(--ops);background:var(--ops-soft)}
.prog-cta>.ico{color:var(--ops)}

/* Peringatan */
.alert{display:flex;align-items:center;gap:14px;margin-top:16px;padding:14px 18px;border-radius:16px;background:var(--warn-soft);color:var(--ink);text-decoration:none;border:1px solid color-mix(in srgb,var(--warn) 30%,transparent);transition:transform .2s var(--ease)}
.alert:hover{transform:translateY(-2px)}.alert>span:nth-child(2){flex:1}
.al-i{width:40px;height:40px;border-radius:12px;display:grid;place-items:center;background:var(--warn);color:#fff;flex:none}

/* Kartu dana */
.fund{background:var(--surface);border:1px solid var(--line);border-radius:22px;padding:22px;box-shadow:var(--shadow);display:flex;flex-direction:column;gap:12px;position:relative;overflow:hidden;transition:transform .25s var(--ease),box-shadow .25s}
.fund:hover{transform:translateY(-3px);box-shadow:0 18px 40px -20px rgba(15,26,23,.35)}
.fund::before{content:"";position:absolute;left:0;top:0;right:0;height:4px}
.fund.ops::before{background:var(--ops)}.fund.bang::before{background:var(--bang)}
.fund-h{display:flex;gap:12px;align-items:flex-start}.fund-h p{margin:2px 0 0}
.fund-i{width:42px;height:42px;border-radius:13px;display:grid;place-items:center;flex:none}
.fund.ops .fund-i{background:var(--ops-soft);color:var(--ops)}.fund.bang .fund-i{background:var(--bang-soft);color:var(--bang)}
.fund-n{font-size:clamp(30px,4.6vw,40px);font-weight:800;letter-spacing:-.03em;line-height:1.1}
.fund.ops .spark{color:var(--ops)}.fund.bang .spark{color:var(--bang)}
.fund-f{display:grid;grid-template-columns:1fr 1fr;gap:10px;padding-top:12px;border-top:1px solid var(--line)}
.fund-f>span{display:flex;flex-direction:column}
.fund-f .rinci{grid-column:1/-1;display:block}

/* Target */
.goal{display:flex;gap:28px;align-items:center;flex-wrap:wrap;justify-content:center}
.ring-p{font-size:30px;font-weight:800;letter-spacing:-.03em;line-height:1}
.goal-l{flex:1 1 200px;margin:0;display:grid;gap:2px}
.goal-l div{display:flex;justify-content:space-between;gap:12px;padding:9px 0;border-bottom:1px solid var(--line)}
.goal-l div:last-child{border-bottom:0}
.goal-l dt{color:var(--mute);font-size:14px}.goal-l dd{margin:0;font-weight:700}.bang-c{color:var(--bang)}

/* Pilihan periode */
.seg-s{display:flex;gap:2px;padding:3px;border-radius:12px;background:var(--surface-2)}
.seg-s button{min-height:34px;padding:0 12px;border-radius:9px;background:none;color:var(--mute);font-size:13px;box-shadow:none}
.seg-s button:hover{transform:none;box-shadow:none;color:var(--ink)}
.seg-s button.on{background:var(--surface);color:var(--ink);box-shadow:var(--shadow)}

/* Akun */
.accs{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,250px),1fr));gap:14px}
.acc{display:flex;gap:14px;padding:18px;border-radius:18px;background:var(--surface);border:1px solid var(--line);box-shadow:var(--shadow)}
.acc-i{width:42px;height:42px;border-radius:13px;display:grid;place-items:center;flex:none;background:var(--surface-2)}
.acc-i.bank{color:var(--ops)}.acc-i.tunai{color:var(--warn)}
.acc-b{display:flex;flex-direction:column;gap:2px;flex:1}
.acc-n{font-size:22px;font-weight:800;letter-spacing:-.02em;margin:4px 0 6px}
.mini-split{display:flex;height:6px;border-radius:999px;background:var(--surface-2);overflow:hidden;margin-bottom:6px}
.mini-split span{display:block;height:100%;transition:width 1s var(--ease)}
.parts{display:flex;flex-direction:column;gap:1px}.parts i{display:inline-block;width:8px;height:8px;border-radius:2px;margin-right:6px}

/* Aktivitas */
.more{display:inline-flex;align-items:center;gap:6px;font-size:14px;font-weight:700;text-decoration:none;color:var(--ops)}
.more:hover{gap:9px}
.feed{list-style:none;margin:0;padding:0}
.feed li{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:14px;align-items:center;padding:12px 0;border-bottom:1px solid var(--line)}
.feed li:last-child{border-bottom:0}.feed li.dim{opacity:.6}
.f-i{width:38px;height:38px;border-radius:12px;display:grid;place-items:center}
.f-i.masuk{background:var(--in-soft);color:var(--in)}.f-i.keluar{background:var(--out-soft);color:var(--out)}.f-i.pindah{background:var(--surface-2);color:var(--mute)}
.f-b{display:flex;flex-direction:column;min-width:0}.f-b b{font-size:15px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.f-n{font-size:15px}
.has-b{display:inline-flex;align-items:center;gap:3px;margin-left:6px}
@media(max-width:520px){.feed li{grid-template-columns:auto minmax(0,1fr)}.f-n{grid-column:2}}

/* Bagikan */
.share{align-self:start;border-radius:22px;padding:24px;background:#0d7680;color:#fff;display:flex;flex-direction:column;gap:8px;box-shadow:0 20px 40px -24px rgba(13,118,128,.8)}
.share p{margin:0;opacity:.9}
.share-i{width:46px;height:46px;border-radius:14px;display:grid;place-items:center;background:rgba(255,255,255,.16);margin-bottom:6px}
.share .btn{background:#fff;color:#0f1a17}.share button.ghost{background:transparent;color:#fff;box-shadow:inset 0 0 0 1.5px rgba(255,255,255,.5)}
.share .more{color:#fff;margin-top:auto;padding-top:10px}
.share-m{min-height:20px}
</style>
