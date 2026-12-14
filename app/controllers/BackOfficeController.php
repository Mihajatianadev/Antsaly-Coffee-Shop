<?php

class BackOfficeController
{
  private static function renderPage($title, $page, array $extra = [])
  {
    $personnel = AuthorizationService::requireHtmlRole(
      in_array($page, ['stock', 'corbeille'], true)
        ? ['admin', 'inventoriste']
        : ($page === 'mouvements-stock'
          ? ['admin', 'inventoriste']
        : ($page === 'paie'
          ? ['admin', 'serveur']
          : ['admin']))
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

  public static function corbeille()
  {
    $model = new ProduitModel(Flight::db());
    self::renderPage('Corbeille', 'corbeille', [
      'produitsSupprimes' => $model->deleted(),
    ]);
  }

  public static function supprimerProduit($id)
  {
    AuthorizationService::requireHtmlRole(['admin', 'inventoriste']);
    $data = Flight::request()->data;
    if (!AuthController::verifyCsrf($data->csrf_token ?? null)) {
      http_response_code(403);
      Flight::halt(403, 'Le formulaire a expiré. Rechargez la page puis réessayez.');
    }

    (new ProduitModel(Flight::db()))->delete((int)$id);
    redirectTo('/stock');
  }

  public static function restoreProduit($id)
  {
    AuthorizationService::requireHtmlRole(['admin', 'inventoriste']);
    $data = Flight::request()->data;
    if (!AuthController::verifyCsrf($data->csrf_token ?? null)) {
      http_response_code(403);
      Flight::halt(403, 'Le formulaire a expiré. Rechargez la page puis réessayez.');
    }

    (new ProduitModel(Flight::db()))->restore((int)$id);
    redirectTo('/corbeille');
  }

  public static function mouvementsStock()
  {
    $pdo = Flight::db();
    $disponible = self::tableExiste($pdo, 'mouvement_stock')
      && self::tableExiste($pdo, 'type_stock');
    $message = $_SESSION['mouvement_stock_message'] ?? '';
    unset($_SESSION['mouvement_stock_message']);

    self::renderPage('Mouvements de stock', 'mouvements-stock', [
      'mouvementsDisponibles' => $disponible,
      'mouvementMessage' => $message,
      'produits' => $disponible ? (new ProduitModel($pdo))->all() : [],
      'mouvements' => $disponible ? $pdo->query(
        'SELECT ms.id, ms.quantite, ms.date_mouvement, ts.type, p.nom AS produit
         FROM mouvement_stock ms
         JOIN type_stock ts ON ts.id = ms.type_stock_id
         JOIN produit p ON p.id = ms.produit_id
         ORDER BY ms.date_mouvement DESC, ms.id DESC'
      )->fetchAll() : [],
    ]);
  }

  public static function ajouterMouvementStock()
  {
    AuthorizationService::requireHtmlRole(['admin', 'inventoriste']);
    $data = Flight::request()->data;
    if (!AuthController::verifyCsrf($data->csrf_token ?? null)) {
      $_SESSION['mouvement_stock_message'] = 'Le formulaire a expiré. Rechargez la page puis réessayez.';
      redirectTo('/mouvements-stock');
    }

    $produitId = filter_var($data->produit_id ?? null, FILTER_VALIDATE_INT);
    $quantite = filter_var($data->quantite ?? null, FILTER_VALIDATE_INT);
    $type = (string)($data->type ?? '');
    if (!$produitId || !$quantite || $quantite < 1 || !in_array($type, ['entree', 'sortie'], true)) {
      $_SESSION['mouvement_stock_message'] = 'Choisissez un produit, un type de mouvement et une quantité valide.';
      redirectTo('/mouvements-stock');
    }

    $pdo = Flight::db();
    try {
      $pdo->beginTransaction();
      $statement = $pdo->prepare('SELECT stock_actuel FROM produit WHERE id = ?');
      $statement->execute([$produitId]);
      $stockActuel = $statement->fetchColumn();
      if ($stockActuel === false) {
        throw new DomainException('Produit introuvable.');
      }
      $stockActuel = (int)$stockActuel;
      if ($type === 'sortie' && $quantite > $stockActuel) {
        throw new DomainException('Stock insuffisant : il reste ' . $stockActuel . ' unité(s).');
      }

      $statement = $pdo->prepare('SELECT id FROM type_stock WHERE type = ? LIMIT 1');
      $statement->execute([$type]);
      $typeId = $statement->fetchColumn();
      if (!$typeId) {
        $statement = $pdo->prepare('INSERT INTO type_stock (type) VALUES (?)');
        $statement->execute([$type]);
        $typeId = $pdo->lastInsertId();
      }

      $nouveauStock = $type === 'entree' ? $stockActuel + $quantite : $stockActuel - $quantite;
      $statement = $pdo->prepare('UPDATE produit SET stock_actuel = ? WHERE id = ?');
      $statement->execute([$nouveauStock, $produitId]);
      $statement = $pdo->prepare(
        'INSERT INTO mouvement_stock (produit_id, type_stock_id, quantite) VALUES (?, ?, ?)'
      );
      $statement->execute([$produitId, (int)$typeId, $quantite]);
      $pdo->commit();
      $_SESSION['mouvement_stock_message'] = 'Le mouvement de stock a été enregistré.';
    } catch (DomainException $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      $_SESSION['mouvement_stock_message'] = $e->getMessage();
    } catch (Throwable $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      throw $e;
    }

    redirectTo('/mouvements-stock');
  }

  private static function tableExiste(PDO $pdo, $table)
  {
    $statement = $pdo->prepare("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = ?");
    $statement->execute([$table]);
    return (bool)$statement->fetchColumn();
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
