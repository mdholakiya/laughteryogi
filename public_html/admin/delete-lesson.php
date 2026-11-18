<?php
session_start();
if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed.'); }
if (empty($_SESSION['admin_csrf']) || !hash_equals($_SESSION['admin_csrf'], (string)($_POST['csrf_token'] ?? ''))) { http_response_code(403); exit('Security check failed.'); }
require '../config.php';
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);
$id = (int)($_POST['id'] ?? 0);
if ($id < 1) { header('Location: lessons.php'); exit; }

$pdfFile = '';
$pdfColumn = mysqli_query($conn, "SHOW COLUMNS FROM lessons LIKE 'pdf_file'");
if ($pdfColumn && mysqli_num_rows($pdfColumn)) {
    $find = mysqli_prepare($conn, 'SELECT pdf_file FROM lessons WHERE id=? LIMIT 1');
    mysqli_stmt_bind_param($find, 'i', $id); mysqli_stmt_execute($find);
    $lesson = mysqli_fetch_assoc(mysqli_stmt_get_result($find));
    $pdfFile = basename((string)($lesson['pdf_file'] ?? ''));
}

mysqli_begin_transaction($conn);
$progress = mysqli_prepare($conn, 'DELETE FROM lesson_progress WHERE lesson_id=?');
mysqli_stmt_bind_param($progress, 'i', $id); $ok = mysqli_stmt_execute($progress);
$delete = mysqli_prepare($conn, 'DELETE FROM lessons WHERE id=?');
mysqli_stmt_bind_param($delete, 'i', $id); $ok = $ok && mysqli_stmt_execute($delete) && mysqli_stmt_affected_rows($delete) === 1;
if ($ok) {
    mysqli_commit($conn);
    $base = realpath('../uploads/lesson-pdfs');
    if ($base && $pdfFile !== '') {
        $target = realpath($base.DIRECTORY_SEPARATOR.$pdfFile);
        if ($target && is_file($target) && strpos($target,$base.DIRECTORY_SEPARATOR)===0) @unlink($target);
    }
} else mysqli_rollback($conn);
header('Location: lessons.php');
exit;
