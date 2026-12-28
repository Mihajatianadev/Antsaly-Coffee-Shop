<?php
$escape = static function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); };
?>
<?php $titre = 'Mot de passe oublié'; include __DIR__ . '/../partials/head.php'; require_once __DIR__ . '/../partials/art.php'; ?>
<body>
<div class="duo">
  <section class="sheet caramel duo-art">
    <a class="brand" href="<?= htmlspecialchars($baseUrl) ?>/accueil"><img src="<?= htmlspecialchars($baseUrl) ?>/assets/images/logo.svg" alt="" width="48" height="48"><span>Antsaly</span></a>
    <?= antsaly_art('filtre') ?>
    <h1>Ça arrive<br>à tout le monde.</h1>
  </section>
  <main class="sheet blanc duo-form"><div>

  <?php if ($step === 'email'): ?>
    <h2>Mot de passe oublié</h2>
    <p>Saisissez l’adresse email associée à votre compte.</p>
    <?php if ($error !== ''): ?><p class="erreur"><?= $escape($error) ?></p><?php endif; ?>
    <form method="post" action="<?= $escape($baseUrl) ?>/login/mot-de-passe-oublie">
      <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
      <label class="titre field" for="email">Email</label>
      <input id="email" name="email" type="email" autocomplete="email" required maxlength="150" value="<?= $escape($email) ?>">
      <button class="btn btn-terre" type="submit">Continuer</button>
    </form>
  <?php else: ?>
    <h2>Nouveau mot de passe</h2>
    <p>Choisissez un nouveau mot de passe pour <?= $escape($email) ?>.</p>
    <?php if ($error !== ''): ?><p class="erreur"><?= $escape($error) ?></p><?php endif; ?>
    <form method="post" action="<?= $escape($baseUrl) ?>/login/nouveau-mot-de-passe">
      <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
      <label class="titre field" for="password">Nouveau mot de passe</label>
      <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" maxlength="1024">
      <label class="titre field" for="confirm_password">Confirmer le nouveau mot de passe</label>
      <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" required minlength="8" maxlength="1024">
      <button class="btn btn-terre" type="submit">Modifier le mot de passe</button>
    </form>
  <?php endif; ?>
  <p><a href="<?= $escape($baseUrl) ?>/login">Retour à la connexion</a></p>

  </div></main>
</div>
</body>
</html>
