<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { state, muatSesi, muatData, isBendahara } from './store.js'
import { api } from './api.js'
import Icon from './components/Icon.vue'
import { tema, gantiTema } from './tema.js'
import { useGeser } from './geser.js'

const TEMA = { light: { ikon: 'sun', label: 'Terang' }, dark: { ikon: 'moon', label: 'Gelap' }, auto: { ikon: 'auto', label: 'Otomatis' } }

const router = useRouter()
const menunggu = computed(() => state.trx.filter((t) => t.status === 'menunggu').length)
const tampilPersetujuan = computed(() => state.pengaturan.persetujuan || state.trx.some((t) => t.perlu))
const inisial = computed(() => (state.user?.nama || '?').split(/\s+/).map((w) => w[0]).slice(0, 2).join('').toUpperCase())

const isKetua = computed(() => state.user?.peran === 'ketua')
const pengurus = computed(() => isBendahara() || isKetua.value)
const LAPORAN = ['/laporan', '/rekap', '/transaksi']

// Menu publik: Beranda · Program · Donasi · Kabar · Laporan (Ringkasan, Rekap, Transaksi ada di sub-menu halaman).
const menu = computed(() => [
  { to: '/', label: 'Beranda', icon: 'home', exact: true },
  { to: '/program', label: 'Program', icon: 'hand' },
  { to: '/donasi', label: 'Donasi', icon: 'heart', primary: !pengurus.value },
  { to: '/kegiatan', label: 'Kabar', icon: 'image' },
  { to: '/laporan', label: 'Laporan', icon: 'wallet', grup: LAPORAN },
  ...(pengurus.value && tampilPersetujuan.value ? [{ to: '/persetujuan', label: 'Persetujuan', icon: 'shield', badge: menunggu.value }] : []),
  ...(isBendahara() ? [{ to: '/catat', label: 'Catat', icon: 'plus', primary: true }, { to: '/pengaturan', label: 'Pengaturan', icon: 'sliders' }] : []),
])

// Menu bawah di HP. Publik pas 5 item; pengurus bisa digeser bila tidak muat.
const menuHp = computed(() => {
  const m = Object.fromEntries(menu.value.map((x) => [x.to, x]))
  const pakai = (to, label) => (m[to] ? { ...m[to], label: label || m[to].label } : null)
  const urut = isBendahara()
    ? [pakai('/'), pakai('/laporan'), pakai('/catat'), pakai('/program'), pakai('/pengaturan', 'Atur'), pakai('/persetujuan'), pakai('/kegiatan'), pakai('/donasi')]
    : isKetua.value
      ? [pakai('/'), pakai('/laporan'), pakai('/persetujuan', 'Setujui'), pakai('/program'), pakai('/kegiatan'), pakai('/donasi')]
      : [pakai('/'), pakai('/program'), pakai('/donasi'), pakai('/kegiatan'), pakai('/laporan')]
  return urut.filter(Boolean)
})

const route = useRoute()
function aktif(m) {
  const p = route.path
  if (m.exact) return p === m.to
  return (m.grup || [m.to]).some((g) => p === g || p.startsWith(g + '/'))
}

const atas = useGeser(), bawah = useGeser()
watch(menu, () => nextTick(() => { atas.cek(); bawah.cek() }))

// Logo lembaga: header, ikon tab browser
const logoRusak = ref('')
const logoUrl = computed(() => (state.pengaturan.logo && state.pengaturan.logo !== logoRusak.value ? api.logoUrl(state.pengaturan.logo) : ''))
watch(logoUrl, (u) => {
  let l = document.querySelector('link[rel="icon"]')
  if (!l) { l = document.createElement('link'); l.rel = 'icon'; document.head.appendChild(l) }
  if (u) { l.dataset.asli ??= l.href; l.href = u } else if (l.dataset.asli) l.href = l.dataset.asli
})

watch(() => state.pengaturan.nama, (n) => { document.title = n ? `Kas ${n}` : 'Laporan kas donasi' })

onMounted(async () => {
  await muatSesi()
  if (state.perluSetup) return router.replace('/masuk')
  await muatData()
})

async function keluar() {
  try { await api.post('/logout') } catch { /* abaikan */ }
  state.user = null
  router.push('/')
  muatData()
}
</script>

