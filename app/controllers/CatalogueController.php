<?php
class CatalogueController {
  private static function json(array $payload, $status = 200) {
    http_response_code((int)$status);
    Flight::json($payload);
  }

  private static function authorizeAdmin() {
    if (empty($_SESSION['personnel_id'])) {
      self::json(['error' => 'Authentification requise.'], 401);
      return false;
    }

    $personnel = new PersonnelModel(Flight::db());
    $current = $personnel->find((int)$_SESSION['personnel_id']);
    if (!$current || $current['role'] !== 'admin' || $current['statut'] !== 'actif') {
      self::json(['error' => 'Accès réservé à un administrateur actif.'], 403);
      return false;
    }

    return true;
  }

  private static function input() {
    return Flight::request()->data->getData();
  }

  private static function integerValue($value) {
    if (!is_int($value) && !is_string($value)) {
      return false;
    }

    return filter_var($value, FILTER_VALIDATE_INT);
  }

  private static function csrfIsValid(array $input) {
    if (AuthController::verifyCsrf($input['csrf_token'] ?? null)) {
      return true;
    }

    self::json(['error' => 'Jeton CSRF invalide.'], 400);
    return false;
  }

  private static function model($resource) {
    $pdo = Flight::db();

    switch ($resource) {
      case 'categorie':
        return new CategorieModel($pdo);
      case 'sous_categorie':
        return new SousCategorieModel($pdo);
      case 'produit':
        return new ProduitModel($pdo);
      case 'produit_categorie':
        return new ProduitCategorieModel($pdo);
      default:
        return null;
    }
  }

  private static function validate($resource, array $input, $model, $id = null) {
    $errors = [];

    if ($resource === 'categorie') {
      $nom = is_string($input['nom'] ?? null) ? trim($input['nom']) : '';
      if ($nom === '') {
        $errors['nom'] = 'Le nom est obligatoire.';
      } elseif ($model->nameExists($nom, $id)) {
        $errors['nom'] = 'Cette catégorie existe déjà.';
      }

      return ['errors' => $errors, 'values' => ['nom' => $nom]];
    }

    if ($resource === 'sous_categorie') {
      $categorieId = self::integerValue($input['categorie_id'] ?? null);
      $nom = is_string($input['nom'] ?? null) ? trim($input['nom']) : '';
      if ($categorieId === false || $categorieId < 1 || !$model->categoryExists($categorieId)) {
        $errors['categorie_id'] = 'Catégorie invalide.';
      }
      if ($nom === '') {
        $errors['nom'] = 'Le nom est obligatoire.';
      } elseif ($categorieId !== false && $categorieId > 0 &&
        $model->nameExists($categorieId, $nom, $id)) {
        $errors['nom'] = 'Cette sous-catégorie existe déjà dans cette catégorie.';
      }

      return [
        'errors' => $errors,
        'values' => [
          'categorie_id' => $categorieId === false ? 0 : (int)$categorieId,
          'nom' => $nom,
        ],
      ];
    }

    if ($resource === 'produit') {
      $nom = is_string($input['nom'] ?? null) ? trim($input['nom']) : '';
      $prix = self::integerValue($input['prix'] ?? null);
      $stock = self::integerValue($input['stock_actuel'] ?? 0);

      if ($nom === '') {
        $errors['nom'] = 'Le nom est obligatoire.';
      }
      if ($prix === false || $prix < 0) {
        $errors['prix'] = 'Le prix doit être un entier positif ou nul.';
      }
      if ($stock === false || $stock < 0) {
        $errors['stock_actuel'] = 'Le stock doit être un entier positif ou nul.';
      }

      $values = ['nom' => $nom];
      foreach (['description', 'ingredients', 'image'] as $field) {
        $value = $input[$field] ?? null;
        if ($value !== null && !is_string($value)) {
          $errors[$field] = 'Cette valeur doit être une chaîne de caractères.';
        }
        $values[$field] = !is_string($value) || trim($value) === ''
          ? null
          : trim($value);
      }
      $values['prix'] = $prix === false ? 0 : (int)$prix;
      $values['stock_actuel'] = $stock === false ? 0 : (int)$stock;

      return ['errors' => $errors, 'values' => $values];
    }

    $produitId = self::integerValue($input['produit_id'] ?? null);
    $categorieId = self::integerValue($input['categorie_id'] ?? null);
    $sousCategorieInput = $input['sous_categorie_id'] ?? null;
    $sousCategorieId = $sousCategorieInput === null || $sousCategorieInput === ''
      ? null
      : self::integerValue($sousCategorieInput);

    if ($produitId === false || $produitId < 1 || !$model->productExists($produitId)) {
      $errors['produit_id'] = 'Produit invalide.';
    }
    if ($categorieId === false || $categorieId < 1 || !$model->categoryExists($categorieId)) {
      $errors['categorie_id'] = 'Catégorie invalide.';
    }
    if ($sousCategorieId === false || ($sousCategorieId !== null && $sousCategorieId < 1)) {
      $errors['sous_categorie_id'] = 'Sous-catégorie invalide.';
    } elseif ($sousCategorieId !== null && $categorieId !== false && $categorieId > 0 &&
      !$model->subcategoryBelongsToCategory($sousCategorieId, $categorieId)) {
      $errors['sous_categorie_id'] = 'La sous-catégorie ne correspond pas à cette catégorie.';
    }

    return [
      'errors' => $errors,
      'values' => [
        'produit_id' => $produitId === false ? 0 : (int)$produitId,
        'categorie_id' => $categorieId === false ? 0 : (int)$categorieId,
        'sous_categorie_id' => $sousCategorieId === null || $sousCategorieId === false
          ? null
          : (int)$sousCategorieId,
      ],
    ];
  }

  public static function index($resource) {
    if (!self::authorizeAdmin()) {
      return;
    }
    $model = self::model($resource);
    if (!$model) {
      self::json(['error' => 'Ressource introuvable.'], 404);
      return;
    }

    self::json([$resource => $model->all()]);
  }

  public static function show($resource, $id) {
    if (!self::authorizeAdmin()) {
      return;
    }
    $model = self::model($resource);
    if (!$model) {
      self::json(['error' => 'Ressource introuvable.'], 404);
      return;
    }

    $record = $model->find((int)$id);
    if (!$record) {
      self::json(['error' => 'Enregistrement introuvable.'], 404);
      return;
    }

    self::json([$resource => $record]);
  }

  public static function create($resource) {
    if (!self::authorizeAdmin()) {
      return;
    }
    $model = self::model($resource);
    if (!$model) {
      self::json(['error' => 'Ressource introuvable.'], 404);
      return;
    }

    $input = self::input();
    if (!self::csrfIsValid($input)) {
      return;
    }

    $result = self::validate($resource, $input, $model);
    if ($result['errors']) {
      self::json(['errors' => $result['errors']], 422);
      return;
    }

    self::json(['id' => $model->create($result['values'])], 201);
  }

  public static function update($resource, $id) {
    if (!self::authorizeAdmin()) {
      return;
    }
    $model = self::model($resource);
    if (!$model) {
      self::json(['error' => 'Ressource introuvable.'], 404);
      return;
    }

    $id = (int)$id;
    if (!$model->find($id)) {
      self::json(['error' => 'Enregistrement introuvable.'], 404);
      return;
    }

    $input = self::input();
    if (!self::csrfIsValid($input)) {
      return;
    }

    $result = self::validate($resource, $input, $model, $id);
    if ($result['errors']) {
      self::json(['errors' => $result['errors']], 422);
      return;
    }

    $model->update($id, $result['values']);
    self::json(['ok' => true]);
  }

  public static function delete($resource, $id) {
    if (!self::authorizeAdmin()) {
      return;
    }
    $model = self::model($resource);
    if (!$model) {
      self::json(['error' => 'Ressource introuvable.'], 404);
      return;
    }

    $id = (int)$id;
    if (!$model->find($id)) {
      self::json(['error' => 'Enregistrement introuvable.'], 404);
      return;
    }

    if (!self::csrfIsValid(self::input())) {
      return;
    }

    $model->delete($id);
    self::json(['ok' => true]);
  }
}
