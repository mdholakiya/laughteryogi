<?php
// Razorpay posts here after payment. Access is granted only after server-side verification.
require_once dirname(__DIR__).'/app/bootstrap.php';
ly_session_start();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Invalid payment request.'); }

$paymentId = trim((string)($_POST['razorpay_payment_id'] ?? ''));
$orderId = trim((string)($_POST['razorpay_order_id'] ?? ''));
$signature = trim((string)($_POST['razorpay_signature'] ?? ''));
if (!preg_match('/^pay_[A-Za-z0-9]+$/', $paymentId) || !preg_match('/^order_[A-Za-z0-9]+$/', $orderId) || $signature === '') {
    http_response_code(400);
    exit('Incomplete payment response.');
}

try {
    ly_verify_checkout_payment($paymentId, $orderId, $signature);
} catch (LyCheckoutException $e) {
    http_response_code($e->httpStatus);
    exit($e->getMessage());
}

// Logged in: unlock now. Otherwise the payment is claimed at the next login.
$uid = ly_student_id();
if ($uid > 0 && ly_claim_verified_payment(ly_db(), $uid)) ly_redirect('student/dashboard.php?purchase=success');
ly_redirect('student/login.php?payment=success');
