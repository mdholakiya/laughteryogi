<?php
require_once dirname(__DIR__).'/backend/bootstrap.php';

// Intro video, managed in Admin > Program video offer.
$programVideo = ly_program_video();

ly_session_start();
$studentId = ly_student_id();
// A running bundle offer (from watching the video) can be reopened after a reload.
$activeOffer = ($programVideo && ($o = ly_active_bundle_offer()) && !empty($o['courses'])) ? ly_program_offer_payload($o) : null;

ly_render('public/courses', [
    'pageTitle' => 'Online Laughter Yoga Courses & Programs',
    'pageCss' => 'courses',
    'courses' => ly_published_courses(),
    'courseMeta' => ly_course_card_meta(),
    'categories' => ly_course_categories(),
    'enrolled' => $studentId ? ly_enrolled_course_ids($studentId) : [],
    'programVideo' => $programVideo,
    'activeOffer' => $activeOffer,
]);
