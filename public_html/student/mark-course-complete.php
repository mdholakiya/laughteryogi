<?php
// AJAX: marks a course complete once every lesson is done.
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_session_start();
if (empty($_SESSION['student'])) { http_response_code(401); exit('login'); }

$uid = ly_student_id();
$cid = (int)($_POST['course_id'] ?? 0);
if (!$cid || !ly_csrf_valid('course_csrf', $_POST['csrf_token'] ?? '')) { http_response_code(403); exit('invalid request'); }
if (!ly_is_enrolled($uid, $cid)) { http_response_code(403); exit('course locked'); }

$progress = ly_course_progress($uid, $cid);
if ($progress['total'] < 1 || $progress['done'] !== $progress['total']) { http_response_code(409); exit('complete every lesson first'); }

if (!ly_mark_course_complete($uid, $cid)) { http_response_code(500); exit('could not complete course'); }
echo 'ok';