<template>
  <header class="hdr">
    <div class="wrap hdr-in">
      <RouterLink to="/" class="brand">
        <img v-if="logoUrl" :src="logoUrl" class="logo" alt="" @error="logoRusak = state.pengaturan.logo">
        <span v-else class="mark" aria-hidden="true"><i></i><i></i></span>
        <span class="brand-t"><b>{{ state.pengaturan.nama || 'Kas Donasi' }}</b><small>Laporan keuangan terbuka</small></span>
      </RouterLink>
      <div class="tabs-w" :class="{ kiri: atas.kiri.value, kanan: atas.kanan.value }">
        <button v-show="atas.kiri.value" class="arr l" type="button" aria-label="Geser menu ke kiri" @click="atas.geser(-1)"><Icon n="arrow" :s="16" style="transform:rotate(180deg)" /></button>
        <nav :ref="atas.el" class="tabs" aria-label="Menu utama">
          <RouterLink v-for="m in menu" :key="m.to" :to="m.to" :class="{ cta: m.primary, on: aktif(m) }" active-class="" exact-active-class="">
            <Icon :n="m.icon" :s="17" />{{ m.label }}<b v-if="m.badge" class="badge">{{ m.badge }}</b>
          </RouterLink>
        </nav>
        <button v-show="atas.kanan.value" class="arr r" type="button" aria-label="Geser menu ke kanan" @click="atas.geser(1)"><Icon n="arrow" :s="16" /></button>
      </div>
      <div class="acct">
        <button class="ghost theme" :title="`Tema: ${TEMA[tema].label} (klik untuk ganti)`" :aria-label="`Tema ${TEMA[tema].label}, ganti tema`" @click="gantiTema">
          <Icon :n="TEMA[tema].ikon" :s="17" /><span class="theme-l">{{ TEMA[tema].label }}</span>
        </button>
        <template v-if="state.user">
          <span class="avatar" :title="`${state.user.nama} · ${state.user.peran}`">{{ inisial }}</span>
          <span class="who"><b>{{ state.user.nama }}</b><small>{{ state.user.peran }}</small></span>
          <button class="ghost sm" aria-label="Keluar" @click="keluar"><Icon n="logout" :s="16" /><span class="hide-sm">Keluar</span></button>
        </template>
        <RouterLink v-else to="/masuk" class="btn ghost sm-btn"><Icon n="user" :s="16" />Masuk</RouterLink>
      </div>
    </div>
  </header>

  <div v-if="state.error" class="wrap"><p class="status">{{ state.error }}</p></div>

  <main class="wrap">
    <RouterView v-slot="{ Component, route }">
      <Transition name="page" mode="out-in">
        <component :is="Component" :key="route.path" />
      </Transition>
    </RouterView>
  </main>

  <nav :ref="bawah.el" class="tabbar" :class="{ kiri: bawah.kiri.value, kanan: bawah.kanan.value }" aria-label="Menu">
    <RouterLink v-for="m in menuHp" :key="m.to" :to="m.to" :class="{ cta: m.primary, on: aktif(m) }" active-class="" exact-active-class="">
      <span class="tb-i"><Icon :n="m.icon" :s="21" /><b v-if="m.badge" class="badge">{{ m.badge }}</b></span>
      <span>{{ m.label }}</span>
    </RouterLink>
  </nav>
</template>

