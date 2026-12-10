/**
 * ============================================================================
 *  ROUTE /products — 🔨 À TOI DE JOUER
 * ============================================================================
 *
 *  Objectif : afficher la liste paginée des 61 produits avec TanStack Query,
 *  puis ajouter un bouton "Suivant / Précédent".
 *
 *  Le fichier compile tel quel (il affiche un message), mais il n'affiche
 *  aucun produit. Suis les 6 étapes du TODO ci-dessous.
 *
 *  RÉFÉRENCE : regarde src/routes/index.tsx (exemple useQuery) et
 *              src/routes/categories.tsx (exemple loader + useSuspenseQuery).
 *              Tu peux mélanger les deux approches, mais pas dans le même
 *              composant (useQuery et useSuspenseQuery ne se combinent pas
 *              sur la même clé sans <Suspense>).
 */

import { createFileRoute } from '@tanstack/react-router'
import { queryOptions, useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { fetchProducts } from '../api/endpoints'

// ---------------------------------------------------------------------------
// 1️⃣  Décris la requête avec queryOptions
// ---------------------------------------------------------------------------
//     ⚠️ La queryKey DOIT contenir la page, sinon changer de page ne
//        déclenchera pas de nouvelle requête (le cache croira que c'est
//        la même donnée).
//
//     queryKey: ['products', { page }]
//     queryFn:  ({ signal }) => fetchProducts({ page, per_page: 12 }, signal)

const productsQueryOptions = (page: number) =>
  queryOptions({
    queryKey: ['products', { page }],
    // 👉 À COMPLÉTER : queryFn
    queryFn: ({ signal }) => fetchProducts({ page, per_page: 12 }, signal),
  })

// ---------------------------------------------------------------------------
// 2️⃣  Déclare la route
// ---------------------------------------------------------------------------

export const Route = createFileRoute('/products')({
  component: ProductsPage,
})

// ---------------------------------------------------------------------------
// 3️⃣  Le composant
// ---------------------------------------------------------------------------

function ProductsPage() {
  // 4️⃣  L'état de pagination. C'est lui qui pilote la queryKey.
  const [page, setPage] = useState(1)

  // 5️⃣  Lance la requête.
  //     useQuery renvoie un objet avec, entre autres :
  //       data       → la réponse (ou undefined au 1er chargement)
  //       isPending  → true tant qu'il n'y a AUCUNE donnée
  //       isFetching → true à chaque appel, même s'il y a déjà des données
  //       isError    → true si la requête a échoué
  //       error      → l'erreur (de type Error | null)
  //       refetch    → () => void pour relancer manuellement
  const { data, isPending, isError, error, isFetching } = useQuery(
    productsQueryOptions(page),
  )

  // 6️⃣  Les 3 états, puis le rendu
  if (isPending) return <p className="muted">Chargement des produits…</p>

  if (isError) {
    return <div className="alert alert-error">Impossible de charger les produits : {error.message}</div>
  }

  const products = data.data
  const meta = data.meta

  return (
    <>
      <div className="page-header">
        <div>
          <h1 className="page-title">Produits</h1>
          <p className="page-subtitle">
            {meta.total} produits · page {meta.current_page} / {meta.last_page}
            {/* isFetching permet de griser l'UI pendant un changement de page */}
            {isFetching && ' · mise à jour…'}
          </p>
        </div>
      </div>

      {/*
        👉 À TOI D'ÉCRIRE le rendu, en t'inspirant de src/routes/index.tsx.
        Structure attendue :

        <div className="product-grid">
          {products.map((product) => (
            <article key={product.id} className="card product-card">
              <div className="product-body">
                <span className="muted">{product.category?.name}</span>
                <span className="product-name">{product.name}</span>
                <span className="product-price">{product.price_formatted}</span>
              </div>
            </article>
          ))}
        </div>

        puis la pagination :

        <div className="pagination">
          <span>Page {meta.current_page} sur {meta.last_page}</span>
          <div className="pagination-buttons">
            <button
              className="btn btn-ghost btn-sm"
              disabled={meta.current_page <= 1}
              onClick={() => setPage((p) => p - 1)}
            >
              ← Précédent
            </button>
            <button
              className="btn btn-ghost btn-sm"
              disabled={meta.current_page >= meta.last_page}
              onClick={() => setPage((p) => p + 1)}
            >
              Suivant →
            </button>
          </div>
        </div>
      */}

      <div className="alert alert-info">
        🔨 <strong>À toi :</strong> il reste le rendu de <code>{products.length} produits</code> à
        écrire dans ce fichier. Suis le commentaire ci-dessus.
      </div>
    </>
  )
}
