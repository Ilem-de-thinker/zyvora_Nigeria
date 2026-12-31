<?php
declare(strict_types=1);

/**
 * Purpose: Open the database connection via PDO supporting switchable SQLite and MySQL drivers.
 * Inputs: $databaseConfig (string SQLite file path for backwards compatibility, or $settings['db'] array).
 * Outputs: Configured PDO instance.
 * Security notes: Enables strict exception mode, disables emulated prepares, enforces foreign keys,
 *                 validates driver/charset allowlists, rejects SQLite symlinks, sets connection timeouts,
 *                 supports Unix sockets for shared hosting, adds retry logic for transient failures,
 *                 and never leaks database credentials or DSNs in thrown exceptions.
 * Uses: PDO sqlite or mysql driver based on DB_DRIVER.
 */

/**
 * Connect to either SQLite (default) or MySQL using the same PDO interface.
 *
 * Accepts either a filesystem path string (legacy callers -> SQLite) or a config array from $settings['db'].
 *
 * @param string|array<string, mixed> $databaseConfig SQLite path string or $settings['db'] configuration array.
 * @return PDO
 */
function connect_database(string|array $databaseConfig): PDO
{
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    if (is_array($databaseConfig)) {
        $driver = strtolower(trim((string) ($databaseConfig['driver'] ?? 'sqlite')));
    } else {
        $driver = 'sqlite';
        $databaseConfig = ['driver' => 'sqlite', 'sqlite_path' => $databaseConfig];
    }

    if (!in_array($driver, ['sqlite', 'mysql'], true)) {
        throw new RuntimeException('Unsupported database driver configured. Allowed values: sqlite, mysql.');
    }

    if ($driver === 'mysql') {
        if (!in_array('mysql', PDO::getAvailableDrivers(), true)) {
            throw new RuntimeException('MySQL driver (pdo_mysql) is not enabled in this PHP installation.');
        }

        $host = trim((string) ($databaseConfig['host'] ?? ''));
        $port = max(1, min(65535, (int) ($databaseConfig['port'] ?? 3306)));
        $name = trim((string) ($databaseConfig['name'] ?? ''));
        $user = (string) ($databaseConfig['user'] ?? '');
        $pass = (string) ($databaseConfig['pass'] ?? '');
        $charset = strtolower(trim((string) ($databaseConfig['charset'] ?? 'utf8mb4')));
        if (!in_array($charset, ['utf8mb4', 'utf8mb3'], true)) {
            $charset = 'utf8mb4';
        }
        $persistent = filter_var((string) ($databaseConfig['persistent'] ?? 'false'), FILTER_VALIDATE_BOOLEAN);
        $connectRetries = max(1, min(5, (int) ($databaseConfig['connect_retries'] ?? 3)));
        $socketPath = trim((string) ($databaseConfig['unix_socket'] ?? ''));

        if ($host === '' || $name === '' || $user === '') {
            throw new RuntimeException('MySQL configuration incomplete: set DB_HOST, DB_NAME, and DB_USER in your environment.');
        }

        // Detect Unix socket usage: explicit DB_UNIX_SOCKET, or host looks like a filesystem path.
        $useSocket = false;
        if ($socketPath !== '') {
            $useSocket = true;
        } elseif (str_contains($host, '/') || str_contains($host, '\\')) {
            $socketPath = $host;
            $useSocket = true;
            $host = 'localhost';
        }

        if ($useSocket) {
            if (!is_file($socketPath) && !is_link($socketPath)) {
                throw new RuntimeException('MySQL Unix socket not found at the configured path.');
            }
            $dsn = sprintf('mysql:unix_socket=%s;dbname=%s;charset=%s', $socketPath, $name, $charset);
        } else {
            if (preg_match('/^[a-zA-Z0-9._:\-\[\]]+$/', $host) !== 1 || preg_match('/^[a-zA-Z0-9_$-]+$/', $name) !== 1) {
                throw new RuntimeException('MySQL configuration contains invalid host or database name characters.');
            }
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $name, $charset);
        }

        $mysqlOptions = $options;
        $mysqlOptions[PDO::ATTR_PERSISTENT] = $persistent;
        $mysqlOptions[PDO::ATTR_TIMEOUT] = 10;

        if (defined('PDO::MYSQL_ATTR_CONNECT_TIMEOUT')) {
            $mysqlOptions[PDO::MYSQL_ATTR_CONNECT_TIMEOUT] = 10;
        }

        // Init command: prefer PHP 8.5+ constant, fall back to the deprecated PDO one.
        $initCommand = "SET NAMES {$charset}, time_zone = '+00:00'";
        if (defined('Pdo\Mysql::ATTR_INIT_COMMAND')) {
            $mysqlOptions[Pdo\Mysql::ATTR_INIT_COMMAND] = $initCommand;
        } elseif (defined('PDO::MYSQL_ATTR_INIT_COMMAND')) {
            $mysqlOptions[PDO::MYSQL_ATTR_INIT_COMMAND] = $initCommand;
        }

        $lastError = null;
        $pdo = null;
        for ($attempt = 1; $attempt <= $connectRetries; $attempt++) {
            try {
                $pdo = new PDO(dsn: $dsn, username: $user, password: $pass, options: $mysqlOptions);
                break;
            } catch (PDOException $exception) {
                $lastError = $exception;
                if ($attempt < $connectRetries) {
                    usleep(200000 * $attempt);
                    continue;
                }
            }
        }

        if ($pdo === null) {
            // Throw a clean message without DSN, host details, username, or password.
            throw new RuntimeException('Unable to connect to the MySQL database. Verify DB_HOST, DB_PORT, DB_NAME, DB_USER, and DB_PASS.');
        }

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        $pdo->exec("SET sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
        $pdo->exec(sprintf("SET NAMES '%s'", $charset));

        return $pdo;
    }

    $databasePath = (string) ($databaseConfig['sqlite_path'] ?? '');
    if ($databasePath === '' || str_contains($databasePath, "\0")) {
        throw new RuntimeException('SQLite database path is not configured.');
    }
    if (is_link($databasePath)) {
        throw new RuntimeException('Refusing to open a symlink as the SQLite database file.');
    }

    $directory = dirname($databasePath);

    // Ensure storage/ exists so first-run setup requires no manual directory creation.
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        throw new RuntimeException('Unable to create storage directory for the database.');
    }

    $pdo = new PDO(
        dsn: 'sqlite:' . $databasePath,
        username: null,
        password: null,
        options: $options
    );

    // WAL mode improves concurrent read/write performance; foreign_keys enforces relational integrity.
    $pdo->exec('PRAGMA journal_mode = WAL;');
    $pdo->exec('PRAGMA foreign_keys = ON;');
    $pdo->exec('PRAGMA busy_timeout = 5000;');
    $pdo->exec('PRAGMA synchronous = NORMAL;');

    return $pdo;
}
