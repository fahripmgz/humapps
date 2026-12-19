import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

export default defineConfig({
  plugins: [vue()],
  // Path relatif agar hasil build bisa ditaruh di folder mana pun
  base: './',
  server: {
    // Saat pengembangan, teruskan /api ke server PHP lokal (php -S 127.0.0.1:8080 -t ..)
    proxy: { '/api': process.env.VITE_PROXY_TARGET || 'http://127.0.0.1:8080' },
  },
  build: {
    outDir: '../public',
    emptyOutDir: true,
    chunkSizeWarningLimit: 1200,
  },
})
