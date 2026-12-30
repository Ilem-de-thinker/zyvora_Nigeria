<?php
declare(strict_types=1);

/**
 * Purpose: Driver-agnostic database helpers so application code runs cleanly on both SQLite and MySQL.
 * Inputs: Active PDO instance and static table/column names.
 * Outputs: Driver name, table/column checks, database size, portable INSERT IGNORE / UPSERT SQL helpers.
 * Security notes: Every SQL identifier and placeholder is strictly validated before entering SQL strings.
 * Uses: PDO driver attribute (ATTR_DRIVER_NAME).
 */

/**
 * Return the normalized PDO database driver ('sqlite' or 'mysql').
 *
 * @param PDO $pdo Active PDO connection.
 * @return string
 */
function db_driver(PDO $pdo): string
{
    $driver = strtolower((string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
    return $driver === 'mysql' ? 'mysql' : 'sqlite';
}

/**
 * Check whether the current PDO connection uses MySQL.
 *
 * @param PDO $pdo Active PDO connection.
 * @return bool
 */
function db_is_mysql(PDO $pdo): bool
{
    return db_driver($pdo) === 'mysql';
}

/**
 * Validate a SQL table or column identifier against safe alphanumeric/underscore characters.
 *
 * @param string $identifier Table or column name.
 * @return bool
 */
function db_is_safe_identifier(string $identifier): bool
{
    return preg_match('/^[a-zA-Z_][a-zA-Z0-9_]{0,63}$/', $identifier) === 1;
}

/**
 * Validate a PDO parameter placeholder (either '?' or ':named_param').
 *
 * @param string $placeholder Parameter token.
 * @return bool
 */
function db_is_safe_placeholder(string $placeholder): bool
{
    return $placeholder === '?' || preg_match('/^:[a-zA-Z_][a-zA-Z0-9_]{0,63}$/', $placeholder) === 1;
}

/**
 * Check whether a table exists in the connected SQLite or MySQL database.
 *
 * @param PDO $pdo Active PDO connection.
 * @param string $table Table name.
 * @return bool
 */
function db_table_exists(PDO $pdo, string $table): bool
{
    if (!db_is_safe_identifier($table)) {
        return false;
    }

    if (db_is_mysql($pdo)) {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t'
        );
        $stmt->execute([':t' => $table]);
        return (int) $stmt->fetchColumn() > 0;
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = :t");
    $stmt->execute([':t' => $table]);
    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Check whether a column exists on a table in SQLite or MySQL.
 *
 * @param PDO $pdo Active PDO connection.
 * @param string $table Table name.
 * @param string $column Column name.
 * @return bool
 */
function db_column_exists(PDO $pdo, string $table, string $column): bool
{
    if (!db_is_safe_identifier($table) || !db_is_safe_identifier($column)) {
        return false;
    }

    if (db_is_mysql($pdo)) {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c'
        );
        $stmt->execute([':t' => $table, ':c' => $column]);
        return (int) $stmt->fetchColumn() > 0;
    }

    $stmt = $pdo->query('PRAGMA table_info(' . $table . ')');
    foreach ($stmt ? ($stmt->fetchAll() ?: []) : [] as $col) {
        if (strcasecmp((string) ($col['name'] ?? ''), $column) === 0) {
            return true;
        }
    }
    return false;
}

/**
 * Count user tables in the active database (excluding SQLite internal tables).
 *
 * @param PDO $pdo Active PDO connection.
 * @return int
 */
function db_count_tables(PDO $pdo): int
{
    if (db_is_mysql($pdo)) {
        $stmt = $pdo->query(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'"
        );
        return (int) ($stmt ? $stmt->fetchColumn() : 0);
    }

    $stmt = $pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'");
    return (int) ($stmt ? $stmt->fetchColumn() : 0);
}

/**
 * Return the active database size in bytes for either SQLite (file size) or MySQL (data + index length).
 *
 * @param PDO $pdo Active PDO connection.
 * @param string $sqlitePath SQLite database file path (ignored on MySQL).
 * @return int
 */
function db_database_bytes(PDO $pdo, string $sqlitePath): int
{
    if (db_is_mysql($pdo)) {
        $stmt = $pdo->query(
            'SELECT COALESCE(SUM(data_length + index_length), 0) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE()'
        );
        return (int) ($stmt ? $stmt->fetchColumn() : 0);
    }

    return ($sqlitePath !== '' && is_file($sqlitePath) && !is_link($sqlitePath))
        ? (int) (@filesize($sqlitePath) ?: 0)
        : 0;
}

/**
 * Return the driver-appropriate INSERT IGNORE keyword prefix.
 *
 * @param PDO $pdo Active PDO connection.
 * @return string 'INSERT IGNORE' on MySQL, 'INSERT OR IGNORE' on SQLite.
 */
function db_insert_ignore_keyword(PDO $pdo): string
{
    return db_is_mysql($pdo) ? 'INSERT IGNORE' : 'INSERT OR IGNORE';
}

/**
 * Build a portable, identifier-validated upsert SQL statement for SQLite and MySQL.
 *
 * @param PDO $pdo Active PDO connection.
 * @param string $table Table name (static identifier).
 * @param array<int, string> $columns Ordered list of column names.
 * @param array<int, string> $placeholders Ordered list of PDO placeholders matching $columns.
 * @param array<int, string> $conflictCols Unique/primary key columns for SQLite ON CONFLICT(...).
 * @param array<int, string> $updateCols Columns updated on conflict to their incoming value.
 * @return string Portable SQL statement.
 */
function db_upsert_sql(
    PDO $pdo,
    string $table,
    array $columns,
    array $placeholders,
    array $conflictCols,
    array $updateCols
): string {
    if (!db_is_safe_identifier($table) || $columns === [] || count($columns) !== count($placeholders) || $updateCols === []) {
        throw new InvalidArgumentException('Invalid upsert table, columns, or placeholders.');
    }
    foreach (array_merge($columns, $conflictCols, $updateCols) as $ident) {
        if (!db_is_safe_identifier((string) $ident)) {
            throw new InvalidArgumentException('Invalid SQL identifier in upsert statement.');
        }
    }
    foreach ($placeholders as $ph) {
        if (!db_is_safe_placeholder((string) $ph)) {
            throw new InvalidArgumentException('Invalid placeholder token in upsert statement.');
        }
    }

    $colList = implode(', ', $columns);
    $valList = implode(', ', $placeholders);

    if (db_is_mysql($pdo)) {
        $sets = array_map(
            static fn(string $col): string => $col . ' = VALUES(' . $col . ')',
            $updateCols
        );
        return "INSERT INTO {$table} ({$colList}) VALUES ({$valList}) ON DUPLICATE KEY UPDATE " . implode(', ', $sets);
    }

    if ($conflictCols === []) {
        throw new InvalidArgumentException('SQLite upsert requires conflict columns.');
    }

    $sets = array_map(
        static fn(string $col): string => $col . ' = excluded.' . $col,
        $updateCols
    );
    $conflictList = implode(', ', $conflictCols);
    return "INSERT INTO {$table} ({$colList}) VALUES ({$valList}) ON CONFLICT({$conflictList}) DO UPDATE SET " . implode(', ', $sets);
}
