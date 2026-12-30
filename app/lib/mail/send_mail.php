<?php
declare(strict_types=1);

/**
 * Purpose: Send transactional email through SMTP using PHPMailer.
 * Inputs: $mailConfig (array), $toEmail (string), $toName (string), $subject (string), $htmlBody (string), $textBody (string).
 * Outputs: Array with 'sent' (bool) and 'error' (string|null).
 * Security notes: Reads SMTP credentials from config/env only; strips header newlines; never returns credentials.
 * Uses: vendor/autoload.php (phpmailer/phpmailer).
 */

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Send one email message using the configured SMTP server settings.
 *
 * @param array<string, mixed> $mailConfig Mail section from app_settings.php.
 * @param string $toEmail Recipient email address.
 * @param string $toName Recipient display name.
 * @param string $subject Plain-text email subject line.
 * @param string $htmlBody HTML email body.
 * @param string $textBody Plain-text fallback body.
 * @return array{sent: bool, error: string|null}
 */
function send_mail(
    array $mailConfig,
    string $toEmail,
    string $toName,
    string $subject,
    string $htmlBody,
    string $textBody = ''
): array {
    $host = (string) ($mailConfig['host'] ?? '');
    if ($host === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return ['sent' => false, 'error' => 'Email configuration or recipient address is invalid.'];
    }

    $mailer = new PHPMailer(true);

    try {
        $mailer->isSMTP();
        $mailer->Host = $host;
        $mailer->Port = (int) ($mailConfig['port'] ?? 587);
        $mailer->SMTPAuth = ((string) ($mailConfig['username'] ?? '')) !== '';
        $mailer->Username = (string) ($mailConfig['username'] ?? '');
        $mailer->Password = (string) ($mailConfig['password'] ?? '');
        $mailer->CharSet = PHPMailer::CHARSET_UTF8;

        $encryption = strtolower((string) ($mailConfig['encryption'] ?? 'tls'));
        $mailer->SMTPSecure = match ($encryption) {
            'ssl', 'smtps' => PHPMailer::ENCRYPTION_SMTPS,
            'none', '' => '',
            default => PHPMailer::ENCRYPTION_STARTTLS,
        };

        $mailer->setFrom(
            (string) ($mailConfig['from_address'] ?? 'noreply@zyvora.com.ng'),
            (string) ($mailConfig['from_name'] ?? 'Zyvora NG')
        );
        $mailer->addAddress($toEmail, $toName);
        $mailer->isHTML(true);
        // Remove CR/LF from subject to guard against header injection.
        $mailer->Subject = str_replace(["\r", "\n"], ' ', $subject);
        $mailer->Body = $htmlBody;
        $mailer->AltBody = $textBody !== '' ? $textBody : strip_tags($htmlBody);

        $mailer->send();
        return ['sent' => true, 'error' => null];
    } catch (MailException $exception) {
        return ['sent' => false, 'error' => $exception->getMessage()];
    }
}
