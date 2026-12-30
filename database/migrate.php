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

    // Monthly document numbering: keep a separate running counter per company,
    // document type and month. Existing yearly counters are converted into
    // monthly buckets from the issue dates of the documents already stored.
    $columnStmt->execute([$database, 'document_sequences', 'month']);
    if ($columnStmt->fetchColumn() === false) {
        $pdo->exec('ALTER TABLE document_sequences ADD COLUMN month TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER year');
        fwrite(STDOUT, "Upgrade: added document_sequences.month for monthly numbering.\n");
    }

    $primaryKeyStmt = $pdo->prepare(
        "SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX SEPARATOR ',')
         FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'document_sequences' AND INDEX_NAME = 'PRIMARY'"
    );
    $primaryKeyStmt->execute([$database]);
    $sequencePrimaryKey = (string) $primaryKeyStmt->fetchColumn();
    if ($sequencePrimaryKey !== 'company_id,type,year,month') {
        // The foreign key on company_id needs an index while the old primary
        // key is dropped, so install the replacement unique key first.
        $uniqueKeyStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'document_sequences' AND INDEX_NAME = 'uniq_sequences_period'"
        );
        $uniqueKeyStmt->execute([$database]);
        if ((int) $uniqueKeyStmt->fetchColumn() === 0) {
            $pdo->exec('ALTER TABLE document_sequences ADD UNIQUE KEY uniq_sequences_period (company_id, type, year, month)');
        }
        $pdo->exec('ALTER TABLE document_sequences DROP PRIMARY KEY, ADD PRIMARY KEY (company_id, type, year, month)');
        $pdo->exec('ALTER TABLE document_sequences DROP INDEX uniq_sequences_period');
        fwrite(STDOUT, "Upgrade: document sequences are now keyed by company, type, year and month.\n");
    }

    $pdo->exec(
        'INSERT INTO document_sequences (company_id, type, year, month, last_number)
         SELECT company_id, type, YEAR(issue_date), MONTH(issue_date), COUNT(*)
         FROM documents
         GROUP BY company_id, type, YEAR(issue_date), MONTH(issue_date)
         ON DUPLICATE KEY UPDATE last_number = GREATEST(last_number, VALUES(last_number))'
    );

    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    fwrite(STDOUT, "Database `{$database}` is ready. Applied {$count} schema statements.\n");
    fwrite(STDOUT, 'Tables: ' . implode(', ', $tables) . "\n");
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . "\n");
    exit(1);
}
