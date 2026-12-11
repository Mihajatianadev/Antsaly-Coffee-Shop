<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon panier</title>
    <style>
        body { font: 16px system-ui, sans-serif; margin: 0; padding: 1.5rem; color: #182230; background: #f6f4f1; }
        .shop-header { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 1.5rem; }
        .shop-header h1 { margin: 0; font-size: 1.5rem; }
        .cart-link { display: inline-flex; align-items: center; gap: .5rem; padding: .6rem 1rem; border-radius: 999px; background: #3b2a20; color: #fff; text-decoration: none; }
        .cart-count { display: inline-flex; align-items: center; justify-content: center; min-width: 1.5rem; height: 1.5rem; padding: 0 .4rem; border-radius: 999px; background: #e8b44c; color: #3b2a20; font-size: .85rem; font-weight: 700; }
        .panel { background: #fff; border-radius: 12px; padding: 1.25rem; box-shadow: 0 1px 3px rgba(24, 34, 48, .08); margin-bottom: 1rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: .8rem .6rem; border-bottom: 1px solid #e6e1db; text-align: left; vertical-align: middle; }
        th { font-size: .8rem; text-transform: uppercase; letter-spacing: .04em; color: #6b7280; }
        .qte-input { width: 5rem; padding: .45rem; border: 1px solid #cfd6de; border-radius: 8px; }
        .btn-remove { padding: .45rem .8rem; border: 1px solid #f0c2bd; border-radius: 8px; background: #fff; color: #b42318; cursor: pointer; }
        .btn-remove:disabled { opacity: .6; cursor: not-allowed; }
        .total-row td { font-weight: 700; font-size: 1.1rem; border-bottom: 0; }
        .actions { display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; margin-top: 1rem; }
        .btn-continue { display: inline-block; padding: .6rem 1rem; border-radius: 8px; background: #3b2a20; color: #fff; text-decoration: none; }
        .btn-checkout { padding: .7rem 1rem; border: 0; border-radius: 8px; background: #a85b2a; color: #fff; font: inherit; cursor: pointer; }
        .flash { min-height: 1.25rem; margin: 0 0 1rem; font-weight: 600; }
        .flash.ok { color: #067647; }
        .flash.err { color: #b42318; }
        .empty { padding: 2rem 1rem; text-align: center; color: #6b7280; }
        .empty p { margin: 0 0 1rem; }
        [hidden] { display: none !important; }
    </style>
</head>
<body>
    <header class="shop-header">
        <h1>Mon panier</h1>
        <a class="cart-link" href="<?= htmlspecialchars($baseUrl) ?>/panier">
            Panier
            <span class="cart-count" data-panier-count><?= (int)($panierCount ?? 0) ?></span>
        </a>
    </header>

    <p class="flash" data-panier-flash role="status" aria-live="polite"></p>

    <div class="panel">
        <div class="empty" data-panier-vide <?= !empty($lignes) ? 'hidden' : '' ?>>
            <p>Votre panier est vide.</p>
            <a class="btn-continue" href="<?= htmlspecialchars($baseUrl) ?>/accueil">Découvrir le catalogue</a>
        </div>

        <table data-panier-table <?= empty($lignes) ? 'hidden' : '' ?>>
            <thead>
                <tr>
                    <th>Produit</th>
                    <th>Prix unitaire</th>
                    <th>Quantité</th>
                    <th>Stock</th>
                    <th>Sous-total</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach (($lignes ?? []) as $ligne) { ?>
                <?php $stock = (int)$ligne['stock_actuel']; ?>
                <tr data-ligne data-produit-id="<?= (int)$ligne['produit_id'] ?>">
                    <td>
                        <a href="<?= htmlspecialchars($baseUrl) ?>/produit/<?= (int)$ligne['produit_id'] ?>">
                            <?= htmlspecialchars($ligne['nom']) ?>
                        </a>
                    </td>
                    <td><?= number_format((int)$ligne['prix'], 0, ',', ' ') ?> Ar</td>
                    <td>
                        <input
                            class="qte-input"
                            type="number"
                            min="1"
                            max="<?= $stock ?>"
                            value="<?= (int)$ligne['quantite'] ?>"
                            data-panier-quantite
                            data-produit-id="<?= (int)$ligne['produit_id'] ?>"
                            aria-label="Quantité pour <?= htmlspecialchars($ligne['nom']) ?>"
                        >
                    </td>
                    <td><?= $stock ?></td>
                    <td data-sous-total><?= number_format((int)$ligne['sous_total'], 0, ',', ' ') ?> Ar</td>
                    <td>
                        <button type="button" class="btn-remove" data-panier-supprimer data-produit-id="<?= (int)$ligne['produit_id'] ?>">Retirer</button>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td colspan="4">Total</td>
                    <td colspan="2" data-panier-total><?= number_format((int)($total ?? 0), 0, ',', ' ') ?> Ar</td>
                </tr>
            </tfoot>
        </table>

        <div class="actions" data-panier-actions <?= empty($lignes) ? 'hidden' : '' ?>>
            <a class="btn-continue" href="<?= htmlspecialchars($baseUrl) ?>/accueil">← Continuer mes achats</a>
            <form method="post" action="<?= htmlspecialchars($baseUrl) ?>/panier/valider">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <button class="btn-checkout" type="submit">Valider le panier</button>
            </form>
        </div>
    </div>

    <?php include __DIR__ . '/partials/panier-script.php'; ?>
</body>
</html>
