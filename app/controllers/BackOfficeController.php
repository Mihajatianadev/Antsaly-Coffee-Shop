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

  public function renderProduitForm($id, array $values = [], array $errors = [], $success = '')
  {
    AuthorizationService::requireHtmlRole(['admin', 'inventoriste']);
    $model = new ProduitModel(Flight::db());
    $produit = $model->find($id);

    if (!$produit) {
      http_response_code(404);
      $errors['_global'] = $errors['_global'] ?? 'Produit introuvable.';
    }

    Flight::render('back-office/produit/produitModif', [
      'baseUrl' => APP_BASE_URL,
      'produit' => $produit,
      'values' => $values ?: ($produit ?: []),
      'errors' => $errors,
      'success' => $success,
      'csrfToken' => AuthController::csrfToken(),
    ]);
  }

  public static function updateProduit($id)
  {
    AuthorizationService::requireHtmlRole(['admin', 'inventoriste']);

    $model = new ProduitModel(Flight::db());
    $produit = $model->find($id);
    if (!$produit) {
      http_response_code(404);
      Flight::render('back-office/produit/produitModif', [
        'baseUrl' => APP_BASE_URL,
        'produit' => null,
        'values' => [],
        'errors' => ['_global' => 'Produit introuvable.'],
        'success' => '',
        'csrfToken' => AuthController::csrfToken(),
      ]);
      return;
    }

    $data = Flight::request()->data;
    $values = [];
    foreach (['nom', 'description', 'ingredients', 'prix', 'image', 'stock_actuel'] as $field) {
      $value = $data->$field ?? '';
      $values[$field] = is_scalar($value) ? trim((string)$value) : '';
    }

    $errors = [];
    if (!AuthController::verifyCsrf($data->csrf_token ?? null)) {
      http_response_code(400);
      $errors['_global'] = 'Le formulaire a expiré. Veuillez réessayer.';
    }

    if ($values['nom'] === '') {
      $errors['nom'] = 'Le nom du produit est obligatoire.';
    }

    $prix = filter_var($values['prix'], FILTER_VALIDATE_INT);
    if ($prix === false || $prix < 0) {
      $errors['prix'] = 'Le prix doit être un entier positif ou nul.';
    }

    $stock = filter_var($values['stock_actuel'], FILTER_VALIDATE_INT);
    if ($stock === false || $stock < 0) {
      $errors['stock_actuel'] = 'Le stock doit être un entier positif ou nul.';
    }

    foreach (['description', 'ingredients', 'image'] as $field) {
      if (isset($data->$field) && !is_string($data->$field)) {
        $errors[$field] = 'Cette valeur doit être une chaîne de caractères.';
      }
    }

    if ($errors) {
      self::renderProduitForm($id, $values, $errors);
      return;
    }

    $model->update($id, [
      'nom' => $values['nom'],
      'description' => $values['description'] === '' ? null : $values['description'],
      'ingredients' => $values['ingredients'] === '' ? null : $values['ingredients'],
      'prix' => $prix,
      'image' => $values['image'] === '' ? null : $values['image'],
      'stock_actuel' => $stock,
    ]);

    self::renderProduitForm($id, [], [], 'Les modifications du produit ont été enregistrées.');
  }
}
