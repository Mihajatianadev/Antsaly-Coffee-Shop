<table>
  <thead>
    <tr>
      <th>N° commande</th>
      <th>Date</th>
      <th>Téléphone</th>
      <th>Articles</th>
      <th>Total</th>
      <th>Statut</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($listeCommandes as $commande): ?>
      <tr>
        <td>#<?= (int)$commande['id'] ?></td>
        <td><?= $escape($commande['date_commande']) ?></td>
        <td><?= $escape($commande['telephone_client']) ?></td>
        <td><?= $escape($commande['articles'] ?: 'Aucun article') ?></td>
        <td><?= number_format((int)$commande['total_produits'], 0, ',', ' ') ?> Ar</td>
        <td><span class="status"><?= $escape($commande['statut']) ?></span></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
