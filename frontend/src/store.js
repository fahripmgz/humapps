import { reactive } from 'vue'
import { api } from './api.js'

let siapResolve
export const state = reactive({
  user: null,
  perluSetup: false,
  pengaturan: { nama: '', target: 0, persetujuan: false, batas: 0, publik: true },
  akun: [],
  trx: [],
  dimuat: false,
  error: '',
  siap: new Promise((r) => { siapResolve = r }),
})

export async function muatSesi() {
  try {
    const me = await api.get('/me')
    state.user = me.user
    state.perluSetup = me.perlu_setup
  } catch (e) {
    state.error = e.message
  } finally {
    siapResolve()
  }
}

export async function muatData() {
  try {
    const d = await api.get('/data')
    state.pengaturan = d.pengaturan
    state.akun = d.akun
    state.trx = d.transaksi
    state.error = ''
  } catch (e) {
    state.error = e.message
  } finally {
    state.dimuat = true
  }
}

export const isBendahara = () => state.user?.peran === 'bendahara'
export const isKetua = () => state.user?.peran === 'ketua'
