# Leçon 1 — Typer les données et les récupérer

**Objectif :** afficher dans la console du navigateur les 3 premiers produits
venus de Laravel. Rien de visuel encore : on prépare les fondations.

**Durée :** ~25 minutes.

---

## Avant d'écrire quoi que ce soit : regarde ce que le serveur envoie

```bash
curl -s "http://127.0.0.1:8000/api/products?per_page=1" | python3 -m json.tool
```

Réponse (tronquée) :

```json
{
  "data": [
    {
      "id": 21,
      "name": "Câble USB-C 2m",
      "slug": "cable-usb-c-2m-rp9io",
      "description": "Câble USB-C 2m — produit neuf, garanti 12 mois...",
      "price_cents": 450000,
      "price_formatted": "4 500 FCFA",
      "stock": 189,
      "in_stock": true,
      "image_url": "https://picsum.photos/seed/cable-usb-c-2m/600/600",
      "is_active": true,
      "category_id": 3,
      "category": { "id": 3, "name": "Accessoires", "slug": "accessoires" },
      "created_at": "2026-12-10T06:44:43+00:00"
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 31,
    "per_page": 1,
    "total": 61
  },
  "links": { "next": "...", "prev": null }
}
```

**Trois observations à garder en tête :**

1. Les objets sont dans **`data`**, pas à la racine. C'est la convention Laravel
   pour tout ce qui est paginé.
2. `price_cents` vaut **450000** et `price_formatted` vaut **"4 500 FCFA"** : le
   serveur fait déjà le formatage. Le front n'a donc pas à diviser par 100.
3. `category` est un **objet imbriqué** (relation Eloquent chargée avec
   `with('category')`).

---

## Fichier 1 — `src/types/api.ts`

Crée le dossier `src/types/`, puis le fichier.

```ts
/**
 * Description TypeScript des réponses de l'API Laravel.
 * Si le backend change, on met à jour ce fichier et TypeScript
 * nous montre partout ce qui casse.
 */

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
  name: string
  slug: string
  description: string | null
  price_cents: number
  price_formatted: string
  stock: number
  in_stock: boolean
  image_url: string | null
  is_active: boolean
  category_id: number
  category?: Category
  created_at: string
}

/** Enveloppe renvoyée par Laravel pour toute liste paginée. */
export interface Paginated<T> {
  data: T[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
    from: number | null
    to: number | null
  }
  links: {
    first: string | null
    last: string | null
    prev: string | null
    next: string | null
  }
}
```

### Les 3 notations à ne jamais confondre

| Écriture | Signification exacte |
|---|---|
| `name: string` | la clé est **toujours là**, toujours une chaîne |
| `description: string \| null` | la clé est **là**, mais sa valeur peut être `null` (colonne SQL nullable) |
| `category?: Category` | la clé peut être **totalement absente** du JSON |

La différence entre les deux derniers n'est pas théorique : Laravel envoie
`"description": null` (colonne vide), mais **omet** `category` si la relation
n'a pas été chargée. Si tu écris `category: Category` sans `?`, TypeScript
t'autorisera `product.category.name` et tu auras un crash à l'exécution.

### Le générique `<T>`

```ts
Paginated<Product>   // data: Product[]
Paginated<Order>     // data: Order[]
```

`<T>` est un **paramètre de type**. On écrit la structure de pagination une
seule fois, et on la réutilise pour les produits, les clients, les commandes.

---

## Fichier 2 — `src/api/client.ts`

Crée le dossier `src/api/`, puis le fichier.

```ts
/**
 * Le SEUL fichier qui parle au réseau.
 * Avantages : l'URL est définie une fois, les erreurs sont normalisées,
 * et on peut changer de librairie sans toucher aux composants.
 */

/** En dev, Vite redirige /api vers http://127.0.0.1:8000 (voir vite.config.ts) */
const API_BASE_URL = '/api'

export async function request<T>(path: string, options: RequestInit = {}): Promise<T> {
  const response = await fetch(`${API_BASE_URL}${path}`, {
    ...options,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      ...options.headers,
    },
  })

  // ⚠️ fetch ne rejette QUE sur panne réseau.
  //    Un 404 ou un 500 est un "succès" pour fetch : il faut tester nous-mêmes.
  if (!response.ok) {
    throw new Error(`Erreur HTTP ${response.status}`)
  }

  return (await response.json()) as T
}
```

