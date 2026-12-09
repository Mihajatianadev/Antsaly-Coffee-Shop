<?php
class PersonnelModel {
  private $pdo;

  public function __construct(PDO $pdo) {
    $this->pdo = $pdo;
  }

  public function all() {
    $statement = $this->pdo->query(
      'SELECT p.id, p.prenom, p.email, p.date_entree, p.date_sortie,
              s.nom AS statut, r.nom AS role
       FROM personnel p
       JOIN statut s ON s.id = p.statut_id
       JOIN role r ON r.id = p.role_id
       ORDER BY p.id DESC'
    );

    return $statement->fetchAll();
  }

  public function find($id) {
    $statement = $this->pdo->prepare(
      'SELECT p.id, p.prenom, p.email, p.date_entree, p.date_sortie,
              p.statut_id, p.role_id, s.nom AS statut, r.nom AS role
       FROM personnel p
       JOIN statut s ON s.id = p.statut_id
       JOIN role r ON r.id = p.role_id
       WHERE p.id = ?'
    );
    $statement->execute([(int)$id]);
    $personnel = $statement->fetch();

    return $personnel ?: null;
  }

  public function findByEmail($email) {
    $statement = $this->pdo->prepare(
      'SELECT p.id, p.prenom, p.email, p.mot_de_passe, p.date_entree,
              p.date_sortie, p.statut_id, p.role_id, s.nom AS statut, r.nom AS role
       FROM personnel p
       JOIN statut s ON s.id = p.statut_id
       JOIN role r ON r.id = p.role_id
       WHERE p.email = ?'
    );
    $statement->execute([strtolower(trim((string)$email))]);
    $personnel = $statement->fetch();

    return $personnel ?: null;
  }

  public function emailExists($email, $exceptId = null) {
    $sql = 'SELECT 1 FROM personnel WHERE email = ?';
    $parameters = [strtolower(trim((string)$email))];

    if ($exceptId !== null) {
      $sql .= ' AND id <> ?';
      $parameters[] = (int)$exceptId;
    }

    $statement = $this->pdo->prepare($sql . ' LIMIT 1');
    $statement->execute($parameters);

    return (bool)$statement->fetchColumn();
  }

  public function updatePasswordByEmail($email, $passwordHash) {
    $statement = $this->pdo->prepare('UPDATE personnel SET mot_de_passe = ? WHERE email = ?');
    $statement->execute([(string)$passwordHash, strtolower(trim((string)$email))]);
    return $statement->rowCount() > 0;
  }

  public function create(array $personnel) {
    $statement = $this->pdo->prepare(
      'INSERT INTO personnel
         (prenom, email, mot_de_passe, date_sortie, statut_id, role_id)
       VALUES (?, ?, ?, ?, ?, ?)'
    );
    $statement->execute([
      trim((string)$personnel['prenom']),
      strtolower(trim((string)$personnel['email'])),
      (string)$personnel['mot_de_passe'],
      $personnel['date_sortie'] ?: null,
      (int)$personnel['statut_id'],
      (int)$personnel['role_id'],
    ]);

    return (int)$this->pdo->lastInsertId();
  }

  public function update($id, array $personnel) {
    $parameters = [
      trim((string)$personnel['prenom']),
      strtolower(trim((string)$personnel['email'])),
      $personnel['date_sortie'] ?: null,
      (int)$personnel['statut_id'],
      (int)$personnel['role_id'],
    ];
    $passwordSql = '';

    if (!empty($personnel['mot_de_passe'])) {
      $passwordSql = ', mot_de_passe = ?';
      $parameters[] = (string)$personnel['mot_de_passe'];
    }

    $parameters[] = (int)$id;
    $statement = $this->pdo->prepare(
      'UPDATE personnel
       SET prenom = ?, email = ?, date_sortie = ?, statut_id = ?, role_id = ?'
      . $passwordSql . ' WHERE id = ?'
    );
    $statement->execute($parameters);

    return $statement->rowCount() > 0;
  }

  public function delete($id) {
    $statement = $this->pdo->prepare('DELETE FROM personnel WHERE id = ?');
    $statement->execute([(int)$id]);

    return $statement->rowCount() > 0;
  }

  public function roleId($name) {
    $statement = $this->pdo->prepare('SELECT id FROM role WHERE nom = ?');
    $statement->execute([(string)$name]);
    $id = $statement->fetchColumn();

    return $id === false ? null : (int)$id;
  }

  public function roleExists($id) {
    $statement = $this->pdo->prepare('SELECT 1 FROM role WHERE id = ?');
    $statement->execute([(int)$id]);

    return (bool)$statement->fetchColumn();
  }

  public function statusId($name) {
    $statement = $this->pdo->prepare('SELECT id FROM statut WHERE nom = ?');
    $statement->execute([(string)$name]);
    $id = $statement->fetchColumn();

    return $id === false ? null : (int)$id;
  }

  public function statusExists($id) {
    $statement = $this->pdo->prepare('SELECT 1 FROM statut WHERE id = ?');
    $statement->execute([(int)$id]);

    return (bool)$statement->fetchColumn();
  }

  public function countByRole($roleName) {
    $statement = $this->pdo->prepare(
      'SELECT COUNT(*) FROM personnel p JOIN role r ON r.id = p.role_id WHERE r.nom = ?'
    );
    $statement->execute([(string)$roleName]);

    return (int)$statement->fetchColumn();
  }

  public function countActiveAdmins() {
    $statement = $this->pdo->query(
      "SELECT COUNT(*) FROM personnel p
       JOIN role r ON r.id = p.role_id
       JOIN statut s ON s.id = p.statut_id
       WHERE r.nom = 'admin' AND s.nom = 'actif'"
    );

    return (int)$statement->fetchColumn();
  }
}
