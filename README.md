# 🛍️ e-com — Laravel + PostgreSQL + React TypeScript

Backend e-commerce complet (API REST + seeds) et front React construit **pas à pas**.

```
ecom/
├── backend/    → API Laravel 13 sur PostgreSQL 17
├── frontend/   → React 19 + TypeScript (Vite), en construction
├── lecons/     → les leçons React, une par étape
├── ETAPES-FRONT.md   → la feuille de route du front
└── README.md
```

---

## 1. Démarrer le backend

### Prérequis

- PHP ≥ 8.3 avec `pdo_pgsql`, `mbstring`, `dom`, `xml`, `tokenizer`
- Composer
- PostgreSQL ≥ 14

### Installation

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Renseigne ta base dans `.env` :

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=boutique
DB_USERNAME=postgres
DB_PASSWORD=
```

Attention, le port **5432** est le défaut PostgreSQL. (Le bac à sable de démo
utilisait 5433.)

Crée la base puis les tables **avec les données** :

```bash
createdb boutique
php artisan migrate --seed
```

Enfin :

```bash
php artisan serve      # http://localhost:8000
```

### Compte de démonstration

| Email | Mot de passe |
|---|---|
| `admin@boutique.test` | `password` |

---

## 2. Démarrer le frontend

```bash
cd frontend
npm install
npm run dev            # http://localhost:5173
```

`vite.config.ts` contient un **proxy** : toute requête vers `/api/...` est
transmise à `http://127.0.0.1:8000`. Donc **aucun problème de CORS** en dev.

Pour viser un autre backend, crée `frontend/.env.local` :

```env
VITE_API_URL=http://localhost:8000/api
```

---

## 3. La base de données

Le seeder remplit la base de façon **cohérente** :

| Table | Lignes | Contenu |
|---|---|---|
| `users` | 1 | admin de démo |
| `categories` | 8 | Téléphones, Ordinateurs, Audio… |
| `products` | 61 | prix en FCFA, stocks variés |
| `customers` | 40 | clients avec villes du Bénin |
| `orders` | 120 | réparties sur 8 mois |
| `order_items` | ~320 | 1 à 4 lignes par commande |

Trois règles appliquées par le seeder :

1. `orders.total_cents` = Σ (quantité × prix unitaire), jamais saisi à la main
2. le stock est décrémenté à la commande (sauf commande annulée)
3. le prix unitaire est **figé** dans `order_items` : l'historique ne bouge pas
   si le produit change de prix

Le FCFA n'a pas de sous-unité, mais tout est stocké en **centimes**
(`price_cents`, `total_cents`) pour rester compatible avec les systèmes de
paiement. L'affichage divise par 100.

### Schéma

```
categories ──< products ──< order_items >── orders >── customers
   1              N              N              1           1
                               (pivot)
```

---

## 4. Les routes de l'API

### Publiques

| Méthode | Route | Description |
|---|---|---|
| `POST` | `/api/login` | renvoie un token Bearer |
| `GET` | `/api/categories` | liste + `products_count` |
| `GET` | `/api/products` | liste paginée + filtres |
| `GET` | `/api/products/{id}` | détail |
| `GET` | `/api/stats` | toutes les stats du dashboard |

Filtres de `GET /api/products` :

```
?search=iphone&category_id=1&min_price=50000&max_price=300000
&in_stock=1&sort=price_asc&per_page=12&page=2
```

`sort` accepte : `newest`, `price_asc`, `price_desc`, `name`.

### Protégées (`Authorization: Bearer <token>`)

| Méthode | Route | Description |
|---|---|---|
| `GET` | `/api/me` | utilisateur courant |
| `POST` | `/api/logout` | révoque le token |
| `POST` | `/api/products` | créer |
| `PATCH` | `/api/products/{id}` | modifier |
| `DELETE` | `/api/products/{id}` | supprimer |
| `GET` | `/api/customers` | liste paginée |
| `GET` | `/api/orders` | liste paginée (`?status=`, `?search=`) |
| `POST` | `/api/orders` | créer une commande + lignes |
| `PATCH` | `/api/orders/{id}/status` | changer le statut |
| `DELETE` | `/api/orders/{id}` | supprimer |

### Exemple avec curl

```bash
TOKEN=$(curl -s -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"email":"admin@boutique.test","password":"password"}' \
  | python3 -c "import json,sys;print(json.load(sys.stdin)['token'])")

curl -X POST http://localhost:8000/api/orders \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"customer_id":1,"items":[{"product_id":1,"quantity":2}]}'
```

---

## 5. Vérifier les données dans psql

```bash
psql -d boutique

\dt
SELECT name, price_cents/100 AS prix_fcfa FROM products ORDER BY price_cents DESC LIMIT 5;

-- doit renvoyer 0 ligne si les totaux sont cohérents
SELECT o.id, o.total_cents, SUM(i.quantity * i.unit_price_cents) AS calcule
FROM orders o JOIN order_items i ON i.order_id = o.id
GROUP BY o.id HAVING o.total_cents <> SUM(i.quantity * i.unit_price_cents);
```

---

## 6. Construire le front

Tout est dans **[`ETAPES-FRONT.md`](./ETAPES-FRONT.md)** : la feuille de route
en 8 étapes, et les leçons détaillées dans [`lecons/`](./lecons).

| # | Étape | Notions |
|---|---|---|
| 1 | Typer et récupérer les données | `interface`, `Promise`, `fetch`, `async/await` |
| 2 | Afficher une liste | `useState`, `useEffect`, `.map()`, `key` |
| 3 | Un hook réutilisable | `useCallback`, hooks maison |
| 4 | Recherche et filtres | formulaires contrôlés, `useDebounce` |
| 5 | Deuxième page | composition, props |
| 6 | Navigation | React Router |
| 7 | Connexion | Context, `useContext`, localStorage |
| 8 | Modifier des données | mutations, mise à jour optimiste |

---

## 7. Notes de déploiement

- `backend/.env` n'est **pas** versionné : il contient le mot de passe de la
  base et `APP_KEY`. Utilise `.env.example` comme modèle.
- `vendor/` et `node_modules/` sont ignorés : `composer install` et
  `npm install` les reconstruisent.
- Pour la production, pense à `php artisan config:cache`, `route:cache` et à
  mettre `APP_DEBUG=false`.
