# Contribuer — commandes Git utiles

## Cloner le dépôt

```bash
git clone https://github.com/peter-sky-24/e-com.git
cd e-com
```

## Récupérer les mises à jour

```bash
git pull
```

Si `git` demande un mot de passe : GitHub n'accepte plus les mots de passe. Il
faut un **Personal Access Token** à la place du mot de passe.

## Envoyer ton travail

```bash
git status                      # voir ce qui a changé
git add .
git commit -m "feat: étape 2 - affichage de la liste des produits"
git push
```

## Convention de messages de commit

| Préfixe | Usage |
|---|---|
| `feat:` | nouvelle fonctionnalité |
| `fix:` | correction de bug |
| `docs:` | documentation seule |
| `refactor:` | réécriture sans changement de comportement |
| `chore:` | outillage, dépendances |

Exemples :

```
feat: types API + client HTTP (étape 1)
feat: liste des produits avec les 3 états (étape 2)
fix: le prix ne s'affichait pas quand price_cents valait 0
docs: leçon 3 sur les hooks personnalisés
```

## ⚠️ Sécurité — à lire une fois

1. **Le fichier `backend/.env` n'est jamais versionné.** Il contient `APP_KEY`
   et le mot de passe de la base. Il est dans `.gitignore`, c'est volontaire.
   Chaque personne qui clone fait `cp .env.example .env` puis `php artisan key:generate`.

2. **Ne commite jamais un token GitHub** dans un fichier du dépôt. Si ça arrive,
   révoque-le immédiatement sur <https://github.com/settings/tokens> : le retirer
   d'un commit ne suffit pas, il reste dans l'historique.

3. Le token collé dans cette conversation a servi à configurer le dépôt. Comme il
   a circulé en clair dans un fichier, **le plus sûr est de le révoquer et d'en
   créer un nouveau** depuis les paramètres GitHub.

## Structure du dépôt

```
backend/     API Laravel — installation dans README.md § 1
frontend/    React + TS — on le construit dans ETAPES-FRONT.md
lecons/      une leçon Markdown par étape du front
```

## Reprendre le projet sur une nouvelle machine

```bash
git clone https://github.com/peter-sky-24/e-com.git && cd e-com

# Backend
cd backend
composer install
cp .env.example .env
php artisan key:generate
# → renseigner DB_* dans .env
createdb boutique
php artisan migrate --seed
php artisan serve

# Frontend (dans un second terminal)
cd ../frontend
npm install
npm run dev
```
