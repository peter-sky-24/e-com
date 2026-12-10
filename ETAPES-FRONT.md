# 🗺️ Construire le front — React + TypeScript, pas à pas

Le backend tourne déjà sur `http://127.0.0.1:8000` avec 61 produits, 120 commandes
et 40 clients. On va afficher ces données **progressivement**.

Chaque étape = 1 notion React + 1 fichier à écrire + un test pour vérifier.

---

## Le parcours

| # | Étape | Ce que tu apprends | Fichiers |
|---|---|---|---|
| **1** | Typer les données + les récupérer | `interface`, `Promise`, `fetch`, `async/await` | `types/api.ts`, `api/client.ts` |
| **2** | Afficher une liste | `useState`, `useEffect`, `.map()`, `key`, les 3 états | `main.tsx` |
| **3** | Charger avec un cache | **TanStack Query**, `queryKey`, `useQuery` | `api/queryClient.ts`, `routes/` |
| **4** | Interagir : recherche + filtres | formulaires contrôlés, `useDebounce` | `components/ProductFilters.tsx` |
| **5** | Deuxième page : catégories | composition, props | `components/CategoryList.tsx` |
| **6** | Naviguer entre les pages | **TanStack Router** (file-based), `Outlet`, `Link` | `routes/__root.tsx`, `main.tsx` |
| **7** | Sécuriser : la connexion | Context, `useContext`, localStorage | `context/AuthContext.tsx` |
| **8** | Modifier des données | mutations, mise à jour optimiste | page Commandes |

> Pourquoi cet ordre ? On ne met **pas** de router au début. Un routeur ajoute
> de la complexité (URL, layouts, redirections) alors que le vrai sujet des
> étapes 1 à 5, c'est : *comment React parle à une API*.

---

## ÉTAPE 1 — Typer les données, puis les récupérer

### 1.1 D'abord, regarde ce que le serveur envoie vraiment

Ouvre un terminal :

```bash
curl -s "http://127.0.0.1:8000/api/products?per_page=1" | python3 -m json.tool
```

La réponse a cette forme :

```json
{
  "data": [
    {
      "id": 21,
      "name": "Câble USB-C 2m",
      "slug": "cable-usb-c-2m-rp9io",
      "description": "Câble USB-C 2m — produit neuf...",
      "price_cents": 450000,
      "price_formatted": "4 500 FCFA",
      "stock": 189,
      "in_stock": true,
      "image_url": "https://picsum.photos/seed/cable-usb-c-2m/600/600",
      "is_active": true,
      "category_id": 3,
      "category": { "id": 3, "name": "Accessoires", "...": "..." },
      "created_at": "2026-12-10T06:44:43+00:00"
    }
  ],
  "meta": { "current_page": 1, "last_page": 31, "total": 61, "...": "..." },
  "links": { "next": "...", "prev": null }
}
```

Retiens trois choses :

- les données sont dans **`data`** (un tableau)
- la pagination est dans **`meta`**
- `name` est parfois absent de l'objet → il est écrit **`"..."`** dans mon
  exemple pour dire « d'autres champs »

### 1.2 Écris le fichier de types

📄 **À créer : `src/types/api.ts`**

Ton travail : décrire cette réponse avec des `interface` TypeScript.

```ts
export interface Category {
  id: number
  name: string
  slug: string
  description: string | null
  image_url: string | null
  products_count?: number
  created_at: string
}

export interface Product {
  id: number
  // ... à toi de compléter avec TOUS les champs vus dans le curl ci-dessus
}

export interface Paginated<T> {
  data: T[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}
```

Les trois notations à ne pas confondre :

| Écriture | Signification |
|---|---|
| `name: string` | toujours présent, toujours une chaîne |
| `description: string \| null` | la clé existe, mais peut valoir `null` (colonne SQL nullable) |
| `category?: Category` | la clé peut être **absente** du JSON |

`<T>` dans `Paginated<T>` est un **générique** : on écrit la structure une fois,
puis `Paginated<Product>` ou `Paginated<Order>`.

✅ **Test :** `npx tsc -b --noEmit` ne doit rien afficher.
Puis dans `main.tsx`, essaie `const p: Product = {}` → TypeScript doit râler en
listant les champs manquants. C'est exactement ça, l'intérêt.