### Pourquoi ces lignes ?

**`async` / `await`**
`await fetch(...)` met la fonction en pause jusqu'à la réponse, sans bloquer le
navigateur. Une fonction `async` renvoie **toujours** une *Promise*.

**`Promise<T>`**
« Je te donnerai un `T` plus tard. » Grâce à ce type, `request<Paginated<Product>>`
renvoie un `Paginated<Product>` et tu as l'autocomplétion sur `.data[0].name`.

**`if (!response.ok) throw`**
C'est le piège n°1 des débutants. `fetch` ne lève **pas** d'exception sur une
erreur HTTP. Sans ce test, tu recevrais le HTML d'une page d'erreur Laravel en
croyant avoir des données.

**`as T`**
On affirme le type attendu. TypeScript ne peut pas deviner la forme d'un JSON :
c'est à nous de garantir que `Product` correspond bien à ce que le serveur
envoie. (Une librairie comme Zod permet de *valider* au lieu d'affirmer — plus
tard.)

**Pourquoi `'/api'` et pas l'URL complète ?**
Le fichier `vite.config.ts` du projet contient déjà :

```ts
proxy: {
  '/api': { target: 'http://127.0.0.1:8000', changeOrigin: true },
}
```

Toute requête vers `/api/...` est transmise à Laravel. Conséquence : **zéro
problème de CORS** en développement, et le jour où tu déploies, tu n'as qu'à
changer le proxy.

---

## Le test de l'étape 1

Ouvre `src/main.tsx` et ajoute **temporairement** cet appel :

```tsx
import { request } from './api/client'
import type { Paginated, Product } from './types/api'

request<Paginated<Product>>('/products?per_page=3')
  .then((response) => console.log('Produits reçus :', response.data))
  .catch((error) => console.error('Échec :', error))
```

Puis :

```bash
npm run dev
```

Ouvre <http://localhost:5173>, appuie sur **F12** → onglet **Console**.

### ✅ Résultat attendu

```
Produits reçus : (3) [{…}, {…}, {…}]
```

Clique sur la flèche pour déplier : tu dois voir `name`, `price_formatted`,
`category`, etc.

### ❌ Erreurs possibles

| Message | Cause | Solution |
|---|---|---|
| `Échec : TypeError: Failed to fetch` | Laravel n'est pas lancé | `cd boutique-api && php artisan start`… en fait : `php artisan serve` |
| `Échec : Error: Erreur HTTP 404` | chemin mal orthographié | c'est `/products`, pas `/product` ni `/api/products` |
| `Cannot find module './api/client'` | dossier ou nom de fichier différent | vérifie `src/api/client.ts` |
| `'Product' is a type and must be imported using a type-only import` | config TypeScript stricte | garde bien `import type { ... }` |
| `'X' is declared but its value is never read` | une variable inutilisée (l'option `noUnusedLocals` est active) | supprime-la ou utilise-la |

### Vérification TypeScript

```bash
npx tsc -b --noEmit
```

**Aucune sortie = tout va bien.** C'est ton premier correcteur, plus rapide que
le navigateur.

---

## Bonus : vérifie que tes types servent vraiment à quelque chose

Toujours dans `main.tsx`, essaie volontairement :

```tsx
const faux: Product = { id: 1, name: 'Test' }
```

TypeScript doit souligner `faux` en rouge et lister tous les champs
manquants (`slug`, `price_cents`, `stock`…). C'est exactement ce qui t'évitera
les bugs « Cannot read property of undefined » plus tard.

Supprime ce test après.

---

## Ce que tu viens d'apprendre

- Décrire une réponse JSON avec des `interface`
- La différence entre `null`, `?` et obligatoire
- Les génériques (`<T>`) pour réutiliser une structure
- `async/await` et `Promise<T>`
- Le piège `fetch` qui ne rejette pas sur erreur HTTP
- Le proxy Vite qui supprime le CORS

## Et après ?

Étape 2 : on transforme ces données en **liste de cartes à l'écran** avec
`useState` + `useEffect` + `.map()`, et on apprend à gérer les 3 états
(chargement / erreur / succès).
