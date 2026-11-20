<?php
require_once dirname(__DIR__).'/backend/bootstrap.php';

$nextProgram = ly_next_program();

ly_render('public/home', [
    'pageTitle' => 'Laughter Yoga Courses & Live Classes',
    'showNextProgram' => $nextProgram !== null,
    'nextProgram' => $nextProgram ?? ['date' => '', 'month' => '', 'title' => '', 'details' => ''],
]);
