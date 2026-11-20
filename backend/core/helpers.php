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
