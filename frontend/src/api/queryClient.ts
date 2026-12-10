/**
 * ============================================================================
 *  CLIENT TANSTACK QUERY — le "cerveau" qui gère les données du serveur
 * ============================================================================
 *  Sans Query, chaque composant doit gérer lui-même : loading, error, cache,
 *  refetch, annulation… Avec Query, tout ça est centralisé ici.
 *
 *  Ce que Query apporte concrètement :
 *    - un CACHE : revenir sur une page ne relance pas la requête
 *    - un état automatique : isPending, isError, isFetching, isSuccess
 *    - le refetch en arrière-plan quand la fenêtre reprend le focus
 *    - l'invalidation : après un POST, on dit "ces données sont périmées"
 */

import { QueryClient } from '@tanstack/react-query'
import { ApiError } from './client'

export const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      // Les données sont considérées fraîches pendant 30 s :
      // pendant ce temps, changer de page ne relance pas la requête.
      staleTime: 30 * 1000,

      // On garde le cache 5 min après que le dernier composant s'est démonté.
      gcTime: 5 * 60 * 1000,

      // Ne pas relancer la requête à chaque retour d'onglet :
      // sur un back-office, c'est rarement utile et ça fait du bruit.
      refetchOnWindowFocus: false,

      // En cas d'erreur, on retente 1 fois (pas 3 : c'est un back-office,
      // si le serveur est down on veut le savoir vite).
      retry: (failureCount, error) => {
        // Inutile de réessayer sur une erreur de validation ou d'auth
        if (error instanceof ApiError && error.status < 500) return false
        return failureCount < 1
      },
    },
    mutations: {
      // Une mutation (POST/PATCH/DELETE) ne se rejoue jamais automatiquement :
      // on ne veut pas créer deux commandes par accident.
      retry: false,
    },
  },
})
