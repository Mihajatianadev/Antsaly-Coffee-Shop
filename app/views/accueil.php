<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accueil</title>
</head>

<body>
    <p>Filtre</p>
    <form action="<?= htmlspecialchars($filterAction) ?>" method="get">
        <input type="search" name="produit" placeholder="Rechercher un produit" value="<?= htmlspecialchars($filters['produit'] ?? '') ?>">
        <select name="categorie" id="">
            <option value="">Toutes les catégories</option>
            <?php foreach ($categories as $categorie) { ?>
                <option value="<?= (int)$categorie['id'] ?>" <?= (string)($filters['categorie'] ?? '') === (string)$categorie['id'] ? 'selected' : '' ?>><?= htmlspecialchars($categorie['nom']) ?></option>
            <?php } ?>
        </select>
        <select name="sous_categorie" id="">
            <option value="">Toutes les sous-catégories</option>
            <?php foreach ($sous_categories as $sous_categorie) { ?>
                <option value="<?= (int)$sous_categorie['id'] ?>" <?= (string)($filters['sous_categorie'] ?? '') === (string)$sous_categorie['id'] ? 'selected' : '' ?>><?= htmlspecialchars($sous_categorie['nom']) ?></option>
            <?php } ?>
        </select>

        <input type="submit" value="Rechercher">
        <input type="reset" value="Reinitialiser le filtre" onclick="resetFilter()">
    </form>
    <table width=60% border=1>
        <thead>
            <tr>
                <th>Nom</th>
                <th>Catégorie</th>
                <th>Sous-catégorie</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($produits == null || empty($produits)) { ?>
            <tr>
                <td colspan="3">Aucun produit disponible</td>
            </tr>
        <?php } else { ?>
            <?php foreach ($produits as $produit) { ?>
                <tr>
                    <td>
                        <a href="<?= htmlspecialchars($baseUrl) ?>/produit/<?= (int)$produit['id'] ?>">
                            <?= htmlspecialchars($produit['nom']) ?>
                        </a>
                    </td>
                    <td><?= htmlspecialchars($produit['categorie'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($produit['sous_categorie'] ?? '—') ?></td>
                </tr>
            <?php } ?>
        <?php } ?>
        </tbody>
    </table>
    <nav>
        <?php for ($i = 1; $i <= $totalPages; $i++) { ?>
            <?php $pageQuery = array_merge(array_filter($filters ?? [], static function ($value) { return $value !== '' && $value !== null; }), ['page' => $i]); ?>
            <a href="<?= htmlspecialchars($filterAction === '/accueil/filtre' && array_filter($filters ?? []) ? '/accueil/filtre' : '/accueil') ?>?<?= htmlspecialchars(http_build_query($pageQuery)) ?>">
                <?= $i ?>
            </a>
        <?php } ?>
    </nav>
</body>

</html>

<script>
    function resetFilter() {
        window.location.href = "/accueil";
    }
</script>
