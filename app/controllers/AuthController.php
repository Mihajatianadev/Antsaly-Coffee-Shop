<?php
class AuthController
{
  private static function model()
  {
    return new PersonnelModel(Flight::db());
  }

  private static function input()
  {
    $data = Flight::request()->data;

    return [
      'prenom' => (string)($data->prenom ?? ''),
      'email' => (string)($data->email ?? ''),
      'password' => (string)($data->password ?? ''),
      'confirm_password' => (string)($data->confirm_password ?? ''),
      'csrf_token' => (string)($data->csrf_token ?? ''),
    ];
  }

  public static function csrfToken()
  {
    if (empty($_SESSION['csrf_token'])) {
      $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
  }

  public static function verifyCsrf($token)
  {
    return isset($_SESSION['csrf_token']) &&
      is_string($token) &&
      hash_equals($_SESSION['csrf_token'], $token);
  }

  public static function showRegister()
  {
    Flight::render('auth/register', [
      'baseUrl' => APP_BASE_URL,
      'csrfToken' => self::csrfToken(),
      'values' => ['prenom' => '', 'email' => ''],
      'errors' => ['_global' => '', 'prenom' => '', 'email' => '', 'password' => '', 'confirm_password' => ''],
    ]);
  }

  public static function postRegister()
  {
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
          'prenom' => '',
          'email' => '',
          'password' => '',
          'confirm_password' => '',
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

  public static function showLogin()
  {
    $resetDone = isset($_GET['password_reset']) && $_GET['password_reset'] === '1';
    Flight::render('auth/login', [
      'baseUrl' => APP_BASE_URL,
      'csrfToken' => self::csrfToken(),
      'email' => '',
      'error' => '',
      'success' => $resetDone ? 'Votre mot de passe a été modifié. Vous pouvez vous connecter.' : '',
      'loggedIn' => false,
    ]);
  }

  private static function renderForgotPassword($step, $values = [], $error = '', $success = '')
  {
    Flight::render('auth/forgot-password', [
      'baseUrl' => APP_BASE_URL,
      'csrfToken' => self::csrfToken(),
      'step' => $step,
      'email' => (string)($values['email'] ?? ''),
      'error' => $error,
      'success' => $success,
    ]);
  }

  public static function showForgotPassword()
  {
    unset($_SESSION['password_reset_email']);
    self::renderForgotPassword('email');
  }

  public static function postForgotPasswordEmail()
  {
    $data = Flight::request()->data;
    $token = (string)($data->csrf_token ?? '');
    $email = strtolower(trim((string)($data->email ?? '')));
    if (!self::verifyCsrf($token)) {
      http_response_code(400);
      self::renderForgotPassword('email', ['email' => $email], 'Le formulaire a expiré. Veuillez réessayer.');
      return;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
      self::renderForgotPassword('email', ['email' => $email], 'Veuillez saisir une adresse email valide.');
      return;
    }
    if (!self::model()->emailExists($email)) {
      self::renderForgotPassword('email', ['email' => $email], 'Aucun compte ne correspond à cette adresse email.');
      return;
    }
    $_SESSION['password_reset_email'] = $email;
    self::renderForgotPassword('password', ['email' => $email]);
  }

  public static function postResetPassword()
  {
    $data = Flight::request()->data;
    $token = (string)($data->csrf_token ?? '');
    $email = (string)($_SESSION['password_reset_email'] ?? '');
    if (!self::verifyCsrf($token) || $email === '' || !self::model()->emailExists($email)) {
      unset($_SESSION['password_reset_email']);
      http_response_code(400);
      self::renderForgotPassword('email', [], 'La demande a expiré. Veuillez recommencer.');
      return;
    }
    $password = (string)($data->password ?? '');
    $confirmation = (string)($data->confirm_password ?? '');
    if (strlen($password) < 8 || strlen($password) > 1024) {
      self::renderForgotPassword('password', ['email' => $email], 'Le mot de passe doit contenir entre 8 et 1024 caractères.');
      return;
    }
    if ($password !== $confirmation) {
      self::renderForgotPassword('password', ['email' => $email], 'Les mots de passe ne correspondent pas.');
      return;
    }
    self::model()->updatePasswordByEmail($email, password_hash($password, PASSWORD_DEFAULT));
    unset($_SESSION['password_reset_email']);
    redirectTo('/login?password_reset=1');
  }

  public static function postLogin()
  {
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
    $_SESSION['role'] = (string)$personnel['role'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    redirectTo(AuthorizationService::firstPageForRole((string)$personnel['role']));
  }

  public static function logout()
  {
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
    redirectTo('/login');
  }
}
