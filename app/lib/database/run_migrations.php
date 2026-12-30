<?php
declare(strict_types=1);

/**
 * Purpose: Run unapplied migrations on SQLite (default) or bootstrap the MySQL schema safely.
 * Inputs: $pdo (PDO) active database connection; $migrationsDir (string) path to migration files.
 * Outputs: Array of migration filenames executed during this call.
 * Security notes: Only loads static *.php files or static schema_mysql.sql from app/lib/database/;
 *                 uses MySQL advisory locking (GET_LOCK) to prevent concurrent schema races;
 *                 parses SQL statements cleanly preserving comments and quoted semicolons.
 * Uses: app/lib/database/migrations/*.php (SQLite) and app/lib/database/schema_mysql.sql (MySQL).
 */

/**
 * Split a SQL schema file into individual executable statements while ignoring comments and quoted semicolons.
 *
 * @param string $sql Full SQL schema text.
 * @return array<int, string>
 */
function split_sql_statements(string $sql): array
{
    $statements = [];
    $buffer = '';
    $len = strlen($sql);
    $inSingle = false;
    $inDouble = false;
    $inBacktick = false;
    $inLineComment = false;
    $inBlockComment = false;

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $next = $i + 1 < $len ? $sql[$i + 1] : '';

        if ($inLineComment) {
            if ($ch === "\n") {
                $inLineComment = false;
                $buffer .= $ch;
            }
            continue;
        }
        if ($inBlockComment) {
            if ($ch === '*' && $next === '/') {
                $inBlockComment = false;
                $i++;
            }
            continue;
        }

        if (!$inSingle && !$inDouble && !$inBacktick) {
            if ($ch === '-' && $next === '-') {
                $inLineComment = true;
                $i++;
                continue;
            }
            if ($ch === '#') {
                $inLineComment = true;
                continue;
            }
            if ($ch === '/' && $next === '*') {
                $inBlockComment = true;
                $i++;
                continue;
            }
            if ($ch === ';') {
                $trimmed = trim($buffer);
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $buffer = '';
                continue;
            }
        }

        if ($ch === "'" && !$inDouble && !$inBacktick) {
            $escaped = $i > 0 && $sql[$i - 1] === '\\';
            if (!$escaped) {
                $inSingle = !$inSingle;
            }
        } elseif ($ch === '"' && !$inSingle && !$inBacktick) {
            $escaped = $i > 0 && $sql[$i - 1] === '\\';
            if (!$escaped) {
                $inDouble = !$inDouble;
            }
        } elseif ($ch === '`' && !$inSingle && !$inDouble) {
            $inBacktick = !$inBacktick;
        }

        $buffer .= $ch;
    }

    $tail = trim($buffer);
    if ($tail !== '') {
        $statements[] = $tail;
    }

    return $statements;
}

/**
 * Create the migrations ledger table if missing and execute all pending migrations in order.
 *
 * @param PDO $pdo Active SQLite or MySQL PDO connection.
 * @param string $migrationsDir Absolute path to app/lib/database/migrations/.
 * @return array<int, string> Names of migrations applied in this run.
 */
require_once __DIR__ . '/db_helpers.php';

function run_migrations(PDO $pdo, string $migrationsDir): array
{
    if (db_is_mysql($pdo)) {
        return run_mysql_schema_bootstrap($pdo, $migrationsDir);
    }

    // Track executed files so each migration runs strictly once across requests.
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS migrations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL UNIQUE,
            ran_at TEXT NOT NULL
        )'
    );

    $statement = $pdo->query('SELECT name FROM migrations');
    $applied = $statement ? $statement->fetchAll(PDO::FETCH_COLUMN) : [];
    $appliedLookup = array_fill_keys(array_map('strval', $applied), true);

    $files = glob(rtrim($migrationsDir, '/') . '/*.php') ?: [];
    sort($files, SORT_STRING);

    $executed = [];
    foreach ($files as $file) {
        $name = basename($file);
        if (isset($appliedLookup[$name])) {
            continue;
        }

        // Each migration file returns a plain callable accepting PDO.
        $migration = require $file;
        if (!is_callable($migration)) {
            throw new RuntimeException('Migration file must return a callable: ' . $name);
        }

        // Wrap each migration and its ledger insert together so partial schemas cannot linger.
        $pdo->beginTransaction();
        try {
            $migration($pdo);
            $record = $pdo->prepare('INSERT INTO migrations (name, ran_at) VALUES (:name, :ran_at)');
            $record->execute([
                ':name' => $name,
                ':ran_at' => gmdate('c'),
            ]);
            $pdo->commit();
            $executed[] = $name;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    return $executed;
}

/**
 * Bootstrap MySQL tables from schema_mysql.sql once under an advisory lock and record ledger entries.
 *
 * @param PDO $pdo Active MySQL PDO connection.
 * @param string $migrationsDir Absolute path to app/lib/database/migrations/.
 * @return array<int, string> Names recorded during bootstrap.
 */
function run_mysql_schema_bootstrap(PDO $pdo, string $migrationsDir): array
{
    $lockName = 'zyvora_schema_bootstrap';
    $lockAcquired = false;

    try {
        $lockStmt = $pdo->prepare('SELECT GET_LOCK(:name, 15)');
        $lockStmt->execute([':name' => $lockName]);
        $lockAcquired = (int) $lockStmt->fetchColumn() === 1;
        if (!$lockAcquired) {
            throw new RuntimeException('Timed out waiting for MySQL migration lock.');
        }

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS `migrations` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(191) NOT NULL,
                `ran_at` VARCHAR(64) NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_migrations_name` (`name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $statement = $pdo->query('SELECT name FROM migrations');
        $applied = $statement ? $statement->fetchAll(PDO::FETCH_COLUMN) : [];
        if (count($applied) > 0 && db_table_exists($pdo, 'businesses') && db_table_exists($pdo, 'users')) {
            return [];
        }

        $schemaFile = dirname(rtrim($migrationsDir, '/')) . '/schema_mysql.sql';
        if (!is_file($schemaFile) || is_link($schemaFile)) {
            throw new RuntimeException('MySQL schema file is missing: app/lib/database/schema_mysql.sql');
        }

        $sql = (string) file_get_contents($schemaFile);
        $statements = split_sql_statements($sql);

        try {
            foreach ($statements as $stmtSql) {
                $pdo->exec($stmtSql);
            }
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }

        // Record all existing migration filenames so /health reports accurate migration counts.
        $files = glob(rtrim($migrationsDir, '/') . '/*.php') ?: [];
        sort($files, SORT_STRING);
        $appliedLookup = array_fill_keys(array_map('strval', $applied), true);
        $insert = $pdo->prepare('INSERT IGNORE INTO migrations (name, ran_at) VALUES (:name, :ran_at)');
        $now = gmdate('c');
        $executed = [];

        foreach ($files as $file) {
            $name = basename($file);
            if (isset($appliedLookup[$name])) {
                continue;
            }
            $insert->execute([':name' => $name, ':ran_at' => $now]);
            $executed[] = $name;
        }

        return $executed;
    } finally {
        if ($lockAcquired) {
            try {
                $relStmt = $pdo->prepare('SELECT RELEASE_LOCK(:name)');
                $relStmt->execute([':name' => $lockName]);
            } catch (Throwable) {
                // Ignore disconnect during lock release.
            }
        }
    }
}