### 1.3 Le client HTTP

📄 **À créer : `src/api/client.ts`**

Une seule fonction qui sait parler au serveur, pour ne jamais recopier `fetch`.

```ts
const API_BASE_URL = '/api'

export async function request<T>(path: string): Promise<T> {
  const response = await fetch(`${API_BASE_URL}${path}`, {
    headers: { Accept: 'application/json' },
  })

  // ⚠️ fetch ne lève PAS d'erreur sur un 404 ou un 500 : il faut tester
  if (!response.ok) {
    throw new Error(`Erreur ${response.status}`)
  }

  return (await response.json()) as T
}
```

Les 3 pièges à comprendre ici :

1. **`await`** met la fonction en pause sans bloquer la page.
2. **`Promise<T>`** = « je te donnerai un `T` plus tard ». `request<Product>` est
   donc typé de bout en bout.
3. **`fetch` ne rejette que sur panne réseau.** Un `500` interne est un *succès*
   du point de vue de `fetch` → d'où le `if (!response.ok) throw`.

Pourquoi `'/api'` et pas `'http://127.0.0.1:8000/api'` ? Le fichier
`vite.config.ts` contient un **proxy** qui redirige `/api/...` vers Laravel.
Résultat : pas de problème de CORS en développement.

### 1.4 Vérifie dans la console du navigateur

Dans `main.tsx`, ajoute temporairement :

```tsx
import { request } from './api/client'
import type { Paginated, Product } from './types/api'

request<Paginated<Product>>('/products?per_page=3')
  .then((response) => console.log('Produits reçus :', response.data))
  .catch((error) => console.error('Échec :', error))
```

Lance `npm run dev`, ouvre <http://localhost:5173>, puis F12 → Console.
Tu dois voir les 3 produits. **Si tu vois ça, l'étape 1 est réussie.**

Si tu obtiens `Failed to fetch` : le serveur Laravel n'est pas lancé
(`php artisan serve` dans `boutique-api/`).

---

## ÉTAPE 2 — Afficher la liste (aperçu)

Pour te donner envie, voilà où on va. Le composant complet fera ~40 lignes :

```tsx
function ProductList() {
  const [products, setProducts] = useState<Product[]>([])   // l'état
  const [loading, setLoading] = useState(true)              // 1er des 3 états
  const [error, setError] = useState<string | null>(null)   // 2e

  useEffect(() => {
    request<Paginated<Product>>('/products')
      .then((response) => setProducts(response.data))
      .catch((e) => setError(e.message))
      .finally(() => setLoading(false))
  }, [])   // [] = une seule fois, au montage

  if (loading) return <p>Chargement…</p>
  if (error) return <p>{error}</p>

  return (
    <div className="product-grid">
      {products.map((product) => (
        <article key={product.id} className="card product-card">
          <span className="product-name">{product.name}</span>
          <span className="product-price">{product.price_formatted}</span>
        </article>
      ))}
    </div>
  )
}
```

On l'écrira en détail à l'étape 2 — **ne le copie pas encore**.

---

## Le CSS est déjà prêt

`src/index.css` contient déjà toutes les classes dont on se servira :
`.page`, `.card`, `.product-grid`, `.product-card`, `.badge`, `.btn`,
`.toolbar`, `.pagination`, `.alert`… Tu peux regarder le fichier, il est
commenté par section. Aucune librairie CSS à installer.

---

## Stack retenue

- **TanStack Router** en mode *file-based* : un fichier dans `src/routes/` = une URL
- **TanStack Query** pour toutes les données serveur (cache, refetch, invalidation)
- Leçon détaillée : [`lecons/etape-3-tanstack.md`](./lecons/etape-3-tanstack.md)

## Règles du jeu

- **Tu écris le code**, je corrige et j'explique. Si tu bloques, dis-le et je
  donne la solution commentée ligne par ligne.
- **Une étape à la fois.** On ne passe à la suivante que quand le test passe vert.
- **`npx tsc -b --noEmit`** après chaque fichier : TypeScript est ton premier
  correcteur.
