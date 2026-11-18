<?php
// One shared MySQL connection for the whole request.

function ly_db(): mysqli {
    static $conn = null;
    if ($conn instanceof mysqli) return $conn;

    // Failed queries return false (checked by callers) instead of throwing.
    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = new mysqli(ly_env('DB_HOST', 'localhost'), ly_env('DB_USER'), ly_env('DB_PASS'), ly_env('DB_NAME'));
    if ($conn->connect_error) {
        die("Database Connection Failed: " . $conn->connect_error);
    }
    $conn->set_charset("utf8");
    return $conn;
}
