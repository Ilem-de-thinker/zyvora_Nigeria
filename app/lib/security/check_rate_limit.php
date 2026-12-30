<?php
declare(strict_types=1);

/**
 * Purpose: Enforce fixed-window rate limits backed by the SQLite rate_limits table.
 * Inputs: $pdo (PDO), $scope (string), $identifier (string, e.g. IP or email), $maxAttempts (int), $windowSeconds (int).
 * Outputs: True if the request is allowed, false if the limit has been exceeded.
 * Security notes: Hashes identifiers with SHA-256 so raw emails/IPs are not exposed in keys; uses prepared statements.
 * Uses: rate_limits table created by migrations/014_create_rate_limits.php.
 */

/**
 * Check and increment a rate-limit bucket for the given scope and identifier.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param string $scope Action name such as 'login', 'register', or 'enquiry'.
 * @param string $identifier Client identifier (typically IP address or normalized email).
 * @param int $maxAttempts Maximum allowed attempts within the window.
 * @param int $windowSeconds Window duration in seconds.
 * @return bool True when allowed, false when rate-limited.
 */
function check_rate_limit(
    PDO $pdo,
    string $scope,
    string $identifier,
    int $maxAttempts,
    int $windowSeconds
): bool {
    $now = time();
    // Hash the identifier so raw emails or client details are never stored as plain lookup keys.
    $bucketKey = hash('sha256', strtolower($scope) . ':' . strtolower(trim($identifier)));

    // Clean out expired rows opportunistically so the table stays small without a cron job.
    $cleanup = $pdo->prepare('DELETE FROM rate_limits WHERE reset_at < :now');
    $cleanup->execute([':now' => $now]);

    $select = $pdo->prepare('SELECT attempts, reset_at FROM rate_limits WHERE bucket_key = :key LIMIT 1');
    $select->execute([':key' => $bucketKey]);
    $row = $select->fetch();

    // Start a fresh window when no active record exists.
    if (!is_array($row)) {
        $insert = $pdo->prepare(
            'INSERT INTO rate_limits (bucket_key, scope, attempts, reset_at, updated_at)
             VALUES (:key, :scope, 1, :reset_at, :updated_at)'
        );
        $insert->execute([
            ':key' => $bucketKey,
            ':scope' => $scope,
            ':reset_at' => $now + $windowSeconds,
            ':updated_at' => $now,
        ]);

        return true;
    }

    $attempts = (int) $row['attempts'];
    if ($attempts >= $maxAttempts) {
        return false;
    }

    $update = $pdo->prepare(
        'UPDATE rate_limits SET attempts = attempts + 1, updated_at = :updated_at WHERE bucket_key = :key'
    );
    $update->execute([
        ':updated_at' => $now,
        ':key' => $bucketKey,
    ]);

    return true;
}
