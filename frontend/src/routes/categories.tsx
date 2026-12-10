/**
 * ============================================================================
 *  ROUTE /categories — exemple complet avec le pattern "loader + queryOptions"
 * ============================================================================
 *  ⚠️ La route s'appelle /categories parce que le fichier s'appelle
 *     categories.tsx dans src/routes/. Le plugin fait la correspondance
 *     automatiquement et régénère src/routeTree.gen.ts.
 *
 *  Ici on montre l'approche LA PLUS PUISSANTE de TanStack Query :
 *  charger les données AVANT que la page ne s'affiche.
 *
 *  Différence avec un useQuery classique :
 *    useQuery        → la page s'affiche vide, puis un spinner, puis les données
 *    loader          → la page s'affiche DIRECTEMENT avec les données
 */

import { createFileRoute } from '@tanstack/react-router'
import { queryOptions, useSuspenseQuery } from '@tanstack/react-query'
import { fetchCategories } from '../api/endpoints'

/**
 * queryOptions() crée un objet réutilisable qui décrit une requête :
 *   - une queryKey : l'identité de la donnée dans le cache
 *   - une queryFn  : comment la récupérer
 *
 * En le définissant ici, on peut l'utiliser à la fois dans le loader
 * ET dans le composant, sans dupliquer la logique.
 */
const categoriesQueryOptions = queryOptions({
  // La clé est un tableau : ['categories'] et ['categories', 3] sont distincts
  queryKey: ['categories'],
  queryFn: ({ signal }) => fetchCategories(signal),
})

export const Route = createFileRoute('/categories')({
  /**
   * loader = fonction exécutée AVANT le rendu du composant.
   * On demande au queryClient de garantir que la donnée est en cache.
   * S'il l'a déjà (moins de 30 s), aucun appel réseau n'est fait.
   */
  loader: ({ context: { queryClient } }) =>
    queryClient.ensureQueryData(categoriesQueryOptions),

  component: CategoriesPage,
})

function CategoriesPage() {
  /**
   * useSuspenseQuery lit le cache rempli par le loader.
   * Il ne renvoie jamais `isPending` : la donnée est déjà là.
   * (Pas besoin de <Suspense> car le loader a bloqué la navigation.)
   */
  const { data } = useSuspenseQuery(categoriesQueryOptions)

  const categories = data.data

  return (
    <>
      <div className="page-header">
        <div>
          <h1 className="page-title">Catégories</h1>
          <p className="page-subtitle">
            {categories.length} catégories — chargées par le loader, avant l'affichage
          </p>
        </div>
      </div>

      <div className="product-grid">
        {categories.map((category) => (
          <article key={category.id} className="card product-card">
            <div className="product-body">
              <span className="product-name">{category.name}</span>
              <span className="muted">{category.description}</span>
              <span
                className="badge"
                style={{ background: '#eef2ff', color: '#4338ca', marginTop: 'auto', width: 'fit-content' }}
              >
                {category.products_count ?? 0} produits
              </span>
            </div>
          </article>
        ))}
      </div>
    </>
  )
}
