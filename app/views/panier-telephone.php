<?php $titre = 'Confirmer ma commande'; include __DIR__ . '/partials/head.php'; require_once __DIR__ . '/partials/art.php'; ?>
<body>
<div class="duo">
  <section class="sheet caramel duo-art">
    <a class="brand" href="<?= htmlspecialchars($baseUrl) ?>/accueil"><img src="<?= htmlspecialchars($baseUrl) ?>/assets/images/logo.svg" alt="" width="48" height="48"><span>Antsaly</span></a>
    <?= antsaly_art('latte') ?>
    <h1>Presque<br>servi.</h1>
  </section>
  <main class="sheet blanc duo-form"><div>
    <h2>Confirmer ma commande</h2>
    <p>Montant des produits : <strong class="price num"><?= number_format((int)$total, 0, ',', ' ') ?> Ar</strong></p>
    <?php if (!empty($erreur)) { ?><p class="erreur" role="alert"><?= htmlspecialchars($erreur) ?></p><?php } ?>
    <form method="post" action="<?= htmlspecialchars($baseUrl) ?>/panier/confirmer">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
      <label class="titre field" for="telephone">Numéro de téléphone</label>
      <input id="telephone" name="telephone" type="tel" autocomplete="tel" required minlength="7" maxlength="20" placeholder="Ex. 034 12 345 67">
      <button class="btn btn-terre" type="submit">Valider la commande</button>
    </form>
    <p><a href="<?= htmlspecialchars($baseUrl) ?>/panier">← Retour au panier</a></p>
  </div></main>
</div>
</body>
</html>
