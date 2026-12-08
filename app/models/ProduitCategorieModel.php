<?php
class ProduitCategorieModel {
  private $pdo;

  public function __construct(PDO $pdo) {
    $this->pdo = $pdo;
  }

  public function all() {
    return $this->pdo->query(
      'SELECT pc.id, pc.produit_id, p.nom AS produit,
              pc.categorie_id, c.nom AS categorie,
              pc.sous_categorie_id, sc.nom AS sous_categorie
       FROM produit_categorie pc
       JOIN produit p ON p.id = pc.produit_id
       JOIN categorie c ON c.id = pc.categorie_id
       LEFT JOIN sous_categorie sc ON sc.id = pc.sous_categorie_id
       ORDER BY pc.id DESC'
    )->fetchAll();
  }

  public function find($id) {
    $statement = $this->pdo->prepare(
      'SELECT pc.id, pc.produit_id, p.nom AS produit,
              pc.categorie_id, c.nom AS categorie,
              pc.sous_categorie_id, sc.nom AS sous_categorie
       FROM produit_categorie pc
       JOIN produit p ON p.id = pc.produit_id
       JOIN categorie c ON c.id = pc.categorie_id
       LEFT JOIN sous_categorie sc ON sc.id = pc.sous_categorie_id
       WHERE pc.id = ?'
    );
    $statement->execute([(int)$id]);
    $association = $statement->fetch();

    return $association ?: null;
  }

  public function productExists($produitId) {
    $statement = $this->pdo->prepare('SELECT 1 FROM produit WHERE id = ?');
    $statement->execute([(int)$produitId]);

    return (bool)$statement->fetchColumn();
  }

  public function categoryExists($categorieId) {
    $statement = $this->pdo->prepare('SELECT 1 FROM categorie WHERE id = ?');
    $statement->execute([(int)$categorieId]);

    return (bool)$statement->fetchColumn();
  }

  public function subcategoryBelongsToCategory($sousCategorieId, $categorieId) {
    $statement = $this->pdo->prepare(
      'SELECT 1 FROM sous_categorie WHERE id = ? AND categorie_id = ?'
    );
    $statement->execute([(int)$sousCategorieId, (int)$categorieId]);

    return (bool)$statement->fetchColumn();
  }

  public function create(array $association) {
    $statement = $this->pdo->prepare(
      'INSERT INTO produit_categorie
         (produit_id, categorie_id, sous_categorie_id)
       VALUES (?, ?, ?)'
    );
    $statement->execute([
      (int)$association['produit_id'],
      (int)$association['categorie_id'],
      $association['sous_categorie_id'] === null
        ? null
        : (int)$association['sous_categorie_id'],
    ]);

    return (int)$this->pdo->lastInsertId();
  }

  public function update($id, array $association) {
    $statement = $this->pdo->prepare(
      'UPDATE produit_categorie
       SET produit_id = ?, categorie_id = ?, sous_categorie_id = ?
       WHERE id = ?'
    );
    $statement->execute([
      (int)$association['produit_id'],
      (int)$association['categorie_id'],
      $association['sous_categorie_id'] === null
        ? null
        : (int)$association['sous_categorie_id'],
      (int)$id,
    ]);

    return $statement->rowCount() > 0;
  }

  public function delete($id) {
    $statement = $this->pdo->prepare(
      'DELETE FROM produit_categorie WHERE id = ?'
    );
    $statement->execute([(int)$id]);

    return $statement->rowCount() > 0;
  }
}
