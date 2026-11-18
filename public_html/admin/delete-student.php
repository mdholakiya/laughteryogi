<?php
session_start();
if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed'); }
if (empty($_SESSION['admin_csrf']) || !hash_equals($_SESSION['admin_csrf'], (string)($_POST['csrf_token'] ?? ''))) { http_response_code(403); exit('Security check failed'); }
require '../config.php';
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);

$id = (int) ($_POST['id'] ?? 0);
if ($id > 0) {
    $student = mysqli_query($conn, "SELECT id FROM users WHERE id=$id AND role='student' LIMIT 1");
    if ($student && mysqli_num_rows($student)) {
        mysqli_begin_transaction($conn);
        $ok = true;
        $optionalTables = array('course_completions', 'certificates');
        foreach ($optionalTables as $table) {
            $exists = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
            if ($exists && mysqli_num_rows($exists)) $ok = $ok && (bool) mysqli_query($conn, "DELETE FROM $table WHERE user_id=$id");
        }
        $ok = $ok && (bool) mysqli_query($conn, "DELETE FROM lesson_progress WHERE user_id=$id");
        $ok = $ok && (bool) mysqli_query($conn, "DELETE FROM enrollments WHERE user_id=$id");
        $ok = $ok && (bool) mysqli_query($conn, "DELETE FROM payments WHERE user_id=$id");
        $ok = $ok && (bool) mysqli_query($conn, "DELETE FROM users WHERE id=$id AND role='student'");
        if ($ok) mysqli_commit($conn); else mysqli_rollback($conn);
    }
}
header('Location: students.php');
exit;
