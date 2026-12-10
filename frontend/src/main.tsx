/**
 * Point d'entrée du front. On part volontairement de presque rien :
 * tout sera construit étape par étape dans les prochaines leçons.
 */

import { StrictMode, useEffect, useState } from 'react'
import { createRoot } from 'react-dom/client'
import type { Product, Paginated } from './types/api';
import './index.css'
import { request } from './api/client';


request<Paginated<Product>>('/products?per_page=3')
.then((response) => console.log('Produits reçus :',
  response.data
))
.catch((error) => console.error('Echec :', error))
function App() {
  return (
    <div className="page">
      <h1 className="page-title">Boutique Admin</h1>
      <p className="page-subtitle">Étape 0 — le projet React démarre. On va construire à partir d'ici.</p>
     
    </div>
  )
}

function ProductList(){
  const [products, setProducts] = useState<Product[]>([]);
  const [loading, setLoading] = useState(true);

  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    request<Paginated<Product>>('/products')
      .then((response) => setProducts(response.data))
      .catch((e) => setError(e.message))
      .finally(() => setLoading(false))
  }, [])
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

createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <App />
    <ProductList/>
  </StrictMode>,
)
