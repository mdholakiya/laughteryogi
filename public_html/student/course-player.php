<?php
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
$uid = ly_require_student();
$cid = (int)($_GET['id'] ?? 0);
$layout = ['title' => 'Your course', 'active' => 'courses'];

$courseCsrf = ly_csrf('course_csrf');
$course = ly_find_enrolled_course($uid, $cid);
if (!$course) {
    ly_render('student/course-locked', $layout, 'student');
    exit;
}

$lessons = ly_course_lessons_with_progress($uid, $cid);
$done = 0;
foreach ($lessons as $lesson) if (!empty($lesson['completed'])) $done++;

// Every lesson done: the course counts as completed (certificate available) without an extra click.
$courseComplete = ly_course_completed($uid, $cid);
if (!$courseComplete && $lessons && $done === count($lessons)) $courseComplete = ly_mark_course_complete($uid, $cid);

ly_render('student/course-player', $layout + [
    'cid' => $cid,
    'course' => $course,
    'courseCsrf' => $courseCsrf,
    'lessons' => $lessons,
    'done' => $done,
    'pct' => count($lessons) ? round($done / count($lessons) * 100) : 0,
    'courseComplete' => $courseComplete,
    'hasReview' => ly_student_review($uid, $cid) !== null,
], 'student');
