<script setup>
import { computed, onMounted, watch } from 'vue'
import { useRouter } from 'vue-router'
import { state, muatSesi, muatData, isBendahara } from './store.js'
import { api } from './api.js'
import Icon from './components/Icon.vue'
import { tema, gantiTema } from './tema.js'

const TEMA = { light: { ikon: 'sun', label: 'Terang' }, dark: { ikon: 'moon', label: 'Gelap' }, auto: { ikon: 'auto', label: 'Otomatis' } }

const router = useRouter()
const menunggu = computed(() => state.trx.filter((t) => t.status === 'menunggu').length)
const tampilPersetujuan = computed(() => state.pengaturan.persetujuan || state.trx.some((t) => t.perlu))
const inisial = computed(() => (state.user?.nama || '?').split(/\s+/).map((w) => w[0]).slice(0, 2).join('').toUpperCase())

const menu = computed(() => [
  { to: '/', label: 'Beranda', icon: 'home', exact: true },
  { to: '/laporan', label: 'Laporan', icon: 'wallet' },
  { to: '/program', label: 'Program', icon: 'hand' },
  { to: '/rekap', label: 'Rekap', icon: 'chart' },
  { to: '/transaksi', label: 'Transaksi', icon: 'list' },
  ...(tampilPersetujuan.value ? [{ to: '/persetujuan', label: 'Persetujuan', icon: 'shield', badge: menunggu.value }] : []),
  ...(isBendahara() ? [{ to: '/catat', label: 'Catat', icon: 'plus', primary: true }, { to: '/pengaturan', label: 'Pengaturan', icon: 'sliders' }] : []),
])

