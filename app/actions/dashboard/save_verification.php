<?php
declare(strict_types=1);

/**
 * Purpose: Save each step (1-4) and submit the 4-step merchant KYC verification at POST /dashboard/verification.
 * Inputs: $_POST (step, identity/business/payout fields, consent, csrf_token) & $_FILES (nin_doc, selfie_doc, cac_doc).
 * Outputs: Upserts draft/submitted row in kyc_submissions, updates businesses.kyc_status, sends safe email notice.
 * Security notes: CSRF + require_merchant(); validates 11-digit NIN; encrypts NIN with AES-256-GCM + keyed HMAC;
 *                 validates uploads via magic bytes into data/kyc/; rate-limits resubmissions; never logs NIN or filenames.
 */

return static function (array $settings, PDO $pdo, array $params = []): void {
    ['user' => $user, 'business' => $business] = require_merchant($pdo);
    verify_post_csrf($settings);
    $businessId = (int) $business['id'];

    $step = (int) ($_POST['step'] ?? 1);
    if ($step < 1 || $step > 4) {
        $step = 1;
    }

    $stmt = $pdo->prepare('SELECT * FROM kyc_submissions WHERE business_id = :bid ORDER BY id DESC LIMIT 1');
    $stmt->execute([':bid' => $businessId]);
    $existing = $stmt->fetch() ?: null;

    $currentStatus = is_array($existing) ? (string) ($existing['status'] ?? 'in_progress') : 'not_started';
    if (in_array($currentStatus, ['submitted', 'pending', 'in_review', 'approved'], true)) {
        set_flash_message('info', 'Your verification is already ' . str_replace('_', ' ', $currentStatus) . '.');
        redirect_to('/dashboard/verification');
    }

    $reqCacStmt = $pdo->prepare("SELECT setting_value FROM platform_settings WHERE setting_key = 'require_cac_for_payments' LIMIT 1");
    $reqCacStmt->execute();
    $requireCac = ((string) ($reqCacStmt->fetchColumn() ?? '1')) === '1';

    $now = gmdate('c');
    if (!is_array($existing) || in_array($currentStatus, ['rejected', 'revoked'], true)) {
        // Rate limit resubmissions after rejection/revocation.
        if (is_array($existing) && !check_rate_limit($pdo, 'kyc_resubmit', 'biz:' . $businessId, 3, 86400)) {
            set_flash_message('error', 'Too many verification resubmissions today. Please try again tomorrow.');
            redirect_to('/dashboard/verification');
        }
        $resubmitCount = is_array($existing) ? ((int) ($existing['resubmit_count'] ?? 0) + 1) : 0;
        $pdo->prepare(
            "INSERT INTO kyc_submissions (business_id, document_type, document_path, status, current_step, resubmit_count, created_at, updated_at)
             VALUES (:bid, 'nin', '', 'in_progress', 1, :rc, :created_at, :updated_at)"
        )->execute([':bid' => $businessId, ':rc' => $resubmitCount, ':created_at' => $now, ':updated_at' => $now]);
        $kycId = (int) $pdo->lastInsertId();
        $stmt->execute([':bid' => $businessId]);
        $existing = $stmt->fetch() ?: [];
    } else {
        $kycId = (int) $existing['id'];
    }

    // STEP 1: Identity & NIN (encrypted at rest) + optional/required NIN slip & selfie uploads.
    if ($step === 1) {
        $fullName = mb_substr(trim((string) ($_POST['full_name'] ?? '')), 0, 120);
        $dob = trim((string) ($_POST['dob'] ?? ''));
        $phone = normalize_ng_phone((string) ($_POST['phone'] ?? '')) ?? trim((string) ($_POST['phone'] ?? ''));
        $resAddr = mb_substr(trim((string) ($_POST['residential_address'] ?? '')), 0, 260);
        $rawNin = trim((string) ($_POST['nin'] ?? ''));

        if (mb_strlen($fullName) < 3 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob) || $phone === '' || mb_strlen($resAddr) < 5) {
            set_flash_message('error', 'Please fill in your full name, date of birth, phone number, and residential address.');
            redirect_to('/dashboard/verification?step=1');
        }

        $ninFields = [];
        if ($rawNin !== '') {
            $cleanNin = kyc_validate_nin_format($rawNin);
            if ($cleanNin === null) {
                set_flash_message('error', 'Your NIN must be exactly 11 numeric digits.');
                redirect_to('/dashboard/verification?step=1');
            }
            try {
                $enc = kyc_encrypt_nin($settings, $cleanNin);
            } catch (Throwable $e) {
                set_flash_message('error', 'Verification encryption is not configured yet. Please contact support.');
                redirect_to('/dashboard/verification?step=1');
            }
            $ninFields = [
                'nin_ciphertext' => $enc['ciphertext'],
                'nin_iv' => $enc['iv'],
                'nin_tag' => $enc['tag'],
                'nin_hmac' => $enc['hmac'],
                'nin_last3' => $enc['last3'],
            ];
        } elseif (empty($existing['nin_ciphertext'])) {
            set_flash_message('error', 'Please enter your 11-digit National Identification Number (NIN).');
            redirect_to('/dashboard/verification?step=1');
        }

        $ninDoc = (string) ($existing['nin_doc_path'] ?? '');
        if (!empty($_FILES['nin_doc']['name'])) {
            $up = kyc_store_document($_FILES['nin_doc'], $settings, 'nin');
            if (!$up['ok']) {
                set_flash_message('error', 'NIN document: ' . (string) $up['error']);
                redirect_to('/dashboard/verification?step=1');
            }
            kyc_delete_document($settings, $ninDoc);
            $ninDoc = (string) $up['filename'];
        }

        $selfieDoc = (string) ($existing['selfie_doc_path'] ?? '');
        if (!empty($_FILES['selfie_doc']['name'])) {
            $up = kyc_store_document($_FILES['selfie_doc'], $settings, 'selfie');
            if (!$up['ok']) {
                set_flash_message('error', 'Selfie photo: ' . (string) $up['error']);
                redirect_to('/dashboard/verification?step=1');
            }
            kyc_delete_document($settings, $selfieDoc);
            $selfieDoc = (string) $up['filename'];
        }

        $sets = [
            'full_name = :fname', 'dob = :dob', 'phone = :phone', 'residential_address = :addr',
            'nin_doc_path = :ndoc', 'selfie_doc_path = :sdoc', 'document_path = :dpath',
            'current_step = 2', 'status = :st', 'updated_at = :now',
        ];
        $bind = [
            ':fname' => $fullName, ':dob' => $dob, ':phone' => $phone, ':addr' => $resAddr,
            ':ndoc' => $ninDoc !== '' ? $ninDoc : null, ':sdoc' => $selfieDoc !== '' ? $selfieDoc : null,
            ':dpath' => $ninDoc, ':st' => $currentStatus === 'needs_more_info' ? 'needs_more_info' : 'in_progress',
            ':now' => $now, ':id' => $kycId,
        ];
        foreach ($ninFields as $col => $val) {
            $sets[] = "{$col} = :{$col}";
            $bind[':' . $col] = $val;
        }
        $pdo->prepare('UPDATE kyc_submissions SET ' . implode(', ', $sets) . ' WHERE id = :id')->execute($bind);
        $pdo->prepare("UPDATE businesses SET kyc_status = 'in_progress', updated_at = :now WHERE id = :bid AND kyc_status != 'approved'")
            ->execute([':now' => $now, ':bid' => $businessId]);

        set_flash_message('success', 'Step 1 saved.');
        redirect_to('/dashboard/verification?step=2');
    }

    // STEP 2: Business details & optional/required CAC document.
    if ($step === 2) {
        $bType = ((string) ($_POST['business_type'] ?? 'individual')) === 'registered' ? 'registered' : 'individual';
        $bName = mb_substr(trim((string) ($_POST['business_name'] ?? '')), 0, 120);
        $cacNum = mb_substr(trim((string) ($_POST['cac_number'] ?? '')), 0, 40);
        $bAddr = mb_substr(trim((string) ($_POST['business_address'] ?? '')), 0, 260);

        $cacDoc = (string) ($existing['cac_doc_path'] ?? '');
        if (!empty($_FILES['cac_doc']['name'])) {
            $up = kyc_store_document($_FILES['cac_doc'], $settings, 'cac');
            if (!$up['ok']) {
                set_flash_message('error', 'CAC document: ' . (string) $up['error']);
                redirect_to('/dashboard/verification?step=2');
            }
            kyc_delete_document($settings, $cacDoc);
            $cacDoc = (string) $up['filename'];
        }

        if ($requireCac && ($cacNum === '' || $cacDoc === '')) {
            set_flash_message('error', 'CAC registration number and certificate upload are currently required for payments.');
            redirect_to('/dashboard/verification?step=2');
        }

        $pdo->prepare(
            'UPDATE kyc_submissions
             SET business_type = :btype, business_name = :bname, cac_number = :cac, business_address = :baddr,
                 cac_doc_path = :cdoc, current_step = 3, updated_at = :now
             WHERE id = :id'
        )->execute([
            ':btype' => $bType, ':bname' => $bName !== '' ? $bName : (string) $business['name'],
            ':cac' => $cacNum !== '' ? $cacNum : null, ':baddr' => $bAddr !== '' ? $bAddr : null,
            ':cdoc' => $cacDoc !== '' ? $cacDoc : null, ':now' => $now, ':id' => $kycId,
        ]);

        set_flash_message('success', 'Step 2 saved.');
        redirect_to('/dashboard/verification?step=3');
    }

    // STEP 3: Payout bank details (masked last 4 only — Paystack subaccount is connected AFTER admin approval).
    if ($step === 3) {
        $bankCode = trim((string) ($_POST['payout_bank_code'] ?? ''));
        $bankName = mb_substr(trim((string) ($_POST['payout_bank_name'] ?? '')), 0, 80);
        $acctNum = preg_replace('/\D+/', '', (string) ($_POST['payout_account_number'] ?? '')) ?? '';
        $acctName = mb_substr(trim((string) ($_POST['payout_account_name'] ?? '')), 0, 120);

        $last4 = (string) ($existing['payout_account_last4'] ?? '');
        if ($acctNum !== '') {
            if (strlen($acctNum) !== 10) {
                set_flash_message('error', 'Enter a valid 10-digit NUBAN account number.');
                redirect_to('/dashboard/verification?step=3');
            }
            $last4 = substr($acctNum, -4);
        }
        if ($bankCode === '' || $last4 === '' || mb_strlen($acctName) < 3) {
            set_flash_message('error', 'Please enter your bank, 10-digit account number, and account holder name.');
            redirect_to('/dashboard/verification?step=3');
        }

        $pdo->prepare(
            'UPDATE kyc_submissions
             SET payout_bank_code = :bc, payout_bank_name = :bn, payout_account_last4 = :l4,
                 payout_account_name = :an, current_step = 4, updated_at = :now
             WHERE id = :id'
        )->execute([
            ':bc' => $bankCode, ':bn' => $bankName !== '' ? $bankName : $bankCode,
            ':l4' => $last4, ':an' => $acctName, ':now' => $now, ':id' => $kycId,
        ]);

        set_flash_message('success', 'Step 3 saved.');
        redirect_to('/dashboard/verification?step=4');
    }

    // STEP 4: Final review, consent check, optional NIN provider hook, and submit for admin review.
    if (empty($_POST['consent'])) {
        set_flash_message('error', 'Please tick the consent box to submit your verification details.');
        redirect_to('/dashboard/verification?step=4');
    }
    if (empty($existing['nin_ciphertext']) || empty($existing['nin_doc_path']) || empty($existing['selfie_doc_path'])) {
        set_flash_message('error', 'Complete Step 1 (NIN, ID document, and selfie) before submitting.');
        redirect_to('/dashboard/verification?step=1');
    }
    if ($requireCac && (empty($existing['cac_number']) || empty($existing['cac_doc_path']))) {
        set_flash_message('error', 'Complete Step 2 (CAC number and certificate) before submitting.');
        redirect_to('/dashboard/verification?step=2');
    }

    // Optional automated provider hook (OFF by default -> returns manual_review).
    $providerNote = '';
    if (!empty($settings['kyc']['nin_provider_enabled'])) {
        try {
            $plainNin = kyc_decrypt_nin($settings, (string) $existing['nin_ciphertext'], (string) $existing['nin_iv'], (string) $existing['nin_tag']);
            $pRes = verify_nin_with_provider($settings, $plainNin, (string) ($existing['full_name'] ?? ''), (string) ($existing['dob'] ?? ''));
            $providerNote = $pRes['note'];
        } catch (Throwable) {
            $providerNote = 'Automated check unavailable; queued for manual review.';
        }
    }

    $pdo->prepare(
        "UPDATE kyc_submissions
             SET status = 'submitted', consent_at = :consent_at, submitted_at = :submitted_at, updated_at = :updated_at,
             decision_message = :dm
         WHERE id = :id"
    )->execute([':consent_at' => $now, ':submitted_at' => $now, ':updated_at' => $now, ':dm' => $providerNote !== '' ? $providerNote : null, ':id' => $kycId]);

    $pdo->prepare("UPDATE businesses SET kyc_status = 'submitted', updated_at = :now WHERE id = :bid")
        ->execute([':now' => $now, ':bid' => $businessId]);

    // Safe audit log (no NIN, no document filenames).
    write_audit_log($pdo, 'kyc.submitted', (int) $user['id'], $businessId, 'kyc_submission', $kycId, [
        'business_type' => (string) ($existing['business_type'] ?? 'individual'),
        'has_cac' => !empty($existing['cac_doc_path']),
    ]);

    // Notify merchant without including sensitive ID numbers or file paths.
    send_email(
        $settings,
        (string) $user['email'],
        (string) ($user['name'] ?? 'Merchant'),
        'Verification submitted — ' . (string) $business['name'],
        [
            'Hello ' . (string) ($user['name'] ?? 'there') . ',',
            'We have received your verification details for ' . (string) $business['name'] . '.',
            'Your public store stays live while our team reviews your submission. We will email you as soon as a decision is made.',
        ]
    );

    set_flash_message('success', 'Verification submitted! Your store remains live while our team reviews it.');
    redirect_to('/dashboard/verification');
};
