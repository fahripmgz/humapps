<script setup>
import { computed, onMounted, watch } from 'vue'
import { useRouter } from 'vue-router'
import { state, muatSesi, muatData, isBendahara } from './store.js'
import { saldo, rp } from './laporan.js'
import { api } from './api.js'

const router = useRouter()
const total = computed(() => saldo(state.trx))
const menunggu = computed(() => state.trx.filter((t) => t.status === 'menunggu').length)
const tampilPersetujuan = computed(() => state.pengaturan.persetujuan || state.trx.some((t) => t.perlu))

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
  <header class="top">
    <div class="wrap">
      <div class="row">
        <div>
          <h1>{{ state.pengaturan.nama || 'Laporan kas' }}</h1>
          <div class="sub">{{ state.pengaturan.nama ? 'Laporan kas dana operasional dan pembangunan' : 'Dana operasional dan pembangunan' }}</div>
        </div>
        <div class="tot"><span class="sub">Saldo seluruh dana</span><b class="num">{{ rp(total) }}</b></div>
      </div>
      <nav>
        <RouterLink to="/" exact-active-class="on">Ringkasan</RouterLink>
        <RouterLink to="/rekap" active-class="on">Rekap &amp; unduh</RouterLink>
        <RouterLink to="/transaksi" active-class="on">Transaksi</RouterLink>
        <RouterLink v-if="tampilPersetujuan" to="/persetujuan" active-class="on">Persetujuan<b v-if="menunggu">{{ menunggu }}</b></RouterLink>
        <template v-if="isBendahara()">
          <RouterLink to="/catat" active-class="on">+ Catat</RouterLink>
          <RouterLink to="/pengaturan" active-class="on">Akun &amp; pengaturan</RouterLink>
        </template>
        <span class="sp"></span>
        <span v-if="state.user" class="who">{{ state.user.nama }} · {{ state.user.peran }} <button class="link out-btn" @click="keluar">Keluar</button></span>
        <RouterLink v-else to="/masuk" active-class="on">Masuk</RouterLink>
      </nav>
    </div>
  </header>
  <div class="wrap"><p v-if="state.error" class="status">{{ state.error }}</p></div>
  <main class="wrap">
    <RouterView />
  </main>
</template>

<style>
.top{background:var(--ink);color:var(--bg);padding:22px 0 0}
.top .row{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:12px 24px}
.top h1{font-size:clamp(30px,5vw,48px)}.top .sub{opacity:.75;font-size:15px;margin-top:6px}
.tot{text-align:right}.tot b{display:block;font-size:clamp(26px,4.5vw,40px);font-weight:800;line-height:1.1}
.top nav{display:flex;gap:4px;margin-top:20px;overflow-x:auto;align-items:center}
.top nav a{flex:none;color:var(--bg);opacity:.7;text-decoration:none;padding:12px 14px;font-weight:600;border-bottom:3px solid transparent}
.top nav a.on{opacity:1;border-color:var(--bg)}
.top nav a b{background:var(--warn);color:#fff;border-radius:9px;padding:0 7px;font-size:12px;margin-left:4px}
.top .sp{flex:1}.top .who{flex:none;font-size:14px;opacity:.85;white-space:nowrap}.top .out-btn{color:var(--bg);text-decoration:underline}
@media(max-width:600px){.tot{text-align:left}}
.status{padding:12px 0;margin:0;font-weight:600;color:var(--out)}
</style>
