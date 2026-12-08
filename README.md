# Mini squelette FlightPHP MVC – Validation AJAX (PHP + Bootstrap)

## Objectif
- Formulaire d’inscription avec **validation AJAX** (endpoint JSON) + **soumission finale** (POST classique).
- **Une seule source de vérité** des règles de validation côté serveur (`app/services/Validator.php`).

## Prérequis
- PHP avec PDO SQLite
- Apache (XAMPP/WAMP/MAMP) ou le serveur intégré de PHP
- FlightPHP installé (recommandé via Composer)

## Installation Flight (option Composer)
1) Ouvrir un terminal dans le dossier du projet
2) Installer les dépendances :
```bash
composer install
```
> Si vous êtes offline, vous pouvez préparer le dossier `vendor/` une fois en ligne et le copier sur les PCs des étudiants.

## Base de données SQLite
La base locale est créée dans `database/app.sqlite` au premier lancement des scripts.
Son emplacement peut être remplacé en définissant la variable d’environnement `DB_PATH`.

Créer les tables du personnel et ajouter l’administrateur de démonstration :
```bash
php database/migrate.php
php database/seed.php
```

La migration est enregistrée dans `schema_migrations` et peut être relancée sans
réappliquer les migrations déjà exécutées. Le seed est également idempotent.
Les comptes de démonstration sont `admin@example.test`, 
`inventoriste@example.test` et `serveur@example.test`, tous avec le mot de passe
`123` uniquement en développement local.
Les inscriptions publiques reçoivent le rôle `serveur` et le statut `actif`.

Ouvrir la base depuis la racine du projet :
```bash
sqlite3 database/app.sqlite
```
Dans l’invite SQLite, utilisez `.tables` pour lister les tables et
`.schema personnel` pour afficher le schéma de la table du personnel. Tapez `.quit`
pour quitter.

## Inscription, connexion et gestion du personnel
- `GET /register`, `POST /register` : inscription par email.
- `GET /login`, `POST /login`, `POST /logout` : connexion et déconnexion.
- Après connexion, chaque rôle est redirigé vers sa page autorisée :
  `admin -> /dashboard`, `inventoriste -> /stock`, `serveur -> /paie`.
- `GET /dashboard`, `/reservations` et `/commandes` : réservés aux administrateurs.
- `GET /stock` : administrateurs et inventoristes.
- `GET /paie` : administrateurs et serveurs.
- Les autorisations sont vérifiées côté serveur sur chaque route. Les liens du menu
  sont également filtrés selon le rôle connecté.
- `GET /api/personnel` et `GET /api/personnel/@id` : lecture réservée aux admins.
- `POST /api/personnel`, `PUT /api/personnel/@id`, `DELETE /api/personnel/@id` :
  création, modification et suppression réservées aux admins. Les requêtes
  d’écriture doivent inclure le `csrf_token` de la session.

## Lancement (XAMPP)
- Placez le projet dans `htdocs/` (ou équivalent).
- Accès : `http://localhost/flight-mvc-validation-skeleton/public/register`

## Notes pédagogiques
- La sécurité reste côté serveur : `POST /register` revalide toujours les données.
