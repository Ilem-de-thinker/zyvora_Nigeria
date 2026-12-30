<?php
declare(strict_types=1);

/**
 * Purpose: Hand-written ISO/IEC 18004 QR Code (Byte mode, EC Level M, Versions 1-6) SVG generator without external packages.
 * Inputs: $text (string URL or short text up to 106 bytes), $size (int px), $darkColor (hex), $lightColor (hex).
 * Outputs: Self-contained scannable <svg> markup string.
 * Security notes: Strict hex color allowlist; UTF-8 byte encoding only; zero shell calls or external libraries.
 * Uses: None.
 */

/**
 * Encode a short UTF-8 string into a scannable QR Code SVG (Byte mode, EC-M, Versions 1-6).
 *
 * @param string $text Text/URL to encode (truncated safely if >106 bytes).
 * @param int $size Output SVG width/height in pixels.
 * @param string $dark Foreground module color (hex).
 * @param string $light Background quiet-zone color (hex).
 * @return string Valid inline SVG string.
 */
function generate_qr_svg(string $text, int $size = 240, string $dark = '#171614', string $light = '#ffffff'): string
{
    $dark = preg_match('/^#[0-9a-fA-F]{6}$/', $dark) ? $dark : '#171614';
    $light = preg_match('/^#[0-9a-fA-F]{6}$/', $light) ? $light : '#ffffff';
    $bytes = array_values(unpack('C*', substr($text, 0, 106)) ?: []);
    $len = count($bytes);

    // Version specs for EC Level M: [totalDataCodewords, ecPerBlock, blocks, alignPositions]
    $specs = [
        1 => [16, 10, 1, []],
        2 => [28, 16, 1, [6, 18]],
        3 => [44, 26, 1, [6, 22]],
        4 => [64, 18, 2, [6, 26]],
        5 => [86, 24, 2, [6, 30]],
        6 => [108, 16, 4, [6, 34]],
    ];
    $version = 1;
    foreach ($specs as $v => $spec) {
        if ($len + 2 <= $spec[0]) {
            $version = $v;
            break;
        }
    }
    [$dataCap, $ecLen, $blocks, $alignPos] = $specs[$version];

    // Build bit stream: mode 0100 (byte), 8-bit length, payload bytes, terminator, pad bytes.
    $bits = '0100' . str_pad(decbin($len), 8, '0', STR_PAD_LEFT);
    foreach ($bytes as $b) {
        $bits .= str_pad(decbin($b), 8, '0', STR_PAD_LEFT);
    }
    $maxBits = $dataCap * 8;
    $bits .= str_repeat('0', min(4, max(0, $maxBits - strlen($bits))));
    if (strlen($bits) % 8 !== 0) {
        $bits .= str_repeat('0', 8 - (strlen($bits) % 8));
    }
    $data = [];
    for ($i = 0; $i < strlen($bits); $i += 8) {
        $data[] = bindec(substr($bits, $i, 8));
    }
    $pads = [0xEC, 0x11];
    $p = 0;
    while (count($data) < $dataCap) {
        $data[] = $pads[$p++ % 2];
    }

    // Split into blocks, compute GF(256) Reed-Solomon EC codewords, and interleave.
    $perBlock = intdiv($dataCap, $blocks);
    $dBlocks = [];
    $eBlocks = [];
    for ($b = 0; $b < $blocks; $b++) {
        $slice = array_slice($data, $b * $perBlock, $perBlock);
        $dBlocks[] = $slice;
        $eBlocks[] = qr_rs_encode($slice, $ecLen);
    }
    $stream = [];
    for ($i = 0; $i < $perBlock; $i++) {
        foreach ($dBlocks as $blk) {
            $stream[] = $blk[$i];
        }
    }
    for ($i = 0; $i < $ecLen; $i++) {
        foreach ($eBlocks as $blk) {
            $stream[] = $blk[$i];
        }
    }

    // Allocate matrix (-1 = free, 0 = light, 1 = dark) and stamp fixed patterns.
    $dim = 17 + 4 * $version;
    $mat = array_fill(0, $dim, array_fill(0, $dim, -1));
    $res = array_fill(0, $dim, array_fill(0, $dim, false));
    $set = static function (int $r, int $c, int $v) use (&$mat, &$res, $dim): void {
        if ($r >= 0 && $r < $dim && $c >= 0 && $c < $dim) {
            $mat[$r][$c] = $v;
            $res[$r][$c] = true;
        }
    };

    foreach ([[0, 0], [0, $dim - 7], [$dim - 7, 0]] as [$fr, $fc]) {
        for ($dr = -1; $dr <= 7; $dr++) {
            for ($dc = -1; $dc <= 7; $dc++) {
                $in = $dr >= 0 && $dr <= 6 && $dc >= 0 && $dc <= 6;
                $on = $in && ($dr === 0 || $dr === 6 || $dc === 0 || $dc === 6 || ($dr >= 2 && $dr <= 4 && $dc >= 2 && $dc <= 4));
                $set($fr + $dr, $fc + $dc, $on ? 1 : 0);
            }
        }
    }
    for ($i = 8; $i < $dim - 8; $i++) {
        $set(6, $i, $i % 2 === 0 ? 1 : 0);
        $set($i, 6, $i % 2 === 0 ? 1 : 0);
    }
    foreach ($alignPos as $ar) {
        foreach ($alignPos as $ac) {
            if ($res[$ar][$ac]) {
                continue;
            }
            for ($dr = -2; $dr <= 2; $dr++) {
                for ($dc = -2; $dc <= 2; $dc++) {
                    $on = max(abs($dr), abs($dc)) !== 1;
                    $set($ar + $dr, $ac + $dc, $on ? 1 : 0);
                }
            }
        }
    }
    $set(4 * $version + 9, 8, 1); // dark module
    for ($i = 0; $i < 9; $i++) {
        if (!$res[8][$i]) {
            $res[8][$i] = true;
        }
        if (!$res[$i][8]) {
            $res[$i][8] = true;
        }
    }
    for ($i = 0; $i < 8; $i++) {
        $res[8][$dim - 1 - $i] = true;
        $res[$dim - 1 - $i][8] = true;
    }

    // Place data/EC bits in zigzag columns right-to-left skipping vertical timing column 6.
    $allBits = '';
    foreach ($stream as $cw) {
        $allBits .= str_pad(decbin($cw), 8, '0', STR_PAD_LEFT);
    }
    $bi = 0;
    $up = true;
    for ($col = $dim - 1; $col > 0; $col -= 2) {
        if ($col === 6) {
            $col--;
        }
        for ($step = 0; $step < $dim; $step++) {
            $row = $up ? ($dim - 1 - $step) : $step;
            for ($off = 0; $off < 2; $off++) {
                $c = $col - $off;
                if (!$res[$row][$c]) {
                    $mat[$row][$c] = $bi < strlen($allBits) ? (int) $allBits[$bi++] : 0;
                }
            }
        }
        $up = !$up;
    }

    // Pick mask pattern 0..7 with lowest run/balance penalty and apply format info for EC-M (00).
    $mask = 0;
    $best = PHP_INT_MAX;
    $bestMat = $mat;
    for ($m = 0; $m < 8; $m++) {
        $cand = $mat;
        for ($r = 0; $r < $dim; $r++) {
            for ($c = 0; $c < $dim; $c++) {
                if (!$res[$r][$c] && qr_mask_bit($m, $r, $c)) {
                    $cand[$r][$c] ^= 1;
                }
            }
        }
        qr_apply_format($cand, $dim, $m);
        $score = qr_penalty($cand, $dim);
        if ($score < $best) {
            $best = $score;
            $mask = $m;
            $bestMat = $cand;
        }
    }

    $quiet = 4;
    $view = $dim + $quiet * 2;
    $rects = [];
    for ($r = 0; $r < $dim; $r++) {
        for ($c = 0; $c < $dim; $c++) {
            if ($bestMat[$r][$c] === 1) {
                $rects[] = 'M' . ($c + $quiet) . ',' . ($r + $quiet) . 'h1v1h-1z';
            }
        }
    }
    $size = max(120, min(1024, $size));
    return sprintf(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" width="%d" height="%d" shape-rendering="crispEdges" role="img" aria-label="QR code"><rect width="%d" height="%d" fill="%s"/><path d="%s" fill="%s"/></svg>',
        $view,
        $view,
        $size,
        $size,
        $view,
        $view,
        $light,
        implode('', $rects),
        $dark
    );
}

