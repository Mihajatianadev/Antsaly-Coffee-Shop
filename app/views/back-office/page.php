<?php
$escape = static function ($value) {
  return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};
$role = $personnel['role'];
$canAdmin = $role === 'admin';
?>
<?php $titre = $title; include __DIR__ . '/../partials/head.php'; require_once __DIR__ . '/../partials/art.php'; ?>
<body>
<div class="office">
  <aside class="sheet expresso">
    <a class="brand" href="<?= $escape($baseUrl) ?>/accueil"><img src="<?= $escape($baseUrl) ?>/assets/images/logo.svg" alt="" width="44" height="44"><span>Antsaly<small>équipe</small></span></a>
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
      <button class="btn btn-small btn-line" type="submit">Se déconnecter</button>
    </form>
  </aside>
  <main>
    <div class="sheet caramel"><h1><?= $escape($title) ?></h1><p>Connecté : <?= $escape($personnel['prenom']) ?> (<?= $escape($role) ?>)</p></div>
    <?php if ($page === 'dashboard'): ?>
      <?php if (empty($commandesDisponibles)): ?>
        <div class="sheet blanc">Les tableaux de commandes apparaîtront après l’application de la migration de la table commande.</div>
      <?php else: ?>
        <section class="stats" aria-label="Indicateurs des commandes">
          <article class="sheet terre"><p>Commandes au total</p><p class="price num"><?= (int)$statsCommandes['nombre'] ?></p></article>
          <article class="sheet pistache"><p>Commandes aujourd’hui</p><p class="price num"><?= (int)$statsCommandes['aujourd_hui'] ?></p></article>
          <article class="sheet rose"><p>En attente</p><p class="price num"><?= (int)$statsCommandes['en_attente'] ?></p></article>
          <article class="sheet expresso"><p>Total des commandes</p><p class="price num"><?= number_format((int)$statsCommandes['chiffre_affaires'], 0, ',', ' ') ?> Ar</p></article>
        </section>
        <section class="sheet blanc">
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
      <div class="sheet blanc">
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
        <div class="sheet blanc">La table des mouvements de stock n’existe pas encore. Appliquez la migration 005 pour la créer.</div>
      <?php else: ?>
        <?php if (!empty($mouvementMessage)): ?><div class="sheet blanc" role="status"><?= $escape($mouvementMessage) ?></div><?php endif; ?>
        <section class="sheet blanc">
          <h2>Enregistrer un mouvement</h2>
          <?php if (empty($produits)): ?>
            <p class="muted">Ajoutez d’abord un produit au catalogue.</p>
          <?php else: ?>
            <form class="form-grid" method="post" action="<?= $escape($baseUrl) ?>/mouvements-stock/ajouter">
              <input type="hidden" name="csrf_token" value="<?= $escape(AuthController::csrfToken()) ?>">
              <label class="titre field" for="produit-stock">Produit</label>
              <select id="produit-stock" name="produit_id" required>
                <option value="">Choisir un produit</option>
                <?php foreach ($produits as $produit): ?>
                  <option value="<?= (int)$produit['id'] ?>"><?= $escape($produit['nom']) ?> (stock : <?= (int)$produit['stock_actuel'] ?>)</option>
                <?php endforeach; ?>
              </select>
              <label class="titre field" for="type-mouvement">Type</label>
              <select id="type-mouvement" name="type" required>
                <option value="entree">Entrée</option>
                <option value="sortie">Sortie</option>
              </select>
              <label class="titre field" for="quantite-mouvement">Quantité</label>
              <input id="quantite-mouvement" name="quantite" type="number" min="1" step="1" required>
              <p><button class="btn btn-terre" type="submit">Enregistrer le mouvement</button></p>
            </form>
          <?php endif; ?>
        </section>
        <section class="sheet blanc">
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
      <div class="sheet blanc">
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
                        <button class="btn btn-small" type="submit">Remettre</button>
                      </form>
                      <button class="btn btn-small btn-terre" type="button">Supprimer définitivement</button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    <?php elseif ($page === 'stock'): ?>
      <div class="sheet blanc">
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
              <td class="num"><?= number_format((int)$produit['prix'], 0, ',', ' ') ?> Ar</td>
              <td>
                <a href="<?= $escape($baseUrl) ?>/produit/modifier/<?= (int)$produit['id'] ?>" class="btn btn-small btn-line">Modifier</a>
                <form method="post" action="<?= $escape($baseUrl) ?>/produit/supprimer/<?= (int)$produit['id'] ?>" style="display:inline">
                  <input type="hidden" name="csrf_token" value="<?= $escape(AuthController::csrfToken()) ?>">
                  <button class="btn btn-small btn-terre" type="submit" onclick="return confirm('Déplacer ce produit dans la corbeille ?')">Supprimer</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="sheet blanc">Fonctionnalité <?= $escape($title) ?> prête à être reliée aux données du projet.</div>
    <?php endif; ?>
  </main>
</div>
</body>
</html>
