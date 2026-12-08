<?php
class UserRepository {
  private $pdo;
  public function __construct(PDO $pdo) { $this->pdo = $pdo; }

  public function emailExists($email) {
    $st = $this->pdo->prepare('SELECT 1 FROM "user" WHERE email = ? LIMIT 1');
    $st->execute([(string)$email]);
    return (bool)$st->fetchColumn();
  }

  public function create($email, $hash, $telephone) {
    $st = $this->pdo->prepare("
      INSERT INTO \"user\" (email, password_hash, telephone)
      VALUES (?, ?, ?)
    ");
    $st->execute([(string)$email, (string)$hash, (string)$telephone]);
    return $this->pdo->lastInsertId();
  }
}
