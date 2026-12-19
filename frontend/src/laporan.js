// Perhitungan saldo dan rekap. Semua jumlah dalam rupiah (bilangan bulat).
import { reactive } from 'vue'

// Nama dan warna pos dana, diisi dari server (pos tetap + program kegiatan)
export const POS = reactive({ ops: 'Operasional', bang: 'Pembangunan' })
export const WARNA = reactive({ ops: '#0d7680', bang: '#a3123f' })
export function setPos(list) {
  for (const p of list) { POS[p.kode] = p.nama; WARNA[p.kode] = p.warna || '#5d6b66' }
}
export const JENIS = { masuk: 'Pemasukan', keluar: 'Pengeluaran', pindah: 'Pindah dana' }
export const KATEGORI = {
  masuk: {
    ops: ['Saldo awal', 'Infaq Jumat', 'Kotak amal', 'Donatur tetap', 'Donasi transfer', 'Lainnya'],
    bang: ['Saldo awal', 'Donasi pembangunan', 'Donatur tetap', 'Kotak amal', 'Lelang/penjualan', 'Lainnya'],
  },
  keluar: {
    ops: ['Listrik', 'Air', 'Kebersihan', 'Honor petugas', 'Konsumsi kegiatan', 'Perlengkapan', 'Lainnya'],
    bang: ['Material', 'Upah tukang', 'Sewa alat', 'Desain/perizinan', 'Lainnya'],
  },
}
const KATEGORI_PROGRAM = { masuk: ['Saldo awal', 'Donasi', 'Donasi transfer', 'Kotak amal', 'Infaq', 'Lainnya'], keluar: ['Lainnya'] }
/** Saran kategori untuk jenis + pos. Program memakai nama alokasinya sebagai kategori pengeluaran. */
export function kategoriUntuk(jenis, pos, alokasi = []) {
  if (jenis === 'pindah') return []
  if (KATEGORI[jenis][pos]) return KATEGORI[jenis][pos]
  return jenis === 'keluar' ? [...alokasi.map((a) => a.nama), 'Lainnya'] : KATEGORI_PROGRAM.masuk
}
/** Transfer otomatis yang dibuat saat program ditutup. */
export const isPenutupan = (t) => t.jenis === 'pindah' && /\(penutupan program\)$/.test(t.ket || '')
export const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember']

