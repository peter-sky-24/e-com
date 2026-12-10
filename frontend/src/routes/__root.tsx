/**
 * ============================================================================
 *  ROUTE RACINE (__root.tsx)
 * ============================================================================
 *  C'est la coquille de TOUTE l'application. Elle rend :
 *    - la barre de navigation
 *    - <Outlet /> : l'endroit où s'affiche la route enfant active
 *
 *  Le nom "__root" est un mot réservé par TanStack Router : c'est le parent
 *  de toutes les autres routes. Il ne faut pas le renommer.
 *
 *  Deux types de routes :
 *    - layout / pathless  : un dossier avec __root.tsx mais sans fichier
 *      du même nom au-dessus. Ici c'est la racine, donc toujours actif.
 *    - route normale      : src/routes/products.tsx -> /products
 */

import { Link, Outlet, createRootRouteWithContext } from '@tanstack/react-router'
import type { QueryClient } from '@tanstack/react-query'
import { TanStackRouterDevtools } from '@tanstack/react-router-devtools'
import { ReactQueryDevtools } from '@tanstack/react-query-devtools'

/**
 * On déclare ce que la route reçoit en `context`.
 * Ici : le queryClient, pour pouvoir précharger des données dans les loaders.
 */
interface RouterContext {
  queryClient: QueryClient
}

export const Route = createRootRouteWithContext<RouterContext>()({
  component: RootLayout,
})

const NAV_LINKS = [
  { to: '/', label: 'Tableau de bord' },
  { to: '/products', label: 'Produits' },
  { to: '/categories', label: 'Catégories' },
] as const

function RootLayout() {
  return (
    <div className="app-shell">
      <header className="topbar">
        <div className="brand">
          <span className="brand-badge">B</span>
          Boutique Admin
        </div>

        <nav className="nav">
          {NAV_LINKS.map((link) => (
            <Link
              key={link.to}
              to={link.to}
              className="nav-link"
              // activeProps : classes ajoutées quand le lien correspond à l'URL
              activeProps={{ className: 'nav-link active' }}
              // activeOptions : "/"" ne doit pas être actif sur "/products"
              activeOptions={{ exact: link.to === '/' }}
            >
              {link.label}
            </Link>
          ))}
        </nav>
      </header>

      <main className="page">
        {/* Ici s'affiche la page enfant (index, products, categories…) */}
        <Outlet />
      </main>

      {/* Outils de dev : visibles uniquement en développement */}
      {import.meta.env.DEV && (
        <>
          <TanStackRouterDevtools position="bottom-left" />
          <ReactQueryDevtools buttonPosition="bottom-right" />
        </>
      )}
    </div>
  )
}
