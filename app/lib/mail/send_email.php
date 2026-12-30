<?php
declare(strict_types=1);

/**
 * Purpose: Send plain, readable transactional emails through send_mail() with a safe local log fallback when SMTP is unset.
 * Inputs: $settings (array), $toEmail (string), $toName (string), $subject (string), $bodyLines (array<int, string>), $ctaLabel, $ctaUrl.
 * Outputs: Array ['sent' => bool, 'logged' => bool, 'error' => string|null].
 * Security notes: Escapes all HTML body content via escape_html(); strips header newlines; never logs SMTP secrets.
 * Uses: send_mail, escape_html, storage/logs/mail.log.
 */

/**
 * Build a readable plain-HTML email body and deliver via SMTP or local log fallback.
 *
 * @param array<string, mixed> $settings Application settings array.
 * @param string $toEmail Recipient email address.
 * @param string $toName Recipient name.
 * @param string $subject Email subject line.
 * @param array<int, string> $bodyLines Plain-text paragraphs.
 * @param string $ctaLabel Optional button label.
 * @param string $ctaUrl Optional https:// or relative button link.
 * @return array{sent: bool, logged: bool, error: string|null}
 */
function send_email(
    array $settings,
    string $toEmail,
    string $toName,
    string $subject,
    array $bodyLines,
    string $ctaLabel = '',
    string $ctaUrl = ''
): array {
    $cleanEmail = trim($toEmail);
    if (!filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
        return ['sent' => false, 'logged' => false, 'error' => 'Invalid recipient email.'];
    }

    $appName = (string) ($settings['app_name'] ?? 'Zyvora NG');
    $safeSubject = str_replace(["\r", "\n"], ' ', trim($subject));
    $htmlParts = ['<div style="font-family:Arial,sans-serif;max-width:560px;margin:0 auto;color:#171614;line-height:1.55;">'];
    $htmlParts[] = '<p style="font-weight:700;font-size:16px;margin-bottom:16px;">' . escape_html($appName) . '</p>';
    $textParts = [$appName, ''];

    foreach ($bodyLines as $line) {
        $htmlParts[] = '<p style="margin:0 0 12px;">' . nl2br(escape_html($line)) . '</p>';
        $textParts[] = $line;
    }
    if ($ctaLabel !== '' && $ctaUrl !== '' && preg_match('#^https?://#i', $ctaUrl) === 1) {
        $htmlParts[] = '<p style="margin:18px 0;"><a href="' . escape_html($ctaUrl) . '" style="display:inline-block;padding:10px 18px;background:#1f2933;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:600;">' . escape_html($ctaLabel) . '</a></p>';
        $textParts[] = $ctaLabel . ': ' . $ctaUrl;
    }
    $htmlParts[] = '<p style="margin-top:24px;font-size:12px;color:#5b5852;">This message was sent by ' . escape_html($appName) . '.</p></div>';

    $htmlBody = implode("\n", $htmlParts);
    $textBody = implode("\n", $textParts);
    $mailConfig = is_array($settings['mail'] ?? null) ? $settings['mail'] : [];

    if (trim((string) ($mailConfig['host'] ?? '')) !== '') {
        $res = send_mail($mailConfig, $cleanEmail, $toName, $safeSubject, $htmlBody, $textBody);
        if ($res['sent']) {
            return ['sent' => true, 'logged' => false, 'error' => null];
        }
    }

    // Fallback to a readable local log entry when SMTP is unavailable (dev/preview environments).
    $logsDir = (string) ($settings['paths']['logs'] ?? '');
    if ($logsDir !== '') {
        if (!is_dir($logsDir)) {
            @mkdir($logsDir, 0750, true);
        }
        $entry = '[' . gmdate('c') . '] TO=' . $cleanEmail . ' SUBJECT="' . $safeSubject . "\"\n" . $textBody . "\n---\n";
        @file_put_contents(rtrim($logsDir, '/') . '/mail.log', $entry, FILE_APPEND | LOCK_EX);
        return ['sent' => false, 'logged' => true, 'error' => null];
    }

    return ['sent' => false, 'logged' => false, 'error' => 'Mail delivery unavailable.'];
}
