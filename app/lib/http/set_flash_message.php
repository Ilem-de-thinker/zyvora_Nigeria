<?php
declare(strict_types=1);

/**
 * Purpose: Store a one-time flash message in the user session for the next page load.
 * Inputs: $type (string: 'success', 'error', 'warning', 'info'), $message (string).
 * Outputs: None; writes to $_SESSION['flash_messages'].
 * Security notes: Callers must escape flash messages when rendering HTML with escape_html().
 * Uses: Active PHP session.
 */

/**
 * Append a one-time flash message to the session queue.
 *
 * @param string $type Message level ('success', 'error', 'warning', or 'info').
 * @param string $message Plain text message to display once.
 * @return void
 */
function set_flash_message(string $type, string $message): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    // Restrict types to a small allowlist so templates map cleanly to Bootstrap alert classes.
    $allowedTypes = ['success', 'error', 'warning', 'info'];
    $safeType = in_array($type, $allowedTypes, true) ? $type : 'info';

    if (!isset($_SESSION['flash_messages']) || !is_array($_SESSION['flash_messages'])) {
        $_SESSION['flash_messages'] = [];
    }

    $_SESSION['flash_messages'][] = [
        'type' => $safeType,
        'message' => $message,
    ];
}
