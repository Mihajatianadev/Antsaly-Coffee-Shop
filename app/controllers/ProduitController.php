<?php
class ProduitController {
  private static function model() {
    return new ProduitModel(Flight::db());
  }

  private static function panierCount() {
    $jeton = $_SESSION['panier_jeton'] ?? null;
    if (!$jeton) {
      return 0;
    }

    $model = new PanierModel(Flight::db());

    return $model->compterParJeton($jeton);
  }

  public static function accueil() {
    $model = self::model();
    $page = max(1, (int) Flight::request()->query->page);
    $limit = 5;

    $produits = $model->paginate($page, $limit);
    $total = $model->countPaginated();
    $totalPages = (int)ceil($total / $limit);

    $categorieModel = new CategorieModel(Flight::db());
    $categories = $categorieModel->all();

    $sousCategorieModel = new SousCategorieModel(Flight::db());
    $sous_categories = $sousCategorieModel->all();
    
    Flight::render('accueil', [
        'baseUrl' => APP_BASE_URL,
        'csrfToken' => AuthController::csrfToken(),
        'panierCount' => self::panierCount(),
        'produits' => $produits,
        'totalPages' => $totalPages,
        'categories' => $categories,
        'sous_categories' => $sous_categories,
        'filters' => ['produit' => '', 'categorie' => '', 'sous_categorie' => ''],
        'filterAction' => '/accueil/filtre'
    ]);
  }

  public static function filtre() {
    $model = self::model();
    $page = max(1, (int) Flight::request()->query->page);
    $limit = 5;

    $produit = Flight::request()->query->produit ?? null;
    $categorie_id = Flight::request()->query->categorie ?? null;
    $sous_categorie_id = Flight::request()->query->sous_categorie ?? null;

    $produits = $model->paginate($page, $limit, $produit, $categorie_id, $sous_categorie_id);
    $total = $model->countPaginated($produit, $categorie_id, $sous_categorie_id);
    $totalPages = (int)ceil($total / $limit);

    $categorieModel = new CategorieModel(Flight::db());
    $categories = $categorieModel->all();

    $sousCategorieModel = new SousCategorieModel(Flight::db());
    $sous_categories = $sousCategorieModel->all();
    
    Flight::render('accueil', [
        'baseUrl' => APP_BASE_URL,
        'csrfToken' => AuthController::csrfToken(),
        'panierCount' => self::panierCount(),
        'produits' => $produits,
        'totalPages' => $totalPages,
        'categories' => $categories,
        'sous_categories' => $sous_categories,
        'filters' => [
          'produit' => $produit ?? '',
          'categorie' => $categorie_id ?? '',
          'sous_categorie' => $sous_categorie_id ?? '',
        ],
        'filterAction' => '/accueil/filtre'
    ]);
  }

  public static function detailProduit($id) {
    $model = self::model();
    $produit = $model->find($id);

    Flight::render('detailProduit', [
      'baseUrl' => APP_BASE_URL,
      'csrfToken' => AuthController::csrfToken(),
      'panierCount' => self::panierCount(),
      'produit' => $produit,
    ]);
  }

}
