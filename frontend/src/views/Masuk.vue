<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { state, muatData } from '../store.js'
import { api } from '../api.js'

const router = useRouter()
const f = reactive({ nama: '', username: '', password: '', ulang: '' })
const msg = ref(''), sibuk = ref(false)

async function kirim() {
  msg.value = ''
  if (state.perluSetup && f.password !== f.ulang) return (msg.value = 'Kedua kata sandi tidak sama.')
  sibuk.value = true
  try {
    const me = state.perluSetup
      ? await api.post('/setup', { nama: f.nama, username: f.username.toLowerCase(), password: f.password })
      : await api.post('/login', { username: f.username.toLowerCase(), password: f.password })
    state.user = me.user; state.perluSetup = me.perlu_setup
    await muatData()
    router.push(me.user?.peran === 'bendahara' && !state.akun.length ? '/pengaturan' : '/')
  } catch (e) { msg.value = e.message }
  sibuk.value = false
}
</script>

<template>
  <section class="view login-v">
    <template v-if="state.user">
      <h2>Anda sudah masuk</h2>
      <p>Sebagai {{ state.user.nama }} ({{ state.user.peran }}). <RouterLink to="/">Kembali ke ringkasan</RouterLink></p>
    </template>
    <template v-else>
      <h2>{{ state.perluSetup ? 'Siapkan aplikasi' : 'Masuk pengurus' }}</h2>
      <p class="mute">{{ state.perluSetup ? 'Buat akun bendahara pertama. Akun ini dipakai untuk mencatat transaksi dan menambah pengguna lain, seperti ketua.' : 'Untuk bendahara dan ketua. Jamaah dapat melihat laporan tanpa masuk.' }}</p>
      <form class="f" @submit.prevent="kirim">
        <label v-if="state.perluSetup" class="full">Nama lengkap<input v-model="f.nama" required maxlength="100"></label>
        <label class="full">Username<input v-model="f.username" required autocomplete="username" autocapitalize="none"></label>
        <label class="full">Kata sandi<input v-model="f.password" type="password" required :minlength="state.perluSetup ? 8 : null" :autocomplete="state.perluSetup ? 'new-password' : 'current-password'"></label>
        <label v-if="state.perluSetup" class="full">Ulangi kata sandi<input v-model="f.ulang" type="password" required autocomplete="new-password"></label>
        <div class="full acts" style="margin:0"><button type="submit" :disabled="sibuk">{{ state.perluSetup ? 'Buat akun & mulai' : 'Masuk' }}</button><span class="msg err">{{ msg }}</span></div>
      </form>
    </template>
  </section>
</template>

<style scoped>
.login-v{max-width:460px;margin:0 auto;padding-top:48px}
.login-v h2{font-size:30px}.login-v .f{grid-template-columns:1fr}
</style>
