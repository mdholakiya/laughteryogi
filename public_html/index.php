<?php
require_once dirname(__DIR__).'/backend/bootstrap.php';

$nextProgram = ly_next_program();
// Student reviews admin set to "Show" (any number) replace the fixed testimonials on the home page.
$homeReviews = ly_home_reviews(20);
$homeReels = ly_home_reels(10);

ly_render('public/home', [
    'pageTitle' => 'Laughter Yoga Courses & Live Classes',
    'showNextProgram' => $nextProgram !== null,
    'nextProgram' => $nextProgram ?? ['date' => '', 'month' => '', 'title' => '', 'details' => ''],
    'homeReviews' => $homeReviews,
    'homeReels' => $homeReels,
]);
