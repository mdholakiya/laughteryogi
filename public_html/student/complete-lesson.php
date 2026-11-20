<?php
// AJAX: marks one lesson complete. Lessons must be finished in order.
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_session_start();
if (empty($_SESSION['student'])) { http_response_code(401); exit('login'); }

$uid = ly_student_id();
$lid = (int)($_POST['lesson_id'] ?? 0);
if (!$lid || !ly_csrf_valid('course_csrf', $_POST['csrf_token'] ?? '')) { http_response_code(403); exit('invalid request'); }

$lesson = ly_find_enrolled_lesson($uid, $lid);
if (!$lesson) { http_response_code(403); exit('not allowed'); }

if (ly_has_unfinished_lessons_before($uid, (int)$lesson['course_id'], (int)$lesson['position'])) {
    http_response_code(409); exit('complete previous lesson first');
}
if (!ly_complete_lesson($uid, $lid)) { http_response_code(500); exit('could not save progress'); }
echo 'ok';
