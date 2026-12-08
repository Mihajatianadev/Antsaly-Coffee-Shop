<?php
class Validator {

  public static function validateRegister(array $input, PersonnelModel $personnel = null) {
    $errors = [
      'prenom' => '', 'email' => '',
      'password' => '', 'confirm_password' => ''
    ];

    $values = [
      'prenom' => trim((string)($input['prenom'] ?? '')),
      'email' => strtolower(trim((string)($input['email'] ?? ''))),
    ];

    $password = (string)($input['password'] ?? '');
    $confirm  = (string)($input['confirm_password'] ?? '');

    if (mb_strlen($values['prenom']) < 2 || mb_strlen($values['prenom']) > 100) {
      $errors['prenom'] = "Le prénom doit contenir entre 2 et 100 caractères.";
    }

    if ($values['email'] === '') $errors['email'] = "L'email est obligatoire.";
    elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL))
      $errors['email'] = "L'email n'est pas valide (ex: nom@domaine.com).";
    elseif (strlen($values['email']) > 150)
      $errors['email'] = "L'email ne doit pas dépasser 150 caractères.";

    if (strlen($password) < 8 || strlen($password) > 1024) {
      $errors['password'] = "Le mot de passe doit contenir entre 8 et 1024 caractères.";
    }

    if ($confirm === '') $errors['confirm_password'] = "Veuillez confirmer le mot de passe.";
    elseif ($password !== $confirm) {
      $errors['confirm_password'] = "Les mots de passe ne correspondent pas.";
      if ($errors['password'] === '') $errors['password'] = "Vérifiez le mot de passe et sa confirmation.";
    }

    if ($personnel && $errors['email'] === '' && $personnel->emailExists($values['email'])) {
      $errors['email'] = "Cet email est déjà utilisé.";
    }

    $ok = true;
    foreach ($errors as $m) { if ($m !== '') { $ok = false; break; } }

    return ['ok' => $ok, 'errors' => $errors, 'values' => $values];
  }
}
