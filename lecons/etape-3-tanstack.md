# Leçon 3 — TanStack Router + TanStack Query (file-based)

**Ce qui change par rapport à React Router :**

| | React Router | TanStack Router |
|---|---|---|
| Déclaration | à la main dans `App.tsx` | un fichier par route dans `src/routes/` |
| Typage des liens | `to="/produits"` non vérifié | TypeScript refuse un chemin qui n'existe pas |
| Chargement des données | `useEffect` + `useState` | `loader` + cache automatique |
| Cache | aucun | TanStack Query (partagé, invalidable) |

---

## 1. File-based routing : le nom du fichier = l'URL

```
src/routes/
├── __root.tsx        ← la coquille (header + <Outlet />), TOUJOURS présent
├── index.tsx         ← "/"
├── products.tsx      ← "/products"
└── categories.tsx    ← "/categories"
```

Le plugin Vite lit ce dossier et génère **`src/routeTree.gen.ts`**.

> ⚠️ Ce fichier `routeTree.gen.ts` est **généré**. Ne l'édite jamais à la main :
> il est réécrit à chaque sauvegarde. Ajoute-le à ton `.gitignore` ou commite-le,
> mais ne le modifie pas.

### Routes imbriquées

```
src/routes/
├── __root.tsx
├── products.tsx           → /products
└── products.$productId.tsx → /products/42   ($ = paramètre dynamique)
```

Un fichier dans un sous-dossier crée une route imbriquée seulement s'il existe
un fichier portant le nom du dossier. Sinon, le `.` sert de séparateur :
`products.$productId.tsx` = `/products/$productId`.

---

## 2. `__root.tsx` : la coquille

```tsx
export const Route = createRootRouteWithContext<RouterContext>()({
  component: RootLayout,
})

function RootLayout() {
  return (
    <div className="app-shell">
      <header>…navigation…</header>
      <main className="page">
        <Outlet />          {/* ← la page enfant s'affiche ici */}
      </main>
    </div>
  )
}
```

`createRootRouteWithContext<T>()` permet d'injecter des choses dans toutes les
routes. Ici : le `queryClient`, pour que les `loader` puissent précharger.

### Les liens typés

```tsx
<Link to="/products">Produits</Link>          // ✅ compile
<Link to="/produit">Produits</Link>           // ❌ erreur TypeScript
```

C'est l'avantage principal : une faute de frappe dans une URL devient une
**erreur de compilation**, pas un 404 en production.

`activeProps` ajoute des classes quand le lien est actif :

```tsx
<Link to="/" activeProps={{ className: 'nav-link active' }} activeOptions={{ exact: true }} />
```

Sans `exact`, le lien `/` serait actif sur **toutes** les pages (car `/` est le
préfixe de tout).

---

## 3. TanStack Query : le vocabulaire

```ts
const { data, isPending, isError, error, isFetching, refetch } = useQuery({
  queryKey: ['products', { page: 1 }],
  queryFn: ({ signal }) => fetchProducts({ page: 1 }, signal),
})
```

| Élément | Rôle |
|---|---|
| `queryKey` | **l'identité** de la donnée dans le cache. Un tableau. |
| `queryFn` | la fonction qui va la chercher |
| `signal` | permet d'annuler la requête si on quitte la page |
| `data` | la donnée, ou `undefined` au premier chargement |
| `isPending` | `true` s'il n'y a **aucune** donnée encore |
| `isFetching` | `true` à chaque appel, même s'il y a déjà des données en cache |
| `isError` / `error` | l'échec et son message |

### La règle d'or de la `queryKey`

**Tout ce qui influence la réponse doit être dans la clé.**

```ts
['products', { page: 1 }]   // page 1
['products', { page: 2 }]   // page 2 — clé différente, donc nouvelle requête
```

Si tu écris `queryKey: ['products']` sans la page, changer de page **ne
rechargera rien** : Query croira que c'est la même donnée et te resservira le
cache. C'est l'erreur n°1 avec TanStack Query.

### `isPending` vs `isFetching`

```
1er chargement :  isPending = true,  isFetching = true
2e chargement :   isPending = false, isFetching = true   ← on a déjà les données de la page 1
```

D'où l'intérêt d'afficher `isFetching` en petit (« mise à jour… ») plutôt que de
tout remplacer par un spinner : l'utilisateur voit que ça travaille sans perdre
le contenu déjà affiché.

---

## 4. Les deux façons de charger (choisis selon le cas)

### A. `useQuery` dans le composant — vu dans `index.tsx`

```tsx
const { data, isPending, isError } = useQuery(categoriesQuery)

if (isPending) return <p>Chargement…</p>
if (isError) return <div className="alert alert-error">{error.message}</div>
```

- Simple, lisible
- Affiche forcément un écran de chargement au premier passage
- **Idéal** quand la requête dépend d'un état local (filtres, page)

### B. `loader` + `useSuspenseQuery` — vu dans `categories.tsx`

