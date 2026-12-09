<?php
class ProduitController {
  private static function model() {
    return new ProduitModel(Flight::db());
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
        'produits' => $produits,
        'totalPages' => $totalPages,
        'categories' => $categories,
        'sous_categories' => $sous_categories,
        'filters' => ['produit' => '', 'categorie' => '', 'sous_categorie' => ''],
        'filterAction' => '/accueil/filtre'
    ]);
  }

  public function filtre() {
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
      'produit' => $produit,
    ]);
  }

}
