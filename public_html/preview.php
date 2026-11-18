<?php
// DESIGN PREVIEW ONLY — new home page design for review. Not linked anywhere and hidden from Google.
// Delete this file once the new design replaces index.php.
require_once dirname(__DIR__).'/app/bootstrap.php';

$nextProgram = ly_next_program();

ly_render('preview/home', [
    'pageTitle' => 'Laughter Yoga Courses & Live Classes',
    'pageDescription' => 'Join Laughter Yogi for laughter yoga, breathwork, live workshops and guided online wellness programs for a happier, healthier everyday life.',
    'noindex' => true,
    'showNextProgram' => $nextProgram !== null,
    'nextProgram' => $nextProgram ?? ['date' => '', 'month' => '', 'title' => '', 'details' => ''],
], 'joy');
