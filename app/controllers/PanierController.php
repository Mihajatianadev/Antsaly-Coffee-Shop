<?php
class PanierController {
  private static function model() {
    return new PanierModel(Flight::db());
  }

  private static function jeton() {
    if (empty($_SESSION['panier_jeton'])) {
      $_SESSION['panier_jeton'] = bin2hex(random_bytes(32));
    }

    return (string)$_SESSION['panier_jeton'];
  }

  private static function panierId($model) {
    $panier = $model->getOrCreate(self::jeton());

    return (int)$panier['id'];
  }

  private static function input() {
    $data = Flight::request()->data;

    return [
      'produit_id' => (int)($data->produit_id ?? 0),
      'quantite' => (int)($data->quantite ?? 0),
      'csrf_token' => (string)($data->csrf_token ?? ''),
    ];
  }

  private static function normaliserLigne($ligne) {
    if (!$ligne) {
      return null;
    }

    return [
      'produit_id' => (int)$ligne['produit_id'],
      'nom' => (string)$ligne['nom'],
      'quantite' => (int)$ligne['quantite'],
      'prix' => (int)$ligne['prix'],
      'stock_actuel' => (int)$ligne['stock_actuel'],
      'sous_total' => (int)$ligne['sous_total'],
    ];
  }

  private static function repondre($model, $panierId, $produitId, $message, $code = 200) {
    $ligne = $produitId > 0 ? self::normaliserLigne($model->ligne($panierId, $produitId)) : null;

    Flight::json([
      'ok' => true,
      'message' => $message,
      'panierCount' => $model->compter($panierId),
      'total' => $model->total($panierId),
      'ligne' => $ligne,
    ], $code);
  }

  private static function erreur($message, $code) {
    Flight::json([
      'ok' => false,
      'message' => $message,
    ], $code);
  }

  private static function verifierCsrf($token) {
    if (AuthController::verifyCsrf($token)) {
      return true;
    }

    self::erreur('Session expirée. Rechargez la page puis réessayez.', 403);

    return false;
  }

  public static function page() {
    $model = self::model();
    $panierId = self::panierId($model);

    if ($model->statut($panierId) === 'valide') {
      redirectTo('/panier/telephone');
    }

    $lignes = array_map(
      [self::class, 'normaliserLigne'],
      $model->lignes($panierId)
    );

    Flight::render('panier', [
      'baseUrl' => APP_BASE_URL,
      'csrfToken' => AuthController::csrfToken(),
      'panierCount' => $model->compter($panierId),
      'lignes' => $lignes,
      'total' => $model->total($panierId),
    ]);
  }

  public static function valider() {
    $data = Flight::request()->data;
    if (!self::verifierCsrf((string)($data->csrf_token ?? ''))) return;

    $model = self::model();
    $panierId = self::panierId($model);
    if ($model->statut($panierId) === 'valide') {
      redirectTo('/panier/telephone');
    }
    if (!$model->valider($panierId)) {
      Flight::halt(422, 'Le panier est vide ou ne peut pas être validé.');
    }
    redirectTo('/panier/telephone');
  }

  public static function telephone() {
    $model = self::model();
    $panierId = self::panierId($model);
    if ($model->statut($panierId) !== 'valide') redirectTo('/panier');

    Flight::render('panier-telephone', [
      'baseUrl' => APP_BASE_URL,
      'csrfToken' => AuthController::csrfToken(),
      'total' => $model->total($panierId),
      'erreur' => $_SESSION['commande_erreur'] ?? '',
    ]);
    unset($_SESSION['commande_erreur']);
  }

