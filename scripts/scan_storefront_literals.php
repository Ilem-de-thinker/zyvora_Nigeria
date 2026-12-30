<?php
declare(strict_types=1);

/**
 * Purpose: Lightweight scanner that reports remaining hard-coded visible English copy across storefront & business views.
 */

$root = dirname(__DIR__);
$dirs = [$root . '/app/views/storefront', $root . '/app/views/business'];
$findings = [];

foreach ($dirs as $dir) {
    $files = glob($dir . '/*.php') ?: [];
    sort($files);
    foreach ($files as $file) {
        $rel = str_replace($root . '/', '', $file);
        $content = (string) file_get_contents($file);
        // Strip PHP blocks to inspect static HTML text nodes only
        $html = preg_replace('/<\?php.*?\?>/s', ' ', $content) ?? '';
        $html = preg_replace('/<\?=.*?\?>/s', ' ', $html) ?? '';
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', ' ', $html) ?? '';
        $html = preg_replace('/<style\b[^>]*>.*?<\/style>/is', ' ', $html) ?? '';
        $html = preg_replace('/<!--.*?-->/s', ' ', $html) ?? '';
        if (preg_match_all('/>([^<>]{3,})</', $html, $m)) {
            $hits = [];
            foreach ($m[1] as $raw) {
                $t = trim(html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if ($t === '' || preg_match('/^[0-9₦·×✕→←↑↓▾+\-.,:;!?%\s\/()]+$/u', $t)) {
                    continue;
                }
                if (preg_match('/[A-Za-z]{3,}/', $t)) {
                    $hits[] = mb_substr($t, 0, 60);
                }
            }
            if ($hits !== []) {
                $findings[$rel] = array_values(array_unique($hits));
            }
        }
    }
}

$total = 0;
foreach ($findings as $rel => $hits) {
    $total += count($hits);
    echo "{$rel} (" . count($hits) . "): " . implode(' | ', array_slice($hits, 0, 6)) . (count($hits) > 6 ? ' ...' : '') . "\n";
}
echo "LITERAL_SCAN_FILES=" . count($findings) . " TOTAL_STRINGS={$total}\n";
