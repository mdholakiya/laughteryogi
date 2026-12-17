<?php
require_once dirname(__DIR__).'/backend/bootstrap.php';

$nextProgram = ly_next_program();
// Student reviews admin chose for the home page, shown in a slider once there are at least 3.
$homeReviews = ly_home_reviews(20);
$homeReels = ly_home_reels(10);

ly_render('public/home', [
    'pageTitle' => 'Laughter Yoga Courses & Live Classes',
    'showNextProgram' => $nextProgram !== null,
    'nextProgram' => $nextProgram ?? ['date' => '', 'month' => '', 'title' => '', 'details' => ''],
    'homeReviews' => count($homeReviews) >= 3 ? $homeReviews : [],
    'homeReels' => $homeReels,
]);
