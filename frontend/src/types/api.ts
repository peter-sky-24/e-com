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
  /** Présent seulement si le contrôleur a fait withCount('products') */
  products_count?: number
  created_at: string
}

export interface Product {
  id: number
  name: string
  slug: string
  /** Colonne SQL nullable : la clé existe toujours, la valeur peut être null */
  description: string | null
  price_cents: number
  /** Prix déjà formaté par Laravel, ex. "4 500 FCFA" */
  price_formatted: string
  stock: number
  in_stock: boolean
  image_url: string | null
  is_active: boolean
  category_id: number
  /** Relation imbriquée : la clé peut être ABSENTE si non chargée */
  category?: Category
  created_at: string
}

/** Enveloppe de Laravel pour toute liste paginée */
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
}

/** Laravel enveloppe aussi les réponses unitaires dans { data: ... } */
export interface SingleResponse<T> {
  data: T
}
