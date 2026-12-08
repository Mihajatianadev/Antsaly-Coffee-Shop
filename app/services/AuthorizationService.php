<?php

class AuthorizationService
{
  public static function currentPersonnel()
  {
    if (empty($_SESSION['personnel_id'])) {
      return null;
    }

    $model = new PersonnelModel(Flight::db());
    $personnel = $model->find((int)$_SESSION['personnel_id']);

    if (!$personnel || $personnel['statut'] !== 'actif') {
      return null;
    }

    return $personnel;
  }

  public static function hasAnyRole(array $roles)
  {
    $personnel = self::currentPersonnel();

    return $personnel && in_array($personnel['role'], $roles, true);
  }

  public static function requireHtmlRole(array $roles)
  {
    $personnel = self::currentPersonnel();

    if (!$personnel) {
      redirectTo('/login');
    }

    if (!in_array($personnel['role'], $roles, true)) {
      http_response_code(403);
      Flight::render('errors/forbidden', [
        'baseUrl' => APP_BASE_URL,
        'personnel' => $personnel,
      ]);
      exit;
    }

    return $personnel;
  }

  public static function requireApiRole(array $roles)
  {
    $personnel = self::currentPersonnel();

    if (!$personnel) {
      http_response_code(401);
      Flight::json(['error' => 'Authentification requise.']);
      return null;
    }

    if (!in_array($personnel['role'], $roles, true)) {
      http_response_code(403);
      Flight::json(['error' => 'Accès refusé pour votre rôle.']);
      return null;
    }

    return $personnel;
  }

  public static function firstPageForRole($role)
  {
    switch ($role) {
      case 'inventoriste':
        return '/stock';
      case 'serveur':
        return '/paie';
      case 'admin':
      default:
        return '/dashboard';
    }
  }
}
