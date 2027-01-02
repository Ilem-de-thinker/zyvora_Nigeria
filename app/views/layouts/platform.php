<?php
declare(strict_types=1);

/**
 * Purpose: Base HTML layout template for platform pages using reusable header and footer partials.
 * Inputs: $appName, $pageTitle, optional $activeNav, optional $flashes, optional $csrfToken, section('content').
 * Outputs: Full HTML5 document loading local Bootstrap 5.3.9, platform.css, and platform.js (no CDN).
 * Security notes: Escapes dynamic output via $this->esc(); logout uses POST + CSRF token.
 * Uses: app/views/partials/header.php, app/views/partials/footer.php.
 */

$isSignedIn = !empty($_SESSION['user_id']);
$layoutCsrf = isset($csrfToken) && is_string($csrfToken) && $csrfToken !== ''
    ? $csrfToken
    : (session_status() === PHP_SESSION_ACTIVE && function_exists('generate_csrf_token') ? generate_csrf_token() : '');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $this->esc($pageTitle ?? 'Zyvora Nigeria') ?></title>
    <?php if (!empty($seoDescription)): ?>
        <meta name="description" content="<?= $this->esc((string) $seoDescription) ?>">
        <meta property="og:description" content="<?= $this->esc((string) $seoDescription) ?>">
    <?php endif; ?>
    <meta property="og:title" content="<?= $this->esc($pageTitle ?? 'Zyvora Nigeria') ?>">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= $this->esc($pageTitle ?? 'Zyvora Nigeria') ?>">
    <?php if (!empty($seoDescription)): ?>
        <meta name="twitter:description" content="<?= $this->esc((string) $seoDescription) ?>">
    <?php endif; ?>
    <?php
        $canonical = !empty($canonicalUrl) ? (string) $canonicalUrl : ('https://' . ($_SERVER['HTTP_HOST'] ?? 'zyvora.com.ng') . ($_SERVER['REQUEST_URI'] ?? '/'));
    ?>
        <link rel="canonical" href="<?= $this->esc($canonical) ?>">
        <meta property="og:url" content="<?= $this->esc($canonical) ?>">
    <meta name="theme-color" content="<?= $this->esc((string) ($brand['themeColor'] ?? '#1b3d33')) ?>">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="<?= $this->esc((string) ($appName ?? 'Zyvora NG')) ?>">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/png" sizes="32x32" href="/assets/img/favicon-32x32.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/assets/img/apple-touch-icon.png">
    <link rel="stylesheet" href="/assets/vendor/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/vendor/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/platform.css">
</head>
<body class="mp-body" data-domain="<?= $this->esc((string) ($baseDomain ?? ($brand['domain'] ?? ''))) ?>">
    <div class="mp-bg-stage" aria-hidden="true">
        <div class="mp-bg-grid"></div>
        <div class="mp-bg-orb mp-bg-orb-1"></div>
        <div class="mp-bg-orb mp-bg-orb-2"></div>
        <div class="mp-bg-orb mp-bg-orb-3"></div>
        <div class="mp-bg-ring mp-bg-ring-1"></div>
        <div class="mp-bg-ring mp-bg-ring-2"></div>
        <div class="mp-bg-shape mp-bg-shape-1"></div>
        <div class="mp-bg-shape mp-bg-shape-2"></div>
    </div>
    <?php $this->insert('partials/header', [
        'appName' => $appName ?? 'Zyvora NG',
        'isSignedIn' => $isSignedIn,
        'layoutCsrf' => $layoutCsrf,
        'activeNav' => $activeNav ?? '',
    ]); ?>

    <main class="mp-main">
        <?php if (!empty($flashes) && is_array($flashes)): ?>
            <div class="container pt-4">
                <?php foreach ($flashes as $flash): ?>
                    <?php
                    $alertClass = match ((string) ($flash['type'] ?? 'info')) {
                        'success' => 'alert-success',
                        'error' => 'alert-danger',
                        'warning' => 'alert-warning',
                        default => 'alert-info',
                    };
                    ?>
                    <div class="alert <?= $alertClass ?> alert-dismissible fade show" role="alert">
                        <?= $this->esc((string) ($flash['message'] ?? '')) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?= $this->section('content') ?>
    </main>

    <?php $this->insert('partials/footer', [
        'appName' => $appName ?? 'Zyvora NG',
        'appFullName' => $appFullName ?? ($brand['name'] ?? 'Zyvora Nigeria'),
    ]); ?>

    <script src="/assets/vendor/bootstrap.bundle.min.js"></script>
    <script src="/assets/js/platform.js"></script>
    <script src="/assets/js/pwa.js" defer></script>
</body>
</html>
