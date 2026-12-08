<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produit</title>
</head>
<body>
    <?php if ($produit == null) { ?>
        <p>Produit introuvable</p>
    <?php } else { ?>
        <h1>Produit <?= $produit['id'] ?></h1>

        <p>Nom : <?= $produit['nom'] ?></p>
        <p>Description : <?= $produit['description'] ?></p>
        <p>Ingredients : <?= $produit['ingredients'] ?></p>
        <p>Prix : <?= $produit['prix'] ?> Ar</p>
    <?php } ?>
</body>
</html>