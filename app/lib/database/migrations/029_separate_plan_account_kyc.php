<?php
declare(strict_types=1);

/**
 * Purpose: Migration 029 — separate businesses.plan, businesses.account_status, and businesses.kyc_status,
 *          add storefront content/wording JSON columns, and add non-destructive plan-limit hide flags.
 * Inputs: $pdo (PDO) SQLite connection.
 * Outputs: Schema additions and safe backfill of existing merchant rows.
 * Security notes: Idempotent PRAGMA table_info checks prevent duplicate column errors on re-run.
 * Uses: Called automatically by run_migrations().
 */

return static function (PDO $pdo): void {
    /**
     * Add a column only when absent so repeat migrations stay safe.
     *
     * @param string $table Table name.
     * @param string $col Column name.
     * @param string $def SQLite column definition.
     * @return void
     */
    $addCol = static function (string $table, string $col, string $def) use ($pdo): void {
        $cols = $pdo->query('PRAGMA table_info("' . $table . '")')?->fetchAll() ?: [];
        foreach ($cols as $row) {
            if (($row['name'] ?? '') === $col) {
                return;
            }
        }
        $pdo->exec('ALTER TABLE "' . $table . '" ADD COLUMN "' . $col . '" ' . $def);
    };

    // Separate plan, account_status, and kyc_status clearly on businesses.
    $addCol('businesses', 'plan', "TEXT NOT NULL DEFAULT 'starter'");
    $addCol('businesses', 'account_status', "TEXT NOT NULL DEFAULT 'active'");
    $addCol('businesses', 'kyc_status', "TEXT NOT NULL DEFAULT 'not_started'");

    // Storefront editable content & wording overrides (Part 2) + branding toggle.
    $addCol('businesses', 'storefront_content_json', 'TEXT NULL');
    $addCol('businesses', 'wording_json', 'TEXT NULL');
    $addCol('businesses', 'show_powered_by', 'INTEGER NOT NULL DEFAULT 1');
    $addCol('businesses', 'currency_symbol', "TEXT NOT NULL DEFAULT '₦'");
    $addCol('businesses', 'default_language', "TEXT NOT NULL DEFAULT 'en'");

    // Non-destructive plan-limit visibility flags when a paid store downgrades to Starter.
    $addCol('products', 'hidden_by_plan', 'INTEGER NOT NULL DEFAULT 0');
    $addCol('services', 'hidden_by_plan', 'INTEGER NOT NULL DEFAULT 0');

    // Plan capability column for removing "Powered by Zyvora" badge on paid plans.
    $addCol('plans', 'allow_remove_branding', 'INTEGER NOT NULL DEFAULT 0');
    $pdo->exec("UPDATE plans SET allow_remove_branding = 1 WHERE code IN ('pro', 'growth')");
    $pdo->exec("UPDATE plans SET allow_remove_branding = 0 WHERE code IN ('free', 'starter')");

    // Normalize existing business rows: only admin suspension makes a store unavailable.
    $pdo->exec("UPDATE businesses SET account_status = 'suspended_by_admin' WHERE status = 'suspended'");
    $pdo->exec("UPDATE businesses SET account_status = 'active', status = 'active' WHERE status != 'suspended'");

    // Backfill businesses.plan from the latest active/grace subscription, otherwise starter.
    $rows = $pdo->query('SELECT id FROM businesses')?->fetchAll() ?: [];
    $subStmt = $pdo->prepare(
        "SELECT s.status, s.ends_at, p.code
         FROM subscriptions s
         INNER JOIN plans p ON p.id = s.plan_id
         WHERE s.business_id = :bid
         ORDER BY s.id DESC
         LIMIT 1"
    );
    $kycStmt = $pdo->prepare(
        'SELECT status FROM kyc_submissions WHERE business_id = :bid ORDER BY id DESC LIMIT 1'
    );
    $updStmt = $pdo->prepare(
        'UPDATE businesses SET plan = :plan, kyc_status = :kyc WHERE id = :bid'
    );

    $nowTs = time();
    $graceSeconds = 7 * 86400;
    foreach ($rows as $row) {
        $bid = (int) ($row['id'] ?? 0);
        if ($bid <= 0) {
            continue;
        }
        $subStmt->execute([':bid' => $bid]);
        $sub = $subStmt->fetch();
        $plan = 'starter';
        if (is_array($sub)) {
            $subStatus = (string) ($sub['status'] ?? '');
            $code = strtolower((string) ($sub['code'] ?? 'starter'));
            $endsAt = $sub['ends_at'] !== null ? strtotime((string) $sub['ends_at']) : false;
            $withinWindow = $endsAt === false || $nowTs <= ($endsAt + $graceSeconds);
            if ($code !== 'free' && $code !== 'starter' && in_array($subStatus, ['active', 'past_due'], true) && $withinWindow) {
                $plan = $code;
            }
        }

        $kycStmt->execute([':bid' => $bid]);
        $rawKyc = strtolower((string) ($kycStmt->fetchColumn() ?: ''));
        $kycStatus = match ($rawKyc) {
            'pending', 'submitted' => 'submitted',
            'in_review', 'reviewing' => 'in_review',
            'needs_more_info', 'more_info' => 'needs_more_info',
            'approved' => 'approved',
            'rejected' => 'rejected',
            'in_progress', 'draft' => 'in_progress',
            default => 'not_started',
        };

        $updStmt->execute([':plan' => $plan, ':kyc' => $kycStatus, ':bid' => $bid]);
    }
};
