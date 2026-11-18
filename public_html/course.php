<?php
require_once dirname(__DIR__).'/app/bootstrap.php';

// Optional intro video uploaded by the admin under one of these names.
$programVideo = '';
foreach (['uploads/program uplod.mp4', 'uploads/program video.mp4', 'uploads/program-video.mp4', 'uploads/program_video.mp4'] as $video) {
    if (is_file(__DIR__.'/'.$video)) { $programVideo = $video; break; }
}

ly_render('public/courses', [
    'pageTitle' => 'Programs',
    'pageCss' => 'courses',
    'courses' => ly_published_courses(),
    'programVideo' => $programVideo,
]);
