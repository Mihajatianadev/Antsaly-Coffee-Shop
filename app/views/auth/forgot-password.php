<?php
$escape = static function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); };
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mot de passe oublié</title>
  <style>
    body{font:16px system-ui,sans-serif;background:#f3f5f8;margin:0;color:#182230}
    main{max-width:440px;margin:8vh auto;padding:2rem;background:#fff;border-radius:12px;box-shadow:0 8px 30px #18223018}
    label{display:block;margin:1rem 0 .35rem;font-weight:600}
    input{box-sizing:border-box;width:100%;padding:.75rem;border:1px solid #c8d0da;border-radius:6px}
    button{margin-top:1.25rem;width:100%;padding:.8rem;border:0;border-radius:6px;background:#1769aa;color:#fff;font-weight:700;cursor:pointer}
    .error{color:#a32222}a{color:#1769aa}
  </style>
</head>
<body>
<main>
  <?php if ($step === 'email'): ?>
    <h1>Mot de passe oublié</h1>
    <p>Saisissez l’adresse email associée à votre compte.</p>
    <?php if ($error !== ''): ?><p class="error"><?= $escape($error) ?></p><?php endif; ?>
    <form method="post" action="<?= $escape($baseUrl) ?>/login/mot-de-passe-oublie">
      <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
      <label for="email">Email</label>
      <input id="email" name="email" type="email" autocomplete="email" required maxlength="150" value="<?= $escape($email) ?>">
      <button type="submit">Continuer</button>
    </form>
  <?php else: ?>
    <h1>Nouveau mot de passe</h1>
    <p>Choisissez un nouveau mot de passe pour <?= $escape($email) ?>.</p>
    <?php if ($error !== ''): ?><p class="error"><?= $escape($error) ?></p><?php endif; ?>
    <form method="post" action="<?= $escape($baseUrl) ?>/login/nouveau-mot-de-passe">
      <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
      <label for="password">Nouveau mot de passe</label>
      <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" maxlength="1024">
      <label for="confirm_password">Confirmer le nouveau mot de passe</label>
      <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" required minlength="8" maxlength="1024">
      <button type="submit">Modifier le mot de passe</button>
    </form>
  <?php endif; ?>
  <p><a href="<?= $escape($baseUrl) ?>/login">Retour à la connexion</a></p>
</main>
</body>
</html>
