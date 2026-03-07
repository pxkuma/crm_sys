import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

// https://vite.dev/config/
export default defineConfig({
  plugins: [react()],
  base: '/app/',
  server: {
    port: 5173,
    proxy: {
      // Proxy all /api/ calls to the PHP backend running in Docker
      '/api': {
        target: 'http://localhost:8080',
        changeOrigin: true,
      },
      '/pages': {
        target: 'http://localhost:8080',
        changeOrigin: true,
      },
    },
  },
})
