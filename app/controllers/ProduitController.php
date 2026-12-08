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
    $total = $model->count();

    $totalPages = ceil($total / $limit);

    Flight::render('accueil', [
        'baseUrl' => APP_BASE_URL,
        'produits' => $produits,
        'totalPages' => $totalPages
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