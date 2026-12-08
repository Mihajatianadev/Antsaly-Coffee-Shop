<?php
class PersonnelController {
  private static function model() {
    return new PersonnelModel(Flight::db());
  }

  private static function input() {
    return Flight::request()->data->getData();
  }

  private static function json(array $payload, $status = 200) {
    http_response_code((int)$status);
    Flight::json($payload);
  }

  private static function authorizeAdmin() {
    if (empty($_SESSION['personnel_id'])) {
      self::json(['error' => 'Authentification requise.'], 401);
      return null;
    }

    $model = self::model();
    $current = $model->find((int)$_SESSION['personnel_id']);
    if (!$current || $current['role'] !== 'admin' || $current['statut'] !== 'actif') {
      self::json(['error' => 'Accès réservé à un administrateur actif.'], 403);
      return null;
    }

    return $model;
  }

  private static function csrfIsValid(array $input) {
    if (AuthController::verifyCsrf($input['csrf_token'] ?? null)) {
      return true;
    }

    self::json(['error' => 'Jeton CSRF invalide.'], 400);
    return false;
  }

  private static function validatePersonnel(array $input, PersonnelModel $model, $id = null) {
    $errors = [];
    $prenom = trim((string)($input['prenom'] ?? ''));
    $email = strtolower(trim((string)($input['email'] ?? '')));
    $roleId = filter_var($input['role_id'] ?? null, FILTER_VALIDATE_INT);
    $statusId = filter_var($input['statut_id'] ?? null, FILTER_VALIDATE_INT);
    $dateSortie = trim((string)($input['date_sortie'] ?? ''));
    $password = (string)($input['password'] ?? '');

    if (mb_strlen($prenom) < 2 || mb_strlen($prenom) > 100) {
      $errors['prenom'] = 'Le prénom doit contenir entre 2 et 100 caractères.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
      $errors['email'] = 'Adresse email invalide.';
    } elseif ($model->emailExists($email, $id)) {
      $errors['email'] = 'Cet email est déjà utilisé.';
    }
    if ($roleId === false || !$model->roleExists($roleId)) {
      $errors['role_id'] = 'Rôle invalide.';
    }
    if ($statusId === false || !$model->statusExists($statusId)) {
      $errors['statut_id'] = 'Statut invalide.';
    }
    if ($dateSortie !== '') {
      $date = DateTime::createFromFormat('!Y-m-d', $dateSortie);
      if (!$date || $date->format('Y-m-d') !== $dateSortie) {
        $errors['date_sortie'] = 'La date de sortie doit respecter le format AAAA-MM-JJ.';
      }
    } else {
      $dateSortie = null;
    }

    if ($id === null && (strlen($password) < 8 || strlen($password) > 1024)) {
      $errors['password'] = 'Le mot de passe doit contenir entre 8 et 1024 caractères.';
    } elseif ($password !== '' && (strlen($password) < 8 || strlen($password) > 1024)) {
      $errors['password'] = 'Le nouveau mot de passe doit contenir entre 8 et 1024 caractères.';
    }

    return [
      'errors' => $errors,
      'values' => [
        'prenom' => $prenom,
        'email' => $email,
        'role_id' => $roleId === false ? 0 : (int)$roleId,
        'statut_id' => $statusId === false ? 0 : (int)$statusId,
        'date_sortie' => $dateSortie,
        'mot_de_passe' => $password === '' ? '' : password_hash($password, PASSWORD_DEFAULT),
      ],
    ];
  }

  public static function index() {
    $model = self::authorizeAdmin();
    if (!$model) {
      return;
    }

    self::json(['personnel' => $model->all()]);
  }

  public static function show($id) {
    $model = self::authorizeAdmin();
    if (!$model) {
      return;
    }

    $personnel = $model->find((int)$id);
    if (!$personnel) {
      self::json(['error' => 'Personnel introuvable.'], 404);
      return;
    }

    self::json(['personnel' => $personnel]);
  }

  public static function create() {
    $model = self::authorizeAdmin();
    if (!$model) {
      return;
    }

    $input = self::input();
    if (!self::csrfIsValid($input)) {
      return;
    }

    $result = self::validatePersonnel($input, $model);
    if ($result['errors']) {
      self::json(['errors' => $result['errors']], 422);
      return;
    }

    $id = $model->create($result['values']);
    self::json(['id' => $id], 201);
  }

  public static function update($id) {
    $model = self::authorizeAdmin();
    if (!$model) {
      return;
    }

    $id = (int)$id;
    $current = $model->find($id);
    if (!$current) {
      self::json(['error' => 'Personnel introuvable.'], 404);
      return;
    }

    $input = self::input();
    if (!self::csrfIsValid($input)) {
      return;
    }

    $result = self::validatePersonnel($input, $model, $id);
    if ($result['errors']) {
      self::json(['errors' => $result['errors']], 422);
      return;
    }

    if ((int)$_SESSION['personnel_id'] === $id && $result['values']['role_id'] !== (int)$current['role_id']) {
      self::json(['error' => 'Vous ne pouvez pas modifier votre propre rôle.'], 403);
      return;
    }
    if (
      $current['role'] === 'admin' &&
      (
        $result['values']['role_id'] !== (int)$current['role_id'] ||
        $result['values']['statut_id'] !== (int)$current['statut_id']
      ) &&
      $model->countActiveAdmins() <= 1
    ) {
      self::json(['error' => 'Impossible de retirer le dernier administrateur.'], 409);
      return;
    }

    $model->update($id, $result['values']);
    self::json(['ok' => true]);
  }

  public static function delete($id) {
    $model = self::authorizeAdmin();
    if (!$model) {
      return;
    }

    $id = (int)$id;
    $current = $model->find($id);
    if (!$current) {
      self::json(['error' => 'Personnel introuvable.'], 404);
      return;
    }

    $input = self::input();
    if (!self::csrfIsValid($input)) {
      return;
    }
    if ((int)$_SESSION['personnel_id'] === $id) {
      self::json(['error' => 'Vous ne pouvez pas supprimer votre propre compte.'], 403);
      return;
    }
    if ($current['role'] === 'admin' && $model->countActiveAdmins() <= 1) {
      self::json(['error' => 'Impossible de supprimer le dernier administrateur.'], 409);
      return;
    }

    $model->delete($id);
    self::json(['ok' => true]);
  }
}
