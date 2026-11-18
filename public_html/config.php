<?php

require_once dirname(__DIR__) . '/app/env.php';

$host = ly_env('DB_HOST', 'localhost');
$dbname = ly_env('DB_NAME');
$username = ly_env('DB_USER');
$password = ly_env('DB_PASS');

$conn = new mysqli($host, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

$conn->set_charset("utf8");

?>
