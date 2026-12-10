import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

// https://vite.dev/config/
export default defineConfig({
  plugins: [react()],
  server: {
    // 0.0.0.0 est nécessaire pour que l'aperçu soit accessible depuis le navigateur
    host: '0.0.0.0',
    port: 5173,
    strictPort: true,
    // On autorise le domaine de prévisualisation (iframe sandboxée)
    allowedHosts: true,
    // Proxy : le front appelle /api/... et Vite transmet à Laravel.
    // => aucun problème de CORS en développement.
    proxy: {
      '/api': {
        target: 'http://127.0.0.1:8000',
        changeOrigin: true,
      },
    },
  },
})
