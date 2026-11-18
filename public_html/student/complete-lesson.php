<?php
session_start();
require '../config.php';
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);
if (empty($_SESSION['student'])) { http_response_code(401); exit('login'); }

$uid = (int) $_SESSION['student'];
$lid = (int) ($_POST['lesson_id'] ?? 0);
$csrf = (string) ($_POST['csrf_token'] ?? '');
if (!$lid || empty($_SESSION['course_csrf']) || !hash_equals((string) $_SESSION['course_csrf'], $csrf)) {
    http_response_code(403); exit('invalid request');
}

$lessonQuery = mysqli_prepare($conn, 'SELECT l.id,l.course_id,l.position FROM lessons l JOIN enrollments e ON e.course_id=l.course_id AND e.user_id=? WHERE l.id=? LIMIT 1');
mysqli_stmt_bind_param($lessonQuery, 'ii', $uid, $lid);
mysqli_stmt_execute($lessonQuery);
$lesson = mysqli_fetch_assoc(mysqli_stmt_get_result($lessonQuery));
if (!$lesson) { http_response_code(403); exit('not allowed'); }

$courseId = (int) $lesson['course_id'];
$position = (int) $lesson['position'];
$blocked = mysqli_prepare($conn, 'SELECT l.id FROM lessons l LEFT JOIN lesson_progress lp ON lp.lesson_id=l.id AND lp.user_id=? WHERE l.course_id=? AND l.position<? AND lp.completed_at IS NULL LIMIT 1');
mysqli_stmt_bind_param($blocked, 'iii', $uid, $courseId, $position);
mysqli_stmt_execute($blocked);
if (mysqli_num_rows(mysqli_stmt_get_result($blocked)) > 0) { http_response_code(409); exit('complete previous lesson first'); }

$existing = mysqli_prepare($conn, 'SELECT lesson_id FROM lesson_progress WHERE user_id=? AND lesson_id=? LIMIT 1');
mysqli_stmt_bind_param($existing, 'ii', $uid, $lid);
if (!mysqli_stmt_execute($existing)) { http_response_code(500); exit('progress check failed'); }
$existingResult = mysqli_stmt_get_result($existing);
if ($existingResult && mysqli_num_rows($existingResult) > 0) {
    $update = mysqli_prepare($conn, 'UPDATE lesson_progress SET completed_at=NOW() WHERE user_id=? AND lesson_id=?');
    mysqli_stmt_bind_param($update, 'ii', $uid, $lid);
    $ok = mysqli_stmt_execute($update);
} else {
    $insert = mysqli_prepare($conn, 'INSERT INTO lesson_progress(user_id,lesson_id,watched_seconds,completed_at) VALUES(?,?,0,NOW())');
    mysqli_stmt_bind_param($insert, 'ii', $uid, $lid);
    $ok = mysqli_stmt_execute($insert);
}
if (!$ok) { http_response_code(500); exit('could not save progress'); }
echo 'ok';