<style>
.hdr{position:sticky;top:0;z-index:20;background:color-mix(in srgb,var(--bg) 78%,transparent);backdrop-filter:saturate(1.6) blur(14px);-webkit-backdrop-filter:saturate(1.6) blur(14px);border-bottom:1px solid color-mix(in srgb,var(--line) 70%,transparent)}
.hdr-in{display:flex;align-items:center;gap:16px;min-height:68px}
.brand{display:flex;align-items:center;gap:12px;text-decoration:none;flex:0 0 auto;max-width:300px;min-width:0}
.mark{width:36px;height:36px;border-radius:11px;overflow:hidden;display:grid;grid-template-columns:1fr 1fr;flex:none;box-shadow:var(--shadow)}
.mark i:first-child{background:var(--ops)}.mark i:last-child{background:var(--bang)}
.brand-t{display:flex;flex-direction:column;line-height:1.15}.brand-t b{font-size:16px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.brand-t small{color:var(--mute);font-size:12px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.tabs-w{position:relative;flex:0 1 auto;min-width:0;margin:0 auto;display:flex;align-items:center;padding:4px;background:var(--surface);border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow)}
.tabs{display:flex;gap:4px;min-width:0;overflow-x:auto;scrollbar-width:none;scroll-behavior:smooth;overscroll-behavior-x:contain}
.tabs::-webkit-scrollbar{display:none}
.tabs-w.kiri .tabs{mask-image:linear-gradient(90deg,transparent,#000 40px)}
.tabs-w.kanan .tabs{mask-image:linear-gradient(90deg,#000 calc(100% - 40px),transparent)}
.tabs-w.kiri.kanan .tabs{mask-image:linear-gradient(90deg,transparent,#000 40px,#000 calc(100% - 40px),transparent)}
.tabs a{flex:none;display:flex;align-items:center;gap:7px;padding:8px 13px;border-radius:10px;text-decoration:none;font-size:14px;font-weight:600;color:var(--mute);transition:background .2s,color .2s;white-space:nowrap}
.tabs a:hover{color:var(--ink);background:var(--surface-2)}
.tabs a.on{color:var(--bg);background:var(--ink)}
.tabs a.cta:not(.on){color:var(--ops)}
.arr{position:absolute;top:50%;transform:translateY(-50%);z-index:2;min-height:30px;width:30px;padding:0;border-radius:50%;background:var(--surface);color:var(--ink);box-shadow:0 2px 8px rgba(0,0,0,.18)}
.arr:hover{transform:translateY(-50%) scale(1.06);box-shadow:0 4px 12px rgba(0,0,0,.22)}
.arr.l{left:-12px}.arr.r{right:-12px}
.logo{width:40px;height:40px;border-radius:11px;object-fit:contain;flex:none;background:var(--surface);box-shadow:var(--shadow)}
.badge{display:inline-grid;place-items:center;min-width:19px;height:19px;padding:0 5px;border-radius:999px;background:var(--warn);color:#fff;font-size:11px;font-weight:800}
.acct{display:flex;align-items:center;gap:10px;flex:none}
.avatar{width:36px;height:36px;border-radius:50%;display:grid;place-items:center;background:var(--ops-soft);color:var(--ops);font-weight:800;font-size:13px}
.who{display:flex;flex-direction:column;line-height:1.15}.who b{font-size:14px}.who small{color:var(--mute);font-size:12px;text-transform:capitalize}
.theme{min-height:40px;padding:0 12px;font-size:13px;gap:6px}
.sm-btn{min-height:40px;padding:0 14px;font-size:14px}
.status{margin:16px 0 0;padding:12px 16px;border-radius:12px;font-weight:600;color:var(--out);background:var(--out-soft)}
.tabbar{display:none}
@media(max-width:1020px){.who{display:none}}
@media(max-width:1280px){.tabs a .ico{display:none}.tabs a{padding:8px 11px}}
@media(max-width:1180px){.theme-l{display:none}.theme{width:40px;padding:0}}
@media(max-width:400px){.brand-t small{display:none}}
@media(max-width:860px){
  .tabs-w{display:none}
  .brand{flex:1}
  .hide-sm{display:none}
  .hdr-in{min-height:60px;gap:10px}
  .brand-t b{font-size:15px}
  .tabbar{display:flex;position:fixed;left:10px;right:10px;bottom:calc(10px + env(safe-area-inset-bottom));z-index:30;padding:6px;overflow-x:auto;scrollbar-width:none;overscroll-behavior-x:contain;scroll-snap-type:x proximity;border-radius:20px;background:color-mix(in srgb,var(--surface) 88%,transparent);backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px);border:1px solid var(--line);box-shadow:0 12px 32px -12px rgba(0,0,0,.35)}
  .tabbar::-webkit-scrollbar{display:none}
  .tabbar.kiri{mask-image:linear-gradient(90deg,transparent,#000 28px)}
  .tabbar.kanan{mask-image:linear-gradient(90deg,#000 calc(100% - 28px),transparent)}
  .tabbar.kiri.kanan{mask-image:linear-gradient(90deg,transparent,#000 28px,#000 calc(100% - 28px),transparent)}
  .tabbar a{flex:1 0 66px;scroll-snap-align:center;display:flex;flex-direction:column;align-items:center;gap:2px;padding:6px 2px;border-radius:14px;text-decoration:none;font-size:11px;font-weight:600;color:var(--mute);transition:background .2s,color .2s}
  .tabbar a.on{color:var(--ink);background:var(--surface-2)}
  .tabbar a.cta .tb-i{background:var(--ink);color:var(--bg);border-radius:14px;width:46px;height:34px;margin-top:-2px}
  .tabbar a span:last-child{white-space:nowrap}
  .tabbar a.cta.on{background:none}
  .tb-i{position:relative;display:grid;place-items:center}.tb-i .badge{position:absolute;top:-6px;right:-12px}
}
</style>
