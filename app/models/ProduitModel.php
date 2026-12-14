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
       WHERE deleted_at IS NULL
       ORDER BY id DESC'
    )->fetchAll();
  }

  public function paginate($page = 1, $limit = 10, $produit = null, $categorie_id = null, $sous_categorie_id = null) {
    $produit = trim((string)($produit ?? ''));
    $produit = $produit === '' ? null : $produit;
    $categorie_id = ($categorie_id === null || $categorie_id === '') ? null : (int)$categorie_id;
    $sous_categorie_id = ($sous_categorie_id === null || $sous_categorie_id === '') ? null : (int)$sous_categorie_id;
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
            
            WHERE p.deleted_at IS NULL';

    if ($produit !== null) {
        $sql .= ' AND LOWER(TRIM(p.nom)) LIKE LOWER(:produit)';
    }

    if ($categorie_id !== null) {
        $sql .= ' AND c.id = :categorie_id';
    }

    if ($sous_categorie_id !== null) {
        $sql .= ' AND sc.id = :sous_categorie_id';
    }

    $sql .= ' ORDER BY p.id DESC
            LIMIT :limit OFFSET :offset';
    
    $stmt = $this->pdo->prepare($sql);

    if ($produit !== null) {
        $stmt->bindValue(':produit', '%' . $produit . '%', PDO::PARAM_STR);
    }

    if ($categorie_id !== null) {
        $stmt->bindValue(':categorie_id', $categorie_id, PDO::PARAM_INT);
    }

    if ($sous_categorie_id !== null) {
        $stmt->bindValue(':sous_categorie_id', $sous_categorie_id, PDO::PARAM_INT);
    }

    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $stmt->execute();

    return $stmt->fetchAll();
  }

  public function countPaginated($produit = null, $categorie_id = null, $sous_categorie_id = null) {
    $produit = trim((string)($produit ?? ''));
    $produit = $produit === '' ? null : $produit;
    $categorie_id = ($categorie_id === null || $categorie_id === '') ? null : (int)$categorie_id;
    $sous_categorie_id = ($sous_categorie_id === null || $sous_categorie_id === '') ? null : (int)$sous_categorie_id;

    $sql = 'SELECT COUNT(DISTINCT p.id)
            FROM produit p
            LEFT JOIN produit_categorie pc ON pc.produit_id = p.id
            LEFT JOIN categorie c ON c.id = pc.categorie_id
            LEFT JOIN sous_categorie sc ON sc.id = pc.sous_categorie_id
            WHERE p.deleted_at IS NULL';

    if ($produit !== null) {
      $sql .= ' AND LOWER(TRIM(p.nom)) LIKE LOWER(:produit)';
    }
    if ($categorie_id !== null) {
      $sql .= ' AND c.id = :categorie_id';
    }
    if ($sous_categorie_id !== null) {
      $sql .= ' AND sc.id = :sous_categorie_id';
    }

    $stmt = $this->pdo->prepare($sql);
    if ($produit !== null) {
      $stmt->bindValue(':produit', '%' . $produit . '%', PDO::PARAM_STR);
    }
    if ($categorie_id !== null) {
      $stmt->bindValue(':categorie_id', $categorie_id, PDO::PARAM_INT);
    }
    if ($sous_categorie_id !== null) {
      $stmt->bindValue(':sous_categorie_id', $sous_categorie_id, PDO::PARAM_INT);
    }
    $stmt->execute();

    return (int)$stmt->fetchColumn();
  }

  public function find($id) {
    $statement = $this->pdo->prepare(
      'SELECT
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

        WHERE p.id = ? AND p.deleted_at IS NULL'
    );
    $statement->execute([(int)$id]);
    $produit = $statement->fetch();

    return $produit ?: null;
  }

  public function exists($id) {
    $statement = $this->pdo->prepare('SELECT 1 FROM produit WHERE id = ? AND deleted_at IS NULL');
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
    $statement = $this->pdo->prepare(
      "UPDATE produit SET deleted_at = datetime('now','localtime')
       WHERE id = ? AND deleted_at IS NULL"
    );
    $statement->execute([(int)$id]);

    return $statement->rowCount() > 0;
  }

  public function restore($id) {
    $statement = $this->pdo->prepare(
      "UPDATE produit SET deleted_at = NULL
       WHERE id = ? AND deleted_at IS NOT NULL"
    );
    $statement->execute([(int)$id]);

    return $statement->rowCount() > 0;
  }

  public function deleted() {
    return $this->pdo->query(
      'SELECT id, nom, prix, stock_actuel, deleted_at
       FROM produit WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC, id DESC'
    )->fetchAll();
  }
}
