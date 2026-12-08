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

    $demoAccounts = [
        ['prenom' => 'Admin', 'email' => 'admin@example.test', 'role' => 'admin'],
        ['prenom' => 'Inventoriste', 'email' => 'inventoriste@example.test', 'role' => 'inventoriste'],
        ['prenom' => 'Serveur', 'email' => 'serveur@example.test', 'role' => 'serveur'],
    ];

    $created = 0;
    $insert = $pdo->prepare(
        'INSERT INTO personnel (prenom, email, mot_de_passe, statut_id, role_id)
         VALUES (?, ?, ?, ?, ?)'
    );
    $check = $pdo->prepare('SELECT 1 FROM personnel WHERE email = ?');
    $updateDemo = $pdo->prepare(
        'UPDATE personnel SET prenom = ?, mot_de_passe = ?, statut_id = ?, role_id = ?
         WHERE email = ?'
    );

    foreach ($demoAccounts as $account) {
        $findRole = $pdo->prepare('SELECT id FROM role WHERE nom = ?');
        $findRole->execute([$account['role']]);
        $accountRoleId = $findRole->fetchColumn();

        if ($accountRoleId === false) {
            throw new RuntimeException('Unable to find role: ' . $account['role']);
        }

        $check->execute([$account['email']]);
        if (!$check->fetchColumn()) {
            $insert->execute([
                $account['prenom'],
                $account['email'],
                password_hash('123', PASSWORD_DEFAULT),
                $statusId,
                (int)$accountRoleId,
            ]);
            $created++;
        } else {
            $updateDemo->execute([
                $account['prenom'],
                password_hash('123', PASSWORD_DEFAULT),
                $statusId,
                (int)$accountRoleId,
                $account['email'],
            ]);
        }
    }

    $pdo->commit();

    echo $created > 0
        ? "{$created} demonstration account(s) created (password: 123)" . PHP_EOL
        : "Demonstration accounts already exist." . PHP_EOL;
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Seeding failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
