/**
 * ============================================================================
 *  ROUTE "/" — exemples de référence
 * ============================================================================
 *  Lis bien ces deux exemples : ils montrent les DEUX façons de charger
 *  des données avec TanStack. Tu vas réutiliser ce schéma pour /products.
 *
 *  ┌───────────────────────────┬──────────────────────────────────────────┐
 *  │ useQuery dans le composant│ loader + queryOptions                    │
 *  ├───────────────────────────┼──────────────────────────────────────────┤
 *  │ simple                    │ pas de "flash" de chargement             │
 *  │ affiche un état loading   │ précharge au survol du lien              │
 *  │ parfait pour du filtrage  │ parfait pour une page de détail          │
 *  └───────────────────────────┴──────────────────────────────────────────┘
 */

import { createFileRoute, Link } from '@tanstack/react-router'
import { useQuery } from '@tanstack/react-query'
import { queryOptions } from '@tanstack/react-query'
import { fetchCategories } from '../api/endpoints'

// ---------------------------------------------------------------------------
// EXEMPLE 1 : charger dans le composant avec useQuery
// ---------------------------------------------------------------------------

const categoriesQuery = queryOptions({
  queryKey: ['categories'],
  queryFn: ({ signal }) => fetchCategories(signal),
})

function CategoriesDemo() {
  const { data, isPending, isError, error, refetch } = useQuery(categoriesQuery)

  if (isPending) return <p className="muted">Chargement des catégories…</p>

  if (isError) {
    return (
      <div className="alert alert-error">
        {error.message}{' '}
        <button className="btn btn-ghost btn-sm" onClick={() => refetch()}>
          Réessayer
        </button>
      </div>
    )
  }

  return (
    <div style={{ display: 'flex', flexWrap: 'wrap', gap: 8 }}>
      {data.data.map((category) => (
        <span key={category.id} className="badge" style={{ background: '#eef2ff', color: '#4338ca' }}>
          {category.name} · {category.products_count ?? 0}
        </span>
      ))}
    </div>
  )
}

// ---------------------------------------------------------------------------
// La route elle-même
// ---------------------------------------------------------------------------

export const Route = createFileRoute('/')({
  component: HomePage,
})

function HomePage() {
  return (
    <>
      <div className="page-header">
        <div>
          <h1 className="page-title">Tableau de bord</h1>
          <p className="page-subtitle">
            TanStack Router (file-based) + TanStack Query — la plomberie est en place.
          </p>
        </div>
      </div>

      <div className="card" style={{ padding: 20, marginBottom: 18 }}>
        <h2 style={{ margin: '0 0 12px', fontSize: 16 }}>Catégories (exemple useQuery)</h2>
        <CategoriesDemo />
      </div>

      <div className="alert alert-info">
        ➡️ La page <Link to="/products" style={{ fontWeight: 700, textDecoration: 'underline' }}>Produits</Link>{' '}
        est à toi : ouvre <code>src/routes/products.tsx</code> et suis les commentaires.
      </div>
    </>
  )
}
