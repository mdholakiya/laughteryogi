<?php
require_once dirname(__DIR__).'/backend/bootstrap.php';

// Intro video, managed in Admin > Program video offer.
$programVideo = ly_program_video();

ly_session_start();
$studentId = ly_student_id();

ly_render('public/courses', [
    'pageTitle' => 'Programs',
    'pageCss' => 'courses',
    'courses' => ly_published_courses(),
    'courseMeta' => ly_course_card_meta(),
    'categories' => ly_course_categories(),
    'enrolled' => $studentId ? ly_enrolled_course_ids($studentId) : [],
    'programVideo' => $programVideo,
]);
