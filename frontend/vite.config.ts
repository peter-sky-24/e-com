import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import { tanstackRouter } from '@tanstack/router-plugin/vite'

// https://vite.dev/config/
export default defineConfig({
  plugins: [
    // ⚠️ L'ordre compte : tanstackRouter() doit passer AVANT react()
    // Le plugin lit src/routes/ et génère src/routeTree.gen.ts à chaque sauvegarde.
    tanstackRouter({
      target: 'react',
      autoCodeSplitting: true,
      routesDirectory: 'src/routes',
      generatedRouteTree: 'src/routeTree.gen.ts',
    }),
    react(),
  ],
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
