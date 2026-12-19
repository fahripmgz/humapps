import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'

/**
 * Wadah yang bisa digeser ke samping (menu). Memberi tahu apakah masih ada isi di kiri/kanan,
 * menggeser dengan tombol, mengubah scroll roda mouse menjadi geser samping,
 * dan memastikan menu aktif selalu terlihat saat pindah halaman.
 */
export function useGeser() {
  const el = ref(null), kiri = ref(false), kanan = ref(false)
  const cek = () => {
    const e = el.value
    if (!e) return
    kiri.value = e.scrollLeft > 4
    kanan.value = e.scrollLeft + e.clientWidth < e.scrollWidth - 4
  }
  const geser = (arah) => el.value?.scrollBy({ left: arah * el.value.clientWidth * 0.7, behavior: 'smooth' })
  const roda = (ev) => {
    const e = el.value
    if (!e || e.scrollWidth <= e.clientWidth || Math.abs(ev.deltaX) > Math.abs(ev.deltaY)) return
    e.scrollLeft += ev.deltaY
    ev.preventDefault()
  }
  const tampilkanAktif = () => nextTick(() => {
    const a = el.value?.querySelector('.on')
    if (a) a.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'smooth' })
    setTimeout(cek, 350)
  })
  let ro
  onMounted(() => {
    el.value?.addEventListener('scroll', cek, { passive: true })
    el.value?.addEventListener('wheel', roda, { passive: false })
    ro = new ResizeObserver(cek); if (el.value) ro.observe(el.value)
    cek(); tampilkanAktif()
  })
  onBeforeUnmount(() => { ro?.disconnect(); el.value?.removeEventListener('scroll', cek); el.value?.removeEventListener('wheel', roda) })
  const route = useRoute()
  watch(() => route.path, tampilkanAktif)
  return { el, kiri, kanan, geser, cek }
}
