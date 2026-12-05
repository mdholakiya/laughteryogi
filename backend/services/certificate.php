<?php
// Course completion certificates: one per student per course, with a public ID anyone can verify.
// The PDF is built by hand (no library): the design is a fixed background picture
// (backend/assets/certificate-bg.jpg, made from certificate-bg.source.html) with the
// student name, course, date and ID written on top in the PDF built-in fonts.

function ly_ensure_certificates_table(): void {
    @mysqli_query(ly_db(), 'CREATE TABLE IF NOT EXISTS certificates(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,course_id BIGINT UNSIGNED NOT NULL,certificate_code VARCHAR(80) NOT NULL UNIQUE,issued_at DATETIME NULL,KEY user_id(user_id),KEY course_id(course_id))');
}

// The student's certificate for a completed course, created the first time it is asked for.
// Returns null when the course is not completed (or not owned).
function ly_student_certificate(int $userId, int $courseId): ?array {
    if (!ly_is_enrolled($userId, $courseId) || !ly_course_completed($userId, $courseId)) return null;
    ly_ensure_certificates_table();
    $db = ly_db();
    $find = function () use ($db, $userId, $courseId): ?array {
        $q = mysqli_prepare($db, 'SELECT cert.certificate_code,cert.issued_at,u.full_name,c.title FROM certificates cert JOIN users u ON u.id=cert.user_id JOIN courses c ON c.id=cert.course_id WHERE cert.user_id=? AND cert.course_id=? ORDER BY cert.id LIMIT 1');
        mysqli_stmt_bind_param($q, 'ii', $userId, $courseId);
        mysqli_stmt_execute($q);
        return mysqli_fetch_assoc(mysqli_stmt_get_result($q)) ?: null;
    };
    if ($row = $find()) return $row;

    // Issue date = the day the course was completed.
    $done = mysqli_prepare($db, 'SELECT completed_at FROM course_completions WHERE user_id=? AND course_id=? LIMIT 1');
    mysqli_stmt_bind_param($done, 'ii', $userId, $courseId);
    mysqli_stmt_execute($done);
    $issued = (string)(mysqli_fetch_assoc(mysqli_stmt_get_result($done))['completed_at'] ?? date('Y-m-d H:i:s'));
    for ($try = 0; $try < 5; $try++) {
        $code = 'LY-'.strtoupper(bin2hex(random_bytes(4)));
        $insert = mysqli_prepare($db, 'INSERT INTO certificates(user_id,course_id,certificate_code,issued_at) VALUES(?,?,?,?)');
        mysqli_stmt_bind_param($insert, 'iiss', $userId, $courseId, $code, $issued);
        if (@mysqli_stmt_execute($insert)) break;
    }
    return $find();
}

// Public check: the certificate with this ID, or null. Only certificates whose course is still completed count.
function ly_find_certificate(string $code): ?array {
    $code = strtoupper(trim($code));
    if (!preg_match('/^LY-[0-9A-F]{8}$/', $code)) return null;
    ly_ensure_certificates_table();
    ly_ensure_course_completions_table();
    $q = mysqli_prepare(ly_db(), 'SELECT cert.certificate_code,cert.issued_at,u.full_name,c.title FROM certificates cert JOIN users u ON u.id=cert.user_id JOIN courses c ON c.id=cert.course_id JOIN course_completions cc ON cc.user_id=cert.user_id AND cc.course_id=cert.course_id WHERE cert.certificate_code=? LIMIT 1');
    mysqli_stmt_bind_param($q, 's', $code);
    mysqli_stmt_execute($q);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($q)) ?: null;
}

function ly_delete_certificate(int $userId, int $courseId): void {
    ly_ensure_certificates_table();
    $q = mysqli_prepare(ly_db(), 'DELETE FROM certificates WHERE user_id=? AND course_id=?');
    mysqli_stmt_bind_param($q, 'ii', $userId, $courseId);
    mysqli_stmt_execute($q);
}

// ---- PDF ----

// UTF-8 -> the PDF built-in font character set (Western letters). Other scripts and emoji are dropped.
function ly_pdf_text(string $text): string {
    $text = preg_replace('/[^\x{0020}-\x{024F}\x{2010}-\x{2026}\x{20AC}]/u', ' ', $text) ?? '';
    $out = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
    if ($out === false) $out = mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
    return trim(preg_replace('/\s+/', ' ', $out));
}

function ly_pdf_width(string $text, string $font, float $size): float {
    static $widths = null;
    $widths ??= require LY_BACKEND_DIR.'/assets/certificate-font-widths.php';
    $sum = 0;
    foreach (str_split($text) as $ch) $sum += $widths[$font][ord($ch)] ?: 500;
    return $sum * $size / 1000;
}

