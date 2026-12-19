/** Perkecil foto di browser sebelum diunggah (hemat kuota dan cepat di jaringan lambat). */
export async function kecilkan(file, maks = 1600) {
  if (!file.type.startsWith('image/') || file.type === 'image/gif') return file
  try {
    const bm = await createImageBitmap(file)
    const s = Math.min(1, maks / Math.max(bm.width, bm.height))
    const c = document.createElement('canvas')
    c.width = Math.round(bm.width * s); c.height = Math.round(bm.height * s)
    c.getContext('2d').drawImage(bm, 0, 0, c.width, c.height)
    const blob = await new Promise((r) => c.toBlob(r, 'image/jpeg', 0.82))
    return blob && blob.size < file.size ? new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : file
  } catch { return file }
}

/** Nomor WhatsApp: 0812... -> 62812... */
export function nomorWa(s) {
  const d = String(s || '').replace(/[^\d]/g, '')
  if (!d) return ''
  return d.startsWith('0') ? '62' + d.slice(1) : d
}
