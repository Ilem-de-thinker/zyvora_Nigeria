<?php
declare(strict_types=1);

/**
 * Purpose: Render the announcement bar section (variant a: simple strip).
 * Inputs: $section, $business.
 * Outputs: HTML announcement strip or empty string when blank.
 * Security notes: Text escaped via $this->esc().
 * Uses: public/assets/css/storefront.css.
 */
$text = trim((string) ($section['text'] ?? ''));
if ($text === '') {
    $text = trim((string) ($business['announcement_text'] ?? ''));
}
if ($text === '' && empty($isPreview)) {
    return;
}
?>
<div class="sf-announcement" data-mp-section="announcement" data-mp-field="text"><?= $this->esc($text !== '' ? $text : 'Announcement bar (click to edit)') ?></div>
