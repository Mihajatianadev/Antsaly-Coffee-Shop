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
    $pdo = Flight::db();
    $stats = self::commandesDisponibles($pdo)
      ? $pdo->query(
        "SELECT COUNT(*) AS nombre,
                COALESCE(SUM(total_produits), 0) AS chiffre_affaires,
                SUM(CASE WHEN date(date_commande) = date('now','localtime') THEN 1 ELSE 0 END) AS aujourd_hui,
                SUM(CASE WHEN statut = 'a_venir' THEN 1 ELSE 0 END) AS en_attente
         FROM commande"
      )->fetch()
      : ['nombre' => 0, 'chiffre_affaires' => 0, 'aujourd_hui' => 0, 'en_attente' => 0];
    $dernieresCommandes = self::commandesDisponibles($pdo) ? self::listerCommandes($pdo, 5) : [];

    self::renderPage('Tableau de bord', 'dashboard', [
      'statsCommandes' => $stats,
      'dernieresCommandes' => $dernieresCommandes,
      'commandesDisponibles' => self::commandesDisponibles($pdo),
    ]);
  }

  public static function reservations()
  {
    self::renderPage('Réservations', 'reservations');
  }

  public static function commandes()
  {
    $pdo = Flight::db();
    self::renderPage('Commandes', 'commandes', [
      'commandes' => self::commandesDisponibles($pdo) ? self::listerCommandes($pdo) : [],
      'commandesDisponibles' => self::commandesDisponibles($pdo),
    ]);
  }

  private static function commandesDisponibles(PDO $pdo)
  {
    $statement = $pdo->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'commande'");
    return (bool)$statement->fetchColumn();
  }

  private static function listerCommandes(PDO $pdo, $limite = null)
  {
    $sql = "SELECT c.id, c.date_commande, c.telephone_client, c.total_produits, c.statut,
                   (SELECT GROUP_CONCAT(p.nom || ' × ' || cl.quantite, ', ')
                    FROM commande_ligne cl JOIN produit p ON p.id = cl.produit_id
                    WHERE cl.commande_id = c.id) AS articles
            FROM commande c ORDER BY c.date_commande DESC, c.id DESC";
    if ($limite !== null) {
      $sql .= ' LIMIT ' . (int)$limite;
    }
    return $pdo->query($sql)->fetchAll();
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

  public static function renderProduitForm($id, array $values = [], array $errors = [], $success = '')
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
