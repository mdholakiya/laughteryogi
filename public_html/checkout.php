<?php
require_once dirname(__DIR__).'/backend/bootstrap.php';
ly_session_start();

$id = (int)($_GET['id'] ?? 0);
$course = ly_find_course($id);
if (!$course) die('Course not found.');

ly_render('public/checkout', [
    'id' => $id,
    'course' => $course,
    'price' => $course['price_inr'] ?? $course['price'] ?? 0,
]);
