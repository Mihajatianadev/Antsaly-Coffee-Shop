<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accueil</title>
</head>

<body>
    <form action="" method="get">
        <input type="search" name="produit" id="" placeholder="Rechercher un produit">
        <select name="categorie" id="">
            <?php foreach ($categories as $categorie) { ?>
                <option value="<?= $categorie['id'] ?>"><?= $categorie['nom'] ?></option>
            <?php } ?>
        </select>
        <select name="sous_categorie" id="">
            <?php foreach ($sous_categories as $sous_categorie) { ?>
                <option value="<?= $sous_categorie['id'] ?>"><?= $sous_categorie['nom'] ?></option>
            <?php } ?>
        </select>
    </form>
    <ul>
        <?php if ($produits == null || empty($produits)) { ?>
            <li>Aucun produit disponible</li>
        <?php } else { ?>
            <?php foreach ($produits as $produit) { ?>
                <a href="<?= htmlspecialchars($baseUrl) ?>/produit/<?= (int)$produit['id'] ?>">
                    <li><?= htmlspecialchars($produit['nom']) ?></li>
                </a>
            <?php } ?>
        <?php } ?>
        <?php for ($i = 1; $i <= $totalPages; $i++) { ?>
            <a href="?page=<?= $i ?>">
                <?= $i ?>
            </a>
        <?php } ?>
    </ul>
</body>

</html>