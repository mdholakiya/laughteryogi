<?php
// Starts Razorpay checkout for a course, a marketing page (course or paid live class) or the 3-course bundle.
require_once dirname(__DIR__).'/backend/bootstrap.php';
ly_session_start();

// Only these parameters are kept, so the student can be sent back here after login.
$params = [];
if (($_GET['bundle_offer'] ?? '') === '1') {
    $params['bundle_offer'] = '1';
} else {
    foreach (['course_id', 'marketing_id'] as $key) {
        $value = filter_var($_GET[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($value !== false) $params[$key] = (string)$value;
    }
    if (($_GET['preview_offer'] ?? '') === '1') $params['preview_offer'] = '1';
}
$checkoutReturn = 'payment'.($params ? '?'.http_build_query($params) : '');

if (isset($params['bundle_offer']) && !ly_active_bundle_offer()) {
    unset($_SESSION['program_bundle_offer']);
    http_response_code(409);
    exit('This bundle offer expired. Please watch the course video again to renew it.');
}

// Purchases are always tied to a student account.
if (empty($_SESSION['student'])) {
    $_SESSION['student_checkout_return'] = $checkoutReturn;
    ly_redirect('student/register?checkout=1');
}
unset($_SESSION['student_checkout_return']);

// Already bought this course: open it instead of charging again.
if (isset($params['course_id']) && !isset($params['marketing_id']) && ly_is_enrolled(ly_student_id(), (int)$params['course_id'])) {
    ly_redirect('student/course-player?id='.(int)$params['course_id']);
}

if (!ly_razorpay_is_configured()) {
    http_response_code(503);
    exit('Razorpay credentials are not configured. Please update the protected .env file.');
}

try {
    $purchase = ly_resolve_purchase($params);
} catch (LyCheckoutException $e) {
    http_response_code($e->httpStatus);
    exit($e->getMessage());
}
if ($purchase['amount'] < 1) { http_response_code(400); exit('Minimum payment amount is INR 1.'); }
$amountPaise = (int) round($purchase['amount'] * 100);

$uid = ly_student_id();
$user = ly_find_student_profile($uid);
if (!$user) {
    unset($_SESSION['student']);
    $_SESSION['student_checkout_return'] = $checkoutReturn;
    ly_redirect('student/register?checkout=1');
}

try {
    $orderId = ly_create_checkout_order($uid, $purchase, $amountPaise);
} catch (Throwable $error) {
    http_response_code($error instanceof LyRazorpayException && $error->httpStatus === 401 ? 401 : 500);
    exit('Payment could not start: '.htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8'));
}

ly_render('payment/checkout', [
    'razorpay' => ly_razorpay_config(),
    'orderId' => $orderId,
    'amountPaise' => $amountPaise,
    'title' => $purchase['title'],
    'user' => $user,
], null);
