<?php
declare(strict_types=1);

/**
 * Purpose: Dedicated split-screen editorial layout for authentication screens (login, register, recovery, 2FA).
 * Inputs: $appName, $pageTitle, $flashes, optional $authImage, $authKicker, $authHeadline, $authLead, $authHighlights,
 *         $topSwitchHref, $topSwitchLabel, $brand, $baseDomain.
 * Outputs: Full HTML5 document loading local Bootstrap, icons, platform.css (fonts/tokens), auth.css, and auth.js.
 * Security notes: Escapes all dynamic text via $this->esc(); zero external CDNs.
 */

$brandShort = (string) ($appName ?? ($brand['shortName'] ?? 'Zyvora NG'));
$brandFull = (string) ($brand['name'] ?? 'Zyvora Nigeria');
$panelImg = (string) ($authImage ?? '/assets/img/auth-store.jpg');
$panelImgAlt = (string) ($authImageAlt ?? 'Sunlit Nigerian boutique interior');
$panelKicker = (string) ($authKicker ?? $brandFull);
$panelHeadline = (string) ($authHeadline ?? 'Your storefront, built for how Nigeria buys.');
$panelLead = (string) ($authLead ?? 'Launch a clean product store or service page with direct WhatsApp chat and built-in order management.');
$panelHighlights = is_array($authHighlights ?? null) ? $authHighlights : [];
$switchHref = (string) ($topSwitchHref ?? '');
$switchLabel = (string) ($topSwitchLabel ?? '');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $this->esc($pageTitle ?? $brandFull) ?></title>
    <meta name="theme-color" content="<?= $this->esc((string) ($brand['themeColor'] ?? '#1b3d33')) ?>">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="<?= $this->esc($brandShort) ?>">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/png" sizes="32x32" href="/assets/img/favicon-32x32.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/assets/img/apple-touch-icon.png">
    <link rel="stylesheet" href="/assets/vendor/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/vendor/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/platform.css">
    <link rel="stylesheet" href="/assets/css/auth.css">
</head>
<body class="za-body" data-domain="<?= $this->esc((string) ($baseDomain ?? ($brand['domain'] ?? ''))) ?>">
    <div class="za-shell">
        <aside class="za-media" aria-label="About <?= $this->esc($brandFull) ?>">
            <img class="za-media-img" src="<?= $this->esc($panelImg) ?>" alt="<?= $this->esc($panelImgAlt) ?>" referrerpolicy="no-referrer">
            <div class="za-media-scrim" aria-hidden="true"></div>

            <div class="za-media-top">
                <a class="za-wordmark" href="/">
                    <img
                        src="/assets/img/zyvora-nigeria-logo-white.png"
                        alt="<?= $this->esc($brandFull) ?>"
                        class="za-wordmark-logo"
                        width="150"
                        height="40"
                        referrerpolicy="no-referrer"
                    >
                </a>
            </div>

            <div class="za-media-bottom">
                <div class="za-media-copy">
                    <p class="za-media-kicker"><?= $this->esc($panelKicker) ?></p>
                    <h2 class="za-media-title"><?= $panelHeadline ?></h2>
                    <p class="za-media-lead"><?= $this->esc($panelLead) ?></p>
                    <?php if ($panelHighlights !== []): ?>
                        <ul class="za-media-list">
                            <?php foreach ($panelHighlights as $idx => $item): ?>
                                <li>
                                    <span class="za-media-num">0<?= (int) $idx + 1 ?>.</span>
                                    <span><?= $this->esc((string) $item) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
                <div class="za-media-foot">
                    <span>&copy; <?= date('Y') ?> <?= $this->esc($brandFull) ?></span>
                    <span aria-hidden="true">&middot;</span>
                    <a href="/terms">Terms</a>
                    <a href="/privacy">Privacy</a>
                    <a href="/help">Help</a>
                </div>
            </div>
        </aside>

        <div class="za-panel">
            <header class="za-topbar">
                <div class="za-topbar-left">
                    <a class="za-wordmark za-topbar-brand-mob" href="/">
                        <img
                            src="/assets/img/zyvora-nigeria-logo-light.png"
                            alt="<?= $this->esc($brandFull) ?>"
                            class="za-wordmark-logo za-wordmark-logo-mob"
                            width="128"
                            height="34"
                            referrerpolicy="no-referrer"
                        >
                    </a>
                    <a class="za-back-link d-none d-lg-inline-flex" href="/">
                        <i class="bi bi-arrow-left" aria-hidden="true"></i>
                        <span>Back to home</span>
                    </a>
                </div>
                <?php if ($switchHref !== '' && $switchLabel !== ''): ?>
                    <a class="za-switch-link" href="<?= $this->esc($switchHref) ?>"><?= $this->esc($switchLabel) ?></a>
                <?php else: ?>
                    <a class="za-back-link d-lg-none" href="/">Home</a>
                <?php endif; ?>
            </header>

            <main class="za-main">
                <div class="za-form-wrap">
                    <?php if (!empty($flashes) && is_array($flashes)): ?>
                        <div class="za-flashes" role="status" aria-live="polite">
                            <?php foreach ($flashes as $flash):
                                $fType = (string) ($flash['type'] ?? 'info');
                                $alertCls = match ($fType) {
                                    'success' => 'za-alert-success',
                                    'error' => 'za-alert-error',
                                    'warning' => 'za-alert-warning',
                                    default => '',
                                };
                                $iconCls = match ($fType) {
                                    'success' => 'bi-check-circle',
                                    'error' => 'bi-exclamation-circle',
                                    'warning' => 'bi-exclamation-triangle',
                                    default => 'bi-info-circle',
                                };
                            ?>
                                <div class="za-alert <?= $alertCls ?>" role="alert">
                                    <div class="za-alert-body">
                                        <i class="bi <?= $iconCls ?>" aria-hidden="true"></i>
                                        <span><?= $this->esc((string) ($flash['message'] ?? '')) ?></span>
                                    </div>
                                    <button type="button" class="za-alert-close" data-za-dismiss aria-label="Dismiss">&times;</button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?= $this->section('content') ?>
                </div>
            </main>

            <footer class="za-panel-foot d-lg-none">
                <a href="/terms">Terms</a>
                <a href="/privacy">Privacy</a>
                <a href="/help">Help</a>
                <span>&copy; <?= date('Y') ?> <?= $this->esc($brandFull) ?></span>
            </footer>
        </div>
    </div>

    <script src="/assets/js/auth.js"></script>
    <script src="/assets/js/pwa.js" defer></script>
</body>
</html>
