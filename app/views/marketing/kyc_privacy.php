<?php
declare(strict_types=1);

/**
 * Purpose: Plain-language privacy notice explaining NIN collection, encryption, storage, and retention.
 */
$this->layout('layouts/platform', compact('appName', 'pageTitle', 'metaDescription'));
?>
<section class="container py-5" style="max-width:760px;">
    <p class="mp-eyebrow mb-2">Privacy &amp; trust</p>
    <h1 class="mp-heading mb-3">How we protect your verification details</h1>
    <p class="text-muted">We collect identity verification (KYC) information only from merchants who want to unlock online card, bank transfer, or USSD payments. Your public store stays live without it for WhatsApp orders, enquiries, and bookings.</p>
    <h2 class="h5 fw-semibold mt-4">What we collect</h2>
    <ul class="small text-muted">
        <li>Your 11-digit National Identification Number (NIN), full legal name, date of birth, phone number, and address.</li>
        <li>A clear image/PDF of your NIN slip or ID card and a matching selfie.</li>
        <li>Business registration (CAC) details when required by platform policy.</li>
        <li>Masked payout bank details (bank name, account holder name, and last 4 digits).</li>
    </ul>
    <h2 class="h5 fw-semibold mt-4">How it is protected</h2>
    <ul class="small text-muted">
        <li>Your NIN is encrypted at rest using AES-256-GCM before being saved, and only the last 3 digits are shown on screen.</li>
        <li>Duplicate checks use a keyed cryptographic hash — never plaintext comparisons.</li>
        <li>Uploaded documents are stored outside the public web folder with strict access checks. Only authorised reviewers can open them, and every full NIN reveal requires password re-entry and is logged.</li>
        <li>Verification data is never included in CSV exports, analytics, AI prompts, or public pages.</li>
    </ul>
    <h2 class="h5 fw-semibold mt-4">Retention &amp; deletion</h2>
    <p class="small text-muted">Rejected or abandoned verification submissions and their uploaded documents are permanently purged after <strong><?= (int) $retentionDays ?> days</strong>. You may contact support to request correction or deletion of your verification records, subject to applicable legal obligations.</p>
</section>
