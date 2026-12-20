// Alamat API. Default: folder "api" di samping index.html.
const BASE = (import.meta.env.VITE_API_URL || 'api').replace(/\/$/, '')

export class ApiError extends Error {
  constructor(status, message) { super(message); this.status = status }
}

async function req(method, path, body) {
  const opt = { method, credentials: 'include', headers: { 'X-Requested-With': 'XMLHttpRequest' } }
  if (body instanceof FormData) opt.body = body
  else if (body !== undefined) { opt.body = JSON.stringify(body); opt.headers['Content-Type'] = 'application/json' }
  let res
  try { res = await fetch(`${BASE}${path}`, opt) }
  catch { throw new ApiError(0, 'Tidak bisa terhubung ke server. Periksa koneksi internet.') }
  const text = await res.text()
  let data = null
  try { data = text ? JSON.parse(text) : null } catch { /* bukan JSON */ }
  if (!res.ok) throw new ApiError(res.status, data?.error || `Kesalahan server (${res.status}).`)
  if (data === null && text) throw new ApiError(500, 'Jawaban server tidak dikenali. Periksa pemasangan API.')
  return data
}

export const api = {
  get: (p) => req('GET', p),
  post: (p, b) => req('POST', p, b ?? {}),
  put: (p, b) => req('PUT', p, b ?? {}),
  del: (p) => req('DELETE', p),
  buktiUrl: (id) => `${BASE}/bukti/${encodeURIComponent(id)}`,
  logoUrl: (v) => `${BASE}/logo?v=${encodeURIComponent(v)}`,
  qrisUrl: (v, unduh = false) => `${BASE}/qris?v=${encodeURIComponent(v)}${unduh ? '&unduh=1' : ''}`,
  fotoUrl: (id) => `${BASE}/foto/${encodeURIComponent(id)}`,
}