  public static function confirmerCommande() {
    $data = Flight::request()->data;
    if (!self::verifierCsrf((string)($data->csrf_token ?? ''))) return;

    $telephone = trim((string)($data->telephone ?? ''));
    $telephoneCompact = preg_replace('/[ .()\-]/', '', $telephone);
    if (!preg_match('/^\+?[0-9]{7,15}$/', $telephoneCompact)) {
      $_SESSION['commande_erreur'] = 'Veuillez saisir un numéro de téléphone valide.';
      redirectTo('/panier/telephone');
    }

    $model = self::model();
    $panierId = self::panierId($model);
    try {
      $commandeId = $model->creerCommande($panierId, $telephoneCompact);
    } catch (DomainException $e) {
      $_SESSION['commande_erreur'] = $e->getMessage();
      redirectTo('/panier/telephone');
    }

    // Garder l'ancien panier comme historique valide et démarrer le suivant.
    $_SESSION['panier_jeton'] = bin2hex(random_bytes(32));

    Flight::render('commande-confirmee', [
      'baseUrl' => APP_BASE_URL,
      'commandeId' => $commandeId,
    ]);
  }

  public static function ajouter() {
    $input = self::input();
    if (!self::verifierCsrf($input['csrf_token'])) {
      return;
    }

    if ($input['produit_id'] <= 0) {
      self::erreur('Produit invalide.', 422);
      return;
    }

    if ($input['quantite'] <= 0) {
      self::erreur('La quantité doit être au moins de 1.', 422);
      return;
    }

    $model = self::model();
    $produit = $model->findProduit($input['produit_id']);
    if (!$produit) {
      self::erreur('Produit introuvable.', 404);
      return;
    }

    $stock = (int)$produit['stock_actuel'];
    if ($stock <= 0) {
      self::erreur('Ce produit est en rupture de stock.', 409);
      return;
    }

    $panierId = self::panierId($model);
    $existante = self::normaliserLigne($model->ligne($panierId, $input['produit_id']));
    $quantiteFinale = ($existante ? $existante['quantite'] : 0) + $input['quantite'];

    if ($quantiteFinale > $stock) {
      self::erreur(
        'Stock insuffisant : il reste ' . $stock . ' unité(s) disponible(s).',
        409
      );
      return;
    }

    $model->enregistrerQuantite($panierId, $input['produit_id'], $quantiteFinale);
    self::repondre($model, $panierId, $input['produit_id'], 'Produit ajouté au panier.');
  }

  public static function modifier() {
    $input = self::input();
    if (!self::verifierCsrf($input['csrf_token'])) {
      return;
    }

    if ($input['produit_id'] <= 0) {
      self::erreur('Produit invalide.', 422);
      return;
    }

    if ($input['quantite'] <= 0) {
      self::erreur('La quantité doit être au moins de 1.', 422);
      return;
    }

    $model = self::model();
    $panierId = self::panierId($model);
    $ligne = $model->ligne($panierId, $input['produit_id']);
    if (!$ligne) {
      self::erreur('Ce produit ne fait pas partie du panier.', 404);
      return;
    }

    $produit = $model->findProduit($input['produit_id']);
    if (!$produit) {
      self::erreur('Produit introuvable.', 404);
      return;
    }

    $stock = (int)$produit['stock_actuel'];
    if ($input['quantite'] > $stock) {
      self::erreur(
        'Stock insuffisant : il reste ' . $stock . ' unité(s) disponible(s).',
        409
      );
      return;
    }

    $model->enregistrerQuantite($panierId, $input['produit_id'], $input['quantite']);
    self::repondre($model, $panierId, $input['produit_id'], 'Quantité mise à jour.');
  }

  public static function supprimer() {
    $input = self::input();
    if (!self::verifierCsrf($input['csrf_token'])) {
      return;
    }

    if ($input['produit_id'] <= 0) {
      self::erreur('Produit invalide.', 422);
      return;
    }

    $model = self::model();
    $panierId = self::panierId($model);
    $model->supprimer($panierId, $input['produit_id']);

    self::repondre($model, $panierId, 0, 'Produit retiré du panier.');
  }

  public static function compter() {
    $model = self::model();
    $jeton = $_SESSION['panier_jeton'] ?? null;

    Flight::json([
      'ok' => true,
      'panierCount' => $jeton ? $model->compterParJeton($jeton) : 0,
    ]);
  }
}
