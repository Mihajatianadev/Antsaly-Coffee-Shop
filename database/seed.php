<?php
require_once __DIR__ . '/../app/config.php';

try {
    $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');

    $pdo->beginTransaction();

    $insertRole = $pdo->prepare('INSERT OR IGNORE INTO role (nom) VALUES (?)');
    foreach (['admin', 'inventoriste', 'serveur'] as $role) {
        $insertRole->execute([$role]);
    }

    $insertStatus = $pdo->prepare('INSERT OR IGNORE INTO statut (nom) VALUES (?)');
    foreach (['actif', 'renvoye'] as $status) {
        $insertStatus->execute([$status]);
    }

    $findRole = $pdo->prepare('SELECT id FROM role WHERE nom = ?');
    $findRole->execute(['admin']);
    $roleId = $findRole->fetchColumn();

    $findStatus = $pdo->prepare('SELECT id FROM statut WHERE nom = ?');
    $findStatus->execute(['actif']);
    $statusId = $findStatus->fetchColumn();

    if ($roleId === false || $statusId === false) {
        throw new RuntimeException('Unable to find the required seed role or status.');
    }

    $email = 'admin@example.test';
    $check = $pdo->prepare('SELECT 1 FROM personnel WHERE email = ?');
    $check->execute([$email]);

    if (!$check->fetchColumn()) {
        $insert = $pdo->prepare(
            'INSERT INTO personnel (prenom, email, mot_de_passe, statut_id, role_id)
             VALUES (?, ?, ?, ?, ?)'
        );
        $insert->execute([
            'Admin',
            $email,
            password_hash('ChangeMe123!', PASSWORD_DEFAULT),
            $statusId,
            $roleId,
        ]);
        $created = true;
    } else {
        $created = false;
    }

    $pdo->commit();

    echo $created
        ? "Seed administrator created: {$email} (password: ChangeMe123!)" . PHP_EOL
        : "Seed administrator already exists: {$email}" . PHP_EOL;
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Seeding failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
