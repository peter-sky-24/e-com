/**
 * Point d'entrée : QueryClientProvider + RouterProvider.
 *
 * L'ordre des providers compte :
 *   QueryClientProvider  → met le cache de données à disposition
 *     RouterProvider     → les routes peuvent alors utiliser useQuery
 */

import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { QueryClientProvider } from '@tanstack/react-query'
import { RouterProvider, createRouter } from '@tanstack/react-router'

import { queryClient } from './api/queryClient'
// Ce fichier est GÉNÉRÉ automatiquement par le plugin Vite à partir de src/routes/
import { routeTree } from './routeTree.gen'

import './index.css'

const router = createRouter({
  routeTree,
  // On expose le queryClient aux routes : elles pourront précharger des
  // données AVANT l'affichage de la page (voir `loader`).
  context: { queryClient },
  defaultPreload: 'intent', // précharge au survol d'un lien
  scrollRestoration: true,
})

// Rend `router` typé partout (autocomplétion des chemins dans <Link to="...">)
declare module '@tanstack/react-router' {
  interface Register {
    router: typeof router
  }
}

createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <QueryClientProvider client={queryClient}>
      <RouterProvider router={router} />
    </QueryClientProvider>
  </StrictMode>,
)
