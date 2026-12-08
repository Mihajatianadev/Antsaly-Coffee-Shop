<?php
$escape = static function ($value) {
  return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Accès refusé</title>
  <style>
    body{font:16px system-ui,sans-serif;background:#f3f5f8;margin:0;color:#182230}
    main{max-width:520px;margin:12vh auto;text-align:center;padding:2rem;background:#fff;border-radius:12px;box-shadow:0 8px 30px #18223018}
    a{display:inline-block;margin-top:1rem;padding:.75rem 1rem;background:#1769aa;color:#fff;border-radius:6px;text-decoration:none}
  </style>
</head>
<body>
<main>
  <h1>Accès refusé</h1>
  <p>Votre rôle « <?= $escape($personnel['role']) ?> » ne permet pas d’ouvrir cette page.</p>
  <?php
    $firstPage = AuthorizationService::firstPageForRole($personnel['role']);
  ?>
  <a href="<?= $escape($baseUrl . $firstPage) ?>">Retourner à ma page autorisée</a>
</main>
</body>
</html>
