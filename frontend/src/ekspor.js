// Ekspor laporan ke Excel dan PDF di browser. Pustaka dimuat saat tombol ditekan.
import { POS, JENIS, rp, fTgl, fBln, today, rekap, saldo, statPembangunan, namaAkun } from './laporan.js'

function siapkan(st, m) {
  const per = m ? fBln(m) : 'Seluruh periode'
  const list = st.trx.filter((t) => t.tgl.startsWith(m)).sort((a, b) => a.tgl.localeCompare(b.tgl) || a.id - b.id)
  const rows = list.map((t) => {
    const ok = t.status === 'ok' || t.status === 'setuju'
    return {
      Tanggal: t.tgl,
      Dana: t.jenis === 'pindah' && t.pos !== t.posKe ? `${POS[t.pos]} → ${POS[t.posKe]}` : POS[t.pos],
      Jenis: JENIS[t.jenis],
      Kategori: t.kategori || '',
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
  const akunRows = st.akun.map((a) => {
    const o = saldo(st.trx, (p, x) => x === a.id && p === 'ops'), g = saldo(st.trx, (p, x) => x === a.id && p === 'bang')
    return [a.nama, o, g, o + g]
  })
  return { per, rows, nama, file, akunRows, rk: { ops: rekap(st.trx, 'ops', m), bang: rekap(st.trx, 'bang', m) } }
}

function unduh(blob, filename) {
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url; a.download = filename
  document.body.appendChild(a); a.click(); a.remove()
  setTimeout(() => URL.revokeObjectURL(url), 2000)
}

export async function eksporExcel(st, m) {
  const X = await import('xlsx')
  const E = siapkan(st, m), wb = X.utils.book_new()
  const { ops, bang } = E.rk
  const ring = [[E.nama], ['Laporan kas · ' + E.per], ['Dibuat ' + fTgl(today())], [],
    ['Dana', 'Saldo awal', 'Pemasukan', 'Pengeluaran', 'Saldo akhir'],
    ...['ops', 'bang'].map((p) => [POS[p], E.rk[p].awal, E.rk[p].ti, E.rk[p].to, E.rk[p].akhir]),
    ['Total', ops.awal + bang.awal, ops.ti + bang.ti, ops.to + bang.to, ops.akhir + bang.akhir],
    [], ['Posisi per akun (saat ini)', 'Operasional', 'Pembangunan', 'Total'], ...E.akunRows]
  const ws1 = X.utils.aoa_to_sheet(ring); ws1['!cols'] = [{ wch: 30 }, { wch: 16 }, { wch: 16 }, { wch: 16 }, { wch: 16 }]
  X.utils.book_append_sheet(wb, ws1, 'Ringkasan')
  const rk = [['Dana', 'Kelompok', 'Kategori', 'Jumlah']]
  for (const p of ['ops', 'bang']) {
    for (const [k, v] of Object.entries(E.rk[p].inK)) rk.push([POS[p], 'Pemasukan', k, v])
    for (const [k, v] of Object.entries(E.rk[p].outK)) rk.push([POS[p], 'Pengeluaran', k, v])
  }
  const ws2 = X.utils.aoa_to_sheet(rk); ws2['!cols'] = [{ wch: 14 }, { wch: 14 }, { wch: 28 }, { wch: 16 }]
  X.utils.book_append_sheet(wb, ws2, 'Rekap kategori')
  const ws3 = X.utils.json_to_sheet(E.rows.length ? E.rows : [{ Tanggal: '', Keterangan: 'Tidak ada transaksi' }])
  ws3['!cols'] = [11, 26, 13, 18, 34, 26, 14, 14, 14, 20, 7].map((wch) => ({ wch }))
  X.utils.book_append_sheet(wb, ws3, 'Transaksi')
  const buf = X.write(wb, { type: 'array', bookType: 'xlsx' })
  unduh(new Blob([buf], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' }), E.file + '.xlsx')
}

export async function eksporPdf(st, m) {
  const [{ jsPDF }, { autoTable }] = await Promise.all([import('jspdf'), import('jspdf-autotable')])
  const E = siapkan(st, m)
  const doc = new jsPDF({ unit: 'pt', format: 'a4' })
  const W = doc.internal.pageSize.getWidth(), H = doc.internal.pageSize.getHeight()
  const r = (v) => rp(v).replace('−', '-')
  const ink = [26, 24, 23], teal = [13, 118, 128], claret = [153, 15, 61]
  const M = { left: 40, right: 40 }
  const kanan = (cols) => Object.fromEntries(cols.map((c) => [c, { halign: 'right' }]))

  doc.setFont('helvetica', 'bold'); doc.setFontSize(18); doc.setTextColor(...ink); doc.text(E.nama, 40, 50)
  doc.setFont('helvetica', 'normal'); doc.setFontSize(11); doc.setTextColor(100)
  doc.text(`Laporan kas · ${E.per} · dibuat ${fTgl(today())}`, 40, 68)
  const { ops, bang } = E.rk
  autoTable(doc, {
    startY: 86, margin: M, headStyles: { fillColor: ink }, columnStyles: kanan([1, 2, 3, 4]),
    head: [['Dana', 'Saldo awal', 'Pemasukan', 'Pengeluaran', 'Saldo akhir']],
    body: [...['ops', 'bang'].map((p) => { const x = E.rk[p]; return [POS[p], r(x.awal), r(x.ti), r(x.to), r(x.akhir)] }),
      ['Total', r(ops.awal + bang.awal), r(ops.ti + bang.ti), r(ops.to + bang.to), r(ops.akhir + bang.akhir)]],
    didParseCell: (d) => { if (d.section === 'body' && d.row.index === 2) d.cell.styles.fontStyle = 'bold' },
  })
  let y = doc.lastAutoTable.finalY + 18
  const target = st.pengaturan.target
  if (target > 0) {
    const { kum } = statPembangunan(st.trx)
    doc.setFontSize(10); doc.setTextColor(...ink)
    doc.text(`Dana pembangunan terkumpul ${r(kum)} dari target ${r(target)} (${Math.min(100, kum / target * 100).toFixed(0)}%)`, 40, y)
    y += 14
  }
  for (const p of ['ops', 'bang']) {
    const x = E.rk[p]
    const body = [...Object.entries(x.inK).map(([k, v]) => ['Pemasukan', k, r(v)]), ...Object.entries(x.outK).map(([k, v]) => ['Pengeluaran', k, r(v)])]
    autoTable(doc, {
      startY: y + 10, margin: M, headStyles: { fillColor: p === 'ops' ? teal : claret }, columnStyles: kanan([2]),
      head: [[{ content: 'Rincian dana ' + POS[p].toLowerCase(), colSpan: 3 }]],
      body: body.length ? body : [['', 'Tidak ada transaksi', '']],
    })
    y = doc.lastAutoTable.finalY
  }
  if (E.akunRows.length) {
    autoTable(doc, {
      startY: y + 16, margin: M, headStyles: { fillColor: ink }, columnStyles: kanan([1, 2, 3]),
      head: [['Posisi per akun (saat ini)', 'Operasional', 'Pembangunan', 'Total']],
      body: E.akunRows.map(([n, o, g, t]) => [n, r(o), r(g), r(t)]),
    })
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
