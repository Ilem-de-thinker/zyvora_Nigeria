<?php
declare(strict_types=1);

/**
 * Purpose: Record structured admin and billing events in the audit_log table.
 * Inputs: $pdo (PDO), $action (string), optional $userId, $businessId, $entityType, $entityId, $details.
 * Outputs: None; inserts one row into audit_log.
 * Security notes: Strips known sensitive keys (password, secret, token, authorization) before encoding JSON.
 * Uses: audit_log table.
 */

/**
 * Append one audit log entry without recording secrets or credentials.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param string $action Short action identifier such as 'merchant.suspended'.
 * @param int|null $userId Acting user ID, or null for webhooks/system events.
 * @param int|null $businessId Affected business ID if applicable.
 * @param string|null $entityType Entity table/type name.
 * @param int|null $entityId Affected record ID.
 * @param array<string, mixed> $details Safe structured metadata for context.
 * @return void
 */
function write_audit_log(
    PDO $pdo,
    string $action,
    ?int $userId = null,
    ?int $businessId = null,
    ?string $entityType = null,
    ?int $entityId = null,
    array $details = []
): void {
    $redacted = [];
    foreach ($details as $key => $value) {
        $lower = strtolower((string) $key);
        if (str_contains($lower, 'password') || str_contains($lower, 'secret') || str_contains($lower, 'token') || str_contains($lower, 'signature')) {
            continue;
        }
        $redacted[(string) $key] = $value;
    }

    $ip = isset($_SERVER['REMOTE_ADDR']) ? mb_substr((string) $_SERVER['REMOTE_ADDR'], 0, 64) : null;
    $detailsJson = $redacted !== [] ? json_encode($redacted, JSON_UNESCAPED_SLASHES) : null;

    $stmt = $pdo->prepare(
        'INSERT INTO audit_log (business_id, user_id, action, entity_type, entity_id, details_json, ip_address, created_at)
         VALUES (:bid, :uid, :action, :etype, :eid, :details, :ip, :now)'
    );
    $stmt->execute([
        ':bid' => $businessId,
        ':uid' => $userId,
        ':action' => mb_substr($action, 0, 120),
        ':etype' => $entityType !== null ? mb_substr($entityType, 0, 60) : null,
        ':eid' => $entityId,
        ':details' => $detailsJson !== false ? $detailsJson : null,
        ':ip' => $ip,
        ':now' => gmdate('c'),
    ]);
}
