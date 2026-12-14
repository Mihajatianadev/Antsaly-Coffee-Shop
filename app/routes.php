<?php
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/PersonnelController.php';
require_once __DIR__ . '/controllers/CatalogueController.php';
require_once __DIR__ . '/controllers/ProduitController.php';
require_once __DIR__ . '/controllers/PanierController.php';
require_once __DIR__ . '/services/AuthorizationService.php';
require_once __DIR__ . '/controllers/BackOfficeController.php';
require_once __DIR__ . '/models/PersonnelModel.php';
require_once __DIR__ . '/models/CategorieModel.php';
require_once __DIR__ . '/models/SousCategorieModel.php';
require_once __DIR__ . '/models/ProduitModel.php';
require_once __DIR__ . '/models/ProduitCategorieModel.php';
require_once __DIR__ . '/models/PanierModel.php';
require_once __DIR__ . '/services/PersonnelService.php';
require_once __DIR__ . '/services/Validator.php';

// Construit une URL absolue sur le même hôte et le même port que la requête
function appUrl($path)
{
  $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
  $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
  return $scheme . '://' . $host . APP_BASE_URL . $path;
}

// Redirection directe par en-tête HTTP, sans échappement des slashes
function redirectTo($path)
{
  header('Location: ' . appUrl($path), true, 303);
  exit;
}

Flight::route('GET /', function () {
  redirectTo('/accueil');
});
Flight::route('GET /register', ['AuthController', 'showRegister']);
Flight::route('POST /register', ['AuthController', 'postRegister']);
Flight::route('GET /login', ['AuthController', 'showLogin']);
Flight::route('POST /login', ['AuthController', 'postLogin']);
Flight::route('GET /login/mot-de-passe-oublie', ['AuthController', 'showForgotPassword']);
Flight::route('POST /login/mot-de-passe-oublie', ['AuthController', 'postForgotPasswordEmail']);
Flight::route('POST /login/nouveau-mot-de-passe', ['AuthController', 'postResetPassword']);
Flight::route('POST /logout', ['AuthController', 'logout']);

Flight::route('GET /admin', function () {
  redirectTo('/dashboard');
});
Flight::route('GET /dashboard', ['BackOfficeController', 'dashboard']);
Flight::route('GET /reservations', ['BackOfficeController', 'reservations']);
Flight::route('GET /commandes', ['BackOfficeController', 'commandes']);
Flight::route('GET /stock', ['BackOfficeController', 'stock']);
Flight::route('GET /inventaire', ['BackOfficeController', 'stock']);
Flight::route('GET /corbeille', ['BackOfficeController', 'corbeille']);
Flight::route('POST /produit/supprimer/@id', ['BackOfficeController', 'supprimerProduit']);
Flight::route('POST /produit/remettre/@id', ['BackOfficeController', 'restoreProduit']);
Flight::route('GET /mouvements-stock', ['BackOfficeController', 'mouvementsStock']);
Flight::route('POST /mouvements-stock/ajouter', ['BackOfficeController', 'ajouterMouvementStock']);
Flight::route('GET /paie', ['BackOfficeController', 'paie']);
Flight::route('GET /gestion-paie', ['BackOfficeController', 'paie']);

Flight::route('GET /api/personnel', ['PersonnelController', 'index']);
Flight::route('GET /api/personnel/@id', ['PersonnelController', 'show']);
Flight::route('POST /api/personnel', ['PersonnelController', 'create']);
Flight::route('PUT /api/personnel/@id', ['PersonnelController', 'update']);
Flight::route('DELETE /api/personnel/@id', ['PersonnelController', 'delete']);

// Flight::route('GET /api/catalogue/@resource', ['CatalogueController', 'index']);
// Flight::route('GET /api/catalogue/@resource/@id', ['CatalogueController', 'show']);
// Flight::route('POST /api/catalogue/@resource', ['CatalogueController', 'create']);
// Flight::route('PUT /api/catalogue/@resource/@id', ['CatalogueController', 'update']);
// Flight::route('DELETE /api/catalogue/@resource/@id', ['CatalogueController', 'delete']);

Flight::route('GET /accueil', ['ProduitController', 'accueil']);
Flight::route('GET /accueil/filtre', ['ProduitController', 'filtre']);
Flight::route('GET /produit/@id', ['ProduitController', 'detailProduit']);
Flight::route('GET /panier', ['PanierController', 'page']);
Flight::route('POST /panier/valider', ['PanierController', 'valider']);
Flight::route('GET /panier/telephone', ['PanierController', 'telephone']);
Flight::route('POST /panier/confirmer', ['PanierController', 'confirmerCommande']);
Flight::route('POST /panier/ajouter', ['PanierController', 'ajouter']);
Flight::route('POST /panier/modifier', ['PanierController', 'modifier']);
Flight::route('POST /panier/supprimer', ['PanierController', 'supprimer']);
Flight::route('GET /panier/compter', ['PanierController', 'compter']);

Flight::route('GET /produit/modifier/@id', ['BackOfficeController', 'renderProduitForm']);
Flight::route('POST /produit/modifier/@id', ['BackOfficeController', 'updateProduit']);
