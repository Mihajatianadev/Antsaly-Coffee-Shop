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

  public function statut($panierId) {
    $statement = $this->pdo->prepare('SELECT statut FROM panier WHERE id = ?');
    $statement->execute([(int)$panierId]);
    return $statement->fetchColumn() ?: null;
  }

  public function valider($panierId) {
    $statement = $this->pdo->prepare(
      "UPDATE panier SET statut = 'valide', date_maj = datetime('now','localtime')
       WHERE id = ? AND statut = 'ouvert'
         AND EXISTS (SELECT 1 FROM panier_ligne WHERE panier_id = panier.id)"
    );
    $statement->execute([(int)$panierId]);
    return $statement->rowCount() > 0;
  }

  public function creerCommande($panierId, $telephone) {
    $this->pdo->beginTransaction();
    try {
      $statement = $this->pdo->prepare(
        "SELECT id FROM panier WHERE id = ? AND statut = 'valide'"
      );
      $statement->execute([(int)$panierId]);
      if (!$statement->fetchColumn()) {
        throw new DomainException('Ce panier n’est pas en attente de confirmation.');
      }

      $total = $this->total($panierId);
      if ($this->compter($panierId) <= 0) {
        throw new DomainException('Le panier est vide.');
      }

      $statement = $this->pdo->prepare(
        'INSERT INTO commande (panier_id, total_produits, telephone_client) VALUES (?, ?, ?)'
      );
      $statement->execute([(int)$panierId, $total, $telephone]);
      $commandeId = (int)$this->pdo->lastInsertId();

      $statement = $this->pdo->prepare(
        'INSERT INTO commande_ligne (commande_id, produit_id, quantite, prix_unitaire)
         SELECT ?, pl.produit_id, pl.quantite, p.prix
         FROM panier_ligne pl JOIN produit p ON p.id = pl.produit_id
         WHERE pl.panier_id = ?'
      );
      $statement->execute([$commandeId, (int)$panierId]);

      $statement = $this->pdo->prepare('DELETE FROM panier_ligne WHERE panier_id = ?');
      $statement->execute([(int)$panierId]);

      $this->pdo->commit();
      return $commandeId;
    } catch (Throwable $e) {
      if ($this->pdo->inTransaction()) $this->pdo->rollBack();
      throw $e;
    }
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
    if ($this->statut($panierId) !== 'ouvert') return false;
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
    return true;
  }

  public function supprimer($panierId, $produitId) {
    if ($this->statut($panierId) !== 'ouvert') return false;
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
