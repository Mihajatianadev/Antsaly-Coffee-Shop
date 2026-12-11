<?php
$escape = static function ($value) {
  return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};
$loggedIn = $loggedIn ?? false;
?>
<!doctype html> 
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Connexion</title>
  <style>
    body{font:16px system-ui,sans-serif;background:#f3f5f8;margin:0;color:#182230}
    main{max-width:440px;margin:8vh auto;padding:2rem;background:#fff;border-radius:12px;box-shadow:0 8px 30px #18223018}
    label{display:block;margin:1rem 0 .35rem;font-weight:600}
    input{box-sizing:border-box;width:100%;padding:.75rem;border:1px solid #c8d0da;border-radius:6px}
    button{margin-top:1.25rem;width:100%;padding:.8rem;border:0;border-radius:6px;background:#1769aa;color:#fff;font-weight:700;cursor:pointer}
    .error{color:#a32222}.success{padding:.75rem;background:#effaf2;color:#17632d;border-radius:6px}
    a{color:#1769aa}
  </style>
</head>
<body>
<main>
  <h1>Connexion</h1>
  <?php if (!empty($success)): ?><p class="success"><?= $escape($success) ?></p><?php endif; ?>
  <?php if (!empty($error)): ?><p class="error"><?= $escape($error) ?></p><?php endif; ?>
  <?php if ($loggedIn): ?>
    <p>Connecté avec l’adresse <?= $escape($email) ?>.</p>
    <p>L’API de gestion du personnel est réservée aux administrateurs : <code>/api/personnel</code>.</p>
    <form method="post" action="<?= $escape($baseUrl) ?>/logout">
      <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
      <button type="submit">Se déconnecter</button>
    </form>
  <?php else: ?>
    <form method="post" action="<?= $escape($baseUrl) ?>/login">
      <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
      <label for="email">Email</label>
      <input id="email" name="email" type="email" autocomplete="username" required maxlength="150"
             value="<?= $escape($email ?? '') ?>">
      <label for="password">Mot de passe</label>
      <input id="password" name="password" type="password" autocomplete="current-password" required>
      <a href="<?= $escape($baseUrl) ?>/login/mot-de-passe-oublie">Mot de passe oublié ?</a>
      <button type="submit">Se connecter</button>
    </form>
    <p>Pas encore de compte ? <a href="<?= $escape($baseUrl) ?>/register">S’inscrire</a></p>
    <p><a href="<?= $escape($baseUrl) ?>/accueil">Continuer en site vitrine -></a></p>
  <?php endif; ?>
</main>
</body>
</html>
