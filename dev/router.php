<?php
// Local dev only: mimics public_html/.htaccess for PHP's built-in server.
// Run from the project root:  php -S localhost:8000 -t public_html dev/router.php

$root = realpath(__DIR__.'/../public_html');
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');

// Same protections as .htaccess.
if (preg_match('#(^|/)(config|smtp-config|razorpay-config)\.php$|(^|/)\.env$#', $path)) {
    http_response_code(403);
    exit('Forbidden');
}

if ($path === '/sitemap.xml') {
    $path = '/sitemap.php';
}

// Like .htaccess: a browser opening an old .php address is sent to the clean URL.
// Only for browser page loads (Accept: text/html), so forms, AJAX and the test suite are untouched.
if ($_SERVER['REQUEST_METHOD'] === 'GET' && preg_match('#^(.*?)(?:/index)?\.php$#', $path, $m)
    && strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html') !== false && is_file($root.$path)) {
    $query = (string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
    header('Location: '.($m[1] === '' || substr($path, -10) === '/index.php' ? $m[1].'/' : $m[1]).($query !== '' ? '?'.$query : ''), true, 301);
    exit;
}

$file = $root.$path;

// Videos: PHP's built-in server ignores Range requests, so the browser cannot seek. Serve them with Range support
// (Apache/LiteSpeed on Hostinger already do this).
if (is_file($file) && preg_match('#\.(mp4|webm|mov|m4v)$#i', $file) && strpos(realpath($file), $root) === 0) {
    $size = filesize($file);
    $start = 0; $end = $size - 1;
    header('Content-Type: '.(preg_match('#\.webm$#i', $file) ? 'video/webm' : 'video/mp4'));
    header('Accept-Ranges: bytes');
    if (preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'] ?? '', $r)) {
        if ($r[1] === '' && $r[2] !== '') { $start = max(0, $size - (int)$r[2]); }
        else { $start = (int)$r[1]; if ($r[2] !== '') $end = min($end, (int)$r[2]); }
        if ($start > $end || $start >= $size) { http_response_code(416); header("Content-Range: bytes */$size"); exit; }
        http_response_code(206);
        header("Content-Range: bytes $start-$end/$size");
    }
    header('Content-Length: '.($end - $start + 1));
    if ($_SERVER['REQUEST_METHOD'] === 'HEAD') exit;
    $fh = fopen($file, 'rb'); fseek($fh, $start); $left = $end - $start + 1;
    while ($left > 0 && !feof($fh)) { $chunk = fread($fh, (int)min(1048576, $left)); echo $chunk; $left -= strlen($chunk); }
    fclose($fh);
    exit;
}

// Real static files (css, images, uploads) are served directly.
if ($path !== '/' && is_file($file) && substr($file, -4) !== '.php') {
    return false;
}

if (is_dir($file)) {
    $file = rtrim($file, '/').'/index.php';
} elseif (!is_file($file) && is_file(rtrim($file, '/').'.php')) {
    $file = rtrim($file, '/').'.php';
}

if (!is_file($file) || strpos(realpath($file), $root) !== 0) {
    http_response_code(404);
    exit('Not found');
}

$_SERVER['SCRIPT_FILENAME'] = $file;
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = substr($file, strlen($root));
chdir(dirname($file));
require $file;
