// Perhitungan saldo dan rekap. Semua jumlah dalam rupiah (bilangan bulat).

export const POS = { ops: 'Operasional', bang: 'Pembangunan' }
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
      if (t.posKe === p) add(inK, 'Dari dana ' + POS[t.pos].toLowerCase(), j)
      if (t.pos === p) add(outK, 'Ke dana ' + POS[t.posKe].toLowerCase(), j)
    }
  }
  const sum = (o) => Object.values(o).reduce((a, b) => a + b, 0)
  return { awal, akhir, inK, outK, ti: sum(inK), to: sum(outK) }
}

/** Dana pembangunan: terkumpul (masuk + pindahan bersih) dan terpakai. */
export function statPembangunan(trx) {
  let kum = 0, pakai = 0
  for (const t of trx) {
    if (!dihitung(t)) continue
    const j = +t.jumlah
    if (t.jenis === 'masuk' && t.pos === 'bang') kum += j
    if (t.jenis === 'pindah' && t.pos !== t.posKe) { if (t.posKe === 'bang') kum += j; if (t.pos === 'bang') kum -= j }
    if (t.jenis === 'keluar' && t.pos === 'bang') pakai += j
  }
  return { kum, pakai }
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
      if (t.jenis === 'masuk' && t.kategori !== 'Saldo awal') masuk += t.jumlah
      if (t.jenis === 'keluar') keluar += t.jumlah
    }
    out.push({ m, label: BULAN[d.getMonth()].slice(0, 3), masuk, keluar,
      ops: saldo(trx, (p) => p === 'ops', nextM(m)), bang: saldo(trx, (p) => p === 'bang', nextM(m)) })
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
  if (t.jenis === 'pindah') {
    const arah = t.pos !== t.posKe ? `${POS[t.pos]} → ${POS[t.posKe]}` : `${namaAkun(akun, t.akun)} → ${namaAkun(akun, t.akunKe)}`
    return 'Pindah: ' + arah + (t.ket ? ' · ' + t.ket : '')
  }
  return (t.kategori || '') + (t.ket ? ' · ' + t.ket : '')
}

export function laporanTeks(st) {
  const { trx, akun, pengaturan: s } = st
  const m = bulanIni()
  const L = [`*Laporan Kas${s.nama ? ' ' + s.nama : ''}*`, `Per ${fTgl(today())}`, '',
    `Dana operasional: ${rp(saldo(trx, (p) => p === 'ops'))}`,
    `Dana pembangunan: ${rp(saldo(trx, (p) => p === 'bang'))}`]
  const { kum } = statPembangunan(trx)
  if (s.target > 0) L.push(`Terkumpul untuk pembangunan: ${rp(kum)} dari target ${rp(s.target)} (${Math.min(100, kum / s.target * 100).toFixed(0)}%)`)
  L.push(`*Total: ${rp(saldo(trx))}*`, '', `_Rincian ${fBln(m)}_`)
  for (const p of ['ops', 'bang']) { const r = rekap(trx, p, m); L.push(`${POS[p]}: masuk ${rp(r.ti)}, keluar ${rp(r.to)}`) }
  if (akun.length) {
    L.push('', '_Posisi per akun_')
    for (const a of akun) L.push(`${a.nama}: ${rp(saldo(trx, (p, x) => x === a.id))}`)
  }
  return L.join('\n')
}
