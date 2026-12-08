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

  public function paginate($page = 1, $limit = 10, $categorie_id = null, $sous_categorie_id = null) {
    $offset = ($page - 1) * $limit;

    $sql = 'SELECT
                p.id,
                p.nom,
                p.description,
                p.ingredients,
                p.prix,
                p.image,
                p.stock_actuel,
                p.date_creation,
                c.nom AS categorie,
                sc.nom AS sous_categorie

            FROM produit p

            LEFT JOIN produit_categorie pc ON pc.produit_id = p.id
            LEFT JOIN categorie c ON c.id = pc.categorie_id
            LEFT JOIN sous_categorie sc ON sc.id = pc.sous_categorie_id
            
            WHERE 1=1';

    if ($categorie_id !== null) {
        $sql .= ' AND c.id = :categorie_id';
    }

    if ($sous_categorie_id !== null) {
        $sql .= ' AND sc.id = :sous_categorie_id';
    }

    $sql .= ' ORDER BY p.id DESC
            LIMIT :limit OFFSET :offset';
    
    $stmt = $this->pdo->prepare($sql);

    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $stmt->execute();

    return $stmt->fetchAll();
  }

  public function count() {
    return $this->pdo
        ->query('SELECT COUNT(*) FROM produit')
        ->fetchColumn();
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
