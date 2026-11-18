<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');
require 'config.php';

$courseId = (int)($_POST['course_id'] ?? 0);
if ($courseId < 1) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Invalid course.']);
    exit;
}

$query = @mysqli_query($conn, "SELECT preview_offer_price, preview_offer_minutes FROM courses WHERE id=$courseId AND status IN ('Active','active','published') LIMIT 1");
if (!$query || !($course = mysqli_fetch_assoc($query))) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'message' => 'Offer is not available.']);
    exit;
}

$price = (float)($course['preview_offer_price'] ?? 0);
$minutes = max(1, (int)($course['preview_offer_minutes'] ?? 10));
if ($price <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Offer price is not configured.']);
    exit;
}

if (!isset($_SESSION['preview_course_offers']) || !is_array($_SESSION['preview_course_offers'])) {
    $_SESSION['preview_course_offers'] = [];
}
$existing = $_SESSION['preview_course_offers'][$courseId] ?? null;
$expires = is_array($existing) && (int)($existing['expires'] ?? 0) > time()
    ? (int)$existing['expires']
    : time() + ($minutes * 60);
$_SESSION['preview_course_offers'][$courseId] = ['expires' => $expires, 'price' => $price];

echo json_encode(['ok' => true, 'price' => $price, 'expires' => $expires]);
