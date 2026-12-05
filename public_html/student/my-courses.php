<?php
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
$uid = ly_require_student();

$courses = ly_student_courses($uid);
foreach ($courses as &$course) {
    $course['progress'] = ly_course_progress($uid, (int)$course['id']);
    $course['completed'] = ly_course_completed($uid, (int)$course['id']);
}
unset($course);

ly_render('student/my-courses', ['title' => 'My courses', 'active' => 'courses', 'courses' => $courses], 'student');
