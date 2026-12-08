<?php
class ProduitController {
  private static function model() {
    return new ProduitModel(Flight::db());
  }

  public static function accueil() {
    $model = self::model();
    $produits = $model->all();

    Flight::render('accueil', [
      'baseUrl' => APP_BASE_URL,
      'produits' => $produits,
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