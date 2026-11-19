<?php
// Tiny test framework for the local site: HTTP "browsers" with their own cookies,
// direct DB access for setup/checks, and the local mail log (MAIL_MODE=log).

const LY_TEST_ROOT = __DIR__.'/..';

// ---- Results ----
$GLOBALS['T'] = ['pass' => 0, 'fail' => 0, 'section' => '', 'rows' => [], 'failures' => []];

function section(string $name): void {
    $GLOBALS['T']['section'] = $name;
    echo "\n== $name\n";
}

function check(string $name, bool $ok, string $detail = ''): bool {
    $t = &$GLOBALS['T'];
    $t[$ok ? 'pass' : 'fail']++;
    $t['rows'][] = [$t['section'], $name, $ok, $detail];
    if (!$ok) $t['failures'][] = "[{$t['section']}] $name".($detail !== '' ? " -> $detail" : '');
    echo ($ok ? '  PASS ' : '  FAIL ')."$name".(!$ok && $detail !== '' ? "  ($detail)" : '')."\n";
    return $ok;
}

// ---- HTTP ----
final class Res {
    public int $status; public array $headers; public string $body;
    public function __construct(int $s, array $h, string $b) { $this->status = $s; $this->headers = $h; $this->body = $b; }
    public function header(string $name): string { return $this->headers[strtolower($name)] ?? ''; }
    public function location(): string { return $this->header('location'); }
    public function json(): array { $j = json_decode($this->body, true); return is_array($j) ? $j : []; }
    public function has(string $text): bool { return strpos($this->body, $text) !== false; }
    // PHP warnings/notices printed into the page (display_errors=On locally).
    public function phpErrors(): string {
        return preg_match('/(Fatal error|Parse error|Warning|Notice|Deprecated|Uncaught)\s*:.{0,160}/', strip_tags($this->body), $m) ? $m[0] : '';
    }
    public function short(): string { return $this->status.' '.substr(trim(preg_replace('/\s+/', ' ', strip_tags($this->body))), 0, 140); }
}

final class Browser {
    private string $jar; private string $base;
    public function __construct(string $base) {
        $this->base = rtrim($base, '/');
        $this->jar = tempnam(sys_get_temp_dir(), 'lyjar');
    }
    public function __destruct() { @unlink($this->jar); }

    public function get(string $path, array $headers = []): Res { return $this->send('GET', $path, null, $headers); }
    public function post(string $path, array $fields = [], array $headers = []): Res { return $this->send('POST', $path, $fields, $headers); }
    public function ajax(string $path, array $fields = []): Res { return $this->post($path, $fields, ['X-Requested-With: XMLHttpRequest']); }

    private function send(string $method, string $path, ?array $fields, array $headers): Res {
        $c = curl_init($this->base.'/'.ltrim($path, '/'));
        $respHeaders = [];
        curl_setopt_array($c, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEJAR => $this->jar,
            CURLOPT_COOKIEFILE => $this->jar,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$respHeaders) {
                if (strpos($line, ':') !== false) { [$k, $v] = explode(':', $line, 2); $respHeaders[strtolower(trim($k))] = trim($v); }
                return strlen($line);
            },
        ]);
        if ($fields !== null) {
            $hasFile = false;
            foreach ($fields as $v) if ($v instanceof CURLFile) $hasFile = true;
            curl_setopt($c, CURLOPT_POSTFIELDS, $hasFile ? $fields : http_build_query($fields));
        }
        $body = curl_exec($c);
        $status = (int) curl_getinfo($c, CURLINFO_HTTP_CODE);
        if ($body === false) { $body = 'CURL ERROR: '.curl_error($c); $status = 0; }
        return new Res($status, $respHeaders, (string) $body);
    }
}

// Value of a hidden input, e.g. token($res, 'csrf_token').
function token(Res $r, string $name = 'csrf_token'): string {
    return preg_match('/name="'.preg_quote($name, '/').'"\s+value="([^"]*)"/', $r->body, $m)
        || preg_match('/value="([^"]*)"\s+name="'.preg_quote($name, '/').'"/', $r->body, $m) ? html_entity_decode($m[1]) : '';
}

function redirectsTo(Res $r, string $needle): bool {
    return in_array($r->status, [301, 302, 303], true) && strpos($r->location(), $needle) !== false;
}

// ---- DB ----
function db(): mysqli {
    static $db;
    if (!$db) {
        $env = [];
        foreach (file(LY_TEST_ROOT.'/.env', FILE_IGNORE_NEW_LINES) as $line) {
            if (preg_match('/^([A-Z_]+)=(.*)$/', trim($line), $m)) $env[$m[1]] = trim($m[2], "'\"");
        }
        $db = mysqli_connect($env['DB_HOST'], $env['DB_USER'], $env['DB_PASS'] ?? '', $env['DB_NAME']);
        mysqli_set_charset($db, 'utf8mb4');
    }
    return $db;
}
function q(string $sql, array $params = []): mysqli_result|bool {
    $st = mysqli_prepare(db(), $sql);
    if ($params) $st->bind_param(str_repeat('s', count($params)), ...array_map('strval', $params));
    $st->execute();
    return $st->get_result() ?: true;
}
function row(string $sql, array $params = []): ?array { $r = q($sql, $params); return $r instanceof mysqli_result ? ($r->fetch_assoc() ?: null) : null; }
function val(string $sql, array $params = []) { $r = row($sql, $params); return $r ? array_values($r)[0] : null; }

// ---- Mail log ----
function mailMark(): int { $f = LY_TEST_ROOT.'/storage/mail.log'; clearstatcache(); return is_file($f) ? filesize($f) : 0; }
function mailSince(int $mark): string { $f = LY_TEST_ROOT.'/storage/mail.log'; clearstatcache(); return is_file($f) ? (string) file_get_contents($f, false, null, $mark) : ''; }
function mailCount(int $mark, string $to): int { return preg_match_all('/\] To: '.preg_quote($to, '/').' \|/', mailSince($mark)); }
// Last 6-digit code mailed to $to after $mark.
function mailOtp(int $mark, string $to): string {
    $blocks = preg_split('/\n(?=\[\d{4}-)/', mailSince($mark));
    $code = '';
    foreach ($blocks as $b) if (strpos($b, "To: $to |") !== false && preg_match('/\b(\d{6})\b/', substr($b, strpos($b, "\n")), $m)) $code = $m[1];
    return $code;
}

// ---- Test files ----
function fixture(string $name, string $content): CURLFile {
    $dir = sys_get_temp_dir().'/ly-fixtures';
    if (!is_dir($dir)) mkdir($dir);
    file_put_contents("$dir/$name", $content);
    return new CURLFile("$dir/$name", '', $name);
}
function pngBytes(): string { return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='); }
function mp4Bytes(): string { return "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\0", 256); }
function pdfBytes(): string { return "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n"; }

// Local DB only: forget all rate-limit counters (tests make many attempts from 127.0.0.1).
function clearLimits(): void { try { mysqli_query(db(), 'DELETE FROM rate_limits'); } catch (Throwable $e) {} }
