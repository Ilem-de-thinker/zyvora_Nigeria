<?php
declare(strict_types=1);

/**
 * Purpose: Admin dispute decision, Paystack refund (with confirmation + manual fallback),
 *          merchant strikes, reversible store actions, and retaliation block at POST /admin/support/dispute.
 * Inputs: $_POST (csrf_token, dispute_id, op=resolve|refund|strike|reverse_strike, outcome, admin_note, confirm_refund=1, action_type, strike_id).
 * Outputs: Updates dispute_cases, merchant_strikes, businesses status, triggers Paystack /refund via call_api(), logs audit entries & sends emails.
 * Security notes: Guarded by require_admin(), CSRF check, explicit confirmation required for refunds, reference/amount validation against DB order (tamper-proof).
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    $admin = require_admin($pdo, $settings);
    verify_post_csrf($settings);

    $disputeId = (int) ($_POST['dispute_id'] ?? 0);
    $op = trim((string) ($_POST['op'] ?? 'resolve'));

    $dStmt = $pdo->prepare(
        'SELECT d.*, t.id AS tid, t.reference, t.requester_email, t.access_token, b.name AS biz_name
         FROM dispute_cases d
         JOIN support_threads t ON t.id = d.thread_id
         JOIN businesses b ON b.id = d.business_id
         WHERE d.id = :id LIMIT 1'
    );
    $dStmt->execute([':id' => $disputeId]);
    $dispute = $dStmt->fetch();
    if (!is_array($dispute)) {
        http_response_code(404);
        exit('Dispute not found');
    }

    $now = gmdate('c');
    $tid = (int) $dispute['tid'];
    $bizId = (int) $dispute['business_id'];

    if ($op === 'refund') {
        if ((string) ($_POST['confirm_refund'] ?? '') !== '1') {
            set_flash_message('error', 'Please tick the confirmation box before issuing a refund.');
            redirect_to('/admin/support?tab=disputes&thread=' . $tid);
        }
        $note = trim((string) ($_POST['admin_note'] ?? ''));
        if (mb_strlen($note) < 5) {
            set_flash_message('error', 'Please include a short reason note for the refund audit log.');
            redirect_to('/admin/support?tab=disputes&thread=' . $tid);
        }
        if (empty($dispute['order_id'])) {
            set_flash_message('error', 'No paid order is attached to this dispute.');
            redirect_to('/admin/support?tab=disputes&thread=' . $tid);
        }

        // Always read authoritative payment reference & amount from orders table (ignore client-supplied amounts/refs).
        $oStmt = $pdo->prepare('SELECT id, order_number AS reference, total_kobo, status AS payment_status, paystack_reference FROM orders WHERE id = :oid AND business_id = :bid LIMIT 1');
        $oStmt->execute([':oid' => (int) $dispute['order_id'], ':bid' => $bizId]);
        $order = $oStmt->fetch();
        if (!is_array($order) || !in_array((string) ($order['payment_status'] ?? ''), ['paid', 'shipped', 'delivered'], true)) {
            set_flash_message('error', 'Only verified paid orders can be refunded.');
            redirect_to('/admin/support?tab=disputes&thread=' . $tid);
        }

        $submittedRef = trim((string) ($_POST['expected_reference'] ?? ''));
        $dbRef = (string) ($order['paystack_reference'] ?: $order['reference']);
        if ($submittedRef !== '' && !hash_equals((string) $order['reference'], $submittedRef) && !hash_equals($dbRef, $submittedRef)) {
            write_audit_log($pdo, 'refund_reference_tamper_blocked', (int) $admin['id'], $bizId, 'dispute', $disputeId, ['submitted' => $submittedRef]);
            set_flash_message('error', 'Refund reference did not match the order record and was blocked.');
            redirect_to('/admin/support?tab=disputes&thread=' . $tid);
        }

        $amountKobo = (int) $order['total_kobo'];
        $paystackKey = (string) ($settings['paystack']['secret_key'] ?? '');
        $refundStatus = 'manual_required';

        if ($paystackKey !== '' && !empty($order['paystack_reference'])) {
            $api = call_api('POST', 'https://api.paystack.co/refund', [
                'transaction' => (string) $order['paystack_reference'],
                'amount' => $amountKobo,
                'merchant_note' => 'Zyvora NG dispute ' . (string) $dispute['reference'] . ': ' . $note,
            ], ['Authorization' => 'Bearer ' . $paystackKey]);
            if (!empty($api['ok']) && !empty($api['json']['status'])) {
                $refundStatus = 'refunded_paystack';
            }
        }

        $pdo->prepare(
            "UPDATE dispute_cases SET refund_status = :rs, refund_reference = :ref, refund_amount_kobo = :amt,
             admin_note = :note, outcome = 'refund_buyer', status = 'resolved', retaliation_blocked = 1,
             resolved_by_admin_id = :aid, resolved_at = :resolved_at, updated_at = :updated_at WHERE id = :id"
        )->execute([
            ':rs' => $refundStatus,
            ':ref' => $dbRef,
            ':amt' => $amountKobo,
            ':note' => $note,
            ':aid' => (int) $admin['id'],
            ':resolved_at' => $now,
            ':updated_at' => $now,
            ':id' => $disputeId,
        ]);
        $pdo->prepare("UPDATE support_threads SET status = 'resolved', resolved_at = :resolved_at, updated_at = :updated_at WHERE id = :tid")
            ->execute([':resolved_at' => $now, ':updated_at' => $now, ':tid' => $tid]);
        write_audit_log($pdo, 'dispute_refund_processed', (int) $admin['id'], $bizId, 'dispute', $disputeId, ['refund_status' => $refundStatus, 'amount_kobo' => $amountKobo, 'ref' => $dbRef]);
        support_add_message($pdo, $settings, $tid, 'admin', (int) $admin['id'], 'Zyvora NG Trust & Safety', $refundStatus === 'refunded_paystack' ? 'Refund has been initiated via Paystack. Note: ' . $note : 'Refund approved — queued for manual transfer tracking. Note: ' . $note, false);
        set_flash_message('success', $refundStatus === 'refunded_paystack' ? 'Paystack refund initiated.' : 'Refund marked for manual processing (no live Paystack key/reference).');
        redirect_to('/admin/support?tab=disputes&thread=' . $tid);
    }

    if ($op === 'strike') {
        $actionType = (string) ($_POST['action_type'] ?? 'warning');
        if (!in_array($actionType, ['warning', 'hide_products', 'disable_payments', 'suspend_store'], true)) {
            $actionType = 'warning';
        }
        $reason = trim((string) ($_POST['admin_note'] ?? 'Policy violation from dispute review'));
        $pdo->prepare(
            'INSERT INTO merchant_strikes (business_id, dispute_id, action_type, reason, is_active, created_by_admin_id, created_at)
             VALUES (:bid, :did, :at, :rs, 1, :aid, :now)'
        )->execute([':bid' => $bizId, ':did' => $disputeId, ':at' => $actionType, ':rs' => $reason, ':aid' => (int) $admin['id'], ':now' => $now]);

        if ($actionType === 'disable_payments') {
            $pdo->prepare('UPDATE businesses SET online_payments_enabled = 0, updated_at = :now WHERE id = :bid')->execute([':now' => $now, ':bid' => $bizId]);
        } elseif ($actionType === 'suspend_store') {
            $pdo->prepare("UPDATE businesses SET account_status = 'suspended_by_admin', updated_at = :now WHERE id = :bid")->execute([':now' => $now, ':bid' => $bizId]);
        } elseif ($actionType === 'hide_products') {
            $pdo->prepare("UPDATE products SET is_active = 0 WHERE business_id = :bid")->execute([':bid' => $bizId]);
        }

        write_audit_log($pdo, 'merchant_strike_applied', (int) $admin['id'], $bizId, 'business', $bizId, ['action_type' => $actionType, 'dispute_id' => $disputeId]);
        set_flash_message('success', 'Action applied and recorded on merchant strike log.');
        redirect_to('/admin/support?tab=disputes&thread=' . $tid);
    }

    if ($op === 'reverse_strike') {
        $strikeId = (int) ($_POST['strike_id'] ?? 0);
        $sStmt = $pdo->prepare('SELECT * FROM merchant_strikes WHERE id = :id AND business_id = :bid LIMIT 1');
        $sStmt->execute([':id' => $strikeId, ':bid' => $bizId]);
        $strike = $sStmt->fetch();
        if (is_array($strike)) {
            $pdo->prepare('UPDATE merchant_strikes SET is_active = 0, reversed_at = :now, reversed_by_admin_id = :aid WHERE id = :id')
                ->execute([':now' => $now, ':aid' => (int) $admin['id'], ':id' => $strikeId]);
            if ((string) $strike['action_type'] === 'suspend_store') {
                $pdo->prepare("UPDATE businesses SET account_status = 'active', updated_at = :now WHERE id = :bid")->execute([':now' => $now, ':bid' => $bizId]);
            } elseif ((string) $strike['action_type'] === 'hide_products') {
                $pdo->prepare('UPDATE products SET is_active = 1 WHERE business_id = :bid')->execute([':bid' => $bizId]);
            }
            write_audit_log($pdo, 'merchant_strike_reversed', (int) $admin['id'], $bizId, 'business', $bizId, ['strike_id' => $strikeId]);
            set_flash_message('success', 'Strike reversed cleanly.');
        }
        redirect_to('/admin/support?tab=disputes&thread=' . $tid);
    }

    // Standard dispute resolution outcome.
    $outcome = (string) ($_POST['outcome'] ?? 'dismissed');
    $allowedOutcomes = ['dismissed', 'resolved_between_parties', 'refund_buyer', 'replacement_required', 'merchant_warned', 'merchant_restricted'];
    if (!in_array($outcome, $allowedOutcomes, true)) {
        $outcome = 'dismissed';
    }
    $note = trim((string) ($_POST['admin_note'] ?? ''));
    $retaliationBlock = in_array($outcome, ['refund_buyer', 'replacement_required', 'merchant_warned', 'merchant_restricted'], true) ? 1 : 0;

    $pdo->prepare(
        "UPDATE dispute_cases SET outcome = :out, status = 'resolved', admin_note = :note,
         retaliation_blocked = :rb, resolved_by_admin_id = :aid, resolved_at = :resolved_at, updated_at = :updated_at WHERE id = :id"
    )->execute([':out' => $outcome, ':note' => $note, ':rb' => $retaliationBlock, ':aid' => (int) $admin['id'], ':resolved_at' => $now, ':updated_at' => $now, ':id' => $disputeId]);
    $pdo->prepare("UPDATE support_threads SET status = 'resolved', resolved_at = :resolved_at, updated_at = :updated_at WHERE id = :tid")
        ->execute([':resolved_at' => $now, ':updated_at' => $now, ':tid' => $tid]);

    support_add_message($pdo, $settings, $tid, 'admin', (int) $admin['id'], 'Zyvora NG Trust & Safety', 'Dispute decision: ' . str_replace('_', ' ', $outcome) . ($note !== '' ? ' — ' . $note : ''), false);
    write_audit_log($pdo, 'dispute_resolved', (int) $admin['id'], $bizId, 'dispute', $disputeId, ['outcome' => $outcome, 'retaliation_blocked' => $retaliationBlock]);
    set_flash_message('success', 'Dispute outcome saved and parties notified.');
    redirect_to('/admin/support?tab=disputes&thread=' . $tid);
};
