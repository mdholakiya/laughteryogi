<?php
session_start();
require '../config.php';
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);
if (empty($_SESSION['student'])) { http_response_code(401); exit('login'); }

$uid = (int) $_SESSION['student'];
$cid = (int) ($_POST['course_id'] ?? 0);
$csrf = (string) ($_POST['csrf_token'] ?? '');
if (!$cid || empty($_SESSION['course_csrf']) || !hash_equals((string) $_SESSION['course_csrf'], $csrf)) {
    http_response_code(403); exit('invalid request');
}

$enrollment = mysqli_prepare($conn, 'SELECT 1 FROM enrollments WHERE user_id=? AND course_id=? LIMIT 1');
mysqli_stmt_bind_param($enrollment, 'ii', $uid, $cid);
mysqli_stmt_execute($enrollment);
if (mysqli_num_rows(mysqli_stmt_get_result($enrollment)) === 0) { http_response_code(403); exit('course locked'); }

$progress = mysqli_prepare($conn, 'SELECT COUNT(*) total,COALESCE(SUM(lp.completed_at IS NOT NULL),0) done FROM lessons l LEFT JOIN lesson_progress lp ON lp.lesson_id=l.id AND lp.user_id=? WHERE l.course_id=?');
mysqli_stmt_bind_param($progress, 'ii', $uid, $cid);
mysqli_stmt_execute($progress);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($progress));
$total = (int) ($row['total'] ?? 0);
$done = (int) ($row['done'] ?? 0);
if ($total < 1 || $done !== $total) { http_response_code(409); exit('complete every lesson first'); }

mysqli_query($conn, 'CREATE TABLE IF NOT EXISTS course_completions(user_id BIGINT UNSIGNED NOT NULL,course_id BIGINT UNSIGNED NOT NULL,completed_at DATETIME NOT NULL,PRIMARY KEY(user_id,course_id))');
$save = mysqli_prepare($conn, 'INSERT INTO course_completions(user_id,course_id,completed_at) VALUES(?,?,NOW()) ON DUPLICATE KEY UPDATE completed_at=VALUES(completed_at)');
mysqli_stmt_bind_param($save, 'ii', $uid, $cid);
if (!mysqli_stmt_execute($save)) { http_response_code(500); exit('could not complete course'); }
echo 'ok';
