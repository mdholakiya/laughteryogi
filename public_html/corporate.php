<?php
require_once dirname(__DIR__).'/app/bootstrap.php';

ly_render('public/corporate', [
    'pageTitle' => 'Corporate Laughter Yoga Sessions',
    'pageDescription' => 'Laughter yoga sessions for companies, schools and events — online or on-site. Reduce stress and bring your team closer with Laughter Yogi.',
]);
