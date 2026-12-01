<?php
// One shared MySQL connection for the whole request.

function ly_db(): mysqli {
    static $conn = null;
    if ($conn instanceof mysqli) return $conn;

    // Failed queries return false (checked by callers) instead of throwing.
    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = new mysqli(ly_env('DB_HOST', 'localhost'), ly_env('DB_USER'), ly_env('DB_PASS'), ly_env('DB_NAME'));
    if ($conn->connect_error) {
        error_log('Laughter Yogi DB connection failed: '.$conn->connect_error);
        http_response_code(503);
        die('The website is temporarily unavailable. Please try again in a few minutes.');
    }
    $conn->set_charset("utf8mb4");
    return $conn;
}
