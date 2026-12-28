<?php
$escape = static function ($value) {
  return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};
$values = $values ?? [];
$errors = $errors ?? [];
?>
<?php $titre = 'Inscription'; include __DIR__ . '/../partials/head.php'; require_once __DIR__ . '/../partials/art.php'; ?>
<body>
<div class="duo">
  <section class="sheet pistache duo-art">
    <a class="brand" href="<?= htmlspecialchars($baseUrl) ?>/accueil"><img src="<?= htmlspecialchars($baseUrl) ?>/assets/images/logo.svg" alt="" width="48" height="48"><span>Antsaly</span></a>
    <?= antsaly_art('thé') ?>
    <h1>Bienvenue<br>dans l’équipe.</h1>
  </section>
  <main class="sheet blanc duo-form"><div>

  <h2>Créer un compte</h2>
  <p>Les inscriptions publiques reçoivent le rôle serveur et le statut actif.</p>
  <?php if (!empty($errors['_global'])): ?>
    <p class="erreur"><?= $escape($errors['_global']) ?></p>
  <?php endif; ?>
  <form method="post" action="<?= $escape($baseUrl) ?>/register">
    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
    <label class="titre field" for="prenom">Prénom</label>
    <input id="prenom" name="prenom" autocomplete="given-name" required minlength="2" maxlength="100"
           value="<?= $escape($values['prenom'] ?? '') ?>">
    <?php if (!empty($errors['prenom'])): ?><p class="erreur"><?= $escape($errors['prenom']) ?></p><?php endif; ?>

    <label class="titre field" for="email">Email</label>
    <input id="email" name="email" type="email" autocomplete="email" required maxlength="150"
           value="<?= $escape($values['email'] ?? '') ?>">
    <?php if (!empty($errors['email'])): ?><p class="erreur"><?= $escape($errors['email']) ?></p><?php endif; ?>

    <label class="titre field" for="password">Mot de passe</label>
    <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8">
    <?php if (!empty($errors['password'])): ?><p class="erreur"><?= $escape($errors['password']) ?></p><?php endif; ?>

    <label class="titre field" for="confirm_password">Confirmer le mot de passe</label>
    <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" required minlength="8">
    <?php if (!empty($errors['confirm_password'])): ?><p class="erreur"><?= $escape($errors['confirm_password']) ?></p><?php endif; ?>

    <button class="btn btn-terre" type="submit">S’inscrire</button>
  </form>
  <p>Déjà inscrit ? <a href="<?= $escape($baseUrl) ?>/login"> Se connecter</a></p>

  </div></main>
</div>
</body>
</html>
