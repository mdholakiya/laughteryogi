<?php
// AJAX: starts the 3-course bundle offer (after the programs video ends).
require_once dirname(__DIR__).'/backend/bootstrap.php';
ly_session_start();
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') ly_json(405, ['ok' => false, 'message' => 'Method not allowed.']);

try {
    $offer = ly_start_program_offer();
} catch (LyCheckoutException $e) {
    ly_json($e->httpStatus, ['ok' => false, 'message' => $e->getMessage()]);
}
echo json_encode(['ok' => true] + $offer);
