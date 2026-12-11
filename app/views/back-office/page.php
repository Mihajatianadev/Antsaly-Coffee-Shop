<?php
$escape = static function ($value) {
  return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};
$role = $personnel['role'];
$canAdmin = $role === 'admin';
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $escape($title) ?></title>
  <style>
    body{font:16px system-ui,sans-serif;background:#f3f5f8;margin:0;color:#182230}
    .layout{display:grid;grid-template-columns:240px 1fr;min-height:100vh}
    aside{background:#182230;color:#fff;padding:1.25rem}
    aside h2{font-size:1.1rem;margin:0 0 1.5rem}
    nav a{display:block;padding:.7rem;border-radius:6px;color:#fff;text-decoration:none;margin:.25rem 0}
    nav a.active,nav a:hover{background:#1769aa}
    main{padding:2rem}
    table{width:100%;border-collapse:collapse;background:#fff}
    th,td{padding:.75rem;border-bottom:1px solid #dfe4ea;text-align:left}
    .card{background:#fff;border-radius:10px;padding:1.25rem;margin-bottom:1rem}
    .stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:1rem}
    .stat{background:#fff;border-radius:10px;padding:1.25rem}
    .stat-label{color:#657386;margin:0 0 .5rem}
    .stat-value{font-size:1.6rem;font-weight:700;margin:0}
    .table-wrap{overflow-x:auto}
    .muted{color:#657386}
    .status{display:inline-block;padding:.2rem .55rem;border-radius:999px;background:#edf2f7}
    .logout{margin-top:1.5rem;background:transparent;border:1px solid #9aa7b5;color:#fff;padding:.65rem;width:100%;border-radius:6px;cursor:pointer}
    @media(max-width:700px){.layout{grid-template-columns:1fr}aside{padding:1rem}main{padding:1rem}}
  </style>
</head>
<body>
<div class="layout">
  <aside>
    <h2>Coffee Shop</h2>
    <nav>
      <?php if ($canAdmin): ?>
        <a class="<?= $page === 'dashboard' ? 'active' : '' ?>" href="<?= $escape($baseUrl) ?>/dashboard">Tableau de bord</a>
        <a class="<?= $page === 'reservations' ? 'active' : '' ?>" href="<?= $escape($baseUrl) ?>/reservations">Réservations</a>
        <a class="<?= $page === 'commandes' ? 'active' : '' ?>" href="<?= $escape($baseUrl) ?>/commandes">Commandes</a>
      <?php endif; ?>
      <?php if ($canAdmin || $role === 'inventoriste'): ?>
        <a class="<?= $page === 'stock' ? 'active' : '' ?>" href="<?= $escape($baseUrl) ?>/stock">Stock</a>
      <?php endif; ?>
      <?php if ($canAdmin || $role === 'serveur'): ?>
        <a class="<?= $page === 'paie' ? 'active' : '' ?>" href="<?= $escape($baseUrl) ?>/paie">Gestion de la paie</a>
      <?php endif; ?>
    </nav>
    <form method="post" action="<?= $escape($baseUrl) ?>/logout">
      <input type="hidden" name="csrf_token" value="<?= $escape(AuthController::csrfToken()) ?>">
      <button class="logout" type="submit">Se déconnecter</button>
    </form>
  </aside>
  <main>
    <h1><?= $escape($title) ?></h1>
    <div class="card">
      Connecté : <?= $escape($personnel['prenom']) ?> (<?= $escape($role) ?>)
    </div>
    <?php if ($page === 'dashboard'): ?>
      <?php if (empty($commandesDisponibles)): ?>
        <div class="card">Les tableaux de commandes apparaîtront après l’application de la migration de la table commande.</div>
      <?php else: ?>
        <section class="stats" aria-label="Indicateurs des commandes">
          <article class="stat"><p class="stat-label">Commandes au total</p><p class="stat-value"><?= (int)$statsCommandes['nombre'] ?></p></article>
          <article class="stat"><p class="stat-label">Commandes aujourd’hui</p><p class="stat-value"><?= (int)$statsCommandes['aujourd_hui'] ?></p></article>
          <article class="stat"><p class="stat-label">En attente</p><p class="stat-value"><?= (int)$statsCommandes['en_attente'] ?></p></article>
          <article class="stat"><p class="stat-label">Total des commandes</p><p class="stat-value"><?= number_format((int)$statsCommandes['chiffre_affaires'], 0, ',', ' ') ?> Ar</p></article>
        </section>
        <section class="card">
          <h2>Commandes récentes</h2>
          <?php if (empty($dernieresCommandes)): ?>
            <p class="muted">Aucune commande pour le moment.</p>
          <?php else: ?>
            <div class="table-wrap"><?php $listeCommandes = $dernieresCommandes; include __DIR__ . '/partials/commandes-table.php'; ?></div>
          <?php endif; ?>
          <p><a href="<?= $escape($baseUrl) ?>/commandes">Voir toutes les commandes</a></p>
        </section>
      <?php endif; ?>
    <?php elseif ($page === 'commandes'): ?>
      <div class="card">
        <?php if (empty($commandesDisponibles)): ?>
          <p class="muted">La table des commandes n’existe pas encore. Appliquez la migration prévue pour la créer.</p>
        <?php elseif (empty($commandes)): ?>
          <p class="muted">Aucune commande pour le moment.</p>
        <?php else: ?>
          <div class="table-wrap"><?php $listeCommandes = $commandes; include __DIR__ . '/partials/commandes-table.php'; ?></div>
        <?php endif; ?>
      </div>
    <?php elseif ($page === 'stock'): ?>
      <div class="card">
        <table>
          <thead>
            <tr>
              <th>Produit</th>
              <th>Stock actuel</th>
              <th>Prix</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach (($produits ?? []) as $produit): ?>
            <tr>
              <td><?= $escape($produit['nom']) ?></td>
              <td><?= (int)$produit['stock_actuel'] ?></td>
              <td><?= (int)$produit['prix'] ?></td>
              <td>
                <a href="<?= $escape($baseUrl) ?>/produit/modifier/<?= (int)$produit['id'] ?>">Modifier</a>
                <a href="" onclick="return confirm('Voulez-vous vraiment supprimer ce produit ?')">Supprimer</a>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="card">Fonctionnalité <?= $escape($title) ?> prête à être reliée aux données du projet.</div>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
