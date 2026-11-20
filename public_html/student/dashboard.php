<?php
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
$uid = ly_require_student();

$courses = ly_published_courses();
foreach ($courses as &$course) $course['progress'] = ly_course_progress($uid, (int)$course['id']);
unset($course);

ly_render('student/dashboard', [
    'title' => 'Your joyful space',
    'active' => 'dashboard',
    'courses' => $courses,
    'available' => count($courses),
    'enrolled' => ly_enrolled_course_ids($uid),
], 'student');
