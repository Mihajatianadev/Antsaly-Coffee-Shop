<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accueil</title>
</head>
<body>
    <ul>
        <?php if ($produits == null || empty($produits)) { ?>
            <li>Aucun produit disponible</li>
        <?php } else { ?>
            <?php foreach ($produits as $produit) { ?>
                <a href="/produit/<?= $produit['id'] ?>"><li><?= $produit['nom'] ?></li></a>
            <?php } ?>
        <?php } ?>
    </ul>
</body>
</html>