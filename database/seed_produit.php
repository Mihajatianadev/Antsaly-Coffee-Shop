<?php
require_once __DIR__ . '/../app/config.php';

try {
    $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->beginTransaction();

    $categories = ['Café', 'Boisson', 'Pâtisserie'];
    $insertCategory = $pdo->prepare(
        'INSERT OR IGNORE INTO categorie (nom) VALUES (?)'
    );
    $findCategory = $pdo->prepare(
        'SELECT id FROM categorie WHERE nom = ?'
    );
    $categoryIds = [];

    foreach ($categories as $nom) {
        $insertCategory->execute([$nom]);
        $findCategory->execute([$nom]);
        $id = $findCategory->fetchColumn();
        if ($id === false) {
            throw new RuntimeException("Unable to find seeded category: {$nom}");
        }
        $categoryIds[$nom] = (int)$id;
    }

    $subcategories = [
        ['Café', 'Espresso'],
        ['Café', 'Café filtre'],
        ['Boisson', 'Thé et infusion'],
        ['Boisson', 'Jus'],
        ['Pâtisserie', 'Viennoiserie'],
        ['Pâtisserie', 'Gâteau'],
    ];
    $insertSubcategory = $pdo->prepare(
        'INSERT OR IGNORE INTO sous_categorie (categorie_id, nom) VALUES (?, ?)'
    );
    $findSubcategory = $pdo->prepare(
        'SELECT id FROM sous_categorie WHERE categorie_id = ? AND nom = ?'
    );
    $subcategoryIds = [];

    foreach ($subcategories as [$category, $nom]) {
        $categoryId = $categoryIds[$category] ?? null;
        if ($categoryId === null) {
            throw new RuntimeException("Unable to find parent category: {$category}");
        }

        $insertSubcategory->execute([$categoryId, $nom]);
        $findSubcategory->execute([$categoryId, $nom]);
        $id = $findSubcategory->fetchColumn();
        if ($id === false) {
            throw new RuntimeException("Unable to find seeded subcategory: {$nom}");
        }
        $subcategoryIds[$category . '|' . $nom] = (int)$id;
    }

    $products = [
        ['Espresso', 'Café court et intense.', 'Café moulu, eau', 4000, 30],
        ['Cappuccino', 'Espresso accompagné de lait mousseux.', 'Café, lait', 7000, 20],
        ['Café filtre malgache', 'Café doux préparé par filtration.', 'Café moulu, eau', 5000, 25],
        ['Thé au gingembre', 'Infusion chaude au gingembre frais.', 'Thé, gingembre, miel', 4500, 15],
        ['Jus de baobab', 'Boisson fraîche au fruit de baobab.', 'Fruit de baobab, eau, sucre', 6000, 12],
        ['Croissant au beurre', 'Viennoiserie pur beurre.', 'Farine, beurre, lait, œuf', 5000, 18],
        ['Mofo gasy', 'Petite galette traditionnelle malgache.', 'Farine de riz, sucre, levure', 3000, 20],
        ['Cake à la vanille', 'Part de cake moelleux à la vanille.', 'Farine, œuf, sucre, vanille', 5500, 10],
        ['Latte vanille', 'Espresso au lait avec une note de vanille.', 'Café, lait, vanille', 7500, 16],
        ['Chocolat chaud', 'Boisson chaude au cacao.', 'Lait, cacao, sucre', 6500, 14],
    ];
    $insertProduct = $pdo->prepare(
        'INSERT INTO produit (nom, description, ingredients, prix, stock_actuel)
         SELECT ?, ?, ?, ?, ?
         WHERE NOT EXISTS (SELECT 1 FROM produit WHERE nom = ?)'
    );
    $findProduct = $pdo->prepare(
        'SELECT id FROM produit WHERE nom = ? ORDER BY id LIMIT 1'
    );
    $productIds = [];

    foreach ($products as [$nom, $description, $ingredients, $prix, $stock]) {
        $insertProduct->execute([
            $nom,
            $description,
            $ingredients,
            $prix,
            $stock,
            $nom,
        ]);
        $findProduct->execute([$nom]);
        $id = $findProduct->fetchColumn();
        if ($id === false) {
            throw new RuntimeException("Unable to find seeded product: {$nom}");
        }
        $productIds[$nom] = (int)$id;
    }

    $associations = [
        ['Espresso', 'Café', 'Espresso'],
        ['Cappuccino', 'Café', 'Espresso'],
        ['Café filtre malgache', 'Café', 'Café filtre'],
        ['Thé au gingembre', 'Boisson', 'Thé et infusion'],
        ['Jus de baobab', 'Boisson', 'Jus'],
        ['Croissant au beurre', 'Pâtisserie', 'Viennoiserie'],
        ['Mofo gasy', 'Pâtisserie', 'Gâteau'],
        ['Cake à la vanille', 'Pâtisserie', 'Gâteau'],
        ['Latte vanille', 'Café', 'Espresso'],
        ['Chocolat chaud', 'Boisson', 'Thé et infusion'],
    ];
    $findAssociation = $pdo->prepare(
        'SELECT 1 FROM produit_categorie
         WHERE produit_id = ? AND categorie_id = ? AND sous_categorie_id = ?
         LIMIT 1'
    );
    $insertAssociation = $pdo->prepare(
        'INSERT INTO produit_categorie
           (produit_id, categorie_id, sous_categorie_id)
         VALUES (?, ?, ?)'
    );

    foreach ($associations as [$product, $category, $subcategory]) {
        $productId = $productIds[$product] ?? null;
        $categoryId = $categoryIds[$category] ?? null;
        $subcategoryId = $subcategoryIds[$category . '|' . $subcategory] ?? null;
        if ($productId === null || $categoryId === null || $subcategoryId === null) {
            throw new RuntimeException("Unable to resolve product association: {$product}");
        }

        $findAssociation->execute([$productId, $categoryId, $subcategoryId]);
        if (!$findAssociation->fetchColumn()) {
            $insertAssociation->execute([$productId, $categoryId, $subcategoryId]);
        }
    }

    $pdo->commit();
    echo 'Product seed completed.' . PHP_EOL;
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Product seeding failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
