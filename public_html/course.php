<?php
require_once dirname(__DIR__).'/backend/bootstrap.php';

// Optional intro video uploaded by the admin under one of these names.
$programVideo = '';
foreach (['uploads/program uplod.mp4', 'uploads/program video.mp4', 'uploads/program-video.mp4', 'uploads/program_video.mp4'] as $video) {
    if (is_file(__DIR__.'/'.$video)) { $programVideo = $video; break; }
}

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
