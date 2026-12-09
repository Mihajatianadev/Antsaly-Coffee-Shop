<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produit</title>
    <style>
        body { font: 16px system-ui, sans-serif; margin: 0; padding: 1.5rem; color: #182230; background: #f6f4f1; }
        .shop-header { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 1.5rem; }
        .shop-header h1 { margin: 0; font-size: 1.5rem; }
        .cart-link { display: inline-flex; align-items: center; gap: .5rem; padding: .6rem 1rem; border-radius: 999px; background: #3b2a20; color: #fff; text-decoration: none; }
        .cart-count { display: inline-flex; align-items: center; justify-content: center; min-width: 1.5rem; height: 1.5rem; padding: 0 .4rem; border-radius: 999px; background: #e8b44c; color: #3b2a20; font-size: .85rem; font-weight: 700; }
        .panel { max-width: 640px; background: #fff; border-radius: 12px; padding: 1.5rem; box-shadow: 0 1px 3px rgba(24, 34, 48, .08); }
        .panel img { max-width: 100%; border-radius: 10px; }
        .field { margin: .5rem 0; }
        .field strong { display: inline-block; min-width: 8rem; color: #6b7280; }
        .cart-form { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; margin-top: 1.25rem; padding-top: 1.25rem; border-top: 1px solid #e6e1db; }
        .qte-input { width: 5rem; padding: .5rem; border: 1px solid #cfd6de; border-radius: 8px; }
        .btn-add { padding: .55rem 1rem; border: 0; border-radius: 8px; background: #1769aa; color: #fff; cursor: pointer; }
        .btn-add:disabled { background: #9aa7b5; cursor: not-allowed; }
        .rupture { color: #b42318; font-weight: 600; }
        .flash { min-height: 1.25rem; margin: 0 0 1rem; font-weight: 600; }
        .flash.ok { color: #067647; }
        .flash.err { color: #b42318; }
    </style>
</head>
<body>
    <header class="shop-header">
        <h1>Fiche produit</h1>
        <a class="cart-link" href="<?= htmlspecialchars($baseUrl) ?>/panier">
            Panier
            <span class="cart-count" data-panier-count><?= (int)($panierCount ?? 0) ?></span>
        </a>
    </header>

    <?php if ($produit == null) { ?>
        <div class="panel"><p>Produit introuvable</p></div>
    <?php } else { ?>
        <?php
            $stock = (int)$produit['stock_actuel'];
            $prix = (int)$produit['prix'];
        ?>
        <div class="panel">
            <?php if (!empty($produit['image'])) { ?>
                <p><img src="<?= htmlspecialchars($produit['image']) ?>" alt="<?= htmlspecialchars($produit['nom']) ?>"></p>
            <?php } ?>
            <h2><?= htmlspecialchars($produit['nom']) ?></h2>
            <p class="field"><strong>Prix</strong> <?= number_format($prix, 0, ',', ' ') ?> Ar</p>
            <p class="field"><strong>Stock</strong> <?= $stock ?></p>
            <p class="field"><strong>Sous-catégorie</strong> <?= htmlspecialchars($produit['sous_categorie'] ?? '—') ?></p>
            <p class="field"><strong>Catégorie</strong> <?= htmlspecialchars($produit['categorie'] ?? '—') ?></p>
            <p class="field"><strong>Description</strong> <?= htmlspecialchars($produit['description'] ?? '—') ?></p>
            <p class="field"><strong>Ingrédients</strong> <?= htmlspecialchars($produit['ingredients'] ?? '—') ?></p>

            <p class="flash" data-panier-flash role="status" aria-live="polite"></p>

            <div class="cart-form">
                <?php if ($stock > 0) { ?>
                    <label for="quantite-produit">Quantité</label>
                    <input
                        id="quantite-produit"
                        class="qte-input"
                        type="number"
                        min="1"
                        max="<?= $stock ?>"
                        value="1"
                        data-quantite-input
                    >
                    <button
                        type="button"
                        class="btn-add"
                        data-panier-ajouter
                        data-produit-id="<?= (int)$produit['id'] ?>"
                    >Ajouter au panier</button>
                <?php } else { ?>
                    <span class="rupture">Produit en rupture de stock</span>
                <?php } ?>
            </div>

            <p><a href="<?= htmlspecialchars($baseUrl) ?>/accueil">← Retour au catalogue</a></p>
        </div>
    <?php } ?>

    <?php include __DIR__ . '/partials/panier-script.php'; ?>
</body>
</html>
