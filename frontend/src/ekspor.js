// Ekspor laporan ke Excel dan PDF di browser. Pustaka dimuat saat tombol ditekan.
import { POS, JENIS, rp, fTgl, fBln, today, rekap, arusBulan, saldo, statPos, statPembangunan, realisasiAlokasi, namaAkun } from './laporan.js'

const hexRgb = (h) => { const n = parseInt(String(h || '#1a1817').slice(1), 16); return [(n >> 16) & 255, (n >> 8) & 255, n & 255] }

function siapkan(st, m) {
  const per = m ? fBln(m) : 'Seluruh periode'
  // Pos yang dilaporkan: pos tetap, program aktif, dan program yang punya transaksi di periode ini
  const pos = st.pos.filter((p) => p.jenis === 'tetap' || p.status === 'aktif'
    || st.trx.some((t) => t.tgl.startsWith(m) && (t.pos === p.kode || t.posKe === p.kode)))
  const list = st.trx.filter((t) => t.tgl.startsWith(m)).sort((a, b) => a.tgl.localeCompare(b.tgl) || a.id - b.id)
  const alokNama = Object.fromEntries(st.pos.flatMap((p) => p.alokasi.map((a) => [a.id, a.nama])))
  const rows = list.map((t) => {
    const ok = t.status === 'ok' || t.status === 'setuju'
    return {
      Tanggal: t.tgl,
      Dana: t.jenis === 'pindah' && t.pos !== t.posKe ? `${POS[t.pos]} → ${POS[t.posKe]}` : POS[t.pos],
      Jenis: JENIS[t.jenis],
      Kategori: t.kategori || '',
      Alokasi: t.alokasi ? alokNama[t.alokasi] || '' : '',
      Keterangan: t.ket || '',
      Akun: t.jenis === 'pindah' ? `${namaAkun(st.akun, t.akun)} → ${namaAkun(st.akun, t.akunKe)}` : namaAkun(st.akun, t.akun),
      Masuk: t.jenis === 'masuk' && ok ? t.jumlah : '',
      Keluar: t.jenis === 'keluar' && ok ? t.jumlah : '',
      Pindah: t.jenis === 'pindah' ? t.jumlah : '',
      Status: { menunggu: 'Menunggu persetujuan', tolak: 'Ditolak', setuju: 'Disetujui' }[t.status] || '',
      Bukti: t.bukti.length || '',
    }
  })
  const nama = st.pengaturan.nama || 'Kas donasi'
  const file = `Laporan kas ${st.pengaturan.nama || ''} ${per}`.replace(/[^\p{L}\p{N} ._-]/gu, '').replace(/\s+/g, ' ').trim()
  const rk = Object.fromEntries(pos.map((p) => [p.kode, rekap(st.trx, p.kode, m)]))
  // Total seluruh dana tanpa pindahan antar dana (saling meniadakan)
  const ab = arusBulan(st.trx, m), tot = { awal: ab.awal, ti: ab.masuk, to: ab.keluar, akhir: ab.akhir }
  // Posisi per akun: kolom per pos yang masih punya saldo
  const posSaldo = st.pos.filter((p) => st.akun.some((a) => saldo(st.trx, (x, y) => x === p.kode && y === a.id) !== 0))
  const akunHead = ['Posisi per akun (saat ini)', ...posSaldo.map((p) => p.nama), 'Total']
  const akunRows = st.akun.map((a) => {
    const v = posSaldo.map((p) => saldo(st.trx, (x, y) => y === a.id && x === p.kode))
    return [a.nama, ...v, saldo(st.trx, (x, y) => y === a.id)]
  })
  // Program kegiatan + realisasi alokasi
  const program = st.pos.filter((p) => p.jenis === 'kegiatan' && (p.status === 'aktif' || st.trx.some((t) => t.tgl.startsWith(m) && t.pos === p.kode))).map((p) => {
    const s = statPos(st.trx, p.kode), real = realisasiAlokasi(st.trx, p.kode)
    return { p, s, alok: p.alokasi.map((a) => ({ ...a, real: real.per[a.id] || 0 })), tanpa: real.tanpa }
  })
  return { per, pos, rows, nama, file, akunHead, akunRows, rk, tot, program }
}

