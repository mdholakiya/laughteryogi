<?php
// Small helpers shared by every page.

function ly_e($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function ly_redirect(string $location): void {
    header('Location: '.$location);
    exit;
}

function ly_json(int $status, array $payload): void {
    if (ob_get_length()) ob_clean();
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);
    exit;
}

// Local CSS/JS link with the file's change time, e.g. "css/admin.css?v=1763633631".
// Hostinger tells browsers to keep these files for 7 days; a new ?v= after each upload makes them fetch the new file.
function ly_asset(string $url): string {
    $time = @filemtime(dirname((string)($_SERVER['SCRIPT_FILENAME'] ?? '')).'/'.$url);
    return $time ? $url.'?v='.$time : $url;
}
