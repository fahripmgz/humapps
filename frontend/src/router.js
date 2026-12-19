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
import ProgramDetail from './views/ProgramDetail.vue'
import ProgramForm from './views/ProgramForm.vue'

// Hash history (#/...) supaya berjalan di hosting biasa tanpa pengaturan rewrite
const router = createRouter({
  history: createWebHashHistory(),
  routes: [
    { path: '/', component: Ringkasan },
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
