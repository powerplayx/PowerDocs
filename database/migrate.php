<?php
declare(strict_types=1);

/**
 * Creates the configured database (if needed) and applies database/schema.sql.
 * Usage: C:\xampp\php\php.exe database\migrate.php
 */

require_once __DIR__ . '/../app/Support/helpers.php';
load_env(__DIR__ . '/../.env');
$GLOBALS['__config'] = require __DIR__ . '/../app/config.php';

$host = (string) config('db.host');
$port = (int) config('db.port');
$database = (string) config('db.database');
$username = (string) config('db.username');
$password = (string) config('db.password');

if (!preg_match('/^[A-Za-z0-9_]+$/', $database)) {
    fwrite(STDERR, "Invalid database name. Only letters, digits and underscores are allowed.\n");
    exit(1);
}

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $host, $port),
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    $pdo->exec(sprintf(
        'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
        $database
    ));
    $pdo->exec('USE `' . $database . '`');

    $sql = file_get_contents(__DIR__ . '/schema.sql');
    if ($sql === false) {
        throw new RuntimeException('Could not read database/schema.sql');
    }

    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
    $statements = preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [];
    $count = 0;
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if ($statement === '') {
            continue;
        }
        $pdo->exec($statement);
        $count++;
    }

    // ---------------------------------------------------------------------
    // In-place upgrades for databases created by earlier PowerDocs versions.
    // ---------------------------------------------------------------------
    $columnStmt = $pdo->prepare(
        'SELECT COLUMN_TYPE FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1'
    );

    $columnStmt->execute([$database, 'users', 'is_admin']);
    if ($columnStmt->fetchColumn() === false) {
        $pdo->exec('ALTER TABLE users ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0 AFTER email_verified_at');
        fwrite(STDOUT, "Upgrade: added users.is_admin (Platform Administrator flag).\n");
    }

    $columnStmt->execute([$database, 'company_members', 'role']);
    $roleType = (string) $columnStmt->fetchColumn();
    if (str_contains($roleType, "'member'")) {
        $pdo->exec("UPDATE company_members SET role = 'officer' WHERE role = 'member'");
        $pdo->exec("ALTER TABLE company_members MODIFY COLUMN role ENUM('owner','admin','officer','viewer') NOT NULL DEFAULT 'officer'");
        fwrite(STDOUT, "Upgrade: existing team members became Officers; Administrator and Read-only user roles are now available.\n");
    }

    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    fwrite(STDOUT, "Database `{$database}` is ready. Applied {$count} schema statements.\n");
    fwrite(STDOUT, 'Tables: ' . implode(', ', $tables) . "\n");
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . "\n");
    exit(1);
}
