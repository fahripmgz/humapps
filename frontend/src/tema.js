import { ref, watch } from 'vue'

// Pilihan tema: 'light' (bawaan), 'dark', atau 'auto' (ikuti perangkat). Disimpan di browser.
const KUNCI = 'kas-tema'
let awal = 'light'
try { awal = localStorage.getItem(KUNCI) || 'light' } catch { /* penyimpanan tidak tersedia */ }

export const tema = ref(awal)

function terapkan(t) {
  const root = document.documentElement
  root.dataset.theme = t
  const gelap = t === 'dark' || (t === 'auto' && matchMedia('(prefers-color-scheme: dark)').matches)
  document.querySelectorAll('meta[name="theme-color"]').forEach((m) => m.remove())
  const meta = document.createElement('meta')
  meta.name = 'theme-color'
  meta.content = gelap ? '#0c1211' : '#f3f5f3'
  document.head.appendChild(meta)
}

terapkan(tema.value)
watch(tema, (t) => {
  terapkan(t)
  try { localStorage.setItem(KUNCI, t) } catch { /* abaikan */ }
})

export function gantiTema() {
  tema.value = { light: 'dark', dark: 'auto', auto: 'light' }[tema.value] || 'light'
}
