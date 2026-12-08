<?php
class PersonnelService {
  private $personnel;

  public function __construct(PersonnelModel $personnel) {
    $this->personnel = $personnel;
  }

  public function register(array $values, $plainPassword) {
    $roleId = $this->personnel->roleId('serveur');
    $statusId = $this->personnel->statusId('actif');

    if ($roleId === null || $statusId === null) {
      throw new RuntimeException('Les rôles et statuts doivent être initialisés par le seed.');
    }

    return $this->personnel->create([
      'prenom' => $values['prenom'],
      'email' => $values['email'],
      'mot_de_passe' => password_hash((string)$plainPassword, PASSWORD_DEFAULT),
      'date_sortie' => null,
      'statut_id' => $statusId,
      'role_id' => $roleId,
    ]);
  }

  public function authenticate($email, $plainPassword) {
    $personnel = $this->personnel->findByEmail($email);

    if (
      !$personnel ||
      $personnel['statut'] !== 'actif' ||
      !password_verify((string)$plainPassword, $personnel['mot_de_passe'])
    ) {
      return null;
    }

    return $personnel;
  }
}
