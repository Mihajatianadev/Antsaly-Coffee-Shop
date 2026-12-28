<?php $titre = 'Mon panier'; include __DIR__ . '/partials/head.php'; require_once __DIR__ . '/partials/art.php'; ?>
<body>
<?php include __DIR__ . '/partials/header.php'; ?>
<main class="sheet blanc">
  <h1>Mon panier</h1>
  <div class="empty" data-panier-vide <?= !empty($lignes) ? 'hidden' : '' ?>>
    <?= antsaly_art('café') ?>
    <p>Votre panier est vide.</p>
    <a class="btn btn-terre" href="<?= htmlspecialchars($baseUrl) ?>/accueil#carte">Découvrir la carte</a>
  </div>

  <div data-panier-table <?= empty($lignes) ? 'hidden' : '' ?>>
    <ul class="lines">
    <?php foreach (($lignes ?? []) as $ligne) { $stock = (int)$ligne['stock_actuel']; ?>
      <li class="line" data-ligne data-produit-id="<?= (int)$ligne['produit_id'] ?>">
        <span class="visual <?= antsaly_tone($ligne['nom']) ?>"><?= antsaly_art($ligne['nom']) ?></span>
        <div>
          <h3><a href="<?= htmlspecialchars($baseUrl) ?>/produit/<?= (int)$ligne['produit_id'] ?>"><?= htmlspecialchars($ligne['nom']) ?></a></h3>
          <p class="meta num"><?= number_format((int)$ligne['prix'], 0, ',', ' ') ?> Ar l’unité · <?= $stock ?> en stock</p>
        </div>
        <input class="qte-input" type="number" min="1" max="<?= $stock ?>" value="<?= (int)$ligne['quantite'] ?>" data-panier-quantite data-produit-id="<?= (int)$ligne['produit_id'] ?>" aria-label="Quantité pour <?= htmlspecialchars($ligne['nom']) ?>">
        <strong class="price num" data-sous-total><?= number_format((int)$ligne['sous_total'], 0, ',', ' ') ?> Ar</strong>
        <button type="button" class="btn btn-small btn-line" data-panier-supprimer data-produit-id="<?= (int)$ligne['produit_id'] ?>">Retirer</button>
      </li>
    <?php } ?>
    </ul>
    <div class="total"><h2>Total</h2><span class="price num" data-panier-total><?= number_format((int)($total ?? 0), 0, ',', ' ') ?> Ar</span></div>
  </div>

  <div class="actions" data-panier-actions <?= empty($lignes) ? 'hidden' : '' ?>>
    <a class="btn btn-line" href="<?= htmlspecialchars($baseUrl) ?>/accueil#carte">← Continuer mes achats</a>
    <form method="post" action="<?= htmlspecialchars($baseUrl) ?>/panier/valider">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
      <button class="btn btn-terre" type="submit">Valider le panier</button>
    </form>
  </div>
</main>
<p class="flash" data-panier-flash role="status" aria-live="polite"></p>
<?php include __DIR__ . '/partials/panier-script.php'; ?>
</body>
</html>
