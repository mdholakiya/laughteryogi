<?php
session_start();
if (empty($_SESSION['admin'])) { header('Location:login.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed'); }
$token = (string)($_POST['csrf_token'] ?? '');
if (empty($_SESSION['admin_csrf']) || !hash_equals($_SESSION['admin_csrf'], $token)) { http_response_code(403); exit('Security check failed'); }
require '../config.php';
require 'marketing-common.php';
ly_marketing_bootstrap($conn);
$id = (int)($_POST['id'] ?? 0);
if ($id < 1) { http_response_code(400); exit('Invalid page'); }

$find = mysqli_prepare($conn, 'SELECT video_path,benefits_json FROM marketing_pages WHERE id=? LIMIT 1');
mysqli_stmt_bind_param($find, 'i', $id); mysqli_stmt_execute($find);
$page = mysqli_fetch_assoc(mysqli_stmt_get_result($find));
if (!$page) { header('Location:marketing.php'); exit; }

$affected = array();
$paymentsTable = mysqli_query($conn, "SHOW TABLES LIKE 'payments'");
if ($paymentsTable && mysqli_num_rows($paymentsTable)) {
    $paid = mysqli_prepare($conn, "SELECT DISTINCT user_id,course_id FROM payments WHERE marketing_page_id=? AND status='paid' AND user_id IS NOT NULL AND course_id IS NOT NULL");
    if ($paid) {
        mysqli_stmt_bind_param($paid, 'i', $id); mysqli_stmt_execute($paid);
        $result = mysqli_stmt_get_result($paid);
        while ($row = mysqli_fetch_assoc($result)) $affected[] = array((int)$row['user_id'], (int)$row['course_id']);
    }
}

mysqli_begin_transaction($conn);
$ok = true;
if ($paymentsTable && mysqli_num_rows($paymentsTable)) {
    $deletePayments = mysqli_prepare($conn, 'DELETE FROM payments WHERE marketing_page_id=?');
    if ($deletePayments) { mysqli_stmt_bind_param($deletePayments, 'i', $id); $ok = mysqli_stmt_execute($deletePayments); }
}
$ordersTable = mysqli_query($conn, "SHOW TABLES LIKE 'razorpay_orders'");
if ($ok && $ordersTable && mysqli_num_rows($ordersTable)) {
    $deleteOrders = mysqli_prepare($conn, 'DELETE FROM razorpay_orders WHERE marketing_page_id=?');
    if ($deleteOrders) { mysqli_stmt_bind_param($deleteOrders, 'i', $id); $ok = mysqli_stmt_execute($deleteOrders); }
}
$deletePage = mysqli_prepare($conn, 'DELETE FROM marketing_pages WHERE id=?');
if ($ok && $deletePage) { mysqli_stmt_bind_param($deletePage, 'i', $id); $ok = mysqli_stmt_execute($deletePage) && mysqli_stmt_affected_rows($deletePage) === 1; }
else $ok = false;

if ($ok) foreach ($affected as $pair) {
    list($userId, $courseId) = $pair;
    $remaining = mysqli_prepare($conn, "SELECT id FROM payments WHERE user_id=? AND course_id=? AND status='paid' LIMIT 1");
    mysqli_stmt_bind_param($remaining, 'ii', $userId, $courseId); mysqli_stmt_execute($remaining);
    if (mysqli_num_rows(mysqli_stmt_get_result($remaining)) > 0) continue;
    $progress = mysqli_prepare($conn, 'DELETE lp FROM lesson_progress lp JOIN lessons l ON l.id=lp.lesson_id WHERE lp.user_id=? AND l.course_id=?');
    if ($progress) { mysqli_stmt_bind_param($progress, 'ii', $userId, $courseId); $ok = mysqli_stmt_execute($progress); }
    $completions = mysqli_query($conn, "SHOW TABLES LIKE 'course_completions'");
    if ($ok && $completions && mysqli_num_rows($completions)) {
        $complete = mysqli_prepare($conn, 'DELETE FROM course_completions WHERE user_id=? AND course_id=?');
        mysqli_stmt_bind_param($complete, 'ii', $userId, $courseId); $ok = mysqli_stmt_execute($complete);
    }
    if ($ok) {
        $enrolment = mysqli_prepare($conn, 'DELETE FROM enrollments WHERE user_id=? AND course_id=?');
        mysqli_stmt_bind_param($enrolment, 'ii', $userId, $courseId); $ok = mysqli_stmt_execute($enrolment);
    }
    if (!$ok) break;
}
if (!$ok) { mysqli_rollback($conn); http_response_code(500); exit('Marketing page could not be deleted completely. Nothing was removed.'); }
mysqli_commit($conn);

if (!empty($page['video_path'])) {
    $base = realpath('../uploads/marketing');
    $file = realpath('../' . ltrim((string)$page['video_path'], '/\\'));
    if ($base && $file && strncmp($file, $base . DIRECTORY_SEPARATOR, strlen($base . DIRECTORY_SEPARATOR)) === 0 && is_file($file)) @unlink($file);
}
$benefits = json_decode((string)($page['benefits_json'] ?? ''), true);
if (is_array($benefits)) foreach ($benefits as $benefit) {
    if (empty($benefit['image'])) continue;
    $base = realpath('../uploads/marketing');
    $file = realpath('../' . ltrim((string)$benefit['image'], '/\\'));
    if ($base && $file && strncmp($file, $base . DIRECTORY_SEPARATOR, strlen($base . DIRECTORY_SEPARATOR)) === 0 && is_file($file)) @unlink($file);
}
header('Location:marketing.php?deleted=1');
exit;
