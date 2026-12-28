# Antsaly Coffee Shop

Application web de gestion d'un coffee shop : site vitrine et espace du personnel. PHP, FlightPHP, SQLite.

## Arborescence

```
app/            code : controllers, models, repositories, services, views, routes.php
database/       base SQLite, migrations et données de démonstration
public/         point d'entrée (index.php), styles, scripts, images
docs/           cahier des charges, documentation détaillée, fiche d'avancement
```

## Installation

Prérequis : PHP 8.1 ou plus (`pdo_sqlite`, `mbstring`) et Composer.

```bash
composer install
php -S localhost:8000 -t public      # ou : bash deploy.sh
```

Puis ouvrir `http://localhost:8000/`.

La base `database/app.sqlite` est fournie. Pour en créer une neuve, la supprimer puis :

```bash
php database/migrate.php
php database/seed.php
php database/seed_produit.php
```

Avec XAMPP, placer le projet dans `htdocs/` et ouvrir `.../Antsaly-Coffee-Shop/public/` (`mod_rewrite` activé).

## Comptes de démonstration (développement local)

| E-mail | Mot de passe | Rôle | Page d'accueil |
|---|---|---|---|
| `admin@example.test` | `123` | admin | `/dashboard` |
| `inventoriste@example.test` | `123` | inventoriste | `/stock` |
| `serveur@example.test` | `123` | serveur | `/paie` |

Toutes les fonctions prévues ne sont pas encore branchées : l'état détaillé est dans [docs/DOCUMENTATION_PROJET.md](docs/DOCUMENTATION_PROJET.md).