// Menu bawah di HP: maksimal 5 item supaya lega
const menuHp = computed(() => {
  const ada = (to) => menu.value.find((m) => m.to === to)
  if (isBendahara()) return [
    { to: '/', label: 'Beranda', icon: 'home', exact: true },
    { to: '/laporan', label: 'Laporan', icon: 'wallet' },
    { to: '/catat', label: 'Catat', icon: 'plus', primary: true },
    { to: '/transaksi', label: 'Riwayat', icon: 'list' },
    { to: '/pengaturan', label: 'Atur', icon: 'sliders' },
  ]
  if (state.user?.peran === 'ketua') return [
    { to: '/', label: 'Beranda', icon: 'home', exact: true },
    { to: '/laporan', label: 'Laporan', icon: 'wallet' },
    { to: '/program', label: 'Program', icon: 'hand' },
    { to: '/transaksi', label: 'Riwayat', icon: 'list' },
    ...(ada('/persetujuan') ? [{ ...ada('/persetujuan'), label: 'Setujui' }] : []),
  ]
  return [
    { to: '/', label: 'Beranda', icon: 'home', exact: true },
    { to: '/laporan', label: 'Laporan', icon: 'wallet' },
    { to: '/program', label: 'Program', icon: 'hand' },
    { to: '/rekap', label: 'Rekap', icon: 'chart' },
    { to: '/transaksi', label: 'Riwayat', icon: 'list' },
  ]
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
        <span class="mark" aria-hidden="true"><i></i><i></i></span>
        <span class="brand-t"><b>{{ state.pengaturan.nama || 'Kas Donasi' }}</b><small>Laporan keuangan terbuka</small></span>
      </RouterLink>
      <nav class="tabs" aria-label="Menu utama">
        <RouterLink v-for="m in menu" :key="m.to" :to="m.to" :class="{ cta: m.primary }"
          :exact-active-class="m.exact ? 'on' : ''" :active-class="m.exact ? '' : 'on'">
          <Icon :n="m.icon" :s="17" />{{ m.label }}<b v-if="m.badge" class="badge">{{ m.badge }}</b>
        </RouterLink>
      </nav>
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

  <nav class="tabbar" aria-label="Menu">
    <RouterLink v-for="m in menuHp" :key="m.to" :to="m.to" :class="{ cta: m.primary }"
      :exact-active-class="m.exact ? 'on' : ''" :active-class="m.exact ? '' : 'on'">
      <span class="tb-i"><Icon :n="m.icon" :s="21" /><b v-if="m.badge" class="badge">{{ m.badge }}</b></span>
      <span>{{ m.label }}</span>
    </RouterLink>
  </nav>
</template>

<style>
.hdr{position:sticky;top:0;z-index:20;background:color-mix(in srgb,var(--bg) 78%,transparent);backdrop-filter:saturate(1.6) blur(14px);-webkit-backdrop-filter:saturate(1.6) blur(14px);border-bottom:1px solid color-mix(in srgb,var(--line) 70%,transparent)}
.hdr-in{display:flex;align-items:center;gap:16px;min-height:68px}
.brand{display:flex;align-items:center;gap:12px;text-decoration:none;flex:0 1 auto}
.mark{width:36px;height:36px;border-radius:11px;overflow:hidden;display:grid;grid-template-columns:1fr 1fr;flex:none;box-shadow:var(--shadow)}
.mark i:first-child{background:var(--ops)}.mark i:last-child{background:var(--bang)}
.brand-t{display:flex;flex-direction:column;line-height:1.15}.brand-t b{font-size:16px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.brand-t small{color:var(--mute);font-size:12px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.tabs{display:flex;gap:4px;margin:0 auto;padding:4px;background:var(--surface);border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow)}
.tabs a{display:flex;align-items:center;gap:7px;padding:8px 13px;border-radius:10px;text-decoration:none;font-size:14px;font-weight:600;color:var(--mute);transition:background .2s,color .2s;white-space:nowrap}
.tabs a:hover{color:var(--ink);background:var(--surface-2)}
.tabs a.on{color:var(--bg);background:var(--ink)}
.tabs a.cta:not(.on){color:var(--ops)}
.badge{display:inline-grid;place-items:center;min-width:19px;height:19px;padding:0 5px;border-radius:999px;background:var(--warn);color:#fff;font-size:11px;font-weight:800}
.acct{display:flex;align-items:center;gap:10px;flex:none}
.avatar{width:36px;height:36px;border-radius:50%;display:grid;place-items:center;background:var(--ops-soft);color:var(--ops);font-weight:800;font-size:13px}
.who{display:flex;flex-direction:column;line-height:1.15}.who b{font-size:14px}.who small{color:var(--mute);font-size:12px;text-transform:capitalize}
.theme{min-height:40px;padding:0 12px;font-size:13px;gap:6px}
.sm-btn{min-height:40px;padding:0 14px;font-size:14px}
.status{margin:16px 0 0;padding:12px 16px;border-radius:12px;font-weight:600;color:var(--out);background:var(--out-soft)}
.tabbar{display:none}
@media(max-width:1020px){.who{display:none}}
@media(max-width:1440px){.tabs a .ico{display:none}.tabs a{padding:8px 11px}}
@media(max-width:1100px){.tabs{gap:0}.tabs a{padding:8px 8px;font-size:13px}}
@media(max-width:1180px){.theme-l{display:none}.theme{width:40px;padding:0}}
@media(max-width:400px){.brand-t small{display:none}}
@media(max-width:860px){
  .tabs{display:none}
  .brand{flex:1}
  .hide-sm{display:none}
  .hdr-in{min-height:60px;gap:10px}
  .brand-t b{font-size:15px}
  .tabbar{display:flex;position:fixed;left:10px;right:10px;bottom:calc(10px + env(safe-area-inset-bottom));z-index:30;justify-content:space-around;padding:6px;border-radius:20px;background:color-mix(in srgb,var(--surface) 88%,transparent);backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px);border:1px solid var(--line);box-shadow:0 12px 32px -12px rgba(0,0,0,.35)}
  .tabbar a{flex:1;display:flex;flex-direction:column;align-items:center;gap:2px;padding:6px 2px;border-radius:14px;text-decoration:none;font-size:11px;font-weight:600;color:var(--mute);transition:background .2s,color .2s}
  .tabbar a.on{color:var(--ink);background:var(--surface-2)}
  .tabbar a.cta .tb-i{background:var(--ink);color:var(--bg);border-radius:14px;width:46px;height:34px;margin-top:-2px}
  .tabbar a.cta.on{background:none}
  .tb-i{position:relative;display:grid;place-items:center}.tb-i .badge{position:absolute;top:-6px;right:-12px}
}
</style>
