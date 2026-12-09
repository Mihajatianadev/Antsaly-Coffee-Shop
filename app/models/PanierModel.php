<?php
class PanierModel {
  private $pdo;

  public function __construct(PDO $pdo) {
    $this->pdo = $pdo;
  }

  public function getOrCreate($jeton) {
    $jeton = (string)$jeton;

    $statement = $this->pdo->prepare(
      'SELECT id, jeton, statut, date_creation, date_maj FROM panier WHERE jeton = ?'
    );
    $statement->execute([$jeton]);
    $panier = $statement->fetch();

    if ($panier) {
      return $panier;
    }

    $statement = $this->pdo->prepare(
      "INSERT INTO panier (jeton, statut) VALUES (?, 'ouvert')"
    );
    $statement->execute([$jeton]);

    return [
      'id' => (int)$this->pdo->lastInsertId(),
      'jeton' => $jeton,
      'statut' => 'ouvert',
    ];
  }

  public function findProduit($id) {
    $statement = $this->pdo->prepare(
      'SELECT id, nom, prix, stock_actuel FROM produit WHERE id = ?'
    );
    $statement->execute([(int)$id]);
    $produit = $statement->fetch();

    return $produit ?: null;
  }

  public function ligne($panierId, $produitId) {
    $statement = $this->pdo->prepare(
      'SELECT pl.produit_id, pl.quantite, p.nom, p.prix, p.stock_actuel,
              (pl.quantite * p.prix) AS sous_total
       FROM panier_ligne pl
       JOIN produit p ON p.id = pl.produit_id
       WHERE pl.panier_id = ? AND pl.produit_id = ?'
    );
    $statement->execute([(int)$panierId, (int)$produitId]);
    $ligne = $statement->fetch();

    return $ligne ?: null;
  }

  public function lignes($panierId) {
    $statement = $this->pdo->prepare(
      'SELECT pl.produit_id, pl.quantite, p.nom, p.prix, p.stock_actuel,
              (pl.quantite * p.prix) AS sous_total
       FROM panier_ligne pl
       JOIN produit p ON p.id = pl.produit_id
       WHERE pl.panier_id = ?
       ORDER BY pl.id'
    );
    $statement->execute([(int)$panierId]);

    return $statement->fetchAll();
  }

  public function enregistrerQuantite($panierId, $produitId, $quantite) {
    $statement = $this->pdo->prepare(
      'SELECT id FROM panier_ligne WHERE panier_id = ? AND produit_id = ?'
    );
    $statement->execute([(int)$panierId, (int)$produitId]);
    $ligne = $statement->fetch();

    if ($ligne) {
      $statement = $this->pdo->prepare(
        'UPDATE panier_ligne SET quantite = ? WHERE id = ?'
      );
      $statement->execute([(int)$quantite, (int)$ligne['id']]);
    } else {
      $statement = $this->pdo->prepare(
        'INSERT INTO panier_ligne (panier_id, produit_id, quantite) VALUES (?, ?, ?)'
      );
      $statement->execute([(int)$panierId, (int)$produitId, (int)$quantite]);
    }

    $this->touch($panierId);
  }

  public function supprimer($panierId, $produitId) {
    $statement = $this->pdo->prepare(
      'DELETE FROM panier_ligne WHERE panier_id = ? AND produit_id = ?'
    );
    $statement->execute([(int)$panierId, (int)$produitId]);
    $supprime = $statement->rowCount() > 0;

    $this->touch($panierId);

    return $supprime;
  }

  public function compter($panierId) {
    $statement = $this->pdo->prepare(
      'SELECT COALESCE(SUM(quantite), 0) FROM panier_ligne WHERE panier_id = ?'
    );
    $statement->execute([(int)$panierId]);

    return (int)$statement->fetchColumn();
  }

  public function compterParJeton($jeton) {
    $statement = $this->pdo->prepare(
      'SELECT COALESCE(SUM(pl.quantite), 0)
       FROM panier p
       JOIN panier_ligne pl ON pl.panier_id = p.id
       WHERE p.jeton = ?'
    );
    $statement->execute([(string)$jeton]);

    return (int)$statement->fetchColumn();
  }

  public function total($panierId) {
    $statement = $this->pdo->prepare(
      'SELECT COALESCE(SUM(pl.quantite * p.prix), 0)
       FROM panier_ligne pl
       JOIN produit p ON p.id = pl.produit_id
       WHERE pl.panier_id = ?'
    );
    $statement->execute([(int)$panierId]);

    return (int)$statement->fetchColumn();
  }

  private function touch($panierId) {
    $statement = $this->pdo->prepare(
      "UPDATE panier SET date_maj = datetime('now','localtime') WHERE id = ?"
    );
    $statement->execute([(int)$panierId]);
  }
}
