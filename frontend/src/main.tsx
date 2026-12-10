/**
 * Point d'entrée du front. On part volontairement de presque rien :
 * tout sera construit étape par étape dans les prochaines leçons.
 */

import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import './index.css'

function App() {
  return (
    <div className="page">
      <h1 className="page-title">Boutique Admin</h1>
      <p className="page-subtitle">Étape 0 — le projet React démarre. On va construire à partir d'ici.</p>
    </div>
  )
}

createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <App />
  </StrictMode>,
)