/**
 * Compute Reed-Solomon EC codewords over GF(256) with generator polynomial degree $ecLen.
 *
 * @param array<int, int> $data Data codewords.
 * @param int $ecLen Number of EC codewords to append.
 * @return array<int, int>
 */
function qr_rs_encode(array $data, int $ecLen): array
{
    $exp = array_fill(0, 512, 0);
    $log = array_fill(0, 256, 0);
    $x = 1;
    for ($i = 0; $i < 255; $i++) {
        $exp[$i] = $x;
        $log[$x] = $i;
        $x <<= 1;
        if ($x & 0x100) {
            $x ^= 0x11D;
        }
    }
    for ($i = 255; $i < 512; $i++) {
        $exp[$i] = $exp[$i - 255];
    }
    $mul = static fn(int $a, int $b): int => ($a === 0 || $b === 0) ? 0 : $exp[$log[$a] + $log[$b]];
    $gen = [1];
    for ($i = 0; $i < $ecLen; $i++) {
        $next = array_fill(0, count($gen) + 1, 0);
        foreach ($gen as $j => $coef) {
            $next[$j] ^= $coef;
            $next[$j + 1] ^= $mul($coef, $exp[$i]);
        }
        $gen = $next;
    }
    $rem = array_fill(0, $ecLen, 0);
    foreach ($data as $byte) {
        $factor = $byte ^ array_shift($rem);
        $rem[] = 0;
        for ($j = 0; $j < $ecLen; $j++) {
            $rem[$j] ^= $mul($gen[$j + 1], $factor);
        }
    }
    return $rem;
}

