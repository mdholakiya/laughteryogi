<?php
// Small QR code maker (byte mode, error correction level M, versions 1-10 = up to 213 characters).
// Made on our own server so links are never sent to an outside QR website.
// ly_qr_svg($text) returns an SVG image, or '' if the text is too long.

const LY_QR_DATA_CODEWORDS = [1 => 16, 28, 44, 64, 86, 108, 124, 154, 182, 216];
const LY_QR_EC_PER_BLOCK = [1 => 10, 16, 26, 18, 24, 16, 18, 22, 22, 26];
const LY_QR_BLOCKS = [1 => 1, 1, 1, 2, 2, 4, 4, 4, 5, 5];
const LY_QR_ALIGN = [1 => [], [6, 18], [6, 22], [6, 26], [6, 30], [6, 34], [6, 22, 38], [6, 24, 42], [6, 26, 46], [6, 28, 50]];

function ly_qr_matrix(string $text): ?array {
    $len = strlen($text);
    $version = 0;
    for ($v = 1; $v <= 10; $v++) {
        if (4 + ($v < 10 ? 8 : 16) + 8 * $len <= 8 * LY_QR_DATA_CODEWORDS[$v]) { $version = $v; break; }
    }
    if (!$version) return null;

    // Data bits: mode 0100 (byte), length, bytes, terminator, padding.
    $bits = [0, 1, 0, 0];
    $countBits = $version < 10 ? 8 : 16;
    for ($i = $countBits - 1; $i >= 0; $i--) $bits[] = ($len >> $i) & 1;
    for ($c = 0; $c < $len; $c++) { $b = ord($text[$c]); for ($i = 7; $i >= 0; $i--) $bits[] = ($b >> $i) & 1; }
    $capacity = 8 * LY_QR_DATA_CODEWORDS[$version];
    for ($i = 0; $i < 4 && count($bits) < $capacity; $i++) $bits[] = 0;
    while (count($bits) % 8) $bits[] = 0;
    $data = [];
    foreach (array_chunk($bits, 8) as $byte) $data[] = (int)bindec(implode('', $byte));
    for ($pad = 0xEC; count($data) < LY_QR_DATA_CODEWORDS[$version]; $pad ^= 0xEC ^ 0x11) $data[] = $pad;

    // Split into blocks, add Reed-Solomon error correction, interleave.
    $numBlocks = LY_QR_BLOCKS[$version];
    $ecLen = LY_QR_EC_PER_BLOCK[$version];
    $shortLen = intdiv(LY_QR_DATA_CODEWORDS[$version], $numBlocks);
    $numLong = LY_QR_DATA_CODEWORDS[$version] % $numBlocks;
    $blocks = []; $ecBlocks = []; $k = 0;
    for ($b = 0; $b < $numBlocks; $b++) {
        $size = $shortLen + ($b >= $numBlocks - $numLong ? 1 : 0);
        $blocks[$b] = array_slice($data, $k, $size); $k += $size;
        $ecBlocks[$b] = ly_qr_rs_remainder($blocks[$b], $ecLen);
    }
    $codewords = [];
    for ($i = 0; $i <= $shortLen; $i++) foreach ($blocks as $blk) if (isset($blk[$i])) $codewords[] = $blk[$i];
    for ($i = 0; $i < $ecLen; $i++) foreach ($ecBlocks as $ec) $codewords[] = $ec[$i];

    // Function patterns.
    $n = 17 + 4 * $version;
    $m = array_fill(0, $n, array_fill(0, $n, false));
    $fn = array_fill(0, $n, array_fill(0, $n, false));
    $set = function (int $x, int $y, bool $dark) use (&$m, &$fn) { $m[$y][$x] = $dark; $fn[$y][$x] = true; };
    for ($i = 0; $i < $n; $i++) { $set(6, $i, $i % 2 === 0); $set($i, 6, $i % 2 === 0); }
    foreach ([[3, 3], [$n - 4, 3], [3, $n - 4]] as [$cx, $cy]) {
        for ($dy = -4; $dy <= 4; $dy++) for ($dx = -4; $dx <= 4; $dx++) {
            $x = $cx + $dx; $y = $cy + $dy;
            if ($x >= 0 && $x < $n && $y >= 0 && $y < $n) { $d = max(abs($dx), abs($dy)); $set($x, $y, $d !== 2 && $d !== 4); }
        }
    }
    $align = LY_QR_ALIGN[$version]; $last = count($align) - 1;
    foreach ($align as $i => $ax) foreach ($align as $j => $ay) {
        if (($i === 0 && $j === 0) || ($i === 0 && $j === $last) || ($i === $last && $j === 0)) continue;
        for ($dy = -2; $dy <= 2; $dy++) for ($dx = -2; $dx <= 2; $dx++) $set($ax + $dx, $ay + $dy, max(abs($dx), abs($dy)) !== 1);
    }
    ly_qr_format_bits($set, $n, 0); // reserve the format area; redrawn with the chosen mask
    if ($version >= 7) {
        $rem = $version;
        for ($i = 0; $i < 12; $i++) $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
        $vbits = $version << 12 | $rem;
        for ($i = 0; $i < 18; $i++) { $bit = (($vbits >> $i) & 1) === 1; $a = $n - 11 + $i % 3; $b = intdiv($i, 3); $set($a, $b, $bit); $set($b, $a, $bit); }
    }

    // Data modules in the zigzag order.
    $i = 0; $total = count($codewords) * 8;
    for ($right = $n - 1; $right >= 1; $right -= 2) {
        if ($right === 6) $right = 5;
        for ($vert = 0; $vert < $n; $vert++) for ($j = 0; $j < 2; $j++) {
            $x = $right - $j;
            $y = (($right + 1) & 2) === 0 ? $n - 1 - $vert : $vert;
            if (!$fn[$y][$x] && $i < $total) { $m[$y][$x] = (($codewords[$i >> 3] >> (7 - ($i & 7))) & 1) === 1; $i++; }
        }
    }

    // Try all 8 masks, keep the one easiest to scan.
    $best = null; $bestScore = PHP_INT_MAX;
    for ($mask = 0; $mask < 8; $mask++) {
        $t = $m;
        for ($y = 0; $y < $n; $y++) for ($x = 0; $x < $n; $x++) if (!$fn[$y][$x] && ly_qr_mask_bit($mask, $x, $y)) $t[$y][$x] = !$t[$y][$x];
        $setT = function (int $x, int $y, bool $dark) use (&$t) { $t[$y][$x] = $dark; };
        ly_qr_format_bits($setT, $n, $mask);
        $score = ly_qr_penalty($t, $n);
        if ($score < $bestScore) { $bestScore = $score; $best = $t; }
    }
    return $best;
}

