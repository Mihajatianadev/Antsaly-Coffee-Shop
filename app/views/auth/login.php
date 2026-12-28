<?php
$escape = static function ($value) {
  return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};
$loggedIn = $loggedIn ?? false;
?>
<?php $titre = 'Connexion'; include __DIR__ . '/../partials/head.php'; require_once __DIR__ . '/../partials/art.php'; ?>
<body>
<div class="duo">
  <section class="sheet terre duo-art">
    <a class="brand" href="<?= htmlspecialchars($baseUrl) ?>/accueil"><img src="<?= htmlspecialchars($baseUrl) ?>/assets/images/logo.svg" alt="" width="48" height="48"><span>Antsaly</span></a>
    <?= antsaly_art('cappuccino') ?>
    <h1>Content de<br>vous revoir.</h1>
  </section>
  <main class="sheet blanc duo-form"><div>

  <h2>Connexion</h2>
  <?php if (!empty($success)): ?><p class="succes"><?= $escape($success) ?></p><?php endif; ?>
  <?php if (!empty($error)): ?><p class="erreur"><?= $escape($error) ?></p><?php endif; ?>
  <?php if ($loggedIn): ?>
    <p>Connecté avec l’adresse <?= $escape($email) ?>.</p>
    <p>L’API de gestion du personnel est réservée aux administrateurs : <code>/api/personnel</code>.</p>
    <form method="post" action="<?= $escape($baseUrl) ?>/logout">
      <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
      <button class="btn btn-terre" type="submit">Se déconnecter</button>
    </form>
  <?php else: ?>
    <form method="post" action="<?= $escape($baseUrl) ?>/login">
      <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
      <label class="titre field" for="email">Email</label>
      <input id="email" name="email" type="email" autocomplete="username" required maxlength="150"
             value="<?= $escape($email ?? '') ?>">
      <label class="titre field" for="password">Mot de passe</label>
      <input id="password" name="password" type="password" autocomplete="current-password" required>
      <a href="<?= $escape($baseUrl) ?>/login/mot-de-passe-oublie">Mot de passe oublié ?</a>
      <button class="btn btn-terre" type="submit">Se connecter</button>
    </form>
    <p>Pas encore de compte ? <a href="<?= $escape($baseUrl) ?>/register">S’inscrire</a></p>
    <p><a href="<?= $escape($baseUrl) ?>/accueil">Continuer vers la carte →</a></p>
  <?php endif; ?>

  </div></main>
</div>
</body>
</html>
