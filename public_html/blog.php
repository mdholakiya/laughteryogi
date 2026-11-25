<?php
require_once dirname(__DIR__).'/backend/bootstrap.php';

// No articles yet: the Journal page shows a "coming soon" note.
$articles = [];

ly_render('public/blog', ['pageTitle' => 'Wellness Journal', 'articles' => $articles]);
