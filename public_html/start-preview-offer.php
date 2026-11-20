<?php
// AJAX: starts the timed offer on a course page (after its preview video ends).
require_once dirname(__DIR__).'/backend/bootstrap.php';
ly_session_start();
header('Content-Type: application/json; charset=UTF-8');

$courseId = (int)($_POST['course_id'] ?? 0);
if ($courseId < 1) ly_json(400, ['ok' => false, 'message' => 'Invalid course.']);

try {
    $offer = ly_start_preview_offer($courseId);
} catch (LyCheckoutException $e) {
    ly_json($e->httpStatus, ['ok' => false, 'message' => $e->getMessage()]);
}
echo json_encode(['ok' => true, 'price' => $offer['price'], 'expires' => $offer['expires']]);