/** @return bool True when mask flips module at ($r, $c). */
function qr_mask_bit(int $m, int $r, int $c): bool
{
    return match ($m) {
        0 => (($r + $c) % 2) === 0,
        1 => ($r % 2) === 0,
        2 => ($c % 3) === 0,
        3 => (($r + $c) % 3) === 0,
        4 => ((intdiv($r, 2) + intdiv($c, 3)) % 2) === 0,
        5 => ((($r * $c) % 2) + (($r * $c) % 3)) === 0,
        6 => (((($r * $c) % 2) + (($r * $c) % 3)) % 2) === 0,
        default => (((($r + $c) % 2) + (($r * $c) % 3)) % 2) === 0,
    };
}

/** @param array<int, array<int, int>> $mat Matrix modified in place with BCH(15,5) EC-M format bits. */
function qr_apply_format(array &$mat, int $dim, int $mask): void
{
    $fmt = [0x5412, 0x5125, 0x5E7C, 0x5B4B, 0x45F9, 0x40CE, 0x4F97, 0x4AA0][$mask]; // precomputed EC-M + mask XOR 0x5412
    $bit = static fn(int $pos): int => ($fmt >> $pos) & 1;
    $coordsA = [[8, 0], [8, 1], [8, 2], [8, 3], [8, 4], [8, 5], [8, 7], [8, 8], [7, 8], [5, 8], [4, 8], [3, 8], [2, 8], [1, 8], [0, 8]];
    for ($i = 0; $i < 15; $i++) {
        $mat[$coordsA[$i][0]][$coordsA[$i][1]] = $bit(14 - $i);
    }
    for ($i = 0; $i < 7; $i++) {
        $mat[$dim - 1 - $i][8] = $bit(14 - $i);
    }
    for ($i = 0; $i < 8; $i++) {
        $mat[8][$dim - 8 + $i] = $bit(7 - $i);
    }
}

/** @param array<int, array<int, int>> $mat Compute simple run + dark-ratio penalty for mask selection. */
function qr_penalty(array $mat, int $dim): int
{
    $score = 0;
    $dark = 0;
    for ($r = 0; $r < $dim; $r++) {
        $run = 1;
        for ($c = 0; $c < $dim; $c++) {
            $dark += $mat[$r][$c];
            if ($c > 0 && $mat[$r][$c] === $mat[$r][$c - 1]) {
                $run++;
                if ($run === 5) {
                    $score += 3;
                } elseif ($run > 5) {
                    $score++;
                }
            } else {
                $run = 1;
            }
        }
    }
    for ($c = 0; $c < $dim; $c++) {
        $run = 1;
        for ($r = 1; $r < $dim; $r++) {
            if ($mat[$r][$c] === $mat[$r - 1][$c]) {
                $run++;
                if ($run === 5) {
                    $score += 3;
                } elseif ($run > 5) {
                    $score++;
                }
            } else {
                $run = 1;
            }
        }
    }
    return $score + abs((int) ($dark * 100 / ($dim * $dim)) - 50) * 2;
}
