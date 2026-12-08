<?php
require_once __DIR__ . '/../app/config.php';

try {
    $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS schema_migrations (
            migration TEXT PRIMARY KEY,
            applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        )'
    );

    $migrationFiles = glob(__DIR__ . '/migrations/*.sql');
    sort($migrationFiles);

    foreach ($migrationFiles as $migrationFile) {
        $migration = basename($migrationFile);
        $check = $pdo->prepare('SELECT 1 FROM schema_migrations WHERE migration = ?');
        $check->execute([$migration]);

        if ($check->fetchColumn()) {
            echo "Already applied: {$migration}" . PHP_EOL;
            continue;
        }

        $sql = file_get_contents($migrationFile);
        if ($sql === false) {
            throw new RuntimeException("Unable to read migration: {$migration}");
        }

        $pdo->beginTransaction();
        try {
            $pdo->exec($sql);
            $record = $pdo->prepare('INSERT INTO schema_migrations (migration) VALUES (?)');
            $record->execute([$migration]);
            $pdo->commit();
            echo "Applied: {$migration}" . PHP_EOL;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