const pad = (n) => String(n).padStart(2, '0')
export const today = () => { const d = new Date(); return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}` }
export const bulanIni = () => today().slice(0, 7)
export const rp = (n) => (n < 0 ? '−' : '') + 'Rp ' + Math.abs(Math.round(n || 0)).toLocaleString('id-ID')
export const fTgl = (s) => { if (!s) return ''; const [y, m, d] = s.split('-'); return `${+d} ${BULAN[m - 1].slice(0, 3)} ${y}` }
export const fTglPendek = (s) => { if (!s) return ''; const [y, m, d] = s.split('-'); return `${+d} ${BULAN[m - 1].slice(0, 3)}` + (y === String(new Date().getFullYear()) ? '' : ` ${y}`) }
export const fBln = (m) => { const [y, mm] = m.split('-'); return `${BULAN[mm - 1]} ${y}` }
export const nextM = (m) => { const [y, mm] = m.split('-').map(Number); return (mm === 12 ? `${y + 1}-01` : `${y}-${pad(mm + 1)}`) + '-01' }
export const angka = (s) => +String(s ?? '').replace(/[^\d]/g, '') || 0
export const formatAngka = (n) => (n ? Number(n).toLocaleString('id-ID') : '')

/** Transaksi dihitung ke saldo kecuali pengeluaran yang menunggu atau ditolak. */
export const dihitung = (t) => t.status === 'ok' || t.status === 'setuju'

function efek(t) {
  if (!dihitung(t)) return []
  const j = +t.jumlah || 0
  if (t.jenis === 'masuk') return [[t.pos, t.akun, j]]
  if (t.jenis === 'keluar') return [[t.pos, t.akun, -j]]
  return [[t.pos, t.akun, -j], [t.posKe, t.akunKe, j]]
}

/** Saldo untuk filter (pos, akun), opsional hanya transaksi sebelum tanggal `before`. */
export function saldo(trx, f = () => true, before = null) {
  let s = 0
  for (const t of trx) {
    if (before && t.tgl >= before) continue
    for (const [p, a, d] of efek(t)) if (f(p, a)) s += d
  }
  return s
}

export const months = (trx) => [...new Set([bulanIni(), ...trx.map((t) => t.tgl.slice(0, 7))])].sort().reverse()

/** Rekap satu pos untuk bulan m ('' = seluruh periode). */
export function rekap(trx, p, m) {
  const awal = m ? saldo(trx, (x) => x === p, m + '-01') : 0
  const akhir = m ? saldo(trx, (x) => x === p, nextM(m)) : saldo(trx, (x) => x === p)
  const inK = {}, outK = {}
  const add = (o, k, v) => { o[k] = (o[k] || 0) + v }
  for (const t of trx) {
    if (!t.tgl.startsWith(m) || !dihitung(t)) continue
    const j = +t.jumlah
    if (t.jenis === 'masuk' && t.pos === p) add(inK, t.kategori || 'Lainnya', j)
    else if (t.jenis === 'keluar' && t.pos === p) add(outK, t.kategori || 'Lainnya', j)
    else if (t.jenis === 'pindah' && t.pos !== t.posKe) {
      const nm = (k) => (k === 'ops' || k === 'bang' ? 'dana ' + POS[k].toLowerCase() : POS[k])
      if (isPenutupan(t)) {
        const sisa = String(t.ket).startsWith('Pengalihan')
        if (t.posKe === p) add(inK, sisa ? 'Sisa dana ' + POS[t.pos] : 'Penutup kekurangan dari ' + nm(t.pos), j)
        if (t.pos === p) add(outK, sisa ? 'Sisa dialihkan ke ' + nm(t.posKe) : 'Penutup kekurangan ' + POS[t.posKe], j)
      } else {
        if (t.posKe === p) add(inK, 'Dari ' + nm(t.pos), j)
        if (t.pos === p) add(outK, 'Ke ' + nm(t.posKe), j)
      }
    }
  }
  const sum = (o) => Object.values(o).reduce((a, b) => a + b, 0)
  return { awal, akhir, inK, outK, ti: sum(inK), to: sum(outK) }
}

/**
 * Statistik satu pos: dana terkumpul (pemasukan + pindahan dari pos lain), terpakai (pengeluaran),
 * dialihkan (pindah ke pos lain), dan saldo. Transfer penutupan program dihitung terpisah.
 */
export function statPos(trx, kode) {
  const r = { masuk: 0, pindahMasuk: 0, pakai: 0, dialihkan: 0, penutupan: 0, donasi: 0 }
  for (const t of trx) {
    if (!dihitung(t)) continue
    const j = +t.jumlah
    if (t.jenis === 'masuk' && t.pos === kode) { r.masuk += j; if (t.kategori !== 'Saldo awal') r.donasi++ }
    else if (t.jenis === 'keluar' && t.pos === kode) r.pakai += j
    else if (t.jenis === 'pindah' && t.pos !== t.posKe) {
      if (isPenutupan(t)) {
        // Pengalihan sisa: program -> tujuan. Penutup kekurangan: tujuan -> program.
        if (String(t.ket).startsWith('Pengalihan')) { if (t.pos === kode) r.penutupan += j; if (t.posKe === kode) r.pindahMasuk += j }
        else { if (t.posKe === kode) r.penutupan -= j; if (t.pos === kode) r.dialihkan += j }
        continue
      }
      if (t.posKe === kode) r.pindahMasuk += j
      if (t.pos === kode) r.dialihkan += j
    }
  }
  r.kum = r.masuk + r.pindahMasuk
  r.saldo = saldo(trx, (p) => p === kode)
  return r
}
/** Kompatibel: dana pembangunan terkumpul (bersih) dan terpakai. */
export function statPembangunan(trx) { const r = statPos(trx, 'bang'); return { kum: r.kum - r.dialihkan, pakai: r.pakai } }

/** Realisasi alokasi: total pengeluaran per id alokasi di satu pos, plus yang tanpa alokasi. */
export function realisasiAlokasi(trx, kode) {
  const per = {}; let tanpa = 0
  for (const t of trx) {
    if (t.jenis !== 'keluar' || t.pos !== kode || !dihitung(t)) continue
    if (t.alokasi) per[t.alokasi] = (per[t.alokasi] || 0) + t.jumlah
    else tanpa += t.jumlah
  }
  return { per, tanpa }
}

/**
 * Arus dana pada bulan m (YYYY-MM). Untuk satu pos (kode), masuk/keluar termasuk saldo awal dan
 * pindahan dari/ke pos lain, sehingga: saldoAwal + masuk - keluar = saldoAkhir.
 * Tanpa kode (seluruh dana): pindahan antar pos saling meniadakan sehingga tidak dihitung.
 */
export function arusBulan(trx, m, kode = null) {
  const r = { masuk: 0, keluar: 0, saldoAwal: 0, pindahMasuk: 0, pindahKeluar: 0 }
  for (const t of trx) {
    if (!t.tgl.startsWith(m) || !dihitung(t)) continue
    const j = +t.jumlah
    if (t.jenis === 'masuk' && (!kode || t.pos === kode)) { r.masuk += j; if (t.kategori === 'Saldo awal') r.saldoAwal += j }
    else if (t.jenis === 'keluar' && (!kode || t.pos === kode)) r.keluar += j
    else if (t.jenis === 'pindah' && kode && t.pos !== t.posKe) {
      if (t.posKe === kode) { r.masuk += j; r.pindahMasuk += j }
      if (t.pos === kode) { r.keluar += j; r.pindahKeluar += j }
    }
  }
  const f = kode ? (p) => p === kode : () => true
  r.awal = m ? saldo(trx, f, m + '-01') : 0
  r.akhir = m ? saldo(trx, f, nextM(m)) : saldo(trx, f)
  return r
}

/** Ringkasan n bulan terakhir: pemasukan (tanpa saldo awal), pengeluaran, dan saldo akhir tiap dana. */
export function seriBulanan(trx, n = 6) {
  const now = new Date(), out = []
  for (let i = n - 1; i >= 0; i--) {
    const d = new Date(now.getFullYear(), now.getMonth() - i, 1)
    const m = `${d.getFullYear()}-${pad(d.getMonth() + 1)}`
    let masuk = 0, keluar = 0
    for (const t of trx) {
      if (!t.tgl.startsWith(m) || !dihitung(t)) continue
      if (t.jenis === 'masuk') masuk += t.jumlah
      if (t.jenis === 'keluar') keluar += t.jumlah
    }
    const sp = {}
    for (const t of trx) { if (t.tgl < nextM(m)) for (const [p, , dd] of efek(t)) sp[p] = (sp[p] || 0) + dd }
    out.push({ m, label: BULAN[d.getMonth()].slice(0, 3), masuk, keluar, saldo: sp, ops: sp.ops || 0, bang: sp.bang || 0 })
  }
  return out
}

/** Total pengeluaran per kategori untuk transaksi dengan tanggal berawalan `awalan` ('' = semua). */
export function kategoriKeluar(trx, awalan = '', pos = '') {
  const o = {}
  for (const t of trx) {
    if (t.jenis !== 'keluar' || !dihitung(t) || !t.tgl.startsWith(awalan) || (pos && t.pos !== pos)) continue
    const k = t.kategori || 'Lainnya'
    o[k] = (o[k] || 0) + t.jumlah
  }
  return Object.entries(o).sort((a, b) => b[1] - a[1])
}

export function namaAkun(akun, id) { return akun.find((a) => a.id === id)?.nama || '(akun dihapus)' }

export function uraian(t, akun) {
  if (isPenutupan(t)) {
    return String(t.ket).startsWith('Pengalihan')
      ? `Penutupan ${POS[t.pos]}: sisa dana dialihkan ke ${POS[t.posKe]}`
      : `Penutupan ${POS[t.posKe]}: kekurangan ditutup dari ${POS[t.pos]}`
  }
  if (t.jenis === 'pindah') {
    const arah = t.pos !== t.posKe ? `${POS[t.pos]} → ${POS[t.posKe]}` : `${namaAkun(akun, t.akun)} → ${namaAkun(akun, t.akunKe)}`
    return 'Pindah: ' + arah + (t.ket ? ' · ' + t.ket : '')
  }
  return (t.kategori || '') + (t.ket ? ' · ' + t.ket : '')
}

export function laporanTeks(st) {
  const { trx, akun, pengaturan: s } = st
  const pos = (st.pos || []).filter((p) => p.status === 'aktif')
  const m = bulanIni()
  const L = [`*Laporan Kas${s.nama ? ' ' + s.nama : ''}*`, `Per ${fTgl(today())}`, '']
  for (const p of pos) {
    L.push(`${p.jenis === 'tetap' ? 'Dana ' + p.nama.toLowerCase() : p.nama}: ${rp(saldo(trx, (x) => x === p.kode))}`)
    if (p.target > 0) {
      const k = p.kode === 'bang' ? statPembangunan(trx).kum : statPos(trx, p.kode).kum
      L.push(`   terkumpul ${rp(k)} dari target ${rp(p.target)} (${Math.min(100, k / p.target * 100).toFixed(0)}%)`)
    }
  }
  L.push(`*Total: ${rp(saldo(trx))}*`, '', `_Rincian ${fBln(m)}_`)
  for (const p of pos) {
    const r = rekap(trx, p.kode, m)
    if (p.jenis === 'tetap' || r.ti || r.to) L.push(`${p.nama}: masuk ${rp(r.ti)}, keluar ${rp(r.to)}`)
  }
  if (akun.length) {
    L.push('', '_Posisi per akun_')
    for (const a of akun) L.push(`${a.nama}: ${rp(saldo(trx, (p, x) => x === a.id))}`)
  }
  return L.join('\n')
}
