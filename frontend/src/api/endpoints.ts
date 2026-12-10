/**
 * Une fonction par route Laravel, typée entrée/sortie.
 * Les composants n'écrivent jamais d'URL : ils appellent ces fonctions.
 */

import { request } from './client'
import type { Category, Paginated, Product, SingleResponse } from '../types/api'

// ------------------------------------------------------------- Paramètres

export interface ProductQueryParams {
  search?: string
  category_id?: number | string
  sort?: 'newest' | 'price_asc' | 'price_desc' | 'name'
  in_stock?: boolean
  page?: number
  per_page?: number
}

// -------------------------------------------------------------- Catalogue

export function fetchProducts(params: ProductQueryParams = {}, signal?: AbortSignal) {
  return request<Paginated<Product>>('/products', {
    params: {
      search: params.search,
      category_id: params.category_id,
      sort: params.sort,
      // true -> 1, false -> undefined (donc paramètre omis de l'URL)
      in_stock: params.in_stock ? 1 : undefined,
      page: params.page ?? 1,
      per_page: params.per_page ?? 12,
    },
    signal,
  })
}

export function fetchProduct(id: number, signal?: AbortSignal) {
  return request<SingleResponse<Product>>(`/products/${id}`, { signal })
}

export function fetchCategories(signal?: AbortSignal) {
  return request<{ data: Category[] }>('/categories', { signal })
}