function unduh(blob, filename) {
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url; a.download = filename
  document.body.appendChild(a); a.click(); a.remove()
  setTimeout(() => URL.revokeObjectURL(url), 2000)
}

const statusProgram = (p) => (p.status === 'aktif' ? 'Berjalan' : 'Selesai')

export async function eksporExcel(st, m) {
  const X = await import('xlsx')
  const E = siapkan(st, m), wb = X.utils.book_new()
  const ring = [[E.nama], ['Laporan kas · ' + E.per], ['Dibuat ' + fTgl(today())], [],
    ['Dana', 'Saldo awal', 'Pemasukan', 'Pengeluaran', 'Saldo akhir'],
    ...E.pos.map((p) => [p.nama, E.rk[p.kode].awal, E.rk[p.kode].ti, E.rk[p.kode].to, E.rk[p.kode].akhir]),
    ['Total seluruh dana*', E.tot.awal, E.tot.ti, E.tot.to, E.tot.akhir],
    ['* Total tidak menghitung pindahan antar dana, karena hanya berpindah pos.'],
    [], E.akunHead, ...E.akunRows]
  const ws1 = X.utils.aoa_to_sheet(ring); ws1['!cols'] = [{ wch: 32 }, ...E.akunHead.slice(1).map(() => ({ wch: 16 })), { wch: 16 }]
  X.utils.book_append_sheet(wb, ws1, 'Ringkasan')

  const rk = [['Dana', 'Kelompok', 'Kategori', 'Jumlah']]
  for (const p of E.pos) {
    for (const [k, v] of Object.entries(E.rk[p.kode].inK)) rk.push([p.nama, 'Pemasukan', k, v])
    for (const [k, v] of Object.entries(E.rk[p.kode].outK)) rk.push([p.nama, 'Pengeluaran', k, v])
  }
  const ws2 = X.utils.aoa_to_sheet(rk); ws2['!cols'] = [{ wch: 28 }, { wch: 14 }, { wch: 28 }, { wch: 16 }]
  X.utils.book_append_sheet(wb, ws2, 'Rekap kategori')

  if (E.program.length) {
    const pr = [['Program', 'Status', 'Mulai', 'Selesai', 'Target', 'Terkumpul', 'Terpakai', 'Saldo', 'Sisa dialihkan'], ...E.program.map(({ p, s }) =>
      [p.nama, statusProgram(p), p.mulai || '', p.selesai || '', p.target || '', s.kum, s.pakai, s.saldo, s.penutupan || ''])]
    pr.push([], ['Program', 'Alokasi', 'Anggaran', 'Realisasi', 'Sisa anggaran', 'Keterangan'])
    for (const { p, alok, tanpa } of E.program) {
      for (const a of alok) pr.push([p.nama, a.nama, a.jumlah, a.real, a.jumlah - a.real, a.keterangan || ''])
      if (tanpa) pr.push([p.nama, 'Tanpa alokasi', '', tanpa, '', ''])
    }
    const ws4 = X.utils.aoa_to_sheet(pr); ws4['!cols'] = [30, 26, 14, 14, 14, 16, 14, 14, 14].map((wch) => ({ wch }))
    X.utils.book_append_sheet(wb, ws4, 'Program & alokasi')
  }

  const ws3 = X.utils.json_to_sheet(E.rows.length ? E.rows : [{ Tanggal: '', Keterangan: 'Tidak ada transaksi' }])
  ws3['!cols'] = [11, 26, 13, 18, 20, 34, 26, 14, 14, 14, 20, 7].map((wch) => ({ wch }))
  X.utils.book_append_sheet(wb, ws3, 'Transaksi')
  const buf = X.write(wb, { type: 'array', bookType: 'xlsx' })
  unduh(new Blob([buf], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' }), E.file + '.xlsx')
}

/** Ambil logo sebagai PNG data URL (lewat canvas agar format apa pun jadi PNG). */
async function muatLogo(st) {
  if (!st.pengaturan.logo) return null
  try {
    const { api } = await import('./api.js')
    const blob = await (await fetch(api.logoUrl(st.pengaturan.logo), { credentials: 'include' })).blob()
    const bm = await createImageBitmap(blob)
    const c = document.createElement('canvas'); c.width = bm.width; c.height = bm.height
    c.getContext('2d').drawImage(bm, 0, 0)
    return { data: c.toDataURL('image/png'), r: bm.width / bm.height }
  } catch { return null }
}

export async function eksporPdf(st, m) {
  const [{ jsPDF }, { autoTable }] = await Promise.all([import('jspdf'), import('jspdf-autotable')])
  const E = siapkan(st, m)
  const doc = new jsPDF({ unit: 'pt', format: 'a4' })
  const W = doc.internal.pageSize.getWidth(), H = doc.internal.pageSize.getHeight()
  const r = (v) => rp(v).replace('−', '-')
  const ink = [26, 24, 23]
  const M = { left: 40, right: 40 }
  const kanan = (cols) => Object.fromEntries(cols.map((c) => [c, { halign: 'right' }]))

  // Logo lembaga di kop laporan (bila ada)
  let x0 = 40
  const logo = await muatLogo(st)
  if (logo) { const h = 44, w = Math.min(90, h * logo.r); doc.addImage(logo.data, 'PNG', 40, 30, w, h); x0 = 40 + w + 12 }
  doc.setFont('helvetica', 'bold'); doc.setFontSize(18); doc.setTextColor(...ink); doc.text(E.nama, x0, 50)
  doc.setFont('helvetica', 'normal'); doc.setFontSize(11); doc.setTextColor(100)
  doc.text(`Laporan kas · ${E.per} · dibuat ${fTgl(today())}`, x0, 68)
  autoTable(doc, {
    startY: 86, margin: M, headStyles: { fillColor: ink }, columnStyles: kanan([1, 2, 3, 4]),
    head: [['Dana', 'Saldo awal', 'Pemasukan', 'Pengeluaran', 'Saldo akhir']],
    body: [...E.pos.map((p) => { const x = E.rk[p.kode]; return [p.nama, r(x.awal), r(x.ti), r(x.to), r(x.akhir)] }),
      ['Total seluruh dana*', r(E.tot.awal), r(E.tot.ti), r(E.tot.to), r(E.tot.akhir)]],
    didParseCell: (d) => { if (d.section === 'body' && d.row.index === E.pos.length) d.cell.styles.fontStyle = 'bold' },
  })
  doc.setFontSize(8); doc.setTextColor(110)
  doc.text('* Total tidak menghitung pindahan antar dana, karena hanya berpindah pos.', 40, doc.lastAutoTable.finalY + 12)
  let y = doc.lastAutoTable.finalY + 30
  const bang = st.pos.find((p) => p.kode === 'bang')
  if (bang?.target > 0) {
    const { kum } = statPembangunan(st.trx)
    doc.setFontSize(10); doc.setTextColor(...ink)
    doc.text(`Dana pembangunan terkumpul ${r(kum)} dari target ${r(bang.target)} (${Math.min(100, kum / bang.target * 100).toFixed(0)}%)`, 40, y)
    y += 14
  }
  for (const p of E.pos) {
    const x = E.rk[p.kode]
    const body = [...Object.entries(x.inK).map(([k, v]) => ['Pemasukan', k, r(v)]), ...Object.entries(x.outK).map(([k, v]) => ['Pengeluaran', k, r(v)])]
    autoTable(doc, {
      startY: y + 10, margin: M, headStyles: { fillColor: hexRgb(p.warna) }, columnStyles: kanan([2]),
      head: [[{ content: 'Rincian ' + (p.jenis === 'tetap' ? 'dana ' + p.nama.toLowerCase() : p.nama), colSpan: 3 }]],
      body: body.length ? body : [['', 'Tidak ada transaksi', '']],
    })
    y = doc.lastAutoTable.finalY
  }
  if (E.akunRows.length) {
    autoTable(doc, {
      startY: y + 16, margin: M, headStyles: { fillColor: ink }, columnStyles: kanan(E.akunHead.map((_, i) => i).slice(1)),
      head: [E.akunHead], body: E.akunRows.map(([n, ...v]) => [n, ...v.map(r)]),
    })
  }

  // Program kegiatan: ringkasan + alokasi
  if (E.program.length) {
    doc.addPage()
    doc.setFont('helvetica', 'bold'); doc.setFontSize(14); doc.setTextColor(...ink); doc.text('Program & kegiatan', 40, 50)
    let py = 58
    for (const { p, s, alok, tanpa } of E.program) {
      doc.setFont('helvetica', 'bold'); doc.setFontSize(11); doc.setTextColor(...hexRgb(p.warna))
      doc.text(`${p.nama} (${statusProgram(p)})`, 40, py + 18)
      doc.setFont('helvetica', 'normal'); doc.setFontSize(9); doc.setTextColor(90)
      const ket = [p.mulai && `Periode ${fTgl(p.mulai)}${p.selesai ? ' – ' + fTgl(p.selesai) : ''}`, p.target > 0 && `Target ${r(p.target)} (${Math.min(100, s.kum / p.target * 100).toFixed(0)}%)`,
        `Terkumpul ${r(s.kum)}`, `Terpakai ${r(s.pakai)}`, p.status === 'aktif' ? `Saldo ${r(s.saldo)}` : `Sisa dialihkan ${r(s.penutupan)}`].filter(Boolean).join(' · ')
      doc.text(doc.splitTextToSize(ket, W - 80), 40, py + 32)
      const body = alok.map((a) => [a.nama, r(a.jumlah), r(a.real), r(a.jumlah - a.real)])
      if (tanpa) body.push(['Tanpa alokasi', '', r(tanpa), ''])
      autoTable(doc, {
        startY: py + 42, margin: M, headStyles: { fillColor: hexRgb(p.warna) }, columnStyles: kanan([1, 2, 3]), styles: { fontSize: 9 },
        head: [['Alokasi', 'Anggaran', 'Realisasi', 'Sisa']],
        body: body.length ? body : [['Belum ada rencana alokasi', '', '', '']],
      })
      py = doc.lastAutoTable.finalY + 10
      if (py > H - 140) { doc.addPage(); py = 30 }
    }
  }

  doc.addPage()
  doc.setFont('helvetica', 'bold'); doc.setFontSize(14); doc.setTextColor(...ink); doc.text('Daftar transaksi · ' + E.per, 40, 50)
  autoTable(doc, {
    startY: 64, margin: M, headStyles: { fillColor: ink }, styles: { fontSize: 8.5 },
    columnStyles: { 0: { cellWidth: 58 }, 4: { halign: 'right' }, 5: { halign: 'right' } },
    head: [['Tanggal', 'Dana', 'Uraian', 'Akun', 'Masuk', 'Keluar']],
    body: E.rows.map((x) => [fTgl(x.Tanggal), x.Dana,
      [x.Jenis === 'Pindah dana' ? 'Pindah dana ' + r(x.Pindah) : x.Kategori, x.Keterangan, x.Status ? `(${x.Status})` : ''].filter(Boolean).join(' · '),
      x.Akun, x.Masuk === '' ? '' : r(x.Masuk), x.Keluar === '' ? '' : r(x.Keluar)]),
  })
  const n = doc.getNumberOfPages()
  for (let i = 1; i <= n; i++) {
    doc.setPage(i); doc.setFontSize(8); doc.setTextColor(130)
    doc.text(`Halaman ${i} dari ${n}`, W - 40, H - 20, { align: 'right' })
  }
  doc.save(E.file + '.pdf')
}
