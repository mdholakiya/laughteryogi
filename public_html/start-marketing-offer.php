<?php
// AJAX: starts the timed offer on a marketing page (after its video ends).
require_once dirname(__DIR__).'/backend/bootstrap.php';
ly_session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') ly_json(405, ['ok' => false, 'message' => 'Method not allowed']);

try {
    $offer = ly_start_marketing_offer((int)($_POST['marketing_id'] ?? 0));
} catch (LyCheckoutException $e) {
    ly_json($e->httpStatus, ['ok' => false, 'message' => $e->getMessage()]);
}
echo json_encode(['ok' => true, 'expires' => $offer['expires'], 'price' => $offer['price']]);
