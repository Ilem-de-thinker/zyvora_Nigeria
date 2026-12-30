#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * Purpose: Generate app/lib/database/schema_mysql.sql directly from the current SQLite database schema.
 * Usage: php scripts/generate_mysql_schema.php
 * Security notes: CLI-only; reads schema metadata only (no merchant data or secrets written).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$root = dirname(__DIR__);
$sqlitePath = $root . '/storage/database.sqlite';
$outputPath = $root . '/app/lib/database/schema_mysql.sql';

$pdo = new PDO('sqlite:' . $sqlitePath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$tablesStmt = $pdo->query(
    "SELECT name, sql FROM sqlite_master
     WHERE type = 'table' AND name NOT LIKE 'sqlite_%'
     ORDER BY name ASC"
);
$tables = $tablesStmt ? $tablesStmt->fetchAll() : [];

// Skip SQLite FTS5 virtual tables and their shadow tables (MySQL uses LIKE/FULLTEXT fallback).
$isVirtualOrShadow = static function (string $name, string $sql): bool {
    if (stripos($sql, 'VIRTUAL TABLE') !== false) {
        return true;
    }
    return (bool) preg_match('/^products_fts(_data|_idx|_content|_docsize|_config)?$/i', $name);
};

$lines = [];
$lines[] = '-- Zyvora NG MySQL Schema (InnoDB, utf8mb4)';
$lines[] = '-- Generated automatically from storage/database.sqlite via scripts/generate_mysql_schema.php';
$lines[] = '-- Safe to re-run: uses CREATE TABLE IF NOT EXISTS.';
$lines[] = '';
$lines[] = 'SET NAMES utf8mb4;';
$lines[] = 'SET FOREIGN_KEY_CHECKS = 0;';
$lines[] = '';

$tableCount = 0;

foreach ($tables as $t) {
    $table = (string) $t['name'];
    $rawSql = (string) ($t['sql'] ?? '');
    if ($isVirtualOrShadow($table, $rawSql)) {
        continue;
    }
    $tableCount++;

    $cols = $pdo->query('PRAGMA table_info(`' . $table . '`)')->fetchAll();
    $idxList = $pdo->query('PRAGMA index_list(`' . $table . '`)')->fetchAll();

    // Determine columns referenced in PRIMARY KEY, UNIQUE, or regular indexes so they get VARCHAR(191) instead of TEXT.
    $indexedCols = [];
    $uniqueIndexes = [];
    $regularIndexes = [];

    foreach ($idxList as $idx) {
        $idxName = (string) $idx['name'];
        $idxColsInfo = $pdo->query('PRAGMA index_info(`' . $idxName . '`)')->fetchAll();
        $idxCols = [];
        foreach ($idxColsInfo as $ic) {
            $cname = (string) ($ic['name'] ?? '');
            if ($cname !== '') {
                $idxCols[] = $cname;
                $indexedCols[strtolower($cname)] = true;
            }
        }
        if ($idxCols === []) {
            continue;
        }
        $origin = (string) ($idx['origin'] ?? 'c');
        if ($origin === 'pk') {
            continue;
        }
        if ((int) ($idx['unique'] ?? 0) === 1) {
            $uniqueIndexes[] = ['name' => $idxName, 'cols' => $idxCols];
        } else {
            $regularIndexes[] = ['name' => $idxName, 'cols' => $idxCols];
        }
    }

    $pkCols = [];
    foreach ($cols as $c) {
        if ((int) ($c['pk'] ?? 0) > 0) {
            $pkCols[(int) $c['pk']] = (string) $c['name'];
        }
    }
    ksort($pkCols);
    $pkColsList = array_values($pkCols);
    foreach ($pkColsList as $pkc) {
        $indexedCols[strtolower($pkc)] = true;
    }

    $colDefs = [];
    $hasSingleAutoIncPk = count($pkColsList) === 1
        && strtolower($pkColsList[0]) === 'id'
        && stripos($rawSql, 'AUTOINCREMENT') !== false;

    foreach ($cols as $c) {
        $colName = (string) $c['name'];
        $colLower = strtolower($colName);
        $rawType = strtoupper(trim((string) ($c['type'] ?? 'TEXT')));
        $notNull = (int) ($c['notnull'] ?? 0) === 1;
        $default = $c['dflt_value'];
        $isIndexed = isset($indexedCols[$colLower]);

        // Map SQLite affinities to safe MySQL types.
        if ($hasSingleAutoIncPk && $colLower === 'id') {
            $colDefs[] = "    `{$colName}` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT";
            continue;
        }

        if (str_contains($rawType, 'INT')) {
            $mysqlType = str_ends_with($colLower, '_id') || $colLower === 'id' || str_contains($colLower, 'kobo')
                ? 'BIGINT'
                : 'INT';
        } elseif (str_contains($rawType, 'REAL') || str_contains($rawType, 'FLOA') || str_contains($rawType, 'DOUB')) {
            $mysqlType = 'DOUBLE';
        } elseif (str_contains($rawType, 'BLOB')) {
            $mysqlType = 'LONGBLOB';
        } elseif (str_contains($rawType, 'NUMERIC') || str_contains($rawType, 'DEC')) {
            $mysqlType = 'DECIMAL(14,4)';
        } else {
            // Text affinity: use VARCHAR(191) for indexed/unique/short identifier columns, LONGTEXT for JSON/bodies.
            if ($isIndexed || in_array($colLower, ['slug', 'code', 'email', 'reference', 'status', 'role', 'provider', 'stat_date', 'setting_key', 'token', 'access_token', 'status_token', 'voter_key', 'reminder_type', 'billing_cycle', 'channel', 'priority'], true)) {
                $mysqlType = 'VARCHAR(191)';
            } elseif (str_ends_with($colLower, '_json') || in_array($colLower, ['description', 'content', 'body', 'about_text', 'details', 'blur_data', 'faqs_json', 'sections_json'], true)) {
                $mysqlType = 'LONGTEXT';
            } else {
                $mysqlType = 'TEXT';
            }
        }

        $nullSql = $notNull ? 'NOT NULL' : 'NULL';
        $defaultSql = '';
        if ($default !== null) {
            $defStr = trim((string) $default);
            $canHaveDefault = !in_array($mysqlType, ['TEXT', 'LONGTEXT', 'LONGBLOB'], true);
            if ($canHaveDefault && strtoupper($defStr) !== 'NULL') {
                // Convert SQLite double-quoted string literals to single quotes for MySQL.
                if (preg_match('/^"(.*)"$/s', $defStr, $m) === 1) {
                    $defStr = "'" . str_replace("'", "''", $m[1]) . "'";
                }
                $defaultSql = ' DEFAULT ' . $defStr;
            }
        }

        $colDefs[] = "    `{$colName}` {$mysqlType} {$nullSql}{$defaultSql}";
    }

    if ($pkColsList !== []) {
        $quotedPk = implode(', ', array_map(static fn(string $cn): string => "`{$cn}`", $pkColsList));
        $colDefs[] = "    PRIMARY KEY ({$quotedPk})";
    }

    $seenIdxNames = [];
    foreach ($uniqueIndexes as $ui) {
        $name = 'uq_' . $table . '_' . substr(md5(implode('_', $ui['cols'])), 0, 10);
        if (isset($seenIdxNames[$name])) {
            continue;
        }
        $seenIdxNames[$name] = true;
        $quotedCols = implode(', ', array_map(static fn(string $cn): string => "`{$cn}`", $ui['cols']));
        $colDefs[] = "    UNIQUE KEY `{$name}` ({$quotedCols})";
    }

    foreach ($regularIndexes as $ri) {
        $name = 'idx_' . $table . '_' . substr(md5(implode('_', $ri['cols'])), 0, 10);
        if (isset($seenIdxNames[$name])) {
            continue;
        }
        $seenIdxNames[$name] = true;
        $quotedCols = implode(', ', array_map(static fn(string $cn): string => "`{$cn}`", $ri['cols']));
        $colDefs[] = "    KEY `{$name}` ({$quotedCols})";
    }

    $lines[] = "CREATE TABLE IF NOT EXISTS `{$table}` (";
    $lines[] = implode(",\n", $colDefs);
    $lines[] = ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';
    $lines[] = '';
}

$lines[] = 'SET FOREIGN_KEY_CHECKS = 1;';
$lines[] = '';

file_put_contents($outputPath, implode("\n", $lines));
echo "Generated {$outputPath} with {$tableCount} tables.\n";
