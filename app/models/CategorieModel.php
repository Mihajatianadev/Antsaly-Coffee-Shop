<?php
class CategorieModel {
  private $pdo;

  public function __construct(PDO $pdo) {
    $this->pdo = $pdo;
  }

  public function all() {
    return $this->pdo->query(
      'SELECT id, nom FROM categorie ORDER BY nom'
    )->fetchAll();
  }

  public function find($id) {
    $statement = $this->pdo->prepare(
      'SELECT id, nom FROM categorie WHERE id = ?'
    );
    $statement->execute([(int)$id]);
    $categorie = $statement->fetch();

    return $categorie ?: null;
  }

  public function nameExists($nom, $exceptId = null) {
    $sql = 'SELECT 1 FROM categorie WHERE nom = ?';
    $parameters = [trim((string)$nom)];

    if ($exceptId !== null) {
      $sql .= ' AND id <> ?';
      $parameters[] = (int)$exceptId;
    }

    $statement = $this->pdo->prepare($sql . ' LIMIT 1');
    $statement->execute($parameters);

    return (bool)$statement->fetchColumn();
  }

  public function exists($id) {
    $statement = $this->pdo->prepare('SELECT 1 FROM categorie WHERE id = ?');
    $statement->execute([(int)$id]);

    return (bool)$statement->fetchColumn();
  }

  public function create(array $categorie) {
    $statement = $this->pdo->prepare(
      'INSERT INTO categorie (nom) VALUES (?)'
    );
    $statement->execute([trim((string)$categorie['nom'])]);

    return (int)$this->pdo->lastInsertId();
  }

  public function update($id, array $categorie) {
    $statement = $this->pdo->prepare(
      'UPDATE categorie SET nom = ? WHERE id = ?'
    );
    $statement->execute([
      trim((string)$categorie['nom']),
      (int)$id,
    ]);

    return $statement->rowCount() > 0;
  }

  public function delete($id) {
    $statement = $this->pdo->prepare('DELETE FROM categorie WHERE id = ?');
    $statement->execute([(int)$id]);

    return $statement->rowCount() > 0;
  }
}
