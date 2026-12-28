<?php $titre = 'La carte'; include __DIR__ . '/partials/head.php'; require_once __DIR__ . '/partials/art.php'; ?>
<body>
<?php include __DIR__ . '/partials/header.php'; ?>

<section class="sheet expresso hero">
  <div>
    <h1>Un bon café,<br>ça change<br><em>la journée.</em></h1>
    <p>Cafés, boissons et douceurs d’Antsaly. Choisissez, remplissez le panier et validez la commande.</p>
    <a class="btn btn-terre" href="#carte">Voir la carte</a>
  </div>
  <div class="hero-scene" aria-hidden="true">
    <span class="blob terre" style="width:19rem;height:19rem;right:6%;top:0"></span>
    <span class="blob pistache" style="width:6rem;height:6rem;left:0;top:6%"></span>
    <?= antsaly_art('cappuccino') . antsaly_art('croissant') . antsaly_art('jus') ?>
  </div>
  <svg class="scribble" viewBox="0 0 1200 120" aria-hidden="true"><path d="M0 90C160 20 250 130 390 70S620 20 700 80s220 40 500-50" fill="none" stroke="#C9421D" stroke-width="22" stroke-linecap="round"/></svg>
</section>

<div class="band" aria-hidden="true"><div><span>Café</span><span>Boissons</span><span>Pâtisseries</span><span>Antsaly Coffee Shop</span><span>Café</span><span>Boissons</span><span>Pâtisseries</span><span>Antsaly Coffee Shop</span><span>Café</span><span>Boissons</span><span>Pâtisseries</span><span>Antsaly Coffee Shop</span><span>Café</span><span>Boissons</span><span>Pâtisseries</span><span>Antsaly Coffee Shop</span></div></div>

<main class="sheet blanc" id="carte">
  <h2>La carte</h2>
  <form class="filters" action="<?= htmlspecialchars($filterAction) ?>" method="get">
    <label><span class="sr">Rechercher un produit</span>
      <input type="search" name="produit" placeholder="Rechercher un produit" value="<?= htmlspecialchars($filters['produit'] ?? '') ?>"></label>
    <label><span class="sr">Catégorie</span>
      <select name="categorie">
        <option value="">Toutes les catégories</option>
        <?php foreach ($categories as $categorie) { ?>
          <option value="<?= (int)$categorie['id'] ?>" <?= (string)($filters['categorie'] ?? '') === (string)$categorie['id'] ? 'selected' : '' ?>><?= htmlspecialchars($categorie['nom']) ?></option>
        <?php } ?>
      </select></label>
    <label><span class="sr">Sous-catégorie</span>
      <select name="sous_categorie">
        <option value="">Toutes les sous-catégories</option>
        <?php foreach ($sous_categories as $sous_categorie) { ?>
          <option value="<?= (int)$sous_categorie['id'] ?>" <?= (string)($filters['sous_categorie'] ?? '') === (string)$sous_categorie['id'] ? 'selected' : '' ?>><?= htmlspecialchars($sous_categorie['nom']) ?></option>
        <?php } ?>
      </select></label>
    <button class="btn" type="submit">Rechercher</button>
    <a class="btn btn-line" href="<?= htmlspecialchars($baseUrl) ?>/accueil#carte">Tout voir</a>
  </form>

  <?php if (empty($produits)) { ?>
    <div class="empty"><?= antsaly_art('café') ?><h3>Aucun produit disponible</h3></div>
  <?php } else { ?>
    <div class="grid">
    <?php foreach ($produits as $produit) { $stock = (int)$produit['stock_actuel']; $lien = htmlspecialchars($baseUrl) . '/produit/' . (int)$produit['id']; ?>
      <article class="card">
        <a class="visual <?= antsaly_tone($produit['nom']) ?>" href="<?= $lien ?>" tabindex="-1" aria-hidden="true">
          <?= antsaly_visual($produit) ?>
          <?php if (!empty($produit['categorie'])) { ?><span class="tag"><?= htmlspecialchars($produit['categorie']) ?></span><?php } ?>
        </a>
        <div class="card-body cart-form" style="align-items:stretch;gap:.2rem;flex-wrap:nowrap">
          <h3><a href="<?= $lien ?>"><?= htmlspecialchars($produit['nom']) ?></a></h3>
          <p class="meta"><?= htmlspecialchars($produit['sous_categorie'] ?? '—') ?> · <?= $stock ?> en stock</p>
          <div class="buy">
            <span class="price num"><?= number_format((int)$produit['prix'], 0, ',', ' ') ?> Ar</span>
            <?php if ($stock > 0) { ?>
              <input class="qte-input" type="number" min="1" max="<?= $stock ?>" value="1" data-quantite-input aria-label="Quantité pour <?= htmlspecialchars($produit['nom']) ?>">
              <button type="button" class="btn btn-small btn-terre" data-panier-ajouter data-produit-id="<?= (int)$produit['id'] ?>">Ajouter</button>
            <?php } else { ?>
              <span class="rupture">Rupture</span>
            <?php } ?>
          </div>
        </div>
      </article>
    <?php } ?>
    </div>
  <?php } ?>

  <nav class="pagination" aria-label="Pages">
    <?php $courante = max(1, (int)($_GET['page'] ?? 1)); for ($i = 1; $i <= $totalPages; $i++) {
      $pageQuery = array_merge(array_filter($filters ?? [], static function ($value) { return $value !== '' && $value !== null; }), ['page' => $i]); ?>
      <a <?= $i === $courante ? 'aria-current="page"' : '' ?> href="<?= htmlspecialchars($baseUrl . (array_filter($filters ?? []) ? '/accueil/filtre' : '/accueil')) ?>?<?= htmlspecialchars(http_build_query($pageQuery)) ?>#carte"><?= $i ?></a>
    <?php } ?>
  </nav>
</main>

<footer class="sheet terre foot"><h2>Antsaly Coffee Shop</h2><a class="btn btn-creme" href="<?= htmlspecialchars($baseUrl) ?>/panier">Voir mon panier</a></footer>
<p class="flash" data-panier-flash role="status" aria-live="polite"></p>
<?php include __DIR__ . '/partials/panier-script.php'; ?>
</body>
</html>
