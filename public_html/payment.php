<?php
session_start();
require 'config.php';
require_once 'includes/razorpay.php';
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);

// Course purchases must be tied to a student account before a Razorpay order is created.
$checkoutParams = array();
if (($_GET['bundle_offer'] ?? '') === '1') {
    $checkoutParams['bundle_offer'] = '1';
} else {
    foreach (array('course_id', 'marketing_id') as $key) {
        $value = filter_var($_GET[$key] ?? null, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
        if ($value !== false) $checkoutParams[$key] = (string)$value;
    }
    if (isset($_GET['preview_offer']) && $_GET['preview_offer'] === '1') $checkoutParams['preview_offer'] = '1';
}
$checkoutReturn = 'payment.php'.($checkoutParams ? '?'.http_build_query($checkoutParams) : '');
$isBundleOffer = isset($checkoutParams['bundle_offer']);
$bundleOffer = $_SESSION['program_bundle_offer'] ?? null;
if ($isBundleOffer && (!is_array($bundleOffer)
    || (int)($bundleOffer['expires'] ?? 0) <= time()
    || (float)($bundleOffer['price'] ?? 0) < 1
    || !is_array($bundleOffer['course_ids'] ?? null)
    || count(array_unique(array_filter(array_map('intval', $bundleOffer['course_ids'] ?? [])))) !== 3)) {
    unset($_SESSION['program_bundle_offer']);
    http_response_code(409);
    exit('This bundle offer expired. Please watch the course video again to renew it.');
}
if (empty($_SESSION['student'])) {
    $_SESSION['student_checkout_return'] = $checkoutReturn;
    header('Location: student/register.php?checkout=1');
    exit;
}
unset($_SESSION['student_checkout_return']);

if (!ly_razorpay_is_configured()) {
    http_response_code(503);
    exit('Razorpay credentials are not configured. Please update the protected .env file.');
}

$uid = (int) ($_SESSION['student'] ?? 0);
$courseId = (int) ($_GET['course_id'] ?? 0);
$marketingId = (int) ($_GET['marketing_id'] ?? 0);
$purchaseType = $isBundleOffer ? 'bundle' : 'course';
$title = $isBundleOffer ? (string)($bundleOffer['title'] ?? 'Special 3 Course Bundle') : 'Laughter Yogi';
$amount = $isBundleOffer ? (float)$bundleOffer['price'] : 0.0;

if ($isBundleOffer) {
    $courseId = 0;
    $marketingId = 0;
} elseif ($marketingId > 0) {
    $query = mysqli_prepare($conn, 'SELECT m.*,c.title course_title,c.price_inr FROM marketing_pages m LEFT JOIN courses c ON c.id=m.course_id WHERE m.id=? LIMIT 1');
    mysqli_stmt_bind_param($query, 'i', $marketingId);
    mysqli_stmt_execute($query);
    $marketing = mysqli_fetch_assoc(mysqli_stmt_get_result($query));
    if (!$marketing) { http_response_code(404); exit('Marketing page not found.'); }
    if (($marketing['page_type'] ?? '') === 'live' && ($marketing['booking_mode'] ?? 'paid') === 'free') { http_response_code(400); exit('This is a free live class. Please use the registration form.'); }
    $purchaseType = ($marketing['page_type'] ?? 'course') === 'live' ? 'live' : 'course';
    $courseId = (int) ($marketing['course_id'] ?? 0);
    if ($purchaseType === 'course' && $courseId < 1) exit('No course is connected to this marketing page.');
    if ($purchaseType === 'live') {
        $sessionAt = !empty($marketing['session_starts_at']) ? strtotime((string)$marketing['session_starts_at']) : false;
        $joinUrl = (string)($marketing['join_url'] ?? '');
        if ($sessionAt === false || $sessionAt <= time() || !filter_var($joinUrl, FILTER_VALIDATE_URL) || stripos($joinUrl, 'https://') !== 0) {
            http_response_code(409); exit('Live session booking is not configured yet. Please try again later.');
        }
    }
    $normal = (float) ($marketing['base_price'] ?? 0);
    if ($normal <= 0 && $purchaseType === 'course') $normal = (float) ($marketing['price_inr'] ?? 0);
    $offerMinutes = (int) ($marketing['offer_minutes'] ?? 0);
    $offerPrice = (float) ($marketing['offer_price'] ?? 0);
    $activeOffer = $_SESSION['marketing_offers'][$marketingId] ?? null;
    $offerExpires = is_array($activeOffer) ? (int)($activeOffer['expires'] ?? 0) : 0;
    $savedOfferPrice = is_array($activeOffer) ? (float)($activeOffer['price'] ?? 0) : 0;
    $offerActive = $offerPrice > 0 && $offerMinutes > 0 && $offerExpires > time() && abs($savedOfferPrice - $offerPrice) < 0.01;
    $amount = $offerActive ? $offerPrice : $normal;
    $title = (string)($purchaseType === 'course' ? ($marketing['course_title'] ?: $marketing['title']) : $marketing['title']);
} else {
    $query = mysqli_prepare($conn, "SELECT * FROM courses WHERE id=? AND status IN ('published','Active','active') LIMIT 1");
    mysqli_stmt_bind_param($query, 'i', $courseId);
    mysqli_stmt_execute($query);
    $course = mysqli_fetch_assoc(mysqli_stmt_get_result($query));
    if (!$course) { http_response_code(404); exit('Course not found.'); }
    $amount = (float) ($course['price_inr'] ?? $course['price'] ?? $course['fees'] ?? 0);
    $title = (string) ($course['title'] ?? 'Laughter Yogi Course');
    if (!empty($_GET['preview_offer'])) {
        $active = $_SESSION['preview_course_offers'][$courseId] ?? null;
        $expires = is_array($active) ? (int)($active['expires'] ?? 0) : 0;
        $saved = is_array($active) ? (float)($active['price'] ?? 0) : 0;
        $configured = (float)($course['preview_offer_price'] ?? 0);
        if ($expires <= time() || $saved <= 0 || abs($saved - $configured) >= 0.01) {
            exit('Preview offer expired. Please watch the preview again.');
        }
        $amount = $configured;
        $title .= ' - Preview Offer';
    }
}
if ($amount < 1) { http_response_code(400); exit('Minimum payment amount is INR 1.'); }
$amountPaise = (int) round($amount * 100);

$user = array('full_name'=>'','email'=>'','phone'=>'');
if ($uid > 0) {
    $userQuery = mysqli_prepare($conn, 'SELECT full_name,email,phone FROM users WHERE id=? AND role=\'student\' LIMIT 1');
    mysqli_stmt_bind_param($userQuery, 'i', $uid); mysqli_stmt_execute($userQuery);
    $foundUser = mysqli_fetch_assoc(mysqli_stmt_get_result($userQuery));
    if ($foundUser) $user = $foundUser; else {
        unset($_SESSION['student']);
        $_SESSION['student_checkout_return'] = $checkoutReturn;
        header('Location: student/register.php?checkout=1');
        exit;
    }
}

try {
    ly_razorpay_bootstrap($conn);
    $receipt = 'ly_'.($uid ?: 'guest').'_'.time().'_'.bin2hex(random_bytes(3));
    $order = ly_razorpay_request('POST', '/orders', array(
        'amount' => $amountPaise,
        'currency' => 'INR',
        'receipt' => substr($receipt, 0, 40),
        'notes' => array('course_id' => (string)$courseId, 'marketing_page_id' => (string)$marketingId, 'bundle_courses' => $isBundleOffer ? implode(',', array_map('intval', $bundleOffer['course_ids'])) : '')
    ));
    $orderId = (string)($order['id'] ?? '');
    if ($orderId === '') throw new RuntimeException('Razorpay order was not created.');
    $save = mysqli_prepare($conn, 'INSERT INTO razorpay_orders(razorpay_order_id,user_id,course_id,bundle_courses,marketing_page_id,purchase_type,amount_paise,currency,title) VALUES(?,?,?,?,?,?,?,\'INR\',?)');
    $courseValue = $courseId > 0 ? $courseId : null;
    $bundleCourses = $isBundleOffer ? implode(',', array_map('intval', $bundleOffer['course_ids'])) : null;
    $marketingValue = $marketingId > 0 ? $marketingId : null;
    $userValue = $uid > 0 ? $uid : null;
    mysqli_stmt_bind_param($save, 'siisisis', $orderId, $userValue, $courseValue, $bundleCourses, $marketingValue, $purchaseType, $amountPaise, $title);
    if (!mysqli_stmt_execute($save)) throw new RuntimeException('Payment order could not be saved.');
} catch (Throwable $error) {
    http_response_code($error instanceof LyRazorpayException && $error->httpStatus === 401 ? 401 : 500);
    exit('Payment could not start: '.htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8'));
}
$razorpay = ly_razorpay_config();
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Secure payment | Laughter Yogi</title><script src="https://checkout.razorpay.com/v1/checkout.js"></script></head><body><form id="successForm" method="post" action="payment-success.php"><input type="hidden" name="razorpay_payment_id"><input type="hidden" name="razorpay_order_id"><input type="hidden" name="razorpay_signature"></form><script>
const options={key:<?=json_encode($razorpay['key_id'])?>,order_id:<?=json_encode($orderId)?>,amount:<?=$amountPaise?>,currency:'INR',name:'Laughter Yogi',description:<?=json_encode($title)?>,prefill:{name:<?=json_encode($user['full_name'])?>,email:<?=json_encode($user['email'])?>,contact:<?=json_encode($user['phone']??'')?>},theme:{color:'#70452d'},handler:function(response){const form=document.getElementById('successForm');form.elements['razorpay_payment_id'].value=response.razorpay_payment_id;form.elements['razorpay_order_id'].value=response.razorpay_order_id;form.elements['razorpay_signature'].value=response.razorpay_signature;form.submit();},modal:{ondismiss:function(){location.href='course';}}};
try{const checkout=new Razorpay(options);checkout.on('payment.failed',function(){alert('Payment failed. No course access was granted. Please try again.');});checkout.open();}catch(error){alert('Secure checkout could not start. Please try again.');location.href='course';}
</script></body></html>
