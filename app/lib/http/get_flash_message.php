<?php
declare(strict_types=1);

/**
 * Purpose: Read and clear all queued one-time flash messages from the session.
 * Inputs: Active PHP session ($_SESSION['flash_messages']).
 * Outputs: Array of ['type' => string, 'message' => string] items.
 * Security notes: Clears messages immediately so they cannot replay on refresh.
 * Uses: Active PHP session.
 */

/**
 * Pop all pending flash messages from the active session.
 *
 * @return array<int, array{type: string, message: string}>
 */
function get_flash_message(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return [];
    }

    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);

    if (!is_array($messages)) {
        return [];
    }

    return array_values(array_filter(
        $messages,
        static fn(mixed $item): bool => is_array($item) && isset($item['type'], $item['message'])
    ));
}
