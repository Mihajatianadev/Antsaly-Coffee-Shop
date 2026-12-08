<?php
$escape = static function ($value) {
  return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};
$values = $values ?? [];
$errors = $errors ?? [];
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Inscription</title>
  <style>
    body{font:16px system-ui,sans-serif;background:#f3f5f8;margin:0;color:#182230}
    main{max-width:440px;margin:8vh auto;padding:2rem;background:#fff;border-radius:12px;box-shadow:0 8px 30px #18223018}
    label{display:block;margin:1rem 0 .35rem;font-weight:600}
    input{box-sizing:border-box;width:100%;padding:.75rem;border:1px solid #c8d0da;border-radius:6px}
    button{margin-top:1.25rem;width:100%;padding:.8rem;border:0;border-radius:6px;background:#1769aa;color:#fff;font-weight:700;cursor:pointer}
    .error{color:#a32222}.global-error{padding:.75rem;background:#fff0f0;border-radius:6px}
    a{color:#1769aa}
  </style>
</head>
<body>
<main>
  <h1>Créer un compte</h1>
  <p>Les inscriptions publiques reçoivent le rôle serveur et le statut actif.</p>
  <?php if (!empty($errors['_global'])): ?>
    <p class="error global-error"><?= $escape($errors['_global']) ?></p>
  <?php endif; ?>
  <form method="post" action="<?= $escape($baseUrl) ?>/register">
    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
    <label for="prenom">Prénom</label>
    <input id="prenom" name="prenom" autocomplete="given-name" required minlength="2" maxlength="100"
           value="<?= $escape($values['prenom'] ?? '') ?>">
    <?php if (!empty($errors['prenom'])): ?><p class="error"><?= $escape($errors['prenom']) ?></p><?php endif; ?>

    <label for="email">Email</label>
    <input id="email" name="email" type="email" autocomplete="email" required maxlength="150"
           value="<?= $escape($values['email'] ?? '') ?>">
    <?php if (!empty($errors['email'])): ?><p class="error"><?= $escape($errors['email']) ?></p><?php endif; ?>

    <label for="password">Mot de passe</label>
    <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8">
    <?php if (!empty($errors['password'])): ?><p class="error"><?= $escape($errors['password']) ?></p><?php endif; ?>

    <label for="confirm_password">Confirmer le mot de passe</label>
    <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" required minlength="8">
    <?php if (!empty($errors['confirm_password'])): ?><p class="error"><?= $escape($errors['confirm_password']) ?></p><?php endif; ?>

    <button type="submit">S’inscrire</button>
  </form>
  <p>Déjà inscrit ? <a href="<?= $escape($baseUrl) ?>/login">Se connecter</a></p>
</main>
</body>
</html>