```tsx
export const Route = createFileRoute('/categories')({
  loader: ({ context: { queryClient } }) =>
    queryClient.ensureQueryData(categoriesQueryOptions),
  component: CategoriesPage,
})

function CategoriesPage() {
  const { data } = useSuspenseQuery(categoriesQueryOptions)  // données déjà là
  ...
}
```

- **Aucun flash de chargement** : la navigation attend les données
- L'URL est chargée « prête à afficher »
- **Idéal** pour une page de détail ou une page statique

`ensureQueryData` = « garantis-moi que cette donnée est en cache ; si elle y est
depuis moins de 30 s, ne fais rien ». D'où le `staleTime: 30 * 1000` réglé dans
`queryClient.ts` : revenir sur la même page ne relance pas la requête.

---

## 5. Le QueryClient : le régler une fois

📄 `src/api/queryClient.ts`

```ts
export const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      staleTime: 30_000,          // donnée "fraîche" 30 s
      gcTime: 5 * 60_000,         // cache gardé 5 min après démontage
      refetchOnWindowFocus: false,
      retry: (failureCount, error) => {
        if (error instanceof ApiError && error.status < 500) return false
        return failureCount < 1
      },
    },
    mutations: { retry: false },
  },
})
```

Deux réglages qui comptent :

- **`retry`** : réessayer sur un 500 a du sens, sur un 422 (validation) ou un 401
  (auth), non. Sinon l'utilisateur attend 3 × le délai pour voir son erreur.
- **`mutations.retry: false`** : une requête POST rejouée automatiquement peut
  créer **deux commandes**. On ne le fait jamais.

---

## 6. Le lien avec ton étape 2

Tu avais écrit :

```tsx
const [products, setProducts] = useState<Product[]>([])
const [loading, setLoading] = useState(true)
const [error, setError] = useState<string | null>(null)

useEffect(() => {
  request<Paginated<Product>>('/products')
    .then((response) => setProducts(response.data))
    .catch((e) => setError(e.message))
    .finally(() => setLoading(false))
}, [])
```

Avec Query, ces **12 lignes disparaissent** :

```tsx
const { data, isPending, isError, error } = useQuery(productsQueryOptions(1))
```

Et tu gagnes en plus : le cache, l'annulation automatique, le refetch, le
`isFetching` distingué de `isPending`, et la possibilité d'invalider le cache
après une modification.

---

## 7. 🔨 Ton exercice : `src/routes/products.tsx`

Le fichier compile et affiche déjà le nombre de produits, mais **aucune carte**.
Il te reste à écrire le rendu.

### Ce qui est déjà fait (lis-le)

```tsx
const productsQueryOptions = (page: number) =>
  queryOptions({
    queryKey: ['products', { page }],   // ← la page est dans la clé
    queryFn: ({ signal }) => fetchProducts({ page, per_page: 12 }, signal),
  })
```

La fonction prend `page` en paramètre : chaque page a donc sa propre entrée de
cache.

### Ce que tu dois écrire

Remplace le bloc `alert-info` à la fin de `ProductsPage` par les deux sections
décrites en commentaire dans le fichier :

1. **La grille de cartes** — `products.map(...)` avec `key={product.id}`
2. **La pagination** — deux boutons qui appellent `setPage`

### Vérifications

```bash
npx tsc -b --noEmit
```

L'erreur `'setPage' is declared but its value is never read` **doit disparaître**.
C'est le signal que tes boutons utilisent bien `setPage`.

Puis dans le navigateur :

| Test | Attendu |
|---|---|
| Aller sur `/products` | 12 cartes |
| Cliquer « Suivant » | nouvelles cartes, `page 2 / 6`, **pas de spinner plein écran** (le cache de la page 2 se remplit) |
| Revenir en page 1 | **instantané** (en cache) |
| Survoler un lien du menu | la barre du routeur précharge |

### Pièges à éviter

- `key={index}` au lieu de `key={product.id}` → réutilise le mauvais DOM
- oublier `{page}` dans la `queryKey` → la pagination ne fera rien
- `onClick={() => setPage(page + 1)}` → ok, mais `setPage((p) => p + 1)` est plus
  sûr (évite les fermetures obsolètes)

---

## 8. Récapitulatif

```
src/
├── main.tsx              QueryClientProvider > RouterProvider
├── routeTree.gen.ts      GÉNÉRÉ — ne pas toucher
├── routes/
│   ├── __root.tsx        coquille + nav + <Outlet />
│   ├── index.tsx         "/"            → useQuery
│   ├── products.tsx      "/products"    → 🔨 à toi
│   └── categories.tsx    "/categories"  → loader + useSuspenseQuery
├── api/
│   ├── client.ts         fetch + token + ApiError
│   ├── endpoints.ts      une fonction par route Laravel
│   └── queryClient.ts    réglages globaux du cache
└── types/api.ts          interfaces Product, Category, Paginated<T>
```

## Et après ?

Étape 4 : recherche et filtres. On mettra ces filtres **dans l'URL**
(`/products?search=iphone&page=2`) grâce à `validateSearch` de TanStack Router —
résultat : les liens sont partageables et le bouton « retour » du navigateur
fonctionne correctement.
