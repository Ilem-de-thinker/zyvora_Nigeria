#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * Purpose: Safely copy all data from SQLite into a configured MySQL database with streaming & row-count verification.
 * Usage: DB_DRIVER=mysql DB_HOST=... DB_NAME=... DB_USER=... DB_PASS=... php scripts/migrate_sqlite_to_mysql.php [--dry-run] [--truncate]
 * Security notes: CLI-only; validates storage/ confinement & identifiers; uses parameterized inserts;
 *                 restores FOREIGN_KEY_CHECKS in finally; NEVER modifies or deletes the SQLite source file.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$root = dirname(__DIR__);
require_once $root . '/vendor/autoload.php';
require_once $root . '/app/lib/http/load_helpers.php';
require_once $root . '/app/config/app_settings.php';

load_helpers($root);
load_env($root);
$settings = load_app_settings($root);

$args = array_slice($argv ?? [], 1);
$dryRun = in_array('--dry-run', $args, true);
$truncate = in_array('--truncate', $args, true);

$dbCfg = $settings['db'];
if (($dbCfg['driver'] ?? 'sqlite') !== 'mysql') {
    fwrite(STDERR, "Set DB_DRIVER=mysql (plus DB_HOST, DB_NAME, DB_USER, DB_PASS) before running this migration.\n");
    exit(1);
}

$sqlitePath = (string) ($dbCfg['sqlite_path'] ?? $root . '/storage/database.sqlite');
if (!is_file($sqlitePath) || is_link($sqlitePath)) {
    fwrite(STDERR, "SQLite database not found (or is a symlink): {$sqlitePath}\n");
    exit(1);
}

$src = connect_database(['driver' => 'sqlite', 'sqlite_path' => $sqlitePath]);
$dst = connect_database($dbCfg);
if (!$dryRun) {
    run_migrations($dst, (string) $settings['paths']['migrations']);
}

$tablesStmt = $src->query(
    "SELECT name, sql FROM sqlite_master
     WHERE type = 'table' AND name NOT LIKE 'sqlite_%'
     ORDER BY name ASC"
);
$tables = $tablesStmt ? $tablesStmt->fetchAll() : [];

$summary = [];
$mismatches = [];

if (!$dryRun) {
    $dst->exec('SET FOREIGN_KEY_CHECKS = 0');
}

try {
    foreach ($tables as $t) {
        $table = (string) $t['name'];
        $rawSql = (string) ($t['sql'] ?? '');
        if (stripos($rawSql, 'VIRTUAL TABLE') !== false || preg_match('/^products_fts/i', $table) === 1) {
            continue;
        }
        if (!db_is_safe_identifier($table)) {
            continue;
        }

        $srcCount = (int) ($src->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn() ?: 0);

        if ($dryRun) {
            $dstExists = db_table_exists($dst, $table);
            $dstCount = $dstExists ? (int) ($dst->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn() ?: 0) : 0;
            $summary[$table] = ['source_rows' => $srcCount, 'target_exists' => $dstExists, 'target_rows' => $dstCount];
            continue;
        }

        if (!db_table_exists($dst, $table)) {
            $mismatches[$table] = 'missing_in_mysql';
            continue;
        }

        if ($truncate) {
            $dst->exec("TRUNCATE TABLE `{$table}`");
        }

        $copied = 0;
        if ($srcCount > 0) {
            $readStmt = $src->query("SELECT * FROM `{$table}`");
            $insertStmt = null;
            $safeCols = [];
            $dst->beginTransaction();
            $batch = 0;

            while ($row = $readStmt->fetch(PDO::FETCH_ASSOC)) {
                if ($insertStmt === null) {
                    $safeCols = array_values(array_filter(array_keys($row), 'db_is_safe_identifier'));
                    if ($safeCols === []) {
                        break;
                    }
                    $quotedCols = implode(', ', array_map(static fn(string $c): string => "`{$c}`", $safeCols));
                    $placeholders = implode(', ', array_fill(0, count($safeCols), '?'));
                    $insertStmt = $dst->prepare("INSERT IGNORE INTO `{$table}` ({$quotedCols}) VALUES ({$placeholders})");
                }
                $values = [];
                foreach ($safeCols as $col) {
                    $values[] = $row[$col] ?? null;
                }
                $insertStmt->execute($values);
                $copied += $insertStmt->rowCount();
                $batch++;
                if ($batch >= 500) {
                    $dst->commit();
                    $dst->beginTransaction();
                    $batch = 0;
                }
            }
            if ($dst->inTransaction()) {
                $dst->commit();
            }
        }

        $dstCount = (int) ($dst->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn() ?: 0);
        $summary[$table] = ['source_rows' => $srcCount, 'inserted' => $copied, 'target_rows' => $dstCount];
        if ($dstCount < $srcCount) {
            $mismatches[$table] = "source={$srcCount}, target={$dstCount}";
        }
    }
} catch (Throwable $e) {
    if ($dst->inTransaction()) {
        $dst->rollBack();
    }
    fwrite(STDERR, 'Migration failed: ' . redact_log_string($e->getMessage()) . "\n");
    exit(1);
} finally {
    if (!$dryRun) {
        try {
            $dst->exec('SET FOREIGN_KEY_CHECKS = 1');
        } catch (Throwable) {
            // Connection may already be closed.
        }
    }
}

$ok = $mismatches === [];
echo json_encode([
    'ok' => $ok,
    'dry_run' => $dryRun,
    'mismatches' => $mismatches,
    'tables' => $summary,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;

exit($ok ? 0 : 2);
