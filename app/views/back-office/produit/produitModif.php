<?php
$escape = static function ($value) {
  return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};
$values = $values ?? [];
$errors = $errors ?? [];
?>
<?php $titre = 'Modifier un produit'; include __DIR__ . '/../../partials/head.php'; require_once __DIR__ . '/../../partials/art.php'; ?>
<body>
<main class="sheet blanc form-grid" style="margin:4vh auto">
  <h1>Modifier un produit</h1>

  <?php if (!empty($errors['_global'])): ?>
    <p class="erreur" role="alert"><?= $escape($errors['_global']) ?></p>
  <?php endif; ?>
  <?php if (!empty($success)): ?>
    <p class="succes" role="status"><?= $escape($success) ?></p>
  <?php endif; ?>

  <?php if (empty($produit)): ?>
    <p><a href="<?= $escape($baseUrl) ?>/stock">Retour au stock</a></p>
  <?php else: ?>
    <form method="post" action="<?= $escape($baseUrl) ?>/produit/modifier/<?= (int)$produit['id'] ?>">
      <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">

      <label class="titre field" for="nom">Nom du produit</label>
      <input id="nom" name="nom" type="text" required maxlength="200"
             value="<?= $escape($values['nom'] ?? '') ?>">
      <?php if (!empty($errors['nom'])): ?><p class="erreur" role="alert"><?= $escape($errors['nom']) ?></p><?php endif; ?>

      <label class="titre field" for="description">Description</label>
      <textarea id="description" name="description"><?= $escape($values['description'] ?? '') ?></textarea>
      <?php if (!empty($errors['description'])): ?><p class="erreur" role="alert"><?= $escape($errors['description']) ?></p><?php endif; ?>

      <label class="titre field" for="ingredients">Ingrédients</label>
      <textarea id="ingredients" name="ingredients"><?= $escape($values['ingredients'] ?? '') ?></textarea>
      <?php if (!empty($errors['ingredients'])): ?><p class="erreur" role="alert"><?= $escape($errors['ingredients']) ?></p><?php endif; ?>

      <label class="titre field" for="prix">Prix (Ar)</label>
      <input id="prix" name="prix" type="number" min="0" step="1" required
             value="<?= $escape($values['prix'] ?? '') ?>">
      <?php if (!empty($errors['prix'])): ?><p class="erreur" role="alert"><?= $escape($errors['prix']) ?></p><?php endif; ?>

      <label class="titre field" for="image">Image (URL ou chemin)</label>
      <input id="image" name="image" type="text" value="<?= $escape($values['image'] ?? '') ?>">
      <?php if (!empty($errors['image'])): ?><p class="erreur" role="alert"><?= $escape($errors['image']) ?></p><?php endif; ?>

      <label class="titre field" for="stock_actuel">Stock actuel</label>
      <input id="stock_actuel" name="stock_actuel" type="number" min="0" step="1" required
             value="<?= $escape($values['stock_actuel'] ?? '') ?>">
      <?php if (!empty($errors['stock_actuel'])): ?><p class="erreur" role="alert"><?= $escape($errors['stock_actuel']) ?></p><?php endif; ?>

      <div class="actions">
        <button class="btn btn-terre" type="submit">Enregistrer les modifications</button>
        <a href="<?= $escape($baseUrl) ?>/stock">Annuler</a>
      </div>
    </form>
  <?php endif; ?>
</main>
</body>
</html>
