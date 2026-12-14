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
    .btn{display:inline-block;padding:.4rem .65rem;border:0;border-radius:5px;background:#1769aa;color:#fff;text-decoration:none;font:inherit;cursor:pointer}
    .btn-danger{background:#b42318}
    label{display:block;margin:.9rem 0 .35rem;font-weight:600}
    input,select{box-sizing:border-box;width:100%;max-width:34rem;padding:.65rem;border:1px solid #cbd3dd;border-radius:6px;font:inherit;background:#fff}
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
        <a class="<?= $page === 'corbeille' ? 'active' : '' ?>" href="<?= $escape($baseUrl) ?>/corbeille">Corbeille</a>
        <a class="<?= $page === 'mouvements-stock' ? 'active' : '' ?>" href="<?= $escape($baseUrl) ?>/mouvements-stock">Mouvements de stock</a>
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
    <?php elseif ($page === 'mouvements-stock'): ?>
      <?php if (empty($mouvementsDisponibles)): ?>
        <div class="card">La table des mouvements de stock n’existe pas encore. Appliquez la migration 005 pour la créer.</div>
      <?php else: ?>
        <?php if (!empty($mouvementMessage)): ?><div class="card" role="status"><?= $escape($mouvementMessage) ?></div><?php endif; ?>
        <section class="card">
          <h2>Enregistrer un mouvement</h2>
          <?php if (empty($produits)): ?>
            <p class="muted">Ajoutez d’abord un produit au catalogue.</p>
          <?php else: ?>
            <form method="post" action="<?= $escape($baseUrl) ?>/mouvements-stock/ajouter">
              <input type="hidden" name="csrf_token" value="<?= $escape(AuthController::csrfToken()) ?>">
              <label for="produit-stock">Produit</label>
              <select id="produit-stock" name="produit_id" required>
                <option value="">Choisir un produit</option>
                <?php foreach ($produits as $produit): ?>
                  <option value="<?= (int)$produit['id'] ?>"><?= $escape($produit['nom']) ?> (stock : <?= (int)$produit['stock_actuel'] ?>)</option>
                <?php endforeach; ?>
              </select>
              <label for="type-mouvement">Type</label>
              <select id="type-mouvement" name="type" required>
                <option value="entree">Entrée</option>
                <option value="sortie">Sortie</option>
              </select>
              <label for="quantite-mouvement">Quantité</label>
              <input id="quantite-mouvement" name="quantite" type="number" min="1" step="1" required>
              <button class="logout" style="width:auto;background:#1769aa;border:0" type="submit">Enregistrer le mouvement</button>
            </form>
          <?php endif; ?>
        </section>
        <section class="card">
          <h2>Historique des mouvements</h2>
          <?php if (empty($mouvements)): ?>
            <p class="muted">Aucun mouvement de stock pour le moment.</p>
          <?php else: ?>
            <div class="table-wrap">
              <table>
                <thead><tr><th>Date</th><th>Produit</th><th>Type</th><th>Quantité</th></tr></thead>
                <tbody>
                  <?php foreach ($mouvements as $mouvement): ?>
                    <tr>
                      <td><?= $escape($mouvement['date_mouvement']) ?></td>
                      <td><?= $escape($mouvement['produit']) ?></td>
                      <td><?= $mouvement['type'] === 'entree' ? 'Entrée' : ($mouvement['type'] === 'sortie' ? 'Sortie' : $escape($mouvement['type'])) ?></td>
                      <td><?= (int)$mouvement['quantite'] ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
      <?php endif; ?>
    <?php elseif ($page === 'corbeille'): ?>
      <div class="card">
        <?php if (empty($produitsSupprimes)): ?>
          <p class="muted">La corbeille est vide.</p>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Produit</th><th>Prix</th><th>Stock</th><th>Date de suppression</th><th>Actions</th></tr></thead>
              <tbody>
                <?php foreach ($produitsSupprimes as $produit): ?>
                  <tr>
                    <td><?= $escape($produit['nom']) ?></td>
                    <td><?= number_format((int)$produit['prix'], 0, ',', ' ') ?> Ar</td>
                    <td><?= (int)$produit['stock_actuel'] ?></td>
                    <td><?= $escape($produit['deleted_at']) ?></td>
                    <td>
                      <form method="post" action="<?= $escape($baseUrl) ?>/produit/remettre/<?= (int)$produit['id'] ?>" style="display:inline">
                        <input type="hidden" name="csrf_token" value="<?= $escape(AuthController::csrfToken()) ?>">
                        <button class="btn" type="submit">Remettre</button>
                      </form>
                      <button class="btn btn-danger" type="button">Supprimer définitivement</button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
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
                <form method="post" action="<?= $escape($baseUrl) ?>/produit/supprimer/<?= (int)$produit['id'] ?>" style="display:inline">
                  <input type="hidden" name="csrf_token" value="<?= $escape(AuthController::csrfToken()) ?>">
                  <button class="btn btn-danger" type="submit" onclick="return confirm('Déplacer ce produit dans la corbeille ?')">Supprimer</button>
                </form>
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
