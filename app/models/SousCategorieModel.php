<?php
class SousCategorieModel {
  private $pdo;

  public function __construct(PDO $pdo) {
    $this->pdo = $pdo;
  }

  public function all() {
    return $this->pdo->query(
      'SELECT sc.id, sc.categorie_id, c.nom AS categorie, sc.nom
       FROM sous_categorie sc
       JOIN categorie c ON c.id = sc.categorie_id
       ORDER BY c.nom, sc.nom'
    )->fetchAll();
  }

  public function find($id) {
    $statement = $this->pdo->prepare(
      'SELECT sc.id, sc.categorie_id, c.nom AS categorie, sc.nom
       FROM sous_categorie sc
       JOIN categorie c ON c.id = sc.categorie_id
       WHERE sc.id = ?'
    );
    $statement->execute([(int)$id]);
    $sousCategorie = $statement->fetch();

    return $sousCategorie ?: null;
  }

  public function nameExists($categorieId, $nom, $exceptId = null) {
    $sql = 'SELECT 1 FROM sous_categorie WHERE categorie_id = ? AND nom = ?';
    $parameters = [(int)$categorieId, trim((string)$nom)];

    if ($exceptId !== null) {
      $sql .= ' AND id <> ?';
      $parameters[] = (int)$exceptId;
    }

    $statement = $this->pdo->prepare($sql . ' LIMIT 1');
    $statement->execute($parameters);

    return (bool)$statement->fetchColumn();
  }

  public function categoryExists($categorieId) {
    $statement = $this->pdo->prepare('SELECT 1 FROM categorie WHERE id = ?');
    $statement->execute([(int)$categorieId]);

    return (bool)$statement->fetchColumn();
  }

  public function create(array $sousCategorie) {
    $statement = $this->pdo->prepare(
      'INSERT INTO sous_categorie (categorie_id, nom) VALUES (?, ?)'
    );
    $statement->execute([
      (int)$sousCategorie['categorie_id'],
      trim((string)$sousCategorie['nom']),
    ]);

    return (int)$this->pdo->lastInsertId();
  }

  public function update($id, array $sousCategorie) {
    $statement = $this->pdo->prepare(
      'UPDATE sous_categorie SET categorie_id = ?, nom = ? WHERE id = ?'
    );
    $statement->execute([
      (int)$sousCategorie['categorie_id'],
      trim((string)$sousCategorie['nom']),
      (int)$id,
    ]);

    return $statement->rowCount() > 0;
  }

  public function delete($id) {
    $statement = $this->pdo->prepare(
      'DELETE FROM sous_categorie WHERE id = ?'
    );
    $statement->execute([(int)$id]);

    return $statement->rowCount() > 0;
  }
}
