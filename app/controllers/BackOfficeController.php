<?php

class BackOfficeController
{
  private static function renderPage($title, $page, array $extra = [])
  {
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
  }

  public static function dashboard()
  {
    self::renderPage('Tableau de bord', 'dashboard');
  }

  public static function reservations()
  {
    self::renderPage('Réservations', 'reservations');
  }

  public static function commandes()
  {
    self::renderPage('Commandes', 'commandes');
  }

  public static function stock()
  {
    $model = new ProduitModel(Flight::db());
    self::renderPage('Gestion du stock', 'stock', [
      'produits' => $model->all(),
    ]);
  }

  public static function paie()
  {
    self::renderPage('Gestion de la paie', 'paie');
  }
}
