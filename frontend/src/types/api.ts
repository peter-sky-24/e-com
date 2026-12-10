export interface Category {
    id: number
    name: string
    slug: string
    description: string | null
    image_url: string | null
    products_count?: number
    created_at: string
}

export interface Product{
    id: number
    name: string
    slug: string
    description: string
    price_cents: number
    price_formatted: string
    stock: number
    in_stock: boolean
    image_url: string
    is_active: boolean
    category_id: number
    category?: Category 
    created_at: string
}

export interface Paginated<T> {
    data: T[];
    meta: {
        current_page: number
        last_page: number
        per_page: number
        total: number
    }
}