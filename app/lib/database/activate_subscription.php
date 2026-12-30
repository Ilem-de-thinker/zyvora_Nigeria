<?php
declare(strict_types=1);

/**
 * Purpose: Idempotently activate or renew a merchant subscription after verified Paystack payment.
 * Inputs: $pdo (PDO), $reference (string), $eventType (string), $amountKobo (int|null), $subCode (string|null).
 * Outputs: Array ['ok' => bool, 'duplicate' => bool, 'subscription_id' => int|null, 'reason' => string].
 * Security notes: Checks paystack_events and subscription status inside a transaction to ignore duplicate replays.
 * Uses: paystack_events, subscriptions, plans tables, write_audit_log.
 */

/**
 * Activate or extend a subscription strictly once per Paystack reference.
 *
 * @param PDO $pdo Active SQLite PDO connection.
 * @param string $reference Unique Paystack transaction reference.
 * @param string $eventType Source label such as 'charge.success' or 'callback.verify'.
 * @param int|null $paidAmountKobo Verified amount paid in integer kobo (checked against DB amount).
 * @param string|null $subscriptionCode Optional Paystack subscription code.
 * @return array{ok: bool, duplicate: bool, subscription_id: int|null, reason: string}
 */
function activate_subscription(
    PDO $pdo,
    string $reference,
    string $eventType,
    ?int $paidAmountKobo = null,
    ?string $subscriptionCode = null
): array {
    $ref = trim($reference);
    if ($ref === '') {
        return ['ok' => false, 'duplicate' => false, 'subscription_id' => null, 'reason' => 'Missing reference.'];
    }

    $pdo->beginTransaction();
    try {
        $dupStmt = $pdo->prepare('SELECT reference FROM paystack_events WHERE reference = :ref LIMIT 1');
        $dupStmt->execute([':ref' => $ref]);
        if ($dupStmt->fetchColumn() !== false) {
            $pdo->rollBack();
            return ['ok' => true, 'duplicate' => true, 'subscription_id' => null, 'reason' => 'Already processed.'];
        }

        $subStmt = $pdo->prepare(
            'SELECT id, business_id, plan_id, billing_cycle, amount_kobo, status, ends_at
             FROM subscriptions
             WHERE paystack_reference = :ref
             LIMIT 1'
        );
        $subStmt->execute([':ref' => $ref]);
        $sub = $subStmt->fetch();

        $now = gmdate('c');
        if (!is_array($sub)) {
            $pdo->prepare(
                'INSERT INTO paystack_events (reference, event_type, status, processed_at)
                 VALUES (:ref, :event, :status, :now)'
            )->execute([':ref' => $ref, ':event' => $eventType, ':status' => 'unknown_reference', ':now' => $now]);
            $pdo->commit();
            return ['ok' => false, 'duplicate' => false, 'subscription_id' => null, 'reason' => 'Unknown reference.'];
        }

        $subId = (int) $sub['id'];
        $businessId = (int) $sub['business_id'];
        $expectedAmount = (int) $sub['amount_kobo'];

        if ($paidAmountKobo !== null && $paidAmountKobo !== $expectedAmount) {
            $pdo->prepare(
                'INSERT INTO paystack_events (reference, event_type, status, processed_at)
                 VALUES (:ref, :event, :status, :now)'
            )->execute([':ref' => $ref, ':event' => $eventType, ':status' => 'amount_mismatch', ':now' => $now]);
            write_audit_log($pdo, 'subscription.amount_mismatch', null, $businessId, 'subscription', $subId, [
                'reference' => $ref,
                'expected_kobo' => $expectedAmount,
                'paid_kobo' => $paidAmountKobo,
            ]);
            $pdo->commit();
            return ['ok' => false, 'duplicate' => false, 'subscription_id' => $subId, 'reason' => 'Amount mismatch.'];
        }

        if ((string) $sub['status'] === 'active' && !empty($sub['ends_at'])) {
            $pdo->prepare(
                db_insert_ignore_keyword($pdo) . ' INTO paystack_events (reference, event_type, status, processed_at)
                 VALUES (:ref, :event, :status, :now)'
            )->execute([':ref' => $ref, ':event' => $eventType, ':status' => 'already_active', ':now' => $now]);
            $pdo->commit();
            return ['ok' => true, 'duplicate' => true, 'subscription_id' => $subId, 'reason' => 'Already active.'];
        }

        // Extend from existing active ends_at when renewing early; otherwise start today.
        $baseTs = time();
        $prevStmt = $pdo->prepare(
            "SELECT ends_at FROM subscriptions
             WHERE business_id = :bid AND id != :sid AND status = 'active' AND ends_at IS NOT NULL
             ORDER BY id DESC LIMIT 1"
        );
        $prevStmt->execute([':bid' => $businessId, ':sid' => $subId]);
        $prevEnds = $prevStmt->fetchColumn();
        if (is_string($prevEnds)) {
            $prevTs = strtotime($prevEnds);
            if ($prevTs !== false && $prevTs > $baseTs) {
                $baseTs = $prevTs;
            }
        }

        $durationDays = (string) $sub['billing_cycle'] === 'yearly' ? 365 : 30;
        $startsAt = gmdate('c', time());
        $endsAt = gmdate('c', $baseTs + $durationDays * 86400);

        $pdo->prepare(
            "UPDATE subscriptions
             SET status = 'active',
                 starts_at = :starts,
                 ends_at = :ends,
                 paystack_subscription_code = COALESCE(:code, paystack_subscription_code),
                 updated_at = :now
             WHERE id = :id"
        )->execute([
            ':starts' => $startsAt,
            ':ends' => $endsAt,
            ':code' => $subscriptionCode,
            ':now' => $now,
            ':id' => $subId,
        ]);

        $planRowStmt = $pdo->prepare('SELECT code, max_items FROM plans WHERE id = :pid LIMIT 1');
        $planRowStmt->execute([':pid' => (int) $sub['plan_id']]);
        $planRow = $planRowStmt->fetch();
        $newPlanCode = is_array($planRow) ? normalize_plan_code((string) $planRow['code']) : 'pro';
        $newMaxItems = is_array($planRow) ? max(1, (int) $planRow['max_items']) : 100;

        $pdo->prepare('UPDATE businesses SET plan = :plan, updated_at = :now WHERE id = :bid')
            ->execute([':plan' => $newPlanCode, ':now' => $now, ':bid' => $businessId]);
        apply_hidden_by_plan_flag($pdo, 'products', $businessId, $newMaxItems);
        apply_hidden_by_plan_flag($pdo, 'services', $businessId, $newMaxItems);

        $pdo->prepare(
            'INSERT INTO paystack_events (reference, event_type, status, processed_at)
             VALUES (:ref, :event, :status, :now)'
        )->execute([':ref' => $ref, ':event' => $eventType, ':status' => 'processed', ':now' => $now]);

        write_audit_log($pdo, 'subscription.activated', null, $businessId, 'subscription', $subId, [
            'reference' => $ref,
            'event' => $eventType,
            'amount_kobo' => $expectedAmount,
            'billing_cycle' => (string) $sub['billing_cycle'],
            'ends_at' => $endsAt,
        ]);

        $pdo->commit();
        return ['ok' => true, 'duplicate' => false, 'subscription_id' => $subId, 'reason' => 'Activated.'];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'duplicate' => false, 'subscription_id' => null, 'reason' => 'Processing failed.'];
    }
}
