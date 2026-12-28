<?php $titre = $produit['nom'] ?? 'Produit introuvable'; include __DIR__ . '/partials/head.php'; require_once __DIR__ . '/partials/art.php'; ?>
<body>
<?php include __DIR__ . '/partials/header.php'; ?>
<?php if ($produit == null) { ?>
  <main class="sheet blanc empty"><?= antsaly_art('café') ?><h2>Produit introuvable</h2><p><a class="btn" href="<?= htmlspecialchars($baseUrl) ?>/accueil">Retour à la carte</a></p></main>
<?php } else { $stock = (int)$produit['stock_actuel']; ?>
  <main class="product">
    <div class="visual <?= antsaly_tone($produit['nom']) ?>"><?= antsaly_visual($produit) ?></div>
    <section class="sheet blanc">
      <h1><?= htmlspecialchars($produit['nom']) ?></h1>
      <span class="price num"><?= number_format((int)$produit['prix'], 0, ',', ' ') ?> Ar</span>
      <p><?= htmlspecialchars($produit['description'] ?? '') ?></p>
      <dl>
        <dt>Ingrédients</dt><dd><?= htmlspecialchars($produit['ingredients'] ?? '—') ?></dd>
        <dt>Catégorie</dt><dd><?= htmlspecialchars($produit['categorie'] ?? '—') ?></dd>
        <dt>Sous-catégorie</dt><dd><?= htmlspecialchars($produit['sous_categorie'] ?? '—') ?></dd>
        <dt>Stock</dt><dd><?= $stock ?></dd>
      </dl>
      <div class="cart-form">
        <?php if ($stock > 0) { ?>
          <label class="titre" for="quantite-produit">Quantité</label>
          <input id="quantite-produit" class="qte-input" type="number" min="1" max="<?= $stock ?>" value="1" data-quantite-input>
          <button type="button" class="btn btn-terre" data-panier-ajouter data-produit-id="<?= (int)$produit['id'] ?>">Ajouter au panier</button>
        <?php } else { ?>
          <span class="rupture">Produit en rupture de stock</span>
        <?php } ?>
      </div>
      <p><a href="<?= htmlspecialchars($baseUrl) ?>/accueil#carte">← Retour à la carte</a></p>
    </section>
  </main>
<?php } ?>
<p class="flash" data-panier-flash role="status" aria-live="polite"></p>
<?php include __DIR__ . '/partials/panier-script.php'; ?>
</body>
</html>
