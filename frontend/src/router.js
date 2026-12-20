import { createRouter, createWebHashHistory } from 'vue-router'
import { state } from './store.js'
import Ringkasan from './views/Ringkasan.vue'
import Rekap from './views/Rekap.vue'
import Transaksi from './views/Transaksi.vue'
import Persetujuan from './views/Persetujuan.vue'
import Catat from './views/Catat.vue'
import Pengaturan from './views/Pengaturan.vue'
import Masuk from './views/Masuk.vue'
import Program from './views/Program.vue'
import Home from './views/Home.vue'
import Kabar from './views/Kabar.vue'
import KabarDetail from './views/KabarDetail.vue'
import KabarForm from './views/KabarForm.vue'
import ProgramDetail from './views/ProgramDetail.vue'
import ProgramForm from './views/ProgramForm.vue'
import Donasi from './views/Donasi.vue'

// Hash history (#/...) supaya berjalan di hosting biasa tanpa pengaturan rewrite
const router = createRouter({
  history: createWebHashHistory(),
  routes: [
    { path: '/', component: Home },
    { path: '/laporan', component: Ringkasan },
    { path: '/donasi', component: Donasi },
    { path: '/kabar', redirect: '/kegiatan' },
    { path: '/kegiatan', component: Kabar },
    { path: '/kegiatan/baru', component: KabarForm, meta: { peran: 'bendahara' } },
    { path: '/kegiatan/:id', component: KabarDetail },
    { path: '/kegiatan/:id/ubah', component: KabarForm, meta: { peran: 'bendahara' } },
    { path: '/rekap', component: Rekap },
    { path: '/transaksi', component: Transaksi },
    { path: '/persetujuan', component: Persetujuan },
    { path: '/catat', component: Catat, meta: { peran: 'bendahara' } },
    { path: '/catat/:id', component: Catat, meta: { peran: 'bendahara' } },
    { path: '/pengaturan', component: Pengaturan, meta: { peran: 'bendahara' } },
    { path: '/program', component: Program },
    { path: '/program/baru', component: ProgramForm, meta: { peran: 'bendahara' } },
    { path: '/program/:kode', component: ProgramDetail },
    { path: '/program/:kode/ubah', component: ProgramForm, meta: { peran: 'bendahara' } },
    { path: '/masuk', component: Masuk },
    { path: '/:pathMatch(.*)*', redirect: '/' },
  ],
  scrollBehavior: () => ({ top: 0 }),
})

router.beforeEach(async (to) => {
  await state.siap
  if (to.meta.peran && state.user?.peran !== to.meta.peran) return '/masuk'
})

export default router
