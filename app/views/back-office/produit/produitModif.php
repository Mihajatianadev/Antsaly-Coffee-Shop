<?php
$escape = static function ($value) {
  return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};
$values = $values ?? [];
$errors = $errors ?? [];
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Modifier un produit</title>
  <style>
    body{font:16px system-ui,sans-serif;background:#f3f5f8;margin:0;color:#182230}
    main{max-width:720px;margin:5vh auto;padding:2rem;background:#fff;border-radius:12px;box-shadow:0 8px 30px #18223018}
    label{display:block;margin:1rem 0 .35rem;font-weight:600}
    input,textarea{box-sizing:border-box;width:100%;padding:.75rem;border:1px solid #c8d0da;border-radius:6px;font:inherit}
    textarea{min-height:100px;resize:vertical}
    button{margin-top:1.25rem;padding:.8rem 1.2rem;border:0;border-radius:6px;background:#1769aa;color:#fff;font-weight:700;cursor:pointer}
    .message{padding:.8rem 1rem;border-radius:6px}
    .error{color:#a32222;background:#fff0f0}
    .success{color:#17632d;background:#effaf2}
    .field-error{margin:.35rem 0 0;color:#a32222}
    .actions{display:flex;align-items:center;gap:1rem}
    a{color:#1769aa}
  </style>
</head>
<body>
<main>
  <h1>Modifier un produit</h1>

  <?php if (!empty($errors['_global'])): ?>
    <p class="message error" role="alert"><?= $escape($errors['_global']) ?></p>
  <?php endif; ?>
  <?php if (!empty($success)): ?>
    <p class="message success" role="status"><?= $escape($success) ?></p>
  <?php endif; ?>

  <?php if (empty($produit)): ?>
    <p><a href="<?= $escape($baseUrl) ?>/stock">Retour au stock</a></p>
  <?php else: ?>
    <form method="post" action="<?= $escape($baseUrl) ?>/produit/modifier/<?= (int)$produit['id'] ?>">
      <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">

      <label for="nom">Nom du produit</label>
      <input id="nom" name="nom" type="text" required maxlength="200"
             value="<?= $escape($values['nom'] ?? '') ?>">
      <?php if (!empty($errors['nom'])): ?><p class="field-error" role="alert"><?= $escape($errors['nom']) ?></p><?php endif; ?>

      <label for="description">Description</label>
      <textarea id="description" name="description"><?= $escape($values['description'] ?? '') ?></textarea>
      <?php if (!empty($errors['description'])): ?><p class="field-error" role="alert"><?= $escape($errors['description']) ?></p><?php endif; ?>

      <label for="ingredients">Ingrédients</label>
      <textarea id="ingredients" name="ingredients"><?= $escape($values['ingredients'] ?? '') ?></textarea>
      <?php if (!empty($errors['ingredients'])): ?><p class="field-error" role="alert"><?= $escape($errors['ingredients']) ?></p><?php endif; ?>

      <label for="prix">Prix (Ar)</label>
      <input id="prix" name="prix" type="number" min="0" step="1" required
             value="<?= $escape($values['prix'] ?? '') ?>">
      <?php if (!empty($errors['prix'])): ?><p class="field-error" role="alert"><?= $escape($errors['prix']) ?></p><?php endif; ?>

      <label for="image">Image (URL ou chemin)</label>
      <input id="image" name="image" type="text" value="<?= $escape($values['image'] ?? '') ?>">
      <?php if (!empty($errors['image'])): ?><p class="field-error" role="alert"><?= $escape($errors['image']) ?></p><?php endif; ?>

      <label for="stock_actuel">Stock actuel</label>
      <input id="stock_actuel" name="stock_actuel" type="number" min="0" step="1" required
             value="<?= $escape($values['stock_actuel'] ?? '') ?>">
      <?php if (!empty($errors['stock_actuel'])): ?><p class="field-error" role="alert"><?= $escape($errors['stock_actuel']) ?></p><?php endif; ?>

      <div class="actions">
        <button type="submit">Enregistrer les modifications</button>
        <a href="<?= $escape($baseUrl) ?>/stock">Annuler</a>
      </div>
    </form>
  <?php endif; ?>
</main>
</body>
</html>