function ly_qr_mask_bit(int $mask, int $x, int $y): bool {
    switch ($mask) {
        case 0: return ($x + $y) % 2 === 0;
        case 1: return $y % 2 === 0;
        case 2: return $x % 3 === 0;
        case 3: return ($x + $y) % 3 === 0;
        case 4: return (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0;
        case 5: return ($x * $y) % 2 + ($x * $y) % 3 === 0;
        case 6: return (($x * $y) % 2 + ($x * $y) % 3) % 2 === 0;
        default: return (($x + $y) % 2 + ($x * $y) % 3) % 2 === 0;
    }
}

// Format information (error level M = 00 + mask), both copies, plus the fixed dark module.
function ly_qr_format_bits(callable $set, int $n, int $mask): void {
    $data = (0 << 3) | $mask;
    $rem = $data;
    for ($i = 0; $i < 10; $i++) $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
    $bits = (($data << 10) | $rem) ^ 0x5412;
    $bit = fn(int $i) => (($bits >> $i) & 1) === 1;
    for ($i = 0; $i <= 5; $i++) $set(8, $i, $bit($i));
    $set(8, 7, $bit(6)); $set(8, 8, $bit(7)); $set(7, 8, $bit(8));
    for ($i = 9; $i < 15; $i++) $set(14 - $i, 8, $bit($i));
    for ($i = 0; $i < 8; $i++) $set($n - 1 - $i, 8, $bit($i));
    for ($i = 8; $i < 15; $i++) $set(8, $n - 15 + $i, $bit($i));
    $set(8, $n - 8, true);
}

function ly_qr_rs_remainder(array $data, int $degree): array {
    static $exp = [], $log = [];
    if (!$exp) { $x = 1; for ($i = 0; $i < 255; $i++) { $exp[$i] = $x; $log[$x] = $i; $x <<= 1; if ($x & 0x100) $x ^= 0x11D; } }
    $mul = fn(int $a, int $b) => ($a && $b) ? $exp[($log[$a] + $log[$b]) % 255] : 0;
    $gen = [1];
    for ($i = 0; $i < $degree; $i++) { // multiply by (x - a^i)
        $next = array_fill(0, count($gen) + 1, 0);
        foreach ($gen as $j => $g) { $next[$j] ^= $g; $next[$j + 1] ^= $mul($g, $exp[$i]); }
        $gen = $next;
    }
    $rem = array_fill(0, $degree, 0);
    foreach ($data as $byte) {
        $factor = $byte ^ array_shift($rem); $rem[] = 0;
        for ($j = 0; $j < $degree; $j++) $rem[$j] ^= $mul($gen[$j + 1], $factor);
    }
    return $rem;
}

function ly_qr_penalty(array $t, int $n): int {
    $score = 0; $dark = 0;
    for ($a = 0; $a < $n; $a++) {
        foreach ([true, false] as $row) {
            $run = 0; $prev = null; $line = '';
            for ($b = 0; $b < $n; $b++) {
                $v = $row ? $t[$a][$b] : $t[$b][$a];
                $line .= $v ? '1' : '0';
                if ($v === $prev) { $run++; if ($run === 5) $score += 3; elseif ($run > 5) $score++; }
                else { $run = 1; $prev = $v; }
            }
            $score += 40 * (substr_count($line, '10111010000') + substr_count($line, '00001011101'));
        }
    }
    for ($y = 0; $y < $n; $y++) for ($x = 0; $x < $n; $x++) {
        if ($t[$y][$x]) $dark++;
        if ($x < $n - 1 && $y < $n - 1 && $t[$y][$x] === $t[$y][$x + 1] && $t[$y][$x] === $t[$y + 1][$x] && $t[$y][$x] === $t[$y + 1][$x + 1]) $score += 3;
    }
    $total = $n * $n;
    return $score + 10 * max(0, (int)ceil(abs($dark * 20 - $total * 10) / $total) - 1);
}

function ly_qr_svg(string $text, int $pixelSize = 8): string {
    $m = ly_qr_matrix($text);
    if (!$m) return '';
    $n = count($m); $q = 4; $full = $n + 2 * $q; $px = $full * $pixelSize;
    $path = '';
    for ($y = 0; $y < $n; $y++) for ($x = 0; $x < $n; $x++) if ($m[$y][$x]) $path .= 'M'.($x + $q).' '.($y + $q).'h1v1h-1z';
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$full.' '.$full.'" width="'.$px.'" height="'.$px.'" shape-rendering="crispEdges">'
        .'<rect width="100%" height="100%" fill="#fff"/><path fill="#1d2a1e" d="'.$path.'"/></svg>';
}
