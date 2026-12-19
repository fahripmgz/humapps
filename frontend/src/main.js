import { createApp } from 'vue'
import App from './App.vue'
import router from './router.js'
import './style.css'

const app = createApp(App).use(router)

// v-reveal: elemen muncul halus saat masuk layar. Tanpa IntersectionObserver
// atau bila pengguna memilih kurangi gerakan, elemen langsung tampil.
const io = typeof IntersectionObserver !== 'undefined' && !matchMedia('(prefers-reduced-motion: reduce)').matches
  ? new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target) } }), { rootMargin: '0px 0px -8% 0px' })
  : null
app.directive('reveal', {
  mounted(el, b) {
    if (!io) return
    el.classList.add('reveal')
    if (b.value) el.style.transitionDelay = b.value + 'ms'
    io.observe(el)
  },
  unmounted(el) { io?.unobserve(el) },
})

app.mount('#app')
