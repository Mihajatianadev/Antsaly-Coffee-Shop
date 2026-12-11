<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commande confirmée</title>
    <style>
        body { font: 16px system-ui, sans-serif; margin: 0; padding: 1.5rem; color: #182230; background: #f6f4f1; }
        main { max-width: 34rem; margin: 3rem auto; padding: 1.5rem; background: #fff; border-radius: 12px; }
        a { display: inline-block; margin-top: 1rem; padding: .7rem 1rem; border-radius: 8px; background: #3b2a20; color: #fff; text-decoration: none; }
    </style>
</head>
<body>
    <main>
        <h1>Commande enregistrée</h1>
        <p>Votre commande n°<?= (int)$commandeId ?> a bien été enregistrée.</p>
        <a href="<?= htmlspecialchars($baseUrl) ?>/accueil">Retour au catalogue</a>
    </main>
</body>
</html>
