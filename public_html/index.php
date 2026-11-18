<?php
require_once dirname(__DIR__).'/app/bootstrap.php';

$nextProgram = ly_next_program();

ly_render('public/home', [
    'pageTitle' => 'Laughter Yoga Courses & Live Classes',
    'showNextProgram' => $nextProgram !== null,
    'nextProgram' => $nextProgram ?? ['date' => '', 'month' => '', 'title' => '', 'details' => ''],
    'laughsThisWeek' => ly_laughs_this_week(),
    'moodAverage' => ly_mood_average(),
]);
