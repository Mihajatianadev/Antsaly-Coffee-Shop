<?php $titre = 'Commande confirmée'; include __DIR__ . '/partials/head.php'; require_once __DIR__ . '/partials/art.php'; ?>
<body>
<main class="sheet pistache center">
  <?= antsaly_art('cappuccino') ?>
  <h1>C’est noté !</h1>
  <p>Votre commande n°<?= (int)$commandeId ?> a bien été enregistrée.</p>
  <a class="btn" href="<?= htmlspecialchars($baseUrl) ?>/accueil">Retour à la carte</a>
</main>
</body>
</html>