// Splits text into at most $maxLines lines of $maxWidth, shrinking the font if needed.
function ly_pdf_fit(string $text, string $font, float $size, float $maxWidth, int $maxLines, float $minSize): array {
    for (; $size >= $minSize; $size -= 1) {
        $lines = [''];
        foreach (explode(' ', $text) as $word) {
            $try = trim(end($lines).' '.$word);
            if (ly_pdf_width($try, $font, $size) <= $maxWidth || end($lines) === '') $lines[count($lines) - 1] = $try;
            else $lines[] = $word;
        }
        $fits = count($lines) <= $maxLines;
        foreach ($lines as $line) $fits = $fits && ly_pdf_width($line, $font, $size) <= $maxWidth;
        if ($fits) return [$lines, $size];
    }
    return [array_slice($lines, 0, $maxLines), $minSize];
}

function ly_certificate_pdf(string $name, string $course, string $date, string $code): string {
    $fonts = ['helv' => ['F1', 'Helvetica'], 'helvB' => ['F2', 'Helvetica-Bold'], 'timesBI' => ['F3', 'Times-BoldItalic']];
    $esc = fn(string $s) => strtr($s, ['\\' => '\\\\', '(' => '\(', ')' => '\)']);
    $ops = "q 842 0 0 500 0 0 cm /Bg Do Q\n";
    // Page is 842 x 500 pt. Centred text; $y is the baseline measured from the top of the page (same as the design file).
    $put = function (string $text, string $font, float $size, float $y, string $rgb, float $cx = 421) use (&$ops, $fonts, $esc) {
        if ($text === '') return;
        $x = $cx - ly_pdf_width($text, $font, $size) / 2;
        $ops .= sprintf("BT %s rg /%s %.1F Tf %.2F %.2F Td (%s) Tj ET\n", $rgb, $fonts[$font][0], $size, $x, 500 - $y, $esc($text));
    };
    $green = '0.122 0.369 0.137'; $ink = '0.114 0.165 0.118'; $soft = '0.337 0.388 0.341';

    [$nameLines, $nameSize] = ly_pdf_fit(ly_pdf_text($name) ?: 'Laughter Yogi Student', 'timesBI', 38, 560, 1, 20);
    $put($nameLines[0], 'timesBI', $nameSize, 229, $green);

    [$courseLines, $courseSize] = ly_pdf_fit(ly_pdf_text($course), 'helvB', 20, 620, 2, 12);
    foreach ($courseLines as $i => $line) $put($line, 'helvB', $courseSize, 290 + $i * ($courseSize + 6), $ink);

    $put($date, 'helvB', 13, 424, $ink, 210);
    $put('Certificate ID: '.$code.'   |   Verify at laughteryogi.in/certificate', 'helv', 9, 290 + (count($courseLines) - 1) * ($courseSize + 6) + 30, $soft);

    $jpeg = (string)file_get_contents(LY_BACKEND_DIR.'/assets/certificate-bg.jpg');
    [$w, $h] = [2526, 1500];
    if (preg_match('/\xFF[\xC0\xC2]..\x08(..)(..)/s', $jpeg, $m)) { $h = unpack('n', $m[1])[1]; $w = unpack('n', $m[2])[1]; }

    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 500] /Resources << /XObject << /Bg 4 0 R >> /Font << /F1 5 0 R /F2 6 0 R /F3 7 0 R >> >> /Contents 8 0 R >>',
        "<< /Type /XObject /Subtype /Image /Width $w /Height $h /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ".strlen($jpeg)." >>\nstream\n$jpeg\nendstream",
    ];
    foreach ($fonts as [$key, $base]) $objects[] = "<< /Type /Font /Subtype /Type1 /BaseFont /$base /Encoding /WinAnsiEncoding >>";
    $objects[] = '<< /Length '.strlen($ops)." >>\nstream\n$ops\nendstream";
    $objects[] = '<< /Title ('.$esc('Laughter Yogi Certificate '.$code).') /Author (Laughter Yogi) >>';

    $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $offsets = [];
    foreach ($objects as $i => $body) { $offsets[] = strlen($pdf); $pdf .= ($i + 1)." 0 obj\n$body\nendobj\n"; }
    $xref = strlen($pdf);
    $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
    foreach ($offsets as $o) $pdf .= sprintf("%010d 00000 n \n", $o);
    $pdf .= 'trailer << /Size '.(count($objects) + 1).' /Root 1 0 R /Info '.count($objects)." 0 R >>\nstartxref\n$xref\n%%EOF";
    return $pdf;
}
