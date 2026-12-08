<?php
class AuthController {
  private static function model() {
    return new PersonnelModel(Flight::db());
  }

  private static function input() {
    $data = Flight::request()->data;

    return [
      'prenom' => (string)($data->prenom ?? ''),
      'email' => (string)($data->email ?? ''),
      'password' => (string)($data->password ?? ''),
      'confirm_password' => (string)($data->confirm_password ?? ''),
      'csrf_token' => (string)($data->csrf_token ?? ''),
    ];
  }

  public static function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
      $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
  }

  public static function verifyCsrf($token) {
    return isset($_SESSION['csrf_token']) &&
      is_string($token) &&
      hash_equals($_SESSION['csrf_token'], $token);
  }

  public static function showRegister() {
    Flight::render('auth/register', [
      'baseUrl' => APP_BASE_URL,
      'csrfToken' => self::csrfToken(),
      'values' => ['prenom' => '', 'email' => ''],
      'errors' => ['_global' => '', 'prenom' => '', 'email' => '', 'password' => '', 'confirm_password' => ''],
    ]);
  }

  public static function postRegister() {
    $input = self::input();
    $model = self::model();

    if (!self::verifyCsrf($input['csrf_token'])) {
      http_response_code(400);
      Flight::render('auth/register', [
        'baseUrl' => APP_BASE_URL,
        'csrfToken' => self::csrfToken(),
        'values' => ['prenom' => '', 'email' => ''],
        'errors' => [
          '_global' => 'Le formulaire a expiré. Veuillez réessayer.',
          'prenom' => '', 'email' => '', 'password' => '', 'confirm_password' => '',
        ],
      ]);
      return;
    }

    $result = Validator::validateRegister($input, $model);
    if (!$result['ok']) {
      Flight::render('auth/register', [
        'baseUrl' => APP_BASE_URL,
        'csrfToken' => self::csrfToken(),
        'values' => $result['values'],
        'errors' => array_merge(['_global' => ''], $result['errors']),
      ]);
      return;
    }

    $service = new PersonnelService($model);
    $service->register($result['values'], $input['password']);

    Flight::render('auth/login', [
      'baseUrl' => APP_BASE_URL,
      'csrfToken' => self::csrfToken(),
      'email' => $result['values']['email'],
      'error' => '',
      'success' => 'Compte créé. Vous pouvez maintenant vous connecter.',
    ]);
  }

  public static function showLogin() {
    Flight::render('auth/login', [
      'baseUrl' => APP_BASE_URL,
      'csrfToken' => self::csrfToken(),
      'email' => '',
      'error' => '',
      'success' => '',
      'loggedIn' => false,
    ]);
  }

  public static function postLogin() {
    $input = self::input();
    if (!self::verifyCsrf($input['csrf_token'])) {
      http_response_code(400);
      Flight::render('auth/login', [
        'baseUrl' => APP_BASE_URL,
        'csrfToken' => self::csrfToken(),
        'email' => '',
        'error' => 'Le formulaire a expiré. Veuillez réessayer.',
        'success' => '',
        'loggedIn' => false,
      ]);
      return;
    }

    $service = new PersonnelService(self::model());
    $personnel = $service->authenticate($input['email'], $input['password']);

    if (!$personnel) {
      http_response_code(401);
      Flight::render('auth/login', [
        'baseUrl' => APP_BASE_URL,
        'csrfToken' => self::csrfToken(),
        'email' => strtolower(trim($input['email'])),
        'error' => 'Email ou mot de passe incorrect, ou compte inactif.',
        'success' => '',
        'loggedIn' => false,
      ]);
      return;
    }

    session_regenerate_id(true);
    $_SESSION['personnel_id'] = (int)$personnel['id'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    Flight::render('auth/login', [
      'baseUrl' => APP_BASE_URL,
      'csrfToken' => self::csrfToken(),
      'email' => $personnel['email'],
      'error' => '',
      'success' => 'Connexion réussie.',
      'loggedIn' => true,
    ]);
  }

  public static function logout() {
    $data = Flight::request()->data;
    $token = (string)($data->csrf_token ?? '');
    if (!self::verifyCsrf($token)) {
      http_response_code(400);
      echo 'Invalid CSRF token';
      return;
    }

    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    Flight::redirect(APP_BASE_URL . '/login');
  }
}
