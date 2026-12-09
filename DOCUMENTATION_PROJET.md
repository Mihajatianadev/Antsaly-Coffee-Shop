# 📚 Documentation complète — Projet **Antsaly Coffee Shop**

> **But de ce document** : expliquer *tout* le projet, sans exception : le contexte, l'architecture, chaque dossier, chaque fichier, chaque contrôleur avec son modèle et sa vue, la base de données, la sécurité, le front-end, les syntaxes employées, les flux de bout en bout, les bugs et les points à améliorer.
>
> **Public visé** : les deux membres du binôme, mais aussi toute personne qui découvre le code (professeur, correcteur, futur développeur).
>
> **Version analysée** : dépôt `Antsaly-Coffee-Shop`, branche courante, dernier commit `3e7938c` (« modification produit depuis admin »), décembre 2026.

---

## Table des matières

1. [Résumé exécutif](#1-résumé-exécutif)
2. [Contexte métier et règles de gestion](#2-contexte-métier-et-règles-de-gestion)
3. [Stack technique et dépendances](#3-stack-technique-et-dépendances)
4. [Arborescence complète commentée](#4-arborescence-complète-commentée)
5. [Architecture MVC et cycle de vie d'une requête](#5-architecture-mvc-et-cycle-de-vie-dune-requête)
6. [Point d'entrée et bootstrap](#6-point-dentrée-et-bootstrap)
7. [Configuration](#7-configuration)
8. [Routage](#8-routage)
9. [Les contrôleurs en détail](#9-les-contrôleurs-en-détail)
10. [Les modèles en détail](#10-les-modèles-en-détail)
11. [Services et repository](#11-services-et-repository)
12. [Les vues et le moteur de template PHP](#12-les-vues-et-le-moteur-de-template-php)
13. [La base de données](#13-la-base-de-données)
14. [Sécurité](#14-sécurité)
15. [Front-end : CSS, SCSS, JavaScript, images](#15-front-end--css-scss-javascript-images)
16. [Scénarios fonctionnels de bout en bout](#16-scénarios-fonctionnels-de-bout-en-bout)
17. [Installation et lancement](#17-installation-et-lancement)
18. [Anomalies, incohérences et axes d'amélioration](#18-anomalies-incohérences-et-axes-damélioration)
19. [Mémo des syntaxes employées](#19-mémo-des-syntaxes-employées)
20. [Glossaire](#20-glossaire)

---

## 1. Résumé exécutif

**Antsaly** est une application web de gestion pour un **coffee shop**. Elle comporte deux grandes parties :

| Partie | Public | État dans le code |
|---|---|---|
| **Site vitrine** | Client sans compte | Partiellement réalisé : accueil, liste paginée de produits, filtres, détail produit, inscription/connexion |
| **Back-office** | Personnel (admin, inventoriste, serveur) | Partiellement réalisé : dashboard, réservations, commandes, stock, paie, édition d'un produit |

Le projet est écrit en **PHP 8.2** avec le micro-framework **FlightPHP** (version installée : `flightphp/core v3.19.5`), une base **SQLite**, et des vues PHP « brutes » (PHP + HTML), sans Twig malgré la présence de Twig dans `vendor/`.

**Ce qui fonctionne réellement aujourd'hui :**

- Inscription publique (rôle `serveur` imposé), connexion, déconnexion, hachage des mots de passe, CSRF.
- Contrôle d'accès par rôle sur les pages HTML et sur l'API personnel.
- Liste des produits paginée (5 par page), recherche par nom, filtre par catégorie et sous-catégorie.
- Détail d'un produit.
- Back-office : affichage du stock, formulaires de modification d'un produit (avec un bug PHP 8 détaillé plus bas), pages placeholder pour dashboard/réservations/commandes/paie.
- API JSON `/api/personnel` complète (CRUD) réservée aux admins.
- API JSON `/api/catalogue/...` écrite mais **désactivée** (routes commentées).

**Ce qui ne fonctionne pas ou n'est pas branché :** commandes, panier, réservations, paiement, livraison, gestion de paie réelle, dashboard chiffré, profil, API catalogue, design Bootstrap/SCSS/JS du template. Le document distingue systématiquement **ce qui est codé** de **ce qui est branché**.

---

## 2. Contexte métier et règles de gestion

Le cahier des charges (`Antsaly_Synthese_Projet (1).pdf`) définit les règles **RG001 à RG023**. Voici leur traduction, avec l'impact dans le code.

### 2.1 Rôles

| Rôle | Accès prévu | Implémenté dans le code |
|---|---|---|
| **Client / visiteur** | Site vitrine, panier, réservation, paiement | Accueil, détail produit (pas de panier) |
| **Administrateur** (`admin`) | Tout le back-office, dashboard, historique, personnel | `/dashboard`, `/reservations`, `/commandes`, `/stock`, `/paie` + CRUD `/api/personnel` |
| **Inventoriste** (`inventoriste`) | Catégories, sous-catégories, produits, stock | `/stock` + édition produit |
| **Serveur** (`serveur`) | **Uniquement** la page « Gestion paie » | `/paie` |

### 2.2 Règles et état d'implémentation

| Règle | Résumé | Dans le code |
|---|---|---|
| RG001 | Achat/réservation sans compte | Non implémenté (pas de panier) |
| RG002 | Téléphone obligatoire au paiement | Non implémenté |
| RG003 | Réservation 2 h + acompte | Non implémenté |
| RG004 | Paiement réservation séparé du panier | Non implémenté |
| RG005 | Tables/créneaux disponibles | Non implémenté (vue SQL seulement) |
| RG006 | Dashboard filtrable par date | Page placeholder |
| RG007 | Produit multi-catégories | **Oui** via `produit_categorie` |
| RG008 | Paiement → stock réduit | Triggers SQL écrits, non branchés |
| RG009 | Prix livraison saisi par admin | Non implémenté |
| RG010 | Livraison Antananarivo uniquement | Non implémenté |
| RG011 | Pas de profil pour le personnel | Respecté (aucune page profil) |
| RG012 | Admin a tout | Oui côté pages + API |
| RG013 | Inventoriste : catalogue + stock | Oui sur `/stock`, édition produit |
| RG014 | Page réservations = liste seule | Placeholder |
| RG015 | Serveur saisit les services sur place | Placeholder `/paie` |
| RG016 | Serveur : seulement paie | Oui (garde serveur) |
| RG017 | Réservations consommées via paie | Non implémenté |
| RG018 | Acompte non remboursable, hors addition | Non implémenté |
| RG019 | Paiement Mobile Money simulé | Non implémenté |
| RG020 | Clients identifiés par téléphone | Non implémenté |
| RG021 | Comptes personnel créés par l'admin, pas d'inscription libre | **Contredit** : l'inscription publique existe et crée un `serveur` |
| RG022 | Dashboard/historique réservés admin | Dashboard admin seulement |
| RG023 | Statuts commande + passage auto « en cours » | Non implémenté |

> ⚠️ **Incohérence majeure à assumer dans le rapport** : le README et le code autorisent l'inscription publique (`GET/POST /register`), alors que le cahier des charges (RG021) exige que l'administrateur crée les comptes du personnel. Le code attribue automatiquement le rôle `serveur` et le statut `actif` aux inscriptions. C'est un choix de sécurité inverse à celui attendu.

---

## 3. Stack technique et dépendances

### 3.1 Langages et technologies

| Élément | Version / détail |
|---|---|
| PHP | 8.2.12 (CLI vérifié), code compatible 7.4+ pour Flight |
| Serveur de dev | `php -S localhost:8000 -t public` (voir `deploy.sh`) |
| Base de données | SQLite 3, fichier `database/app.sqlite` |
| Framework HTTP | FlightPHP (`flightphp/core v3.19.5`) |
| ORM | Aucun — PDO direct avec requêtes préparées |
| Template | PHP natif dans `app/views` (Twig présent dans `vendor` mais non utilisé) |
| CSS | Emplacement `bootstrap.min.css` vide (placeholder) + template SCSS non compilé |
| JavaScript | Modules ES6 (template admin) non compilés, plus un script de validation AJAX legacy |
| Gestion dépendances | Composer |

### 3.2 `composer.json`

```json
{
  "require": {
    "flight/flight": "^2.0"
  },
  "autoload": {
    "classmap": ["app/"]
  }
}
```

- `require` : demande le paquet `flight/flight`. Dans le `composer.lock`, c'est `flightphp/core` **v3.19.5** qui est installé (le paquet `flight/flight` est remplacé/providé par le core). L'API utilisée (`Flight::route`, `Flight::render`, `Flight::json`, `Flight::register`, `Flight::request`) est compatible.
- `autoload.classmap` : Composer indexe tous les fichiers de `app/` pour charger automatiquement les classes. En pratique, `app/routes.php` fait aussi des `require_once` explicites : `require_once` ne recharge pas un fichier déjà inclus, donc pas de conflit.
- Pas de `package.json` : le template front-end (Bootstrap JS, Alpine, Chart.js, SweetAlert2, Lucide) n'est pas installable en l'état.

### 3.3 Dépendances installées dans `vendor/` (utilisées ou non)

| Paquet | Rôle | Utilisé ? |
|---|---|---|
| `flightphp/core` | Framework | Oui |
| `flightphp/runway` | Outil CLI/config du squelette | Non (fichiers Runway non exécutés) |
| `flightphp/session` | Sessions Flight | Non (sessions PHP natives) |
| `flightphp/active-record` | ORM | Non |
| `twig/twig` | Moteur de template | Non |
| `tracy/tracy` | Débogage | Non |
| `phpunit`, `phpstan`, etc. | Outils de dev | Non (aucun test écrit) |

**`vendor/` ne doit jamais être modifié à la main** : c'est du code tiers régénéré par `composer install`.

---

## 4. Arborescence complète commentée

### 4.1 Racine du projet

```
Antsaly-Coffee-Shop/
├── .env                        # variables d'environnement locales (non chargées par le code actuel)
├── .env.example                # modèle de .env
├── .gitignore                  # fichiers ignorés par Git
├── .runway-config.json         # config de l'outil Runway (index public/, app app/)
├── .DS_Store                   # métadonnées macOS (sans rapport avec le code)
├── Antsaly-Coffee-Shop.zip     # snapshot du code (sans vendor), redondant avec le dépôt
├── Antsaly_Synthese_Projet (1).pdf  # cahier des charges / synthèse
├── Flightphp-Avancement-20261208.md # fiche d'avancement pédagogique à rendre
├── README.md                   # mode d'emploi (installation, comptes démo, routes)
├── composer.json / composer.lock    # dépendances PHP
├── deploy.sh                   # une ligne : lancement du serveur intégré
├── app/                        # code applicatif (MVC + services)
├── database/                   # SQLite, schémas, migrations, seeds
├── public/                     # seul dossier exposé au web (docroot)
└── vendor/                     # dépendances Composer (ne pas éditer)
```

### 4.2 `app/` — code applicatif

```
app/
├── bootstrap.php               # démarrage : session, PDO, vues, routes
├── config.php                  # constantes DB_PATH et APP_BASE_URL (LE vrai fichier de config)
├── config/
│   └── config.php              # vestige du squelette Runway (tableau retourné, non chargé)
├── routes.php                  # toutes les routes + helpers appUrl()/redirectTo()
├── controllers/
│   ├── AuthController.php      # inscription, connexion, déconnexion, CSRF
│   ├── BackOfficeController.php# pages protégées + édition produit
│   ├── CatalogueController.php # API JSON catalogue (routes désactivées)
│   ├── PersonnelController.php # API JSON personnel (CRUD admin)
│   └── ProduitController.php   # accueil, filtres, détail produit
├── models/
│   ├── PersonnelModel.php      # table personnel + rôles + statuts
│   ├── ProduitModel.php        # table produit + jointures catégories + pagination
│   ├── CategorieModel.php      # table categorie
│   ├── SousCategorieModel.php  # table sous_categorie
│   └── ProduitCategorieModel.php # table de liaison produit_categorie
├── services/
│   ├── AuthorizationService.php# contrôle des rôles + page d'accueil par rôle
│   ├── PersonnelService.php    # inscription + authentification
│   ├── Validator.php           # règles de validation de l'inscription
│   └── UserService.php         # vestige : service utilisateur legacy
├── repositories/
│   └── UserRepository.php      # vestige : accès table "user" legacy
└── views/
    ├── accueil.php             # liste produits + filtres + pagination
    ├── detailProduit.php       # fiche produit
    ├── auth/
    │   ├── login.php           # formulaire de connexion
    │   └── register.php        # formulaire d'inscription
    ├── back-office/
    │   ├── page.php            # layout back-office + tableau de stock
    │   └── produit/
    │       └── produitModif.php# formulaire d'édition produit
    └── errors/
        └── forbidden.php       # page 403
```

### 4.3 `public/` — racine web

```
public/
├── index.php                   # UNIQUE point d'entrée HTTP
├── .htaccess                   # réécrit toutes les URLs vers index.php (Apache)
├── css/
│   └── bootstrap.min.css       # placeholder 47 octets, jamais référencé par les vues PHP
├── js/
│   └── validation-ajax.js      # validation AJAX legacy, cible un formulaire inexistant
├── scripts/                    # template admin JS (non compilé, non branché)
│   ├── main.js                 # entrée ES6, importe Bootstrap/Alpine/SweetAlert
│   ├── utils/
│   │   ├── theme-manager.js    # thème clair/sombre
│   │   ├── notifications.js    # toasts + SweetAlert2
│   │   └── icon-manager.js     # icônes Bootstrap/Lucide
│   └── components/             # 15 modules Alpine/Chart.js de démonstration
├── styles/scss/                # design system SCSS non compilé
│   ├── main.scss               # point d'entrée des imports
│   ├── abstracts/              # variables, mixins, utilitaires
│   ├── layout/                 # header, sidebar, main, footer
│   ├── components/             # boutons, cartes, formulaires, tables, modales…
│   ├── pages/                  # 15 styles de pages de démonstration
│   └── themes/                 # thèmes clair/sombre
└── assets/
    ├── icons/                  # favicons + icônes PWA 192/512
    └── images/                 # logo, avatar, placeholder produit (SVG)
```

### 4.4 `database/`

```
database/
├── app.sqlite                  # base réellement utilisée par l'application
├── schema.sql                  # schéma minimal (role, statut, personnel) — obsolète
├── conception.sql              # schéma cible complet du cahier des charges (non exécuté)
├── migrate.php                 # exécute database/migrations/*.sql avec suivi
├── migrations/
│   ├── 001_create_personnel.sql # role, statut, personnel
│   └── 002_create_produit.sql   # categorie, sous_categorie, produit, produit_categorie
├── seed.php                    # rôles, statuts, 3 comptes de démonstration
└── seed_produit.php            # catégories, sous-catégories, 10 produits, associations
```

---

## 5. Architecture MVC et cycle de vie d'une requête

### 5.1 Le principe MVC

- **Modèle (Model)** : parle à la base de données. Il ne contient *aucun* HTML. Exemple : `ProduitModel` exécute les `SELECT`, `INSERT`, `UPDATE`, `DELETE`.
- **Vue (View)** : affiche. Elle ne fait pas de requête SQL ; elle reçoit des variables déjà préparées. Exemple : `accueil.php`.
- **Contrôleur (Controller)** : reçoit la requête HTTP, applique les règles (auth, validation), appelle le modèle, puis rend la vue ou renvoie du JSON.
- **Service** : logique métier transversale (autorisation, validation, inscription). Optionnel mais présent ici.
- **Repository** : accès données alternatif au modèle (présent uniquement pour le vestige `User`).

### 5.2 Chaîne complète d'une requête

Prenons `GET http://localhost:8000/accueil?page=2`.

```
Navigateur
   │  GET /accueil?page=2
   ▼
public/index.php
   │  require vendor/autoload.php        → charge Composer
   │  require app/bootstrap.php          → session + PDO + routes
   ▼
app/bootstrap.php
   │  require app/config.php             → DB_PATH, APP_BASE_URL
   │  session_start()                    → cookie PHPSESSID
   │  Flight::register('db','PDO',...)   → PDO SQLite partagé
   │  PRAGMA foreign_keys = ON
   │  Flight::set('flight.views.path', app/views)
   │  require app/routes.php             → déclare les routes
   ▼
Flight::start()
   │  analyse la méthode + l'URL
   │  trouve la route GET /accueil
   ▼
ProduitController::accueil()
   │  lit ?page=2
   │  ProduitModel::paginate(2, 5)
   │  ProduitModel::countPaginated()
   │  CategorieModel::all(), SousCategorieModel::all()
   ▼
Flight::render('accueil', [ ...variables... ])
   │  inclut app/views/accueil.php
   ▼
HTML renvoyé au navigateur
```

### 5.3 Où sont les responsabilités dans ce projet ?

| Responsabilité | Fichier(s) |
|---|---|
| Démarrer session/PDO/vues | `app/bootstrap.php` |
| Déclarer URLs | `app/routes.php` |
| Décider quoi faire | `app/controllers/*.php` |
| Vérifier les rôles | `app/services/AuthorizationService.php` |
| Valider les données | `app/services/Validator.php`, contrôleurs |
| Lire/écrire SQL | `app/models/*.php`, `app/repositories/UserRepository.php` |
| Afficher | `app/views/**/*.php` |

---

## 6. Point d'entrée et bootstrap

### 6.1 `public/index.php` (5 lignes)

```php
<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../app/bootstrap.php';

Flight::start();
```

- `__DIR__` : dossier du fichier courant (`public/`). On remonte avec `/../`.
- `vendor/autoload.php` : autoloader Composer (classes de `app/` + Flight).
- `bootstrap.php` : initialise tout, puis déclare les routes.
- `Flight::start()` : lance le routeur et exécute la fonction/contrôleur correspondant à l'URL.

> **Pourquoi tout passe par `index.php` ?** C'est le *front controller*. En Apache/XAMPP, `public/.htaccess` réécrit toutes les URLs vers `index.php` (voir §17.4) ; avec `php -S ... -t public`, PHP sert automatiquement `index.php` pour les URLs sans fichier correspondant.

Le fichier `public/.htaccess` contient :

```apache
RewriteEngine On

RewriteCond %{REQUEST_FILENAME} -f [OR]
RewriteCond %{REQUEST_FILENAME} -d
RewriteRule ^ - [L]

RewriteRule ^ index.php [L]
```

- Si l'URL correspond à un **fichier** ou un **dossier** existant (`-f` / `-d`), on ne réécrit pas (`[L]` = stop).
- Sinon, tout est envoyé vers `index.php`, qui laisse Flight analyser l'URL.
- Nécessite le module Apache `mod_rewrite` et `AllowOverride All`.

### 6.2 `app/bootstrap.php`

```php
<?php
require_once __DIR__ . '/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

Flight::register('db', 'PDO', array(
    'sqlite:' . DB_PATH,
    null,
    null,
    array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    )
));

Flight::db()->exec('PRAGMA foreign_keys = ON');

Flight::set('flight.views.path', __DIR__ . '/views');

require_once __DIR__ . '/routes.php';
```

Détail ligne par ligne :

| Ligne | Explication |
|---|---|
| `require_once __DIR__ . '/config.php'` | charge les constantes `DB_PATH` et `APP_BASE_URL` |
| `session_status() !== PHP_SESSION_ACTIVE` | évite de démarrer deux fois la session |
| `session_set_cookie_params([...])` | options du cookie de session : `httponly` (invisible en JS), `secure` si HTTPS, `samesite=Lax` (protège du CSRF cross-site) |
| `session_start()` | crée/restaure `$_SESSION` |
| `Flight::register('db', 'PDO', [...])` | enregistre un **singleton** : `Flight::db()` renverra toujours le même objet PDO |
| `'sqlite:' . DB_PATH` | DSN SQLite (chemin absolu du fichier) |
| `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION` | toute erreur SQL lève une exception (plus sûr que le silence) |
| `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC` | les résultats sont des tableaux associatifs (`$row['nom']`) |
| `PRAGMA foreign_keys = ON` | SQLite n'active **pas** les clés étrangères par défaut : ce pragma les rend effectives |
| `Flight::set('flight.views.path', ...)` | indique à `Flight::render()` où chercher les vues |
| `require_once routes.php` | déclare les routes (pas encore exécutées) |

> Remarque : `bootstrap.php` ne définit ni fuseau horaire, ni `error_reporting`, contrairement à ce qu'affirme le commentaire de `app/config/config.php`. Seul SQLite gère les dates avec `localtime`.

---

## 7. Configuration

### 7.1 `app/config.php` — la configuration **réellement utilisée**

```php
<?php
define('DB_PATH', getenv('DB_PATH') ?: dirname(__DIR__) . '/database/app.sqlite');

$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
define('APP_BASE_URL', ($scriptDirectory === '.' || $scriptDirectory === '/') ? '' : rtrim($scriptDirectory, '/'));
```

- `getenv('DB_PATH')` : si une variable d'environnement `DB_PATH` existe, elle est prioritaire. Sinon, chemin par défaut `database/app.sqlite`.
- `dirname(__DIR__)` : `app/` → racine du projet.
- `$_SERVER['SCRIPT_NAME']` : chemin du script courant, par exemple `/index.php` ou `/public/index.php`.
  - `dirname('/index.php')` = `/` → `APP_BASE_URL = ''`.
  - `dirname('/public/index.php')` = `/public` → `APP_BASE_URL = '/public'`.
- Ce préfixe est utilisé partout dans les liens (`$baseUrl`) pour fonctionner aussi bien à la racine `http://localhost:8000` que dans un sous-dossier XAMPP `http://localhost/Antsaly-Coffee-Shop/public`.
- `str_replace('\\','/')` : normalise les antislashs Windows.

### 7.2 `app/config/config.php` — vestige du squelette

Ce fichier retourne un grand tableau (`app.env`, `database.driver`, `session.prefix`, `runway...`). **Il n'est jamais inclus par le code applicatif.** Il est également listé dans `.gitignore`. Il provient du squelette « FlightPHP + Runway » et n'a aucun effet ici. Le fichier `app/config.php` (sans dossier) est le seul actif.

### 7.3 `.env` et `.env.example`

```
APP_ENV=development
APP_DEBUG=true
FLIGHT_BASE_URL=/
APP_TIMEZONE=UTC
DB_DRIVER=sqlite
DB_HOST=localhost
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=
DB_SQLITE_PATH=
```

**Important** : aucune bibliothèque `vlucas/phpdotenv` n'est installée et `bootstrap.php` ne lit pas `.env`. Donc ces variables **ne sont pas chargées** par PHP. Seule une variable d'environnement système `DB_PATH` aurait un effet (lue par `getenv`). `.env` est un modèle/documentation, pas une configuration active.

### 7.4 `.runway-config.json`

```json
{
  "index_root": "public/index.php",
  "app_root": "app/"
}
```

Indique à l'outil `flightphp/runway` où se trouvent le point d'entrée et le code applicatif. Non utilisé au runtime web.

### 7.5 `deploy.sh`

```bash
php -S localhost:8000 -t public
```

Lance le serveur PHP intégré sur le port 8000, en prenant `public/` comme racine web. C'est la commande de développement recommandée.

### 7.6 `.gitignore`

Ignore `vendor/`, `composer.lock`, `.env`, `app/config/config.php`, `database.sqlite`, caches, etc. Conséquence : un clone du dépôt **n'a ni `vendor/` ni `app.sqlite`** ; il faut `composer install` et lancer migrations + seeds.

---

## 8. Routage

### 8.1 Helpers de `app/routes.php`

```php
function appUrl($path)
{
  $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
  $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
  return $scheme . '://' . $host . APP_BASE_URL . $path;
}

function redirectTo($path)
{
  header('Location: ' . appUrl($path), true, 303);
  exit;
}
```

- `appUrl` construit une **URL absolue** (protocole + hôte + préfixe + chemin). Utile pour les redirections HTTP, qui exigent souvent une URL absolue.
- `redirectTo` envoie le code **303** (« See Other ») : le navigateur refait un `GET` après un `POST`, évitant le renvoi du formulaire au rafraîchissement.
- `exit` stoppe immédiatement le script (indispensable après un `header`).

> ⚠️ `HTTP_HOST` vient du client : un en-tête `Host` forgé peut influencer l'URL de redirection (host header injection). En production, mieux vaut une URL de base fixe en configuration.

### 8.2 Tableau exhaustif des routes

| Méthode | URL | Cible | Accès |
|---|---|---|---|
| GET | `/` | closure → redirection `/accueil` | public |
| GET | `/register` | `AuthController::showRegister` | public |
| POST | `/register` | `AuthController::postRegister` | public |
| GET | `/login` | `AuthController::showLogin` | public |
| POST | `/login` | `AuthController::postLogin` | public |
| POST | `/logout` | `AuthController::logout` | connecté + CSRF |
| GET | `/admin` | closure → redirection `/dashboard` | public (puis garde) |
| GET | `/dashboard` | `BackOfficeController::dashboard` | admin |
| GET | `/reservations` | `BackOfficeController::reservations` | admin |
| GET | `/commandes` | `BackOfficeController::commandes` | admin |
| GET | `/stock` | `BackOfficeController::stock` | admin, inventoriste |
| GET | `/inventaire` | `BackOfficeController::stock` (alias) | admin, inventoriste |
| GET | `/paie` | `BackOfficeController::paie` | admin, serveur |
| GET | `/gestion-paie` | `BackOfficeController::paie` (alias) | admin, serveur |
| GET | `/api/personnel` | `PersonnelController::index` | admin |
| GET | `/api/personnel/@id` | `PersonnelController::show` | admin |
| POST | `/api/personnel` | `PersonnelController::create` | admin + CSRF |
| PUT | `/api/personnel/@id` | `PersonnelController::update` | admin + CSRF |
| DELETE | `/api/personnel/@id` | `PersonnelController::delete` | admin + CSRF |
| GET | `/accueil` | `ProduitController::accueil` | public |
| GET | `/accueil/filtre` | `ProduitController::filtre` | public |
| GET | `/produit/@id` | `ProduitController::detailProduit` | public |
| GET | `/produit/modifier/@id` | `BackOfficeController::renderProduitForm` | admin, inventoriste |
| POST | `/produit/modifier/@id` | `BackOfficeController::updateProduit` | admin, inventoriste + CSRF |

**Routes commentées (API catalogue, donc inactives)** :

```php
// Flight::route('GET /api/catalogue/@resource', ['CatalogueController', 'index']);
// Flight::route('GET /api/catalogue/@resource/@id', ['CatalogueController', 'show']);
// Flight::route('POST /api/catalogue/@resource', ['CatalogueController', 'create']);
// Flight::route('PUT /api/catalogue/@resource/@id', ['CatalogueController', 'update']);
// Flight::route('DELETE /api/catalogue/@resource/@id', ['CatalogueController', 'delete']);
```

### 8.3 Syntaxe Flight des routes

- `Flight::route('GET /accueil', ...)` : méthode HTTP + chemin.
- `@id` : **paramètre dynamique**. Pour `/produit/12`, Flight passe `"12"` en argument à la méthode : `detailProduit($id)`.
- `['Classe', 'méthode']` : callback de type tableau.
- Flight instancie la classe (`new Classe($engine)`) puis appelle la méthode. C'est pourquoi les méthodes `public function` **non statiques** (ex. `ProduitController::filtre`, `BackOfficeController::renderProduitForm`) fonctionnent aussi, tandis que les méthodes `static` fonctionnent également.
- ⚠️ Conséquence PHP 8 : appeler une méthode **non statique** avec `self::` depuis une méthode statique provoque une erreur fatale (voir §18, bug n°1).

---

## 9. Les contrôleurs en détail

## 9.1 `AuthController` — inscription / connexion / déconnexion

**Fichier** : `app/controllers/AuthController.php` (160 lignes).

### Rôle

Gérer tout le cycle d'authentification du personnel, ainsi que la génération et la vérification du jeton CSRF.

### Méthodes privées utilitaires

```php
private static function model()
{
  return new PersonnelModel(Flight::db());
}
```

- Fabrique un modèle à chaque appel, en réutilisant le PDO partagé.
- Pourquoi ne pas stocker le modèle ? Simplicité ; le coût est négligeable.

```php
private static function input()
{
  $data = Flight::request()->data;

  return [
    'prenom' => (string)($data->prenom ?? ''),
    'email' => (string)($data->email ?? ''),
    'password' => (string)($data->password ?? ''),
    'confirm_password' => (string)($data->confirm_password ?? ''),
    'csrf_token' => (string)($data->csrf_token ?? ''),
  ];
}
```

- `Flight::request()->data` : données du corps de requête (POST en `application/x-www-form-urlencoded` ou `multipart/form-data`).
- `$data->prenom` : accès par propriété (Flight encapsule les données).
- `?? ''` : valeur par défaut si absente.
- `(string)` : force le type ; si un attaquant envoie un tableau, la conversion donne `"Array"` (PHP émet un warning), ce qui évite des erreurs de type plus loin.

### CSRF

```php
public static function csrfToken()
{
  if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  }
  return $_SESSION['csrf_token'];
}

public static function verifyCsrf($token)
{
  return isset($_SESSION['csrf_token']) &&
    is_string($token) &&
    hash_equals($_SESSION['csrf_token'], $token);
}
```

- **CSRF** (Cross-Site Request Forgery) : un site malveillant tente de faire envoyer une requête à votre application avec le cookie de la victime. Le jeton secret, présent dans le formulaire et la session, prouve que la requête vient bien d'une page de l'application.
- `random_bytes(32)` : 32 octets cryptographiquement sûrs.
- `bin2hex` : transforme en 64 caractères hexadécimaux.
- `hash_equals` : comparaison **à temps constant**, protège contre les attaques temporelles (contrairement à `===`).
- Le jeton est conservé toute la session et **régénéré** à la connexion et à la déconnexion.

### `showRegister()`

Affiche le formulaire avec :

```php
Flight::render('auth/register', [
  'baseUrl' => APP_BASE_URL,
  'csrfToken' => self::csrfToken(),
  'values' => ['prenom' => '', 'email' => ''],
  'errors' => ['_global' => '', 'prenom' => '', 'email' => '', 'password' => '', 'confirm_password' => ''],
]);
```

- `Flight::render('auth/register', $data)` : `auth/register` correspond à `app/views/auth/register.php`. Les clés du tableau deviennent des variables PHP dans la vue (`$baseUrl`, `$csrfToken`, etc.).
- La clé `_global` sert de message d'erreur général.

### `postRegister()`

1. Lit les entrées.
2. Vérifie le CSRF ; si invalide → HTTP 400 + réaffichage avec message.
3. Appelle `Validator::validateRegister($input, $model)`.
4. Si erreurs → réaffichage du formulaire avec valeurs conservées.
5. Sinon `PersonnelService::register(...)`.
6. Réaffiche la page de connexion avec un message de succès.

Points importants :

- Le mot de passe est haché **dans le service** (`password_hash`), jamais stocké en clair.
- Le rôle est **forcé** à `serveur` par le service, l'utilisateur ne peut pas le choisir.
- La validation est faite **côté serveur** (le HTML `required/minlength` n'est qu'un confort).

### `showLogin()` et `postLogin()`

- `postLogin` vérifie le CSRF, puis `PersonnelService::authenticate`.
- En cas d'échec : HTTP **401** + message générique (« Email ou mot de passe incorrect, ou compte inactif »). Message volontairement vague pour ne pas révéler si l'email existe.
- En cas de succès :
  ```php
  session_regenerate_id(true);
  $_SESSION['personnel_id'] = (int)$personnel['id'];
  $_SESSION['role'] = (string)$personnel['role'];
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

  redirectTo(AuthorizationService::firstPageForRole((string)$personnel['role']));
  ```
  - `session_regenerate_id(true)` : nouveau cookie de session (anti-fixation de session) et suppression de l'ancienne session.
  - Le rôle est stocké en session **pour l'affichage**, mais `AuthorizationService` relit toujours la base pour vérifier le statut réel.
  - Redirection selon le rôle : `admin → /dashboard`, `inventoriste → /stock`, `serveur → /paie`.

### `logout()`

- Exige un POST + CSRF (on ne se déconnecte pas via un simple lien GET).
- Vide `$_SESSION`, régénère l'identifiant, recrée un jeton CSRF, redirige vers `/login`.

### Résumé Modèle / Vue

| Élément | Valeur |
|---|---|
| **Modèle** | `PersonnelModel` |
| **Service** | `PersonnelService`, `Validator`, `AuthorizationService` |
| **Vues** | `auth/register.php`, `auth/login.php` |
| **Routes** | `GET/POST /register`, `GET/POST /login`, `POST /logout` |

---

## 9.2 `ProduitController` — vitrine produit

**Fichier** : `app/controllers/ProduitController.php` (77 lignes).

### `accueil()`

```php
$page = max(1, (int) Flight::request()->query->page);
$limit = 5;

$produits = $model->paginate($page, $limit);
$total = $model->countPaginated();
$totalPages = (int)ceil($total / $limit);
```

- `Flight::request()->query` : paramètres d'URL (`?page=2`).
- `(int)` convertit ; `max(1, ...)` empêche les pages 0 ou négatives.
- `ceil(total / limit)` : nombre de pages (ex. 10 produits, 5 par page → 2 pages).
- Charge aussi `catégorie` et `sous_catégorie` pour remplir les listes déroulantes.
- Passe à la vue : produits, totalPages, catégories, sous-catégories, filtres vides, action du formulaire.

### `filtre()`

Même logique, mais lit :

```php
$produit          = Flight::request()->query->produit ?? null;         // texte recherché
$categorie_id     = Flight::request()->query->categorie ?? null;       // id catégorie
$sous_categorie_id= Flight::request()->query->sous_categorie ?? null;  // id sous-catégorie
```

et les transmet au modèle. Les valeurs sont réinjectées dans la vue pour conserver les choix (`selected`, `value`).

> Méthode **non statique** : Flight instancie le contrôleur avant l'appel, donc c'est valide.

### `detailProduit($id)`

```php
$produit = $model->find($id);
Flight::render('detailProduit', ['baseUrl' => APP_BASE_URL, 'produit' => $produit]);
```

Si `$produit` vaut `null`, la vue affiche « Produit introuvable » — mais le code HTTP reste **200** (pas de 404). À corriger.

### Résumé Modèle / Vue

| Élément | Valeur |
|---|---|
| **Modèle** | `ProduitModel` (+ `CategorieModel`, `SousCategorieModel` pour les filtres) |
| **Vues** | `accueil.php`, `detailProduit.php` |
| **Routes** | `GET /accueil`, `GET /accueil/filtre`, `GET /produit/@id` |

---

## 9.3 `BackOfficeController` — pages protégées

**Fichier** : `app/controllers/BackOfficeController.php` (140 lignes).

### `renderPage($title, $page, $extra)`

```php
$personnel = AuthorizationService::requireHtmlRole(
  $page === 'stock'
    ? ['admin', 'inventoriste']
    : ($page === 'paie'
      ? ['admin', 'serveur']
      : ['admin'])
);

Flight::render('back-office/page', array_merge([
  'baseUrl' => APP_BASE_URL,
  'title' => $title,
  'page' => $page,
  'personnel' => $personnel,
], $extra));
```

- Le rôle autorisé dépend du nom de page : `stock` → admin+inventoriste ; `paie` → admin+serveur ; tout le reste → admin.
- `requireHtmlRole` redirige vers `/login` si non connecté, ou affiche la vue 403 + `exit` si le rôle ne convient pas.
- `array_merge` fusionne les variables communes et les variables spécifiques (`produits` pour le stock).
- Une seule vue `page.php` sert de layout et choisit son contenu selon `$page`.

### Pages

| Méthode | Page | Rôles | Contenu réel |
|---|---|---|---|
| `dashboard()` | dashboard | admin | Placeholder |
| `reservations()` | reservations | admin | Placeholder |
| `commandes()` | commandes | admin | Placeholder |
| `stock()` | stock | admin, inventoriste | Tableau des produits |
| `paie()` | paie | admin, serveur | Placeholder |

### `renderProduitForm($id, $values, $errors, $success)`

- **Méthode non statique**.
- Vérifie le rôle (`admin`, `inventoriste`).
- Charge le produit ; si absent → HTTP 404 + message.
- Rend `back-office/produit/produitModif` avec les valeurs, erreurs, succès et un jeton CSRF.
- `$values ?: ($produit ?: [])` : si des valeurs ont été soumises (même erronées), on les réaffiche ; sinon on affiche celles de la base.

### `updateProduit($id)`

1. Vérifie le rôle.
2. Charge le produit ; 404 si absent.
3. Lit et nettoie les champs :
   ```php
   foreach (['nom','description','ingredients','prix','image','stock_actuel'] as $field) {
     $value = $data->$field ?? '';
     $values[$field] = is_scalar($value) ? trim((string)$value) : '';
   }
   ```
   `is_scalar` bloque les tableaux (sinon `trim(array)` planterait).
4. Vérifie le CSRF.
5. Règles :
   - `nom` non vide ;
   - `prix` entier ≥ 0 (`filter_var(..., FILTER_VALIDATE_INT)`) ;
   - `stock_actuel` entier ≥ 0 ;
   - `description`, `ingredients`, `image` doivent être des chaînes si présents.
6. Si erreurs → réaffiche le formulaire.
7. Sinon `ProduitModel::update(...)`, en transformant les chaînes vides en `null` pour les champs optionnels.
8. Réaffiche le formulaire avec un message de succès.

> 🐞 **Bug PHP 8** : `updateProduit` est `static` mais appelle `self::renderProduitForm(...)`, méthode **non statique**. En PHP 8, cela lève `Error: Non-static method BackOfficeController::renderProduitForm() cannot be called statically`. Donc **toute** soumission du formulaire produit (succès ou erreur) plante. Correctif : rendre `renderProduitForm` `static`, ou appeler `(new self())->renderProduitForm(...)`.

### Résumé Modèle / Vue

| Élément | Valeur |
|---|---|
| **Modèles** | `ProduitModel` |
| **Vue** | `back-office/page.php`, `back-office/produit/produitModif.php`, `errors/forbidden.php` |
| **Service** | `AuthorizationService` |
| **Routes** | `/dashboard`, `/reservations`, `/commandes`, `/stock`, `/inventaire`, `/paie`, `/gestion-paie`, `/produit/modifier/@id` |

---

## 9.4 `PersonnelController` — API JSON personnel

**Fichier** : `app/controllers/PersonnelController.php` (199 lignes).

### Principes

- Toutes les méthodes sont statiques.
- Toutes les réponses sont du **JSON** via `Flight::json($payload)`.
- `authorizeAdmin()` :
  ```php
  $personnel = AuthorizationService::requireApiRole(['admin']);
  return $personnel ? self::model() : null;
  ```
  - Si non authentifié → `requireApiRole` renvoie `401` + JSON et `null` → le contrôleur s'arrête.
  - Si mauvais rôle → `403` + JSON.
- `csrfIsValid()` : renvoie `true` ou écrit une erreur 400 JSON.

### `validatePersonnel($input, $model, $id = null)`

Règles :

| Champ | Règle |
|---|---|
| `prenom` | 2 à 100 caractères (`mb_strlen` gère l'UTF-8) |
| `email` | `FILTER_VALIDATE_EMAIL`, ≤ 150 caractères, unique (`emailExists`) |
| `role_id` | entier existant dans `role` |
| `statut_id` | entier existant dans `statut` |
| `date_sortie` | vide ou date stricte `AAAA-MM-JJ` (`DateTime::createFromFormat('!Y-m-d')`) |
| `password` | création : 8 à 1024 caractères ; modification : si fourni, même règle |

- `mot_de_passe` est haché avec `password_hash($password, PASSWORD_DEFAULT)` (bcrypt par défaut).
- `!Y-m-d` : le `!` force les champs non fournis à 0, ce qui rend la validation stricte.
- Le tableau retourné contient `errors` et `values` prêts pour l'insertion.

### Méthodes CRUD

| Méthode | HTTP | Comportement |
|---|---|---|
| `index()` | 200 | `personnel => $model->all()` |
| `show($id)` | 200 / 404 | `personnel => $model->find($id)` |
| `create()` | 201 / 422 | valide + insère + renvoie `{id}` |
| `update($id)` | 200 / 404 / 422 / 403 / 409 | valide + met à jour |
| `delete($id)` | 200 / 404 / 403 / 409 | supprime |

### Règles métier supplémentaires dans `update` / `delete`

```php
if ((int)$_SESSION['personnel_id'] === $id && $result['values']['role_id'] !== (int)$current['role_id']) {
  self::json(['error' => 'Vous ne pouvez pas modifier votre propre rôle.'], 403);
}
if ($current['role'] === 'admin' && (...role ou statut changé...) && $model->countActiveAdmins() <= 1) {
  self::json(['error' => 'Impossible de retirer le dernier administrateur.'], 409);
}
```

- Un admin ne peut pas changer **son propre** rôle.
- Un admin ne peut pas supprimer/désactiver le **dernier admin actif** (verrou anti-lockout).
- `delete` interdit l'auto-suppression et la suppression du dernier admin.

> ⚠️ Pour `PUT`/`DELETE`, PHP ne remplit pas automatiquement `$_POST` ; tout dépend du parsing du corps par Flight. Si le client envoie `application/x-www-form-urlencoded`, Flight sait généralement le lire, mais il faut le tester avec votre client HTTP. Sinon, envoyer le jeton CSRF en query string ou en en-tête et adapter le contrôleur.

### Résumé Modèle / Vue

| Élément | Valeur |
|---|---|
| **Modèle** | `PersonnelModel` |
| **Vue** | aucune (JSON) |
| **Service** | `AuthorizationService`, `AuthController` (CSRF) |
| **Routes** | `/api/personnel` (GET, POST), `/api/personnel/@id` (GET, PUT, DELETE) |

---

## 9.5 `CatalogueController` — API JSON catalogue (désactivée)

**Fichier** : `app/controllers/CatalogueController.php` (263 lignes).

Bien que **non routée**, elle est complète et intéressante pédagogiquement.

### Architecture générique

- `index($resource)`, `show($resource, $id)`, `create($resource)`, `update($resource, $id)`, `delete($resource, $id)`.
- `$resource` ∈ `categorie`, `sous_categorie`, `produit`, `produit_categorie`.
- `model($resource)` fait un `switch` et retourne le bon modèle.
- `authorizeResource($resource)` :
  - `produit` → `admin` + `inventoriste` ;
  - les autres → `admin`.

### Validation par ressource

| Ressource | Règles |
|---|---|
| `categorie` | `nom` obligatoire, unique |
| `sous_categorie` | `categorie_id` valide et existant ; `nom` obligatoire ; unicité `(catégorie, nom)` |
| `produit` | `nom` obligatoire ; `prix` et `stock_actuel` entiers ≥ 0 ; champs texte de type string ; vides → `null` |
| `produit_categorie` | `produit_id` et `categorie_id` existants ; `sous_categorie_id` optionnel mais doit appartenir à la catégorie |

### Réponses HTTP

| Situation | Code |
|---|---|
| lecture OK | 200 |
| création OK | 201 |
| validation | 422 + `{errors: {...}}` |
| ressource inconnue / enregistrement absent | 404 |
| non authentifié | 401 |
| mauvais rôle | 403 |
| CSRF invalide | 400 |

### Activation

Pour l'utiliser, il suffit de décommenter les 5 routes dans `app/routes.php`. Exemple : `GET /api/catalogue/produit`.

### Résumé Modèle / Vue

| Élément | Valeur |
|---|---|
| **Modèles** | `CategorieModel`, `SousCategorieModel`, `ProduitModel`, `ProduitCategorieModel` |
| **Vue** | aucune (JSON) |
| **Routes** | commentées |

---

## 10. Les modèles en détail

Tous les modèles suivent le même schéma :

```php
class XModel {
  private $pdo;
  public function __construct(PDO $pdo) { $this->pdo = $pdo; }
  // méthodes…
}
```

Le PDO est **injecté** (injection de dépendance simple), ce qui rendrait les tests unitaires possibles avec un faux PDO. Aucun ORM : SQL écrit à la main, requêtes préparées.

## 10.1 `PersonnelModel`

**Fichier** : `app/models/PersonnelModel.php` (167 lignes).

### `all()`

```sql
SELECT p.id, p.prenom, p.email, p.date_entree, p.date_sortie,
       s.nom AS statut, r.nom AS role
FROM personnel p
JOIN statut s ON s.id = p.statut_id
JOIN role r ON r.id = p.role_id
ORDER BY p.id DESC
```

- `JOIN` (inner join) : ne garde que les lignes ayant un statut et un rôle valides (garanti par les clés étrangères).
- `AS statut` / `AS role` : alias pour exposer le **nom** du statut/rôle plutôt que l'id.
- `ORDER BY p.id DESC` : plus récents d'abord.

### `find($id)`

Même jointure + `WHERE p.id = ?`, avec en plus `p.statut_id` et `p.role_id` (utiles pour comparer dans l'API). Retourne `null` si absent (`$personnel ?: null`).

### `findByEmail($email)`

Inclut `p.mot_de_passe` (nécessaire pour `password_verify`) et normalise l'email (`strtolower(trim())`).

### `emailExists($email, $exceptId = null)`

```php
$sql = 'SELECT 1 FROM personnel WHERE email = ?';
if ($exceptId !== null) { $sql .= ' AND id <> ?'; }
```

- `SELECT 1 ... LIMIT 1` : test d'existence efficace.
- `id <> ?` : permet d'exclure l'enregistrement en cours de modification (sinon un utilisateur « existe déjà » lui-même).
- La colonne est `COLLATE NOCASE`, donc la comparaison est insensible à la casse.

### `create(array $personnel)`

```sql
INSERT INTO personnel
  (prenom, email, mot_de_passe, date_sortie, statut_id, role_id)
VALUES (?, ?, ?, ?, ?, ?)
```

- `$personnel['date_sortie'] ?: null` : chaîne vide → `NULL`.
- Retourne `lastInsertId()` casté en `int`.

### `update($id, array $personnel)`

Construit dynamiquement la requête :

```sql
UPDATE personnel
SET prenom = ?, email = ?, date_sortie = ?, statut_id = ?, role_id = ?
[ , mot_de_passe = ? ]
WHERE id = ?
```

Le mot de passe n'est mis à jour **que si** `mot_de_passe` est non vide. `rowCount() > 0` indique si une ligne a changé (attention : SQLite peut renvoyer 0 si les valeurs sont identiques).

### `delete($id)`

`DELETE FROM personnel WHERE id = ?`. Suppression **physique** (pas de `deleted_at`).

### Méthodes annexes

| Méthode | SQL | Usage |
|---|---|---|
| `roleId($name)` | `SELECT id FROM role WHERE nom = ?` | inscription : obtenir l'id de `serveur` |
| `roleExists($id)` | `SELECT 1 FROM role WHERE id = ?` | validation |
| `statusId($name)` | `SELECT id FROM statut WHERE nom = ?` | obtenir l'id de `actif` |
| `statusExists($id)` | `SELECT 1 FROM statut WHERE id = ?` | validation |
| `countByRole($name)` | `COUNT(*)` jointure rôle | non utilisée actuellement |
| `countActiveAdmins()` | `COUNT(*)` admin + actif | protection dernier admin |

## 10.2 `ProduitModel`

**Fichier** : `app/models/ProduitModel.php` (197 lignes).

### `all()`

```sql
SELECT id, nom, description, ingredients, prix, image, stock_actuel, date_creation
FROM produit
ORDER BY id DESC
```

Utilisé par la page stock. Ne joint **pas** les catégories.

### `paginate(...)` — le cœur de la vitrine

```php
$sql = 'SELECT p.id, p.nom, ..., c.nom AS categorie, sc.nom AS sous_categorie
        FROM produit p
        LEFT JOIN produit_categorie pc ON pc.produit_id = p.id
        LEFT JOIN categorie c ON c.id = pc.categorie_id
        LEFT JOIN sous_categorie sc ON sc.id = pc.sous_categorie_id
        WHERE 1=1';
```

- `LEFT JOIN` : un produit sans catégorie est quand même affiché (colonnes à `NULL`).
- `WHERE 1=1` : astuce pour ajouter ensuite des `AND` sans gérer le premier.
- Filtre texte :
  ```sql
  AND LOWER(TRIM(p.nom)) LIKE LOWER(:produit)
  ```
  avec `:produit = '%' . $produit . '%'` → recherche « contient », insensible à la casse.
- Filtres catégorie/sous-catégorie : `c.id = :categorie_id`, `sc.id = :sous_categorie_id`.
- Tri : `ORDER BY p.id DESC`.
- Pagination : `LIMIT :limit OFFSET :offset`, avec `bindValue(..., PDO::PARAM_INT)`.
  - `OFFSET = (page - 1) * limit`.
  - Les paramètres `LIMIT/OFFSET` doivent être liés en entier, sinon SQLite les interprète mal.
- `bindValue` plutôt que `execute([...])` car on doit préciser le type pour les entiers.

### `countPaginated(...)`

Même `FROM/JOIN/WHERE` mais :

```sql
SELECT COUNT(DISTINCT p.id)
```

`DISTINCT` est indispensable : un produit appartenant à **plusieurs** catégories apparaît plusieurs fois à cause des jointures. Le total de pagination reste donc correct.

> ⚠️ Mais `paginate()` ne déduplique pas : un produit multi-catégories peut apparaître en double dans la liste, et le nombre de lignes affichées peut dépasser `limit`. Correctif possible : `GROUP BY p.id` (avec `GROUP_CONCAT` pour les catégories) ou une sous-requête.

### `find($id)`

Même jointure avec `WHERE p.id = ?`. Retourne `null` si absent.

### `exists($id)`

`SELECT 1 FROM produit WHERE id = ?`.

### `create()` / `update()`

```sql
INSERT INTO produit (nom, description, ingredients, prix, image, stock_actuel)
VALUES (?, ?, ?, ?, ?, ?)

UPDATE produit
SET nom = ?, description = ?, ingredients = ?, prix = ?, image = ?, stock_actuel = ?
WHERE id = ?
```

Les champs sont castés (`(int)$prix`, `(int)$stock_actuel`). `create` retourne l'id.

### `delete($id)`

Suppression physique. La contrainte `ON DELETE CASCADE` de `produit_categorie` supprime les associations.

## 10.3 `CategorieModel`

**Fichier** : `app/models/CategorieModel.php` (74 lignes).

| Méthode | SQL | Remarque |
|---|---|---|
| `all()` | `SELECT id, nom FROM categorie ORDER BY nom` | tri alphabétique |
| `find($id)` | `WHERE id = ?` | `null` si absent |
| `nameExists($nom, $exceptId)` | `nom = ? [AND id <> ?] LIMIT 1` | anti-doublon |
| `exists($id)` | `SELECT 1 ...` | validation |
| `create()` | `INSERT INTO categorie (nom) VALUES (?)` | retourne l'id |
| `update()` | `UPDATE categorie SET nom = ? WHERE id = ?` | |
| `delete()` | `DELETE FROM categorie WHERE id = ?` | |

> Conséquence SQL : supprimer une catégorie utilisée par un produit peut échouer (contrainte de clé étrangère de `produit_categorie`), car cette FK n'a pas de `ON DELETE CASCADE` côté `categorie_id`.

## 10.4 `SousCategorieModel`

**Fichier** : `app/models/SousCategorieModel.php` (86 lignes).

| Méthode | SQL | Remarque |
|---|---|---|
| `all()` | jointure `sous_categorie` + `categorie`, tri par catégorie puis nom | |
| `find($id)` | même jointure + `WHERE sc.id = ?` | |
| `nameExists($categorieId, $nom, $exceptId)` | unicité **dans la catégorie** | respecte `UNIQUE(categorie_id, nom)` |
| `categoryExists($categorieId)` | `SELECT 1 FROM categorie WHERE id = ?` | validation |
| `create()` | `INSERT INTO sous_categorie (categorie_id, nom)` | |
| `update()` | `UPDATE ... SET categorie_id = ?, nom = ?` | |
| `delete()` | `DELETE FROM sous_categorie WHERE id = ?` | |

## 10.5 `ProduitCategorieModel`

**Fichier** : `app/models/ProduitCategorieModel.php` (105 lignes).

Gère la table de liaison **N:N** entre produits et catégories (RG007).

| Méthode | Rôle |
|---|---|
| `all()` | liste des associations avec noms du produit, de la catégorie, de la sous-catégorie |
| `find($id)` | une association |
| `productExists($id)` | vérifie le produit |
| `categoryExists($id)` | vérifie la catégorie |
| `subcategoryBelongsToCategory($subId, $catId)` | cohérence sous-catégorie ↔ catégorie |
| `create()` | insère une association |
| `update()` | modifie une association |
| `delete()` | supprime une association |

Le `LEFT JOIN` sur `sous_categorie` est justifié : la sous-catégorie est **optionnelle**.

---

## 11. Services et repository

## 11.1 `AuthorizationService`

**Fichier** : `app/services/AuthorizationService.php` (79 lignes).

### `currentPersonnel()`

```php
if (empty($_SESSION['personnel_id'])) return null;
$model = new PersonnelModel(Flight::db());
$personnel = $model->find((int)$_SESSION['personnel_id']);
if (!$personnel || $personnel['statut'] !== 'actif') return null;
return $personnel;
```

- Ne fait pas confiance au rôle stocké en session : relit la base à chaque requête.
- Si le compte a été renvoyé/désactivé, la session est considérée invalide → déconnexion de fait.

### `hasAnyRole($roles)`

Retourne un booléen, sans redirection. Utilisable pour l'affichage conditionnel.

### `requireHtmlRole($roles)` — pages HTML

- Non connecté → `redirectTo('/login')` (donc exit).
- Rôle non autorisé → HTTP 403 + vue `errors/forbidden.php` + `exit`.
- Sinon retourne le tableau `$personnel`.

### `requireApiRole($roles)` — endpoints JSON

- Non connecté → 401 + `{"error":"Authentification requise."}`, retourne `null`.
- Mauvais rôle → 403 + `{"error":"Accès refusé pour votre rôle."}`, retourne `null`.
- Sinon retourne `$personnel`.

### `firstPageForRole($role)`

```php
switch ($role) {
  case 'inventoriste': return '/stock';
  case 'serveur':      return '/paie';
  case 'admin':
  default:             return '/dashboard';
}
```

Utilisé après connexion et dans la page 403.

## 11.2 `PersonnelService`

**Fichier** : `app/services/PersonnelService.php` (40 lignes).

### `register($values, $plainPassword)`

1. Récupère l'id du rôle `serveur` et du statut `actif`.
2. Si absents → exception (le seed n'a pas été lancé).
3. Hache le mot de passe.
4. Crée le personnel avec `date_sortie = null`.

### `authenticate($email, $plainPassword)`

```php
$personnel = $this->personnel->findByEmail($email);
if (!$personnel ||
    $personnel['statut'] !== 'actif' ||
    !password_verify((string)$plainPassword, $personnel['mot_de_passe'])) {
  return null;
}
```

- Vérifie successivement : existence, statut actif, mot de passe.
- `password_verify` compare le mot de passe en clair au hash bcrypt stocké.

## 11.3 `Validator`

**Fichier** : `app/services/Validator.php` (47 lignes).

`validateRegister()` est la **source de vérité serveur** des règles d'inscription :

| Champ | Règle | Message |
|---|---|---|
| `prenom` | 2–100 caractères | « Le prénom doit contenir entre 2 et 100 caractères. » |
| `email` | non vide, format valide, ≤ 150 | messages distincts |
| `password` | 8–1024 | « … entre 8 et 1024 caractères. » |
| `confirm_password` | non vide et égal à `password` | messages distincts |
| `email` | unique en base | « Cet email est déjà utilisé. » |

Il retourne :

```php
['ok' => true|false, 'errors' => [...], 'values' => [...]]
```

- `values` contient `prenom` et `email` nettoyés, réinjectés dans la vue en cas d'erreur.
- La présence de `$personnel` est optionnelle (`= null`) : la validation de format peut être testée sans base.

## 11.4 `UserService` et `UserRepository` — vestiges

**Fichiers** : `app/services/UserService.php` (12 lignes), `app/repositories/UserRepository.php` (20 lignes).

Ils manipulent une table `"user"` (`email`, `password_hash`, `telephone`) qui existe encore dans `database/app.sqlite` mais **n'est plus dans les migrations**. Aucune route ne les appelle. Ils illustrent une ancienne architecture (repository + service) abandonnée au profit de `PersonnelModel` + `PersonnelService`.

- `UserRepository::emailExists` : `SELECT 1 FROM "user" WHERE email = ?`.
- `UserRepository::create` : `INSERT INTO "user" ...`.
- `UserService::register` : hache puis délègue au repository.

> `"user"` est entre guillemets car c'est un mot réservé en SQL. En SQLite, c'est toléré, mais mieux vaut un nom comme `utilisateur`.

---

## 12. Les vues et le moteur de template PHP

### 12.1 Comment fonctionne `Flight::render()`

`Flight::render('dossier/fichier', $data)` inclut `app/views/dossier/fichier.php` **dans la même portée** : chaque clé de `$data` devient une variable (`$baseUrl`, `$produit`, etc.). Les vues n'ont donc pas de syntaxe spéciale : ce sont des fichiers PHP avec du HTML.

### 12.2 `app/views/accueil.php`

Structure :

1. En-tête HTML minimal (`<!DOCTYPE html>`, `lang="en"` — incohérent avec le reste en français).
2. Formulaire de filtre :
   ```php
   <form action="<?= htmlspecialchars($filterAction) ?>" method="get">
     <input type="search" name="produit" value="<?= htmlspecialchars($filters['produit'] ?? '') ?>">
     <select name="categorie">...</select>
     <select name="sous_categorie">...</select>
     <input type="submit" value="Rechercher">
     <input type="reset" value="Reinitialiser le filtre" onclick="resetFilter()">
   </form>
   ```
   - `method="get"` : les filtres apparaissent dans l'URL (partageable, rafraîchissable).
   - Les `<option>` comparent l'id courant à `$filters[...]` pour ajouter `selected`.
3. Tableau des produits :
   ```php
   <?php if ($produits == null || empty($produits)) { ?>
     <tr><td colspan="3">Aucun produit disponible</td></tr>
   <?php } else { ?>
     <?php foreach ($produits as $produit) { ?>
       <tr>
         <td><a href="<?= htmlspecialchars($baseUrl) ?>/produit/<?= (int)$produit['id'] ?>">
           <?= htmlspecialchars($produit['nom']) ?>
         </a></td>
         <td><?= htmlspecialchars($produit['categorie'] ?? '—') ?></td>
         <td><?= htmlspecialchars($produit['sous_categorie'] ?? '—') ?></td>
       </tr>
     <?php } ?>
   <?php } ?>
   ```
   - `empty()` : gère `null` et tableau vide.
   - `htmlspecialchars` : échappe `<`, `>`, `&`, `"`, `'` pour éviter l'injection HTML/XSS.
   - `(int)` sur l'id : garantit un entier dans l'URL.
   - `?? '—'` : tiret cadratin si la jointure n'a rien trouvé.
4. Pagination :
   ```php
   <?php for ($i = 1; $i <= $totalPages; $i++) { ?>
     <?php $pageQuery = array_merge(array_filter($filters ?? [], fn($v) => $v !== '' && $v !== null), ['page' => $i]); ?>
     <a href="...?<?= htmlspecialchars(http_build_query($pageQuery)) ?>"><?= $i ?></a>
   <?php } ?>
   ```
   - `array_filter` retire les filtres vides.
   - `array_merge(..., ['page' => $i])` ajoute le numéro de page.
   - `http_build_query` produit `produit=x&categorie=2&page=3`.
   - L'URL de base alterne entre `/accueil` et `/accueil/filtre` selon la présence de filtres.
5. Script `resetFilter()` qui redirige en dur vers `/accueil` — **incompatible avec `APP_BASE_URL`** si le projet est dans un sous-dossier.

> ⚠️ XSS : le nom du produit est échappé, mais la vue `detailProduit.php` ne l'est pas (voir plus bas).

### 12.3 `app/views/detailProduit.php`

Affiche :

```php
<h1>Produit <?= $produit['id'] ?></h1>
<p>Image : <img src="<?= $produit['image'] ?>" alt="<?= $produit['nom'] ?>"></p>
<p>Nom : <?= $produit['nom'] ?></p>
<p>Sous categorie : <?= $produit['sous_categorie'] ?></p>
<p>Categorie : <?= $produit['categorie'] ?></p>
<p>Description : <?= $produit['description'] ?></p>
<p>Ingredients : <?= $produit['ingredients'] ?></p>
<p>Prix : <?= $produit['prix'] ?> Ar</p>
```

- **Aucun `htmlspecialchars`** : si un produit contient `<script>`, il s'exécute. C'est une faille XSS stockée.
- `src` non échappé : une URL d'image peut casser l'attribut.
- Si `description`/`ingredients` sont `NULL`, PHP affiche une chaîne vide (warning possible en PHP 8.1+ ? Non, `null` dans une concaténation/echo est converti en `''`).
- Code HTTP 200 même si produit introuvable.

### 12.4 `app/views/back-office/page.php`

Layout unique du back-office :

- Sidebar avec le logo textuel « Coffee Shop ».
- Navigation conditionnelle :
  ```php
  $role = $personnel['role'];
  $canAdmin = $role === 'admin';
  ```
  - Dashboard/Réservations/Commandes : admin.
  - Stock : admin ou inventoriste.
  - Gestion de la paie : admin ou serveur.
- Formulaire de déconnexion POST avec CSRF.
- Zone principale :
  - carte « Connecté : prénom (rôle) » ;
  - si `$page === 'stock'` : tableau des produits (nom, stock, prix, actions) ;
  - sinon : carte placeholder « Fonctionnalité … prête à être reliée aux données ».
- Le lien « Supprimer » est :
  ```php
  <a href="" onclick="return confirm('Voulez-vous vraiment supprimer ce produit ?')">Supprimer</a>
  ```
  Il ne fait **rien** (recharge la page) : c'est un placeholder, aucune route de suppression produit n'existe.
- Styles inline dans `<style>` : le back-office n'utilise pas Bootstrap.

### 12.5 `app/views/back-office/produit/produitModif.php`

Formulaire complet :

- `$escape = static function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); };`
  - Closure statique réutilisable ; `ENT_QUOTES` échappe aussi les apostrophes ; `UTF-8` explicite.
- Affiche `_global` et `$success`.
- Si `$produit` vide → lien « Retour au stock ».
- Sinon formulaire POST vers `/produit/modifier/{id}` avec :
  - jeton CSRF caché ;
  - `nom` (required, maxlength 200) ;
  - `description` (textarea) ;
  - `ingredients` (textarea) ;
  - `prix` (number, min 0, step 1) ;
  - `image` (texte) ;
  - `stock_actuel` (number, min 0, step 1) ;
  - erreurs par champ (`role="alert"`) ;
  - boutons Enregistrer / Annuler.
- `$values` permet de conserver la saisie après erreur.
- `role="alert"` et `role="status"` améliorent l'accessibilité (lecteurs d'écran).

### 12.6 `app/views/auth/login.php`

- Affiche `$success`, `$error`.
- Si `$loggedIn` (jamais vrai en pratique) : message + bouton de déconnexion.
- Sinon formulaire email/mot de passe avec CSRF, `autocomplete` approprié, `maxlength=150`.
- Lien vers `/register` construit avec `$baseUrl` (correct).

### 12.7 `app/views/auth/register.php`

- Formulaire prénom/email/password/confirm_password avec CSRF.
- Attributs HTML `required`, `minlength`, `maxlength` (confort uniquement).
- Erreurs par champ + `_global`.
- Lien « Se connecter » **codé en dur** `href="/login"` → ne respecte pas `APP_BASE_URL`.

### 12.8 `app/views/errors/forbidden.php`

- Affiche le rôle refusé.
- Calcule la page autorisée via `AuthorizationService::firstPageForRole`.
- Lien de retour avec `$baseUrl`.

### 12.9 Tableau récapitulatif des vues

| Vue | Controller | Variables reçues | Échappement |
|---|---|---|---|
| `accueil.php` | `ProduitController::accueil/filtre` | produits, totalPages, categories, sous_categories, filters, filterAction, baseUrl | Oui (sauf `filterAction`) |
| `detailProduit.php` | `ProduitController::detailProduit` | produit, baseUrl | **Non** |
| `back-office/page.php` | `BackOfficeController::*` | baseUrl, title, page, personnel, produits | Oui |
| `back-office/produit/produitModif.php` | `renderProduitForm` | produit, values, errors, success, csrfToken, baseUrl | Oui |
| `auth/login.php` | `AuthController` | baseUrl, csrfToken, email, error, success, loggedIn | Oui |
| `auth/register.php` | `AuthController` | baseUrl, csrfToken, values, errors | Oui |
| `errors/forbidden.php` | `AuthorizationService` | baseUrl, personnel | Oui |

---

## 13. La base de données

### 13.1 Trois sources SQL à ne pas confondre

| Fichier | Rôle réel |
|---|---|
| `database/migrations/*.sql` | **Source exécutée** par `migrate.php`, donc celle qui construit la base actuelle |
| `database/schema.sql` | Ancien schéma minimal (`role`, `statut`, `personnel`) ; **non exécuté** par le code |
| `database/conception.sql` | Schéma **cible complet** du cahier des charges (commandes, paniers, réservations, paiements, vues, triggers) ; **non exécuté** |

> Le README affirme que la base se recrée à partir de `schema.sql`, mais en réalité `schema.sql` ne contient pas les tables produit/catégorie. La commande correcte est `php database/migrate.php`.

### 13.2 `database/migrations/001_create_personnel.sql`

Crée :

```sql
role (id INTEGER PK AUTOINCREMENT, nom TEXT NOT NULL UNIQUE)
statut (id INTEGER PK AUTOINCREMENT, nom TEXT NOT NULL UNIQUE)
personnel (
  id INTEGER PK AUTOINCREMENT,
  prenom TEXT NOT NULL,
  email TEXT NOT NULL COLLATE NOCASE UNIQUE,
  mot_de_passe TEXT NOT NULL,
  date_entree TEXT NOT NULL DEFAULT (date('now','localtime')),
  date_sortie TEXT,
  statut_id INTEGER NOT NULL REFERENCES statut(id),
  role_id INTEGER NOT NULL REFERENCES role(id)
)
CREATE INDEX idx_personnel_statut ON personnel(statut_id);
CREATE INDEX idx_personnel_role ON personnel(role_id);
```

Détails SQL :

- `INTEGER PRIMARY KEY AUTOINCREMENT` : identifiant auto-incrémenté, jamais réutilisé.
- `TEXT NOT NULL UNIQUE` : pas de valeur nulle, pas de doublon.
- `COLLATE NOCASE` : comparaison insensible à la casse pour l'email.
- `DEFAULT (date('now','localtime'))` : date du jour automatique.
- `REFERENCES` : clé étrangère (effective seulement si `PRAGMA foreign_keys = ON`, activé dans `bootstrap.php` et `migrate.php`).
- `CREATE INDEX` : accélère les jointures/filtres sur statut et rôle.

### 13.3 `database/migrations/002_create_produit.sql`

Crée :

```sql
categorie (id, nom UNIQUE)
sous_categorie (
  id, categorie_id REFERENCES categorie(id) ON DELETE CASCADE,
  nom, UNIQUE(categorie_id, nom)
)
produit (
  id, nom, description, ingredients,
  prix INTEGER NOT NULL CHECK (prix >= 0),
  image,
  stock_actuel INTEGER NOT NULL DEFAULT 0 CHECK (stock_actuel >= 0),
  date_creation TEXT NOT NULL DEFAULT (datetime('now','localtime'))
)
produit_categorie (
  id,
  produit_id REFERENCES produit(id) ON DELETE CASCADE,
  categorie_id REFERENCES categorie(id),
  sous_categorie_id REFERENCES sous_categorie(id)
)
```

- `CHECK (prix >= 0)` : la base refuse un prix négatif, même si le code est contourné.
- `CHECK (stock_actuel >= 0)` : protège le stock.
- `UNIQUE(categorie_id, nom)` : deux sous-catégories de même nom ne peuvent pas coexister dans une même catégorie, mais le même nom peut exister dans deux catégories.
- `ON DELETE CASCADE` sur `sous_categorie → categorie` : supprimer une catégorie supprime ses sous-catégories.
- `ON DELETE CASCADE` sur `produit_categorie → produit` : supprimer un produit supprime ses associations.
- Pas de `ON DELETE CASCADE` sur `produit_categorie → categorie` : suppression d'une catégorie liée bloquée (ou erreur).

> NB : le fichier `002_create_produit.sql` ne contient pas l'index `ux_produit_categorie` présent dans `conception.sql`. Il n'y a donc pas d'unicité en base pour une association ; seule la logique applicative (et `seed_produit.php` via un `SELECT` préalable) évite les doublons. Le fichier se termine aussi par `)` sans point-virgule final : PDO `exec()` l'accepte, mais c'est une négligence de forme.

### 13.4 `database/conception.sql` — le schéma cible

Ce fichier (397 lignes) est la **modélisation complète** prévue par le cahier des charges. Il n'est pas appliqué, mais il documente l'intention.

Tables :

| # | Table | Rôle |
|---|---|---|
| 1 | `role`, `personnel` | personnel et rôles (variante avec `identifiant`, `nom_complet`, `date_naissance`, `statut` en texte) |
| 2 | `categorie`, `sous_categorie`, `produit`, `produit_categorie` | catalogue N:N |
| 3 | `mouvement_stock` | entrées/sorties/ventes de stock |
| 4 | `lieu_livraison` | quartiers d'Antananarivo + prix |
| 5 | `panier`, `panier_ligne` | panier client identifié par jeton (RG001) |
| 6 | `commande`, `commande_ligne` | commande en ligne + lignes (prix copié) |
| 7 | `table_cafe`, `creneau`, `parametre`, `reservation` | réservations 2 h + acompte |
| 8 | `mode_paiement`, `paiement` | MVola / Orange Money, lié soit à une commande soit à une réservation |
| 9 | `service`, `service_ligne` | service sur place (page paie) |

Contraintes intéressantes :

- `CHECK (statut IN (...))` partout : énumérations contrôlées par la base.
- `CHECK ((commande_id IS NOT NULL) + (reservation_id IS NOT NULL) = 1)` : un paiement concerne **exactement une** des deux entités (XOR).
- Index unique partiel sur les réservations actives :
  ```sql
  CREATE UNIQUE INDEX ux_reservation_slot
    ON reservation(table_id, creneau_id, date_reservation)
    WHERE statut IN ('en_attente_paiement','confirmee');
  ```
  Empêche de réserver deux fois la même table/créneau/date tant que la réservation est active.
- `UNIQUE(panier_id, produit_id)`, `UNIQUE(commande_id, produit_id)`, `UNIQUE(service_id, produit_id)` : une seule ligne par produit, on modifie la quantité.

Triggers :

| Trigger | Effet |
|---|---|
| `trg_commande_numero` | après insertion d'une commande, génère `CMD-000123` |
| `trg_mouvement_stock` | chaque mouvement met à jour `produit.stock_actuel` (+ entrée, − sortie/vente) |
| `trg_paiement_commande_paye` | paiement `paye` → commande `paye` + mouvements de stock de type `vente` |
| `trg_paiement_commande_echoue` | paiement `echoue` → commande `echoue` |
| `trg_paiement_reservation_paye` | acompte payé → réservation `confirmee` |
| `trg_service_termine` | service terminé → calcule le total, remplit `heure_fin`, sort le stock |

Vues :

| Vue | Contenu |
|---|---|
| `v_ventes_lignes` | union des ventes en ligne payées et sur place terminées |
| `v_best_sellers` | quantités et montants par produit et par date |
| `v_services_par_employe` | nombre de services terminés par employé et par date |
| `v_flux_par_heure` | nombre de services par date et heure |
| `v_chiffre_affaires` | CA par date (en ligne + sur place) |
| `v_reservation_liste` | réservations confirmées avec statut calculé (à venir / en cours / expiré) |
| `v_disponibilite` | tables × créneaux avec indicateur disponible |
| `v_historique_vente` | historique unifié en ligne / sur place |

Données de base :

```sql
INSERT INTO role (nom) VALUES ('admin'), ('inventoriste'), ('serveur');
INSERT INTO mode_paiement (nom) VALUES ('MVola'), ('Orange Money');
INSERT INTO parametre (cle, valeur) VALUES ('acompte_reservation', '10000');
INSERT INTO creneau ... ('08:00','10:00'), ... ('18:00','20:00');
```

> ⚠️ `mouvement_stock` référence `commande(id)` et `service(id)` **avant** leur création. SQLite accepte une FK vers une table inexistante à la création ; l'erreur n'arrive qu'à l'exécution. Un ordre de création plus logique placerait `commande`/`service` avant `mouvement_stock`.

### 13.5 `database/migrate.php` — le migrateur

```php
$pdo = new PDO('sqlite:' . DB_PATH, ...);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
  migration TEXT PRIMARY KEY,
  applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
)');

$migrationFiles = glob(__DIR__ . '/migrations/*.sql');
sort($migrationFiles);

foreach ($migrationFiles as $migrationFile) {
  $migration = basename($migrationFile);
  // déjà appliquée ? on passe
  // sinon : transaction + exec($sql) + INSERT schema_migrations + commit
}
```

- `glob` + `sort` : applique les fichiers dans l'ordre alphabétique (`001`, `002`, …).
- `schema_migrations` mémorise ce qui a été fait : le script est **idempotent**.
- `beginTransaction` / `commit` / `rollBack` : une migration est atomique (tout ou rien).
- `catch (Throwable $e)` : affiche l'erreur sur `STDERR` et sort avec le code 1.

### 13.6 `database/seed.php` — comptes de démonstration

1. Insère les rôles `admin`, `inventoriste`, `serveur` (`INSERT OR IGNORE`).
2. Insère les statuts `actif`, `renvoye`.
3. Pour chaque compte de démo :
   - s'il n'existe pas → insertion avec `password_hash('123')` ;
   - s'il existe → mise à jour (prénom, mot de passe, statut, rôle).
4. Commit et message.

Comptes : `admin@example.test`, `inventoriste@example.test`, `serveur@example.test`, mot de passe `123`.

- `INSERT OR IGNORE` : n'échoue pas si la ligne existe déjà (grâce à `UNIQUE`).
- Le seed **réinitialise** le mot de passe des comptes de démo à chaque exécution. C'est volontaire pour la démonstration, mais à ne pas faire en production.
- Le mot de passe `123` ne respecte pas la règle applicative « 8 caractères minimum ». C'est acceptable uniquement parce que le seed contourne le validateur.

### 13.7 `database/seed_produit.php` — catalogue de démonstration

1. Crée 3 catégories : `Café`, `Boisson`, `Pâtisserie`.
2. Crée 6 sous-catégories :
   - Café → Espresso, Café filtre ;
   - Boisson → Thé et infusion, Jus ;
   - Pâtisserie → Viennoiserie, Gâteau.
3. Crée 10 produits (Espresso 4 000 Ar, Cappuccino 7 000 Ar, etc.).
4. Crée 10 associations produit ↔ catégorie ↔ sous-catégorie.
5. Tout est idempotent :
   - `INSERT OR IGNORE` pour catégories/sous-catégories ;
   - `INSERT ... SELECT ... WHERE NOT EXISTS` pour les produits ;
   - `SELECT` préalable pour les associations.

- Le script construit des tableaux de correspondance `$categoryIds`, `$subcategoryIds`, `$productIds` pour retrouver les ids après insertion.
- `[$nom, $description, $ingredients, $prix, $stock]` utilise le **destructuring** de tableau PHP (PHP 7.1+).
- Les prix sont en **Ariary** (entiers).
- Les produits n'ont pas d'image (colonne `image` laissée `NULL`).

### 13.8 État réel de `database/app.sqlite`

Tables présentes :

```
categorie, personnel, produit, produit_categorie, role, schema_migrations,
sous_categorie, sqlite_sequence, statut, user
```

Volumétrie constatée :

| Table | Lignes |
|---|---|
| categorie | 3 |
| sous_categorie | 6 |
| produit | 10 |
| produit_categorie | 10 |
| role | 3 |
| statut | 2 |
| personnel | 5 |
| user | 1 |
| schema_migrations | 4 |

**Anomalies constatées :**

1. La table `user` existe encore, héritée d'une migration `001_create_user.sql` **absente du dossier** `migrations/`. Elle contient un compte `demo@example.test`. C'est ce qui permet à `UserRepository` de fonctionner si on l'appelait.
2. `schema_migrations` contient 4 lignes, dont `001_create_user.sql` et `002_create_personnel.sql` qui ne sont plus dans le dossier. Les fichiers actuels `001_create_personnel.sql` et `002_create_produit.sql` ont aussi été appliqués. Le suivi est donc partiellement historique.
3. La table `personnel` contient 5 comptes : les 3 comptes de démo + 2 comptes nominatifs (`Mandresy`, `Tiana`) avec le rôle `serveur` (id 3). Ces deux comptes proviennent vraisemblablement de tests d'inscription.
4. La base **ne contient aucune table** de commande, panier, réservation, paiement, livraison ou service : le schéma `conception.sql` n'a jamais été exécuté.

---

## 14. Sécurité

### 14.1 Ce qui est correctement fait

| Protections | Implémentation |
|---|---|
| **Hachage des mots de passe** | `password_hash(PASSWORD_DEFAULT)` (bcrypt) + `password_verify` |
| **CSRF** | jeton 32 octets en session, `hash_equals`, vérifié sur register/login/logout/personnel/produit |
| **Sessions** | cookie `HttpOnly`, `SameSite=Lax`, `Secure` si HTTPS, `session_regenerate_id(true)` à la connexion |
| **Injection SQL** | 100 % de requêtes préparées (`prepare` + `execute` ou `bindValue`) ; aucune concaténation de valeurs utilisateur |
| **XSS** | `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` dans la majorité des vues |
| **Contrôle d'accès** | double contrôle : liens masqués côté HTML **et** vérification serveur |
| **Anti-lockout** | impossible de supprimer/désactiver le dernier admin |
| **Anti auto-suppression** | un admin ne peut pas supprimer son compte ni changer son rôle |
| **Messages d'erreur génériques** | login : ne révèle pas si l'email existe |
| **Codes HTTP corrects** | 400, 401, 403, 404, 409, 422, 201 |

### 14.2 Failles et fragilités restantes

1. **XSS stockée** dans `detailProduit.php` : aucune échappement de `nom`, `description`, `ingredients`, `image`, `categorie`, `sous_categorie`.
2. **XSS potentielle via `filterAction`** : `htmlspecialchars($filterAction)` est bien utilisé, mais la variable vient du contrôleur, donc risque faible.
3. **Inscription publique** contraire à RG021 : n'importe qui peut créer un compte `serveur`.
4. **Pas de limitation de tentatives** de connexion (brute force).
5. **Pas de politique de mot de passe** au-delà de la longueur (8–1024), pas de complexité.
6. **Pas de `session_destroy()`** au logout : `$_SESSION = []` + régénération suffit généralement, mais le fichier de session peut persister.
7. **Jeton CSRF non tourné à chaque requête** : un jeton volé reste valide toute la session.
8. **`HTTP_HOST` non validé** dans `appUrl()` : risque d'injection d'en-tête `Host` dans les redirections.
9. **`PUT`/`DELETE`** : le corps n'est pas parsé par PHP par défaut ; le CSRF peut être absent selon le client.
10. **Messages d'erreur en français, mais pas de journalisation** : aucune trace des tentatives suspectes.
11. **CORS** : non configuré ; les endpoints JSON sont accessibles depuis le même site uniquement par le cookie de session.
12. **Pas de HTTPS forcé** : `Secure` du cookie dépend de `$_SERVER['HTTPS']`, qui peut être absent derrière un proxy.
13. **Pas de protection contre le double envoi** des formulaires (pas de token « one-shot »).
14. **Fichier SQLite dans le dépôt** : contient des comptes et des hash ; à ne pas versionner en production (`/database.sqlite` est ignoré, pas `/database/app.sqlite`).

---

## 15. Front-end : CSS, SCSS, JavaScript, images

### 15.1 `public/css/bootstrap.min.css`

Ce fichier ne contient **pas** Bootstrap : il fait 47 octets et contient seulement le commentaire :

```css
/* Placez bootstrap.min.css ici (offline). */
```

C'est un **emplacement réservé** pour un Bootstrap hors-ligne. Aucune vue PHP ne le référence de toute façon : les vues utilisent des styles inline dans des balises `<style>`. Il faudra télécharger le vrai `bootstrap.min.css` (ou utiliser un CDN) et le lier dans les vues pour bénéficier du design.

### 15.2 Le design system SCSS (`public/styles/scss/`)

C'est un template admin Bootstrap 5 moderne, non compilé.

**`main.scss`** importe, dans l'ordre :

1. Fonctions Bootstrap : `@import "~bootstrap/scss/functions";`
2. Variables custom : `abstracts/_variables`, `_mixins`, `_utilities`.
3. Variables et cartes Bootstrap : `variables`, `variables-dark`, `maps`, `mixins`, `utilities`.
4. Icônes : `bootstrap-icons`.
5. Composants Bootstrap sélectifs (root, reboot, type, grid, tables, forms, buttons, etc.).
6. Composants custom : layout, cards, buttons, forms, tables, navigation, modals, charts, icons, hamburger, header-buttons, toggle-switches.
7. Pages : dashboard, login, errors, users, products, orders, reports, messages, calendar, files, analytics, settings, security, help, elements.
8. Thèmes : dark, light.
9. Utilitaires.

> Remarque : `abstracts/utilities` est importé **deux fois** (étape 2 et étape 9). Sass peut donc dupliquer certaines règles dans le CSS compilé. Un seul import suffit.

**`abstracts/_variables.scss`** définit le design system :

| Élément | Valeur |
|---|---|
| Primaire | `#6366f1` (indigo) |
| Secondaire | `#64748b` (slate) |
| Succès | `#10b981` (émeraude) |
| Info | `#06b6d4` (cyan) |
| Warning | `#f59e0b` (ambre) |
| Danger | `#ef4444` (rouge) |
| Police | Inter, puis polices système |
| Rayon | `0.75rem` (12 px) |
| Sidebar | 280 px (mini 70 px) |
| Header | 70 px |
| Transitions | `cubic-bezier(0.4, 0, 0.2, 1)` |
| Z-index | dropdown 1000 → toast 1080 |

Il définit aussi des variables CSS runtime (`:root { --sidebar-width: ...; }`) et des maps d'espacement (`$spacers`).

**Arborescence SCSS :**

| Dossier | Fichiers | Contenu |
|---|---|---|
| `abstracts/` | `_variables`, `_mixins`, `_utilities` | fondations réutilisables |
| `layout/` | `_header`, `_sidebar`, `_main`, `_footer` | structure de page |
| `components/` | `_buttons`, `_cards`, `_forms`, `_tables`, `_navigation`, `_modals`, `_charts`, `_icons`, `_hamburger`, `_header-buttons`, `_toggle-switches`, `_sidebar` | composants UI |
| `pages/` | `_dashboard`, `_login`, `_errors`, `_users`, `_products`, `_orders`, `_reports`, `_messages`, `_calendar`, `_files`, `_analytics`, `_settings`, `_security`, `_help`, `_elements` | styles par écran |
| `themes/` | `_light`, `_dark` | thème clair/sombre |

**Pourquoi ce n'est pas utilisé ?** Les imports `~bootstrap/...` sont de la syntaxe **webpack/sass-loader**. Il n'y a ni `package.json`, ni `node_modules`, ni script de build. Aucun fichier `.css` compilé n'est présent dans `public/styles/`. Le SCSS est donc une maquette de design, pas un asset actif.

**Syntaxes SCSS visibles :**

- `$variable: valeur;` : variable Sass.
- `$map: (cle: valeur, ...)` : map.
- `@import "chemin";` : inclusion (ancienne syntaxe Sass ; `@use` est désormais recommandé).
- `#{$variable}` : interpolation (ex. `--sidebar-width: #{$sidebar-width};`).
- `&:hover` : sélecteur parent (nesting).
- `@mixin` / `@include` : fonctions de style réutilisables.
- `:root { --var: ...; }` : variables CSS natives, modifiables en JS.

### 15.3 `public/scripts/` — le template JavaScript admin

**Point crucial : ce dossier est un template de démonstration, non branché sur les vues PHP.**

- `main.js` (608 lignes) est un module ES6 qui :
  - importe Bootstrap (`Collapse`, `Dropdown`, `Modal`, `Offcanvas`, `Popover`, `Tab`, `Toast`, `Tooltip`), Alpine.js, et les modules internes ;
  - importe `../styles/scss/main.scss` (nécessite un bundler) ;
  - définit la classe `AdminApp` : initialisation, gestion du thème, notifications, sidebar, icônes, composants Bootstrap, chargement paresseux des scripts par page (`document.body.dataset.page`), raccourcis clavier (Ctrl/Cmd+K), plein écran, Alpine ;
  - expose `window.AdminApp` et `window.IconManager`.
- `utils/theme-manager.js` : lit/écrit `localStorage.theme`, applique `data-bs-theme` sur `<html>`, écoute `prefers-color-scheme`, affiche/masque les icônes clair/sombre.
- `utils/notifications.js` : toasts Bootstrap + SweetAlert2 (`Swal`), confirmations, prompts, alertes, chargement, progression, notifications navigateur, sons.
- `utils/icon-manager.js` : abstraction d'icônes avec deux fournisseurs : Bootstrap Icons (classes CSS) et Lucide (SVG, import optionnel). API `get`, `create`, `replaceIcon`, `preloadIcons`, `switchProvider`.
- `components/` : 15 modules Alpine.js / Chart.js / ApexCharts :
  - `dashboard.js` : `DashboardManager`, graphiques Chart.js, mises à jour temps réel simulées ;
  - `products.js` : `productTable` (recherche, tri, pagination, modales) ;
  - `orders.js` : `orderTable` ;
  - `users.js` : `userTable` + ApexCharts ;
  - `analytics.js`, `calendar.js`, `files.js`, `forms.js`, `help.js`, `messages.js`, `reports.js`, `security.js`, `settings.js`, `elements.js` : composants Alpine par page ;
  - `sidebar.js` : `SidebarManager` (réduction desktop, overlay mobile).

**Pourquoi ça ne marche pas tel quel ?**

- Les imports `import ... from 'bootstrap'`, `'alpinejs'`, `'sweetalert2'`, `'apexcharts'`, `'lucide'` exigent `node_modules` et un bundler (Vite/webpack).
- Aucun `package.json` n'est fourni.
- Les vues PHP ne chargent ni `main.js` ni Bootstrap JS.
- Aucune page PHP n'a d'attribut `data-page`, donc `initPageComponents()` ne ferait rien.

### 15.4 `public/js/validation-ajax.js` — script legacy

Ce script :

- attend un formulaire `#registerForm` (inexistant : la vue utilise `<form>` sans id) ;
- envoie un `POST` vers `/api/validate/register` (route inexistante) ;
- affiche des classes Bootstrap `is-invalid`, `is-valid`, `alert-*` (Bootstrap CSS non chargé) ;
- gère des champs `nom`, `telephone` qui n'existent pas dans le formulaire d'inscription actuel.

C'est un vestige du squelette « validation AJAX » mentionné dans le README. Il est **totalement inactif**.

### 15.5 Images et icônes (`public/assets/`)

| Fichier | Rôle |
|---|---|
| `images/logo.svg` | logo vectoriel |
| `images/avatar-placeholder.svg` | avatar par défaut |
| `images/product-placeholder.svg` | image produit par défaut |
| `icons/favicon.svg`, `favicon.png` | favicon |
| `icons/icon-192.png`, `icon-512.png` | icônes PWA (manifest absent) |

Aucune vue PHP ne les référence. Ils sont prêts pour le design final.

---

## 16. Scénarios fonctionnels de bout en bout

### 16.1 Inscription

```
GET /register
  → AuthController::showRegister
  → génère/reprend le jeton CSRF
  → rend auth/register.php

POST /register (prenom, email, password, confirm_password, csrf_token)
  → AuthController::postRegister
  → verifyCsrf
  → Validator::validateRegister
      ├─ erreurs → réaffiche le formulaire avec valeurs + messages
      └─ OK → PersonnelService::register
                ├─ roleId('serveur')
                ├─ statusId('actif')
                └─ INSERT personnel (mot de passe haché)
  → rend auth/login.php avec message de succès
```

### 16.2 Connexion

```
POST /login (email, password, csrf_token)
  → AuthController::postLogin
  → PersonnelService::authenticate
      ├─ findByEmail
      ├─ statut === 'actif'
      └─ password_verify
  ├─ échec → 401 + message générique
  └─ succès → session_regenerate_id + $_SESSION[personnel_id, role, csrf_token]
              → redirectTo(firstPageForRole(role))
```

### 16.3 Accès à une page protégée

```
GET /stock
  → BackOfficeController::stock
  → renderPage('Gestion du stock', 'stock', ...)
  → AuthorizationService::requireHtmlRole(['admin','inventoriste'])
      ├─ pas de session → redirectTo('/login')
      ├─ compte inactif → considéré non connecté → /login
      ├─ mauvais rôle → 403 + errors/forbidden.php + exit
      └─ OK → retourne $personnel
  → ProduitModel::all()
  → rend back-office/page.php (tableau)
```

### 16.4 Recherche et filtres

```
GET /accueil/filtre?produit=café&categorie=1&sous_categorie=2&page=1
  → ProduitController::filtre
  → ProduitModel::paginate(1, 5, 'café', 1, 2)
      → SELECT ... LEFT JOIN ...
        WHERE LOWER(TRIM(p.nom)) LIKE '%café%'
          AND c.id = 1 AND sc.id = 2
        ORDER BY p.id DESC LIMIT 5 OFFSET 0
  → ProduitModel::countPaginated(...)
  → CategorieModel::all(), SousCategorieModel::all()
  → rend accueil.php avec filtres conservés et pagination
```

### 16.5 Modification d'un produit (théorique, buguée)

```
GET /produit/modifier/3
  → BackOfficeController::renderProduitForm(3)
  → requireHtmlRole(['admin','inventoriste'])
  → ProduitModel::find(3)
  → rend produitModif.php

POST /produit/modifier/3
  → BackOfficeController::updateProduit(3)
  → requireHtmlRole
  → ProduitModel::find(3)
  → lecture + validation
  → ProduitModel::update(3, ...)
  → self::renderProduitForm(...)  ← 🐞 erreur fatale PHP 8
```

**Correctif** :

```php
// Option A : rendre la méthode statique
public static function renderProduitForm($id, array $values = [], array $errors = [], $success = '')
// et remplacer l'appel éventuel $this->renderProduitForm par self::renderProduitForm

// Option B : instancier
(new self())->renderProduitForm($id, [], [], '...');
```

### 16.6 API personnel

```
GET /api/personnel
  → PersonnelController::index
  → AuthorizationService::requireApiRole(['admin'])
      ├─ non connecté → 401 JSON
      ├─ rôle ≠ admin → 403 JSON
      └─ OK → PersonnelModel::all()
  → Flight::json(['personnel' => [...]])
```

Pour les écritures, ajouter `csrf_token` au corps de la requête.

---

## 17. Installation et lancement

### 17.1 Prérequis

- PHP ≥ 8.1 avec extensions `pdo_sqlite`, `mbstring` (utilisée par `mb_strlen`).
- Composer.
- Un terminal.

### 17.2 Installation

```bash
# 1. Dépendances PHP
composer install

# 2. Créer les tables
php database/migrate.php

# 3. Créer les rôles, statuts et comptes de démo
php database/seed.php

# 4. Créer le catalogue de démonstration
php database/seed_produit.php

# 5. Lancer le serveur
php -S localhost:8000 -t public
# ou
bash deploy.sh
```

Puis ouvrir `http://localhost:8000/` → redirection vers `/accueil`.

### 17.3 Comptes de démonstration

| Email | Mot de passe | Rôle | Page d'accueil |
|---|---|---|---|
| `admin@example.test` | `123` | admin | `/dashboard` |
| `inventoriste@example.test` | `123` | inventoriste | `/stock` |
| `serveur@example.test` | `123` | serveur | `/paie` |

> Le mot de passe `123` est créé directement par le seed, court volontairement pour la démo. L'application refuse un mot de passe de moins de 8 caractères à l'inscription et à la modification.

### 17.4 Avec XAMPP/Apache

1. Placer le projet dans `htdocs/`.
2. Accéder à `http://localhost/Antsaly-Coffee-Shop/public/`.
3. `APP_BASE_URL` détecte automatiquement `/Antsaly-Coffee-Shop/public`.
4. Vérifier que `pdo_sqlite` est activé dans `php.ini`.

> Le fichier `public/.htaccess` réécrit déjà toutes les URLs vers `index.php`. Vérifiez que le module Apache `mod_rewrite` est activé et que `AllowOverride All` est autorisé pour le dossier (sinon les URLs « propres » renverront une 404). Le serveur intégré PHP, lui, les gère sans configuration.

### 17.5 Vérifier la base

```bash
php -r "..."   # ou sqlite3 database/app.sqlite
```

Dans SQLite :

```sql
.tables
.schema personnel
SELECT id, prenom, email FROM personnel;
.quit
```

---

## 18. Anomalies, incohérences et axes d'amélioration

### 18.1 Bugs bloquants

| # | Problème | Fichier / ligne | Impact | Correctif |
|---|---|---|---|---|
| 1 | `self::renderProduitForm()` sur une méthode non statique | `BackOfficeController.php:125,138` | Erreur fatale à chaque soumission du formulaire produit | rendre la méthode `static` ou instancier |
| 2 | `href=""` sur « Supprimer » un produit | `page.php:74` | Aucune suppression, simple rechargement | créer `POST /produit/supprimer/@id` + CSRF + confirmation |
| 3 | Lien `resetFilter` en dur `/accueil` | `accueil.php:72` | Casse si sous-dossier | utiliser `<?= $baseUrl ?>/accueil` |
| 4 | Lien `/login` en dur | `register.php:53` | Casse si sous-dossier | utiliser `$baseUrl` |
| 5 | `.htaccess` dépend de la config Apache | `public/.htaccess` | Si `mod_rewrite`/`AllowOverride` est désactivé, les URLs propres renvoient 404 | activer `mod_rewrite` ou utiliser le serveur PHP |

### 18.2 Incohérences fonctionnelles

| # | Constat | Détail |
|---|---|---|
| 1 | Inscription publique vs RG021 | n'importe qui devient `serveur` |
| 2 | `schema.sql` incomplet | ne crée pas les tables produit ; le README est trompeur |
| 3 | `conception.sql` non exécuté | le schéma complet (commandes, paniers, réservations) n'existe pas en base |
| 4 | Table `user` orpheline | migration `001_create_user.sql` absente, `UserService`/`UserRepository` inutilisés |
| 5 | `app/config/config.php` inutilisé | duplicate trompeur avec `app/config.php` |
| 6 | `.env` non chargé | pas de Dotenv, variables sans effet |
| 7 | Template front non compilé | SCSS/JS/ Bootstrap CSS sans build ni package.json |
| 8 | `validation-ajax.js` mort | formulaire et endpoint inexistants |
| 9 | Mot de passe démo `123` | incohérent avec la règle 8 caractères |
| 10 | API catalogue désactivée | code complet mais routes commentées |
| 11 | `detailProduit` sans 404 | affiche « introuvable » avec un code 200 |
| 12 | Pas de déduplication multi-catégories | un produit multi-catégories peut apparaître plusieurs fois dans la liste |

### 18.3 Améliorations recommandées (par priorité)

**Priorité 1 — rendre le projet cohérent et démontrable**

1. Corriger le bug `self::renderProduitForm`.
2. Implémenter la suppression d'un produit (route + CSRF + confirmation).
3. Brancher le design : compiler le SCSS (ajouter `package.json` + Vite/webpack) ou remplacer par Bootstrap CDN et charger `bootstrap.min.css`.
4. Nettoyer : supprimer ou brancher `UserService`, `UserRepository`, `validation-ajax.js`, `app/config/config.php`.
5. Mettre à jour le README (migrations réelles, compte, routes, statut des fonctionnalités).

**Priorité 2 — fonctionnalités du cahier des charges**

6. Panier + lignes de panier + paiement simulé.
7. Commandes + lignes + statuts (RG023).
8. Réservations : tables, créneaux, acompte, disponibilité.
9. Dashboard : CA, best sellers, flux horaire, employé le plus actif.
10. Gestion de paie : création de service, lignes, total, terminaison.
11. Gestion de livraison : lieux, prix, activation/désactivation.
12. Gestion du personnel : UI admin + embauche/renvoi.

**Priorité 3 — qualité et sécurité**

13. Échapper toutes les sorties (`htmlspecialchars`) dans `detailProduit`.
14. Rate limiting / verrouillage après N échecs de connexion.
15. Journalisation des actions sensibles.
16. Tests PHPUnit des services (authorization, validator, models avec PDO SQLite en mémoire).
17. Validation CSRF sur `PUT`/`DELETE` testée avec un vrai client.
18. `session_destroy()` complet au logout.
19. Forcer HTTPS et durcir le `.htaccess` (en-têtes de sécurité).
20. Ne pas versionner `database/app.sqlite` (données personnelles).

---

## 19. Mémo des syntaxes employées

Cette section explique **chaque syntaxe** rencontrée dans le projet, avec un exemple réel.

### 19.1 PHP — bases

| Syntaxe | Signification | Exemple du projet |
|---|---|---|
| `<?php ... ?>` | ouvre/ferme un bloc PHP | `public/index.php` |
| `<?= $x ?>` | raccourci de `<?php echo $x; ?>` | `<?= $escape($title) ?>` |
| `require_once` | inclut un fichier une seule fois | `require_once __DIR__ . '/routes.php';` |
| `__DIR__` | dossier du fichier courant | `dirname(__DIR__)` |
| `define('X', valeur)` | constante globale | `define('DB_PATH', ...)` |
| `$var` | variable (préfixe `$`) | `$produits` |
| `function nom() {}` | fonction | `function appUrl($path)` |
| `static function` | fonction de classe sans instance | `private static function model()` |
| `public` / `private` | visibilité | `public function all()` |
| `new Classe(...)` | instanciation | `new ProduitModel(Flight::db())` |
| `->` | accès à une propriété/méthode d'objet | `$this->pdo->prepare(...)` |
| `::` | accès statique | `Flight::db()` |
| `self::` | référence à la classe courante | `self::json([...])` |
| `??` | valeur par défaut si null/absent | `$data->prenom ?? ''` |
| `?:` | ternaire abrégé (si fauxy, prend la droite) | `$personnel['date_sortie'] ?: null` |
| `? :` | ternaire complet | `$page === 'stock' ? [...] : [...]` |
| `(int)`, `(string)` | cast de type | `(int)$id` |
| `.` | concaténation de chaînes | `'sqlite:' . DB_PATH` |
| `[]` | tableau littéral / accès index | `['admin', 'serveur']` |
| `=>` | association clé → valeur | `['title' => $title]` |
| `foreach ($t as $k => $v)` | boucle | `foreach ($produits as $produit)` |
| `for ($i = 1; $i <= $n; $i++)` | boucle comptée | pagination |
| `if / elseif / else` | condition | partout |
| `switch / case / default` | aiguillage | `CatalogueController::model` |
| `return` | valeur de retour | `return $statement->fetchAll();` |
| `exit` | arrêt du script | `redirectTo` |
| `try / catch (Throwable $e)` | gestion d'erreur | `migrate.php` |
| `throw new RuntimeException(...)` | lever une exception | seeds |
| `array_merge` | fusion de tableaux | `array_merge([...], $extra)` |
| `array_filter` | filtre | pagination |
| `in_array($x, $arr, true)` | recherche stricte | `AuthorizationService` |
| `empty($x)` | vrai si null/0/''/[] | `empty($_SESSION['personnel_id'])` |
| `isset($x)` | vrai si défini et non null | `isset($_SESSION['csrf_token'])` |
| `is_string`, `is_scalar` | tests de type | `BackOfficeController` |
| `trim`, `strtolower` | nettoyage | emails |
| `mb_strlen` | longueur UTF-8 | validation prénom |
| `strlen` | longueur en octets | validation email/password |
| `sprintf` / `printf` | formatage (SQL) | `printf('%06d', NEW.id)` |
| `number` | — | — |

### 19.2 PHP — fonctions spécifiques au projet

| Fonction | Rôle | Exemple |
|---|---|---|
| `getenv('DB_PATH')` | lit une variable d'environnement | `app/config.php` |
| `dirname($path)` | dossier parent | `dirname(__DIR__)` |
| `str_replace` | remplacement | normalisation `\` → `/` |
| `rtrim` | retire des caractères à droite | `rtrim($scriptDirectory, '/')` |
| `session_status()` | état de la session | `bootstrap.php` |
| `session_set_cookie_params` | options du cookie | `bootstrap.php` |
| `session_start()` | démarre la session | `bootstrap.php` |
| `session_regenerate_id(true)` | nouveau SID + suppression ancien | login/logout |
| `bin2hex(random_bytes(32))` | jeton aléatoire | CSRF |
| `hash_equals` | comparaison à temps constant | CSRF |
| `password_hash($p, PASSWORD_DEFAULT)` | hache un mot de passe | services |
| `password_verify($p, $hash)` | vérifie un mot de passe | `PersonnelService` |
| `filter_var($x, FILTER_VALIDATE_EMAIL)` | valide un email | `Validator` |
| `filter_var($x, FILTER_VALIDATE_INT)` | valide un entier | prix, stock, ids |
| `htmlspecialchars($s, ENT_QUOTES, 'UTF-8')` | échappe le HTML | vues |
| `http_response_code($code)` | fixe le code HTTP | contrôleurs |
| `header('Location: ...', true, 303)` | redirection | `redirectTo` |
| `http_build_query($arr)` | query string | pagination |
| `DateTime::createFromFormat('!Y-m-d', $s)` | parse une date stricte | `PersonnelController` |
| `ceil($n)` | arrondi supérieur | nombre de pages |
| `max(1, $n)` | borne minimale | numéro de page |
| `null` | absence de valeur | `date_sortie` |
| `PDO::PARAM_INT` / `PDO::PARAM_STR` | types de liaison | `bindValue` |

### 19.3 FlightPHP — API utilisée

| Syntaxe | Signification |
|---|---|
| `Flight::route('GET /url', $callback)` | déclare une route |
| `@param` dans l'URL | paramètre dynamique passé en argument |
| `['Classe', 'methode']` | callback de contrôleur |
| `Flight::render('vue', $data)` | rend une vue PHP |
| `Flight::json($data)` | réponse JSON |
| `Flight::request()` | objet requête |
| `Flight::request()->data` | corps de requête (POST) |
| `Flight::request()->query` | paramètres d'URL |
| `Flight::db()` | accès au service enregistré `db` |
| `Flight::register('nom', 'Classe', $params)` | enregistre un service partagé |
| `Flight::set('clé', $valeur)` | configure Flight |
| `Flight::start()` | lance le dispatch |
| `->data->getData()` | récupère toutes les données sous forme de tableau |

### 19.4 SQL — syntaxes utilisées

| Syntaxe | Signification |
|---|---|
| `CREATE TABLE` | crée une table |
| `CREATE TABLE IF NOT EXISTS` | ne échoue pas si la table existe |
| `INTEGER PRIMARY KEY AUTOINCREMENT` | clé primaire auto-incrémentée |
| `TEXT NOT NULL` | chaîne obligatoire |
| `UNIQUE` | interdit les doublons |
| `CHECK (condition)` | contrainte de validation |
| `REFERENCES table(colonne)` | clé étrangère |
| `ON DELETE CASCADE` | supprime les enfants avec le parent |
| `DEFAULT (expression)` | valeur par défaut |
| `COLLATE NOCASE` | comparaison insensible à la casse |
| `CREATE INDEX` | index |
| `CREATE UNIQUE INDEX` | index unique |
| `WHERE` + index partiel | filtre d'unicité conditionnel (conception) |
| `SELECT ... FROM ... JOIN ... ON ...` | jointure |
| `LEFT JOIN` | jointure conservant la table de gauche |
| `INNER JOIN` (écrit `JOIN`) | jointure stricte |
| `WHERE 1=1` | base pour ajouter des `AND` |
| `LOWER()`, `TRIM()` | minuscules / nettoyage |
| `LIKE '%...%'` | recherche « contient » |
| `ORDER BY ... DESC` | tri décroissant |
| `LIMIT` / `OFFSET` | pagination |
| `COUNT(*)`, `COUNT(DISTINCT ...)` | comptage |
| `GROUP BY` | regroupement |
| `SUM()` | somme |
| `UNION ALL` | concatène des résultats |
| `INSERT INTO ... VALUES (...)` | insertion |
| `INSERT OR IGNORE` | insertion sans erreur si doublon |
| `INSERT ... SELECT ... WHERE NOT EXISTS` | insertion conditionnelle |
| `UPDATE ... SET ... WHERE ...` | mise à jour |
| `DELETE FROM ... WHERE ...` | suppression |
| `BEGIN` / `COMMIT` / `ROLLBACK` (PDO) | transaction |
| `PRAGMA foreign_keys = ON` | active les FK SQLite |
| `date('now','localtime')` | date locale |
| `datetime('now','localtime')` | date+heure locales |
| `strftime('%H:%M','now','localtime')` | heure formatée |
| `CREATE TRIGGER ... AFTER INSERT ... BEGIN ... END` | trigger |
| `CREATE VIEW ... AS SELECT ...` | vue |
| `COALESCE(x, y)` | première valeur non nulle |
| `CASE WHEN ... THEN ... ELSE ... END` | condition SQL |
| `EXISTS (SELECT 1 ...)` | test d'existence |
| `printf('%06d', n)` | format `000123` |
| `\|\|` | concaténation SQL |

### 19.5 PDO — syntaxes utilisées

| Syntaxe | Signification |
|---|---|
| `new PDO($dsn, $user, $pass, $options)` | connexion |
| `$pdo->prepare($sql)` | prépare une requête |
| `$stmt->execute([$a, $b])` | exécute avec paramètres |
| `$stmt->bindValue(':x', $v, PDO::PARAM_INT)` | lie une valeur typée |
| `$stmt->fetch()` | une ligne |
| `$stmt->fetchAll()` | toutes les lignes |
| `$stmt->fetchColumn()` | première colonne de la première ligne |
| `$pdo->query($sql)` | requête simple sans paramètres |
| `$pdo->exec($sql)` | exécute sans résultat |
| `$pdo->lastInsertId()` | dernier id inséré |
| `$stmt->rowCount()` | nombre de lignes affectées |
| `$pdo->beginTransaction()` / `commit()` / `rollBack()` | transaction |
| `PDO::ATTR_ERRMODE` | mode d'erreur |
| `PDO::ERRMODE_EXCEPTION` | erreurs → exceptions |
| `PDO::ATTR_DEFAULT_FETCH_MODE` | mode de récupération |
| `PDO::FETCH_ASSOC` | tableaux associatifs |

### 19.6 HTML + PHP dans les vues

| Syntaxe | Signification |
|---|---|
| `<?php if (...): ?> ... <?php endif; ?>` | condition alternative |
| `<?php foreach (...): ?> ... <?php endforeach; ?>` | boucle alternative |
| `<?= ... ?>` | affichage |
| `htmlspecialchars($x, ENT_QUOTES, 'UTF-8')` | échappement |
| `role="alert"` / `role="status"` | accessibilité |
| `required`, `minlength`, `maxlength`, `type="email"` | validation navigateur |
| `method="post"` / `method="get"` | méthode d'envoi |
| `action="<?= $baseUrl ?>/..."` | URL de soumission |
| `<input type="hidden">` | champ invisible (CSRF) |
| `selected` | option présélectionnée |
| `confirm('...')` | confirmation JS |
| `colspan="3"` | fusion de cellules |
| `autocomplete="username"` | aide au remplissage |

### 19.7 JavaScript — syntaxes utilisées

| Syntaxe | Signification |
|---|---|
| `import { X } from 'module'` | import ES6 |
| `export class X` | export de classe |
| `export default app` | export par défaut |
| `class X { constructor() {} }` | classe |
| `new X()` | instanciation |
| `const` / `let` | variables |
| `() => {}` | fonction fléchée |
| `async` / `await` | asynchrone |
| `fetch(url, options)` | requête HTTP |
| `new FormData(form)` | récupère les champs |
| `res.json()` | parse la réponse JSON |
| `document.querySelector('#id')` | sélection DOM |
| `document.querySelectorAll('.classe')` | sélection multiple |
| `addEventListener('event', fn)` | écouteur |
| `DOMContentLoaded` | DOM prêt |
| `classList.add/remove` | classes CSS |
| `localStorage.getItem/setItem` | stockage local |
| `window.matchMedia('(prefers-color-scheme: dark)')` | préférence système |
| `template literal` `` `...${x}` `` | interpolation de chaînes |
| `Object.keys(obj)` | clés d'objet |
| `forEach` | boucle |
| `Array.prototype.filter` | filtre |
| `setTimeout(fn, ms)` | différé |
| `setInterval(fn, ms)` | répété |
| `try/catch` | gestion d'erreur |
| `Promise.all` (non utilisé ici) | parallélisme |

### 19.8 Shell / configuration

| Syntaxe | Signification |
|---|---|
| `php -S localhost:8000 -t public` | serveur intégré, docroot public |
| `php database/migrate.php` | exécute les migrations |
| `composer install` | installe les dépendances |
| `#!/bin/bash` (implicite) | script shell |
| JSON `{ "clé": valeur }` | configuration |
| `.gitignore` / `vendor/` | motif d'exclusion |

---

## 20. Glossaire

| Terme | Définition |
|---|---|
| **MVC** | Modèle-Vue-Contrôleur : séparation données / affichage / logique |
| **Front controller** | un seul fichier PHP reçoit toutes les requêtes (`public/index.php`) |
| **Route** | association méthode HTTP + URL → code |
| **Middleware** | code exécuté avant/après une route (non utilisé ici) |
| **PDO** | PHP Data Objects : couche d'accès aux bases |
| **Requête préparée** | requête SQL paramétrée, protège de l'injection |
| **Transaction** | groupe d'opérations tout-ou-rien |
| **Clé étrangère** | colonne qui référence la clé primaire d'une autre table |
| **Cascade** | suppression automatique des lignes liées |
| **Index** | structure accélérant les recherches |
| **Vue SQL** | requête enregistrée réutilisable |
| **Trigger** | code SQL exécuté automatiquement sur insert/update/delete |
| **CSRF** | falsification de requête inter-sites |
| **XSS** | injection de script dans une page |
| **Hash** | empreinte irréversible d'un mot de passe |
| **bcrypt** | algorithme de hachage lent, adapté aux mots de passe |
| **Session** | stockage serveur associé à un cookie |
| **RBAC** | contrôle d'accès basé sur les rôles |
| **Singleton** | instance unique partagée (le PDO) |
| **Injection de dépendance** | passer un objet (PDO) au constructeur |
| **Autoload** | chargement automatique des classes |
| **API REST** | endpoints JSON GET/POST/PUT/DELETE |
| **SCSS/Sass** | langage de styles compilé en CSS |
| **Bundler** | outil qui compile JS/SCSS (Vite, webpack) |
| **PDO SQLite** | pilote PDO pour la base fichier SQLite |
| **AUTOINCREMENT** | identifiant qui ne réutilise jamais une valeur |
| **COLLATE NOCASE** | comparaison de texte insensible à la casse |
| **Placeholder** | page ou fonction non encore reliée aux données |

---

## Conclusion

Le projet **Antsaly** possède une base MVC propre et lisible :

- un point d'entrée unique,
- un routeur central,
- des contrôleurs séparés par domaine,
- des modèles qui centralisent le SQL,
- des services pour l'autorisation et la validation,
- des vues PHP simples,
- une base SQLite avec migrations et seeds.

Les fondations **authentification, rôles, CSRF, sécurité SQL** sont solides et bien supérieures à un simple prototype. En revanche, une grande partie du cahier des charges (panier, commandes, réservations, paiement, dashboard, paie) est **modélisée en SQL** mais **pas encore branchée** à l'application. Le front-end Bootstrap/SCSS/JS est un template complet mais **non compilé ni relié**.

Les trois priorités pour finaliser le projet sont :

1. **Corriger les bugs bloquants** (édition produit, suppression, liens en dur).
2. **Brancher le design** (compiler le SCSS ou utiliser Bootstrap CDN).
3. **Implémenter les fonctionnalités métier** en suivant `conception.sql`, qui contient déjà la modélisation, les triggers et les vues nécessaires.

Ce document peut servir de support de révision : chaque fichier, chaque méthode, chaque requête SQL et chaque syntaxe y sont expliqués avec leur rôle dans l'application.
