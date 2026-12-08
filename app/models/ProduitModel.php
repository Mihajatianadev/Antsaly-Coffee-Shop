<?php
class ProduitModel {
  private $pdo;

  public function __construct(PDO $pdo) {
    $this->pdo = $pdo;
  }

  public function all() {
    return $this->pdo->query(
      'SELECT id, nom, description, ingredients, prix, image, stock_actuel, date_creation
       FROM produit
       ORDER BY id DESC'
    )->fetchAll();
  }

  public function find($id) {
    $statement = $this->pdo->prepare(
      'SELECT id, nom, description, ingredients, prix, image, stock_actuel, date_creation
       FROM produit
       WHERE id = ?'
    );
    $statement->execute([(int)$id]);
    $produit = $statement->fetch();

    return $produit ?: null;
  }

  public function exists($id) {
    $statement = $this->pdo->prepare('SELECT 1 FROM produit WHERE id = ?');
    $statement->execute([(int)$id]);

    return (bool)$statement->fetchColumn();
  }

  public function create(array $produit) {
    $statement = $this->pdo->prepare(
      'INSERT INTO produit
         (nom, description, ingredients, prix, image, stock_actuel)
       VALUES (?, ?, ?, ?, ?, ?)'
    );
    $statement->execute([
      trim((string)$produit['nom']),
      $produit['description'],
      $produit['ingredients'],
      (int)$produit['prix'],
      $produit['image'],
      (int)$produit['stock_actuel'],
    ]);

    return (int)$this->pdo->lastInsertId();
  }

  public function update($id, array $produit) {
    $statement = $this->pdo->prepare(
      'UPDATE produit
       SET nom = ?, description = ?, ingredients = ?, prix = ?, image = ?, stock_actuel = ?
       WHERE id = ?'
    );
    $statement->execute([
      trim((string)$produit['nom']),
      $produit['description'],
      $produit['ingredients'],
      (int)$produit['prix'],
      $produit['image'],
      (int)$produit['stock_actuel'],
      (int)$id,
    ]);

    return $statement->rowCount() > 0;
  }

  public function delete($id) {
    $statement = $this->pdo->prepare('DELETE FROM produit WHERE id = ?');
    $statement->execute([(int)$id]);

    return $statement->rowCount() > 0;
  }
}
