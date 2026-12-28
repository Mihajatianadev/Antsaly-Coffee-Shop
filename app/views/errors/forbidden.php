<?php
$escape = static function ($value) {
  return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};
?>
<?php $titre = 'Accès refusé'; include __DIR__ . '/../partials/head.php'; require_once __DIR__ . '/../partials/art.php'; ?>
<body>
<main class="sheet rose center">
  <?= antsaly_art('chocolat') ?>
  <h1>Accès refusé</h1>
  <p>Votre rôle « <?= $escape($personnel['role']) ?> » ne permet pas d’ouvrir cette page.</p>
  <?php $firstPage = AuthorizationService::firstPageForRole($personnel['role']); ?>
  <a class="btn" href="<?= $escape($baseUrl . $firstPage) ?>">Retourner à ma page autorisée</a>
</main>
</body>
</html>
