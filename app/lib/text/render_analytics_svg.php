<?php
declare(strict_types=1);

/**
 * Purpose: Render a clean, responsive plain-SVG analytics chart for dashboard overview (no JS chart library).
 * Inputs: $series (array of daily stat points).
 * Outputs: Self-contained SVG markup plotting page views (bars) and WhatsApp clicks + paid orders (line).
 * Security notes: Escapes all labels via escape_html() and casts all coordinates strictly to numeric types.
 * Uses: escape_html.php.
 */

/**
 * Generate a plain SVG chart showing daily page views alongside combined customer actions.
 *
 * @param array<int, array<string, int|string>> $series Zero-filled daily analytics points.
 * @return string Safe inline SVG markup.
 */
function render_analytics_svg(array $series): string
{
    $count = count($series);
    if ($count === 0) {
        return '';
    }

    $w = 640;
    $h = 200;
    $padL = 34;
    $padR = 14;
    $padT = 16;
    $padB = 28;
    $plotW = $w - $padL - $padR;
    $plotH = $h - $padT - $padB;

    $maxVal = 1;
    foreach ($series as $pt) {
        $actions = (int) $pt['whatsapp_clicks'] + (int) $pt['paid_orders'];
        $maxVal = max($maxVal, (int) $pt['page_views'], (int) $pt['product_views'], $actions);
    }

    $step = $plotW / $count;
    $barW = max(4.0, min(28.0, $step * 0.56));
    $bars = [];
    $actionPoints = [];
    $labels = [];
    $labelEvery = $count > 10 ? 5 : 1;

    foreach ($series as $idx => $pt) {
        $cx = $padL + ($idx + 0.5) * $step;
        $views = (int) $pt['page_views'];
        $actions = (int) $pt['whatsapp_clicks'] + (int) $pt['paid_orders'];
        $barH = ($views / $maxVal) * $plotH;
        $barY = $padT + $plotH - $barH;
        $tip = escape_html((string) $pt['label'] . ': ' . $views . ' views, ' . (int) $pt['whatsapp_clicks'] . ' WhatsApp, ' . (int) $pt['paid_orders'] . ' paid');

        $bars[] = sprintf(
            '<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f" rx="3" fill="#c9dad2"><title>%s</title></rect>',
            $cx - $barW / 2,
            $barY,
            $barW,
            max(0.0, $barH),
            $tip
        );

        $ay = $padT + $plotH - (($actions / $maxVal) * $plotH);
        $actionPoints[] = sprintf('%.1f,%.1f', $cx, $ay);

        if ($idx % $labelEvery === 0 || $idx === $count - 1) {
            $labels[] = sprintf(
                '<text x="%.1f" y="%d" text-anchor="middle" font-size="10" fill="#5b5852">%s</text>',
                $cx,
                $h - 8,
                escape_html((string) $pt['label'])
            );
        }
    }

    $midVal = (int) ceil($maxVal / 2);
    $midY = $padT + $plotH / 2;
    $polyline = implode(' ', $actionPoints);

    return '<svg viewBox="0 0 ' . $w . ' ' . $h . '" class="w-100" role="img" aria-label="Daily page views and actions chart" style="display:block;height:auto;">'
        . '<line x1="' . $padL . '" y1="' . $padT . '" x2="' . ($w - $padR) . '" y2="' . $padT . '" stroke="#e3ded5" stroke-dasharray="3,3"/>'
        . '<line x1="' . $padL . '" y1="' . number_format($midY, 1, '.', '') . '" x2="' . ($w - $padR) . '" y2="' . number_format($midY, 1, '.', '') . '" stroke="#e3ded5" stroke-dasharray="3,3"/>'
        . '<line x1="' . $padL . '" y1="' . ($padT + $plotH) . '" x2="' . ($w - $padR) . '" y2="' . ($padT + $plotH) . '" stroke="#cfc8bb"/>'
        . '<text x="' . ($padL - 6) . '" y="' . ($padT + 4) . '" text-anchor="end" font-size="10" fill="#5b5852">' . $maxVal . '</text>'
        . '<text x="' . ($padL - 6) . '" y="' . number_format($midY + 4, 1, '.', '') . '" text-anchor="end" font-size="10" fill="#5b5852">' . $midVal . '</text>'
        . '<text x="' . ($padL - 6) . '" y="' . ($padT + $plotH + 3) . '" text-anchor="end" font-size="10" fill="#5b5852">0</text>'
        . implode('', $bars)
        . '<polyline fill="none" stroke="#1b3d33" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round" points="' . $polyline . '"/>'
        . implode('', $labels)
        . '</svg>';
}
