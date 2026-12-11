<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmer ma commande</title>
    <style>
        body { font: 16px system-ui, sans-serif; margin: 0; padding: 1.5rem; color: #182230; background: #f6f4f1; }
        .panel { max-width: 34rem; margin: 3rem auto; padding: 1.5rem; background: #fff; border-radius: 12px; box-shadow: 0 1px 3px rgba(24,34,48,.08); }
        label { display: block; margin: 1.25rem 0 .4rem; font-weight: 600; }
        input { box-sizing: border-box; width: 100%; padding: .7rem; border: 1px solid #cfd6de; border-radius: 8px; font: inherit; }
        button, a { display: inline-block; margin-top: 1rem; padding: .7rem 1rem; border: 0; border-radius: 8px; background: #3b2a20; color: #fff; font: inherit; text-decoration: none; cursor: pointer; }
        .error { color: #b42318; }
    </style>
</head>
<body>
    <main class="panel">
        <h1>Confirmer ma commande</h1>
        <p>Montant des produits : <strong><?= number_format((int)$total, 0, ',', ' ') ?> Ar</strong></p>
        <?php if (!empty($erreur)) { ?><p class="error" role="alert"><?= htmlspecialchars($erreur) ?></p><?php } ?>
        <form method="post" action="<?= htmlspecialchars($baseUrl) ?>/panier/confirmer">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <label for="telephone">Numéro de téléphone</label>
            <input id="telephone" name="telephone" type="tel" autocomplete="tel" required minlength="7" maxlength="20" placeholder="Ex. 034 12 345 67">
            <button type="submit">Valider la commande</button>
        </form>
        <a href="<?= htmlspecialchars($baseUrl) ?>/panier">Retour au panier</a>
    </main>
</body>
</html>
