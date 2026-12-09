<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accueil</title>
    <style>
        body { font: 16px system-ui, sans-serif; margin: 0; padding: 1.5rem; color: #182230; background: #f6f4f1; }
        .shop-header { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 1.5rem; }
        .shop-header h1 { margin: 0; font-size: 1.5rem; }
        .cart-link { display: inline-flex; align-items: center; gap: .5rem; padding: .6rem 1rem; border-radius: 999px; background: #3b2a20; color: #fff; text-decoration: none; }
        .cart-count { display: inline-flex; align-items: center; justify-content: center; min-width: 1.5rem; height: 1.5rem; padding: 0 .4rem; border-radius: 999px; background: #e8b44c; color: #3b2a20; font-size: .85rem; font-weight: 700; }
        .panel { background: #fff; border-radius: 12px; padding: 1.25rem; box-shadow: 0 1px 3px rgba(24, 34, 48, .08); margin-bottom: 1rem; }
        .filters { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; }
        .filters input[type="search"], .filters select { padding: .5rem .65rem; border: 1px solid #cfd6de; border-radius: 8px; }
        .filters input[type="submit"], .filters input[type="reset"] { padding: .5rem .9rem; border: 0; border-radius: 8px; cursor: pointer; }
        .filters input[type="submit"] { background: #3b2a20; color: #fff; }
        .filters input[type="reset"] { background: #e6e1db; color: #3b2a20; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: .7rem .6rem; border-bottom: 1px solid #e6e1db; text-align: left; vertical-align: middle; }
        th { font-size: .8rem; text-transform: uppercase; letter-spacing: .04em; color: #6b7280; }
        .qte-input { width: 4.5rem; padding: .4rem; border: 1px solid #cfd6de; border-radius: 8px; }
        .btn-add { padding: .5rem .9rem; border: 0; border-radius: 8px; background: #1769aa; color: #fff; cursor: pointer; }
        .btn-add:disabled { background: #9aa7b5; cursor: not-allowed; }
        .rupture { color: #b42318; font-weight: 600; }
        .flash { min-height: 1.25rem; margin: 0 0 1rem; font-weight: 600; }
        .flash.ok { color: #067647; }
        .flash.err { color: #b42318; }
        .pagination { display: flex; gap: .4rem; flex-wrap: wrap; }
        .pagination a { display: inline-flex; align-items: center; justify-content: center; min-width: 2rem; height: 2rem; padding: 0 .4rem; border-radius: 8px; background: #fff; border: 1px solid #e6e1db; color: #182230; text-decoration: none; }
        .pagination a:hover { border-color: #3b2a20; }
        .empty { padding: 1rem; color: #6b7280; }
    </style>
    <script>
        function resetFilter() {
            window.location.href = <?= json_encode($baseUrl . '/accueil') ?>;
        }
    </script>
</head>

<body>
    <header class="shop-header">
        <h1>Catalogue</h1>
        <a class="cart-link" href="<?= htmlspecialchars($baseUrl) ?>/panier">
            Panier
            <span class="cart-count" data-panier-count><?= (int)($panierCount ?? 0) ?></span>
        </a>
    </header>

    <div class="panel">
        <form class="filters" action="<?= htmlspecialchars($filterAction) ?>" method="get">
            <input type="search" name="produit" placeholder="Rechercher un produit" value="<?= htmlspecialchars($filters['produit'] ?? '') ?>">
            <select name="categorie">
                <option value="">Toutes les catégories</option>
                <?php foreach ($categories as $categorie) { ?>
                    <option value="<?= (int)$categorie['id'] ?>" <?= (string)($filters['categorie'] ?? '') === (string)$categorie['id'] ? 'selected' : '' ?>><?= htmlspecialchars($categorie['nom']) ?></option>
                <?php } ?>
            </select>
            <select name="sous_categorie">
                <option value="">Toutes les sous-catégories</option>
                <?php foreach ($sous_categories as $sous_categorie) { ?>
                    <option value="<?= (int)$sous_categorie['id'] ?>" <?= (string)($filters['sous_categorie'] ?? '') === (string)$sous_categorie['id'] ? 'selected' : '' ?>><?= htmlspecialchars($sous_categorie['nom']) ?></option>
                <?php } ?>
            </select>

            <input type="submit" value="Rechercher">
            <input type="reset" value="Reinitialiser le filtre" onclick="resetFilter()">
        </form>
    </div>

    <p class="flash" data-panier-flash role="status" aria-live="polite"></p>

    <div class="panel">
        <table>
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Catégorie</th>
                    <th>Sous-catégorie</th>
                    <th>Prix</th>
                    <th>Stock</th>
                    <th>Quantité</th>
                    <th>Panier</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($produits == null || empty($produits)) { ?>
                <tr>
                    <td colspan="7" class="empty">Aucun produit disponible</td>
                </tr>
            <?php } else { ?>
                <?php foreach ($produits as $produit) { ?>
                    <?php $stock = (int)$produit['stock_actuel']; ?>
                    <tr>
                        <td>
                            <a href="<?= htmlspecialchars($baseUrl) ?>/produit/<?= (int)$produit['id'] ?>">
                                <?= htmlspecialchars($produit['nom']) ?>
                            </a>
                        </td>
                        <td><?= htmlspecialchars($produit['categorie'] ?? '—') ?></td>
                        <td><?= htmlspecialchars($produit['sous_categorie'] ?? '—') ?></td>
                        <td><?= number_format((int)$produit['prix'], 0, ',', ' ') ?> Ar</td>
                        <td><?= $stock ?></td>
                        <td>
                            <input
                                class="qte-input"
                                type="number"
                                min="1"
                                max="<?= $stock ?>"
                                value="1"
                                data-quantite-input
                                aria-label="Quantité pour <?= htmlspecialchars($produit['nom']) ?>"
                                <?= $stock <= 0 ? 'disabled' : '' ?>
                            >
                        </td>
                        <td>
                            <?php if ($stock > 0) { ?>
                                <button
                                    type="button"
                                    class="btn-add"
                                    data-panier-ajouter
                                    data-produit-id="<?= (int)$produit['id'] ?>"
                                >Ajouter</button>
                            <?php } else { ?>
                                <span class="rupture">Rupture</span>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            <?php } ?>
            </tbody>
        </table>
    </div>

    <nav class="pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++) { ?>
            <?php $pageQuery = array_merge(array_filter($filters ?? [], static function ($value) { return $value !== '' && $value !== null; }), ['page' => $i]); ?>
            <a href="<?= htmlspecialchars($filterAction === '/accueil/filtre' && array_filter($filters ?? []) ? '/accueil/filtre' : '/accueil') ?>?<?= htmlspecialchars(http_build_query($pageQuery)) ?>">
                <?= $i ?>
            </a>
        <?php } ?>
    </nav>

    <?php include __DIR__ . '/partials/panier-script.php'; ?>
</body>

</html>
