<?php
// Checkout: timed offers, working out what the student pays, creating the Razorpay order
// and verifying the payment afterwards. Access itself is granted in payment-claim.php.

class LyCheckoutException extends RuntimeException {
    public int $httpStatus;

    public function __construct(string $message, int $httpStatus = 400) {
        parent::__construct($message);
        $this->httpStatus = $httpStatus;
    }
}

// ---- Timed offers (stored in the visitor's session) ----

// Marketing page offer: starts when the visitor finishes the page video.
function ly_start_marketing_offer(int $marketingId): array {
    $page = ly_marketing_fetch_one('SELECT offer_price,offer_minutes FROM marketing_pages WHERE id=? LIMIT 1', 'i', $marketingId);
    $price = (float)($page['offer_price'] ?? 0);
    $minutes = (int)($page['offer_minutes'] ?? 0);
    if (!$page || $price <= 0 || $minutes < 1) throw new LyCheckoutException('Offer is not configured', 400);
    $expires = time() + min($minutes, 1440) * 60;
    $_SESSION['marketing_offers'][$marketingId] = ['expires' => $expires, 'price' => $price];
    return ['expires' => $expires, 'price' => $price];
}

// Is the marketing offer saved in the session still valid for this page's current price?
function ly_marketing_offer_active(array $page): bool {
    $saved = $_SESSION['marketing_offers'][(int)$page['id']] ?? null;
    $expires = is_array($saved) ? (int)($saved['expires'] ?? 0) : 0;
    $savedPrice = is_array($saved) ? (float)($saved['price'] ?? 0) : 0;
    return $expires > time() && $savedPrice > 0 && abs($savedPrice - (float)$page['offer_price']) < 0.01;
}

// Course preview offer: starts when the visitor finishes the course preview video. Keeps an unexpired timer.
function ly_start_preview_offer(int $courseId): array {
    $q = @mysqli_query(ly_db(), "SELECT preview_offer_price, preview_offer_minutes FROM courses WHERE id=$courseId AND status IN ".LY_PUBLIC_COURSE_STATUSES." LIMIT 1");
    $course = $q ? mysqli_fetch_assoc($q) : null;
    if (!$course) throw new LyCheckoutException('Offer is not available.', 404);
    $price = (float)($course['preview_offer_price'] ?? 0);
    $minutes = max(1, (int)($course['preview_offer_minutes'] ?? 10));
    if ($price <= 0) throw new LyCheckoutException('Offer price is not configured.', 400);

    if (!isset($_SESSION['preview_course_offers']) || !is_array($_SESSION['preview_course_offers'])) $_SESSION['preview_course_offers'] = [];
    $existing = $_SESSION['preview_course_offers'][$courseId] ?? null;
    $expires = is_array($existing) && (int)($existing['expires'] ?? 0) > time() ? (int)$existing['expires'] : time() + ($minutes * 60);
    $_SESSION['preview_course_offers'][$courseId] = ['expires' => $expires, 'price' => $price];
    return ['price' => $price, 'expires' => $expires];
}

// 3-course bundle offer configured in Admin > Program video offer.
function ly_start_program_offer(): array {
    $settings = ly_settings(['program_offer_enabled', 'program_offer_title', 'program_offer_price', 'program_offer_minutes', 'program_offer_course_ids']);
    $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)($settings['program_offer_course_ids'] ?? ''))))));
    $price = (float)($settings['program_offer_price'] ?? 0);
    $minutes = (int)($settings['program_offer_minutes'] ?? 0);
    if (($settings['program_offer_enabled'] ?? '0') !== '1' || count($ids) !== 3 || $price < 1 || $minutes < 1) throw new LyCheckoutException('This offer is not available.', 404);

    $courses = [];
    $regular = 0.0;
    $q = mysqli_query(ly_db(), 'SELECT id,title,price_inr FROM courses WHERE id IN ('.implode(',', $ids).') AND status IN '.LY_PUBLIC_COURSE_STATUSES);
    if ($q) while ($course = mysqli_fetch_assoc($q)) { $courses[(int)$course['id']] = $course['title']; $regular += (float)$course['price_inr']; }
    if (count($courses) !== 3) throw new LyCheckoutException('One of the selected courses is unavailable.', 409);

    // Watching the video again keeps the first end time (a fresh timer only after it has expired).
    $current = ly_active_bundle_offer();
    $same = $current && $current['course_ids'] == $ids && (float)$current['price'] === $price;
    $expires = $same ? (int)$current['expires'] : time() + ($minutes * 60);
    $title = (string)($settings['program_offer_title'] ?? 'Special 3 Course Bundle');
    $_SESSION['program_bundle_offer'] = ['course_ids' => $ids, 'price' => $price, 'expires' => $expires, 'title' => $title, 'regular' => $regular, 'courses' => array_values($courses)];
    return ly_program_offer_payload($_SESSION['program_bundle_offer']);
}

// What the page needs to show the bundle offer popup.
function ly_program_offer_payload(array $offer): array {
    $regular = (float)($offer['regular'] ?? 0);
    return ['title' => (string)$offer['title'], 'price' => (float)$offer['price'], 'regular' => $regular > (float)$offer['price'] ? $regular : 0, 'expires' => (int)$offer['expires'], 'courses' => array_values($offer['courses'] ?? [])];
}

// The bundle offer in the session, or null if missing, expired or invalid.
function ly_active_bundle_offer(): ?array {
    $offer = $_SESSION['program_bundle_offer'] ?? null;
    $valid = is_array($offer)
        && (int)($offer['expires'] ?? 0) > time()
        && (float)($offer['price'] ?? 0) >= 1
        && is_array($offer['course_ids'] ?? null)
        && count(array_unique(array_filter(array_map('intval', $offer['course_ids'])))) === 3;
    return $valid ? $offer : null;
}

// ---- What is being bought, and for how much ----

// Returns purchase_type, course_id, marketing_id, bundle_courses, title, amount (INR).
function ly_resolve_purchase(array $params): array {
    if (isset($params['bundle_offer'])) {
        $offer = ly_active_bundle_offer();
        return [
            'purchase_type' => 'bundle', 'course_id' => 0, 'marketing_id' => 0,
            'bundle_courses' => implode(',', array_map('intval', $offer['course_ids'])),
            'title' => (string)($offer['title'] ?? 'Special 3 Course Bundle'),
            'amount' => (float)$offer['price'],
        ];
    }

    $marketingId = (int)($params['marketing_id'] ?? 0);
    if ($marketingId > 0) {
        $page = ly_find_marketing_checkout($marketingId);
        if (!$page) throw new LyCheckoutException('Marketing page not found.', 404);
        if (($page['page_type'] ?? '') === 'live' && ($page['booking_mode'] ?? 'paid') === 'free') throw new LyCheckoutException('This is a free live class. Please use the registration form.', 400);
        $type = ($page['page_type'] ?? 'course') === 'live' ? 'live' : 'course';
        $courseId = (int)($page['course_id'] ?? 0);
        if ($type === 'course' && $courseId < 1) throw new LyCheckoutException('No course is connected to this marketing page.', 200);
        if ($type === 'live' && !ly_live_page_ready($page)) throw new LyCheckoutException('Live session booking is not configured yet. Please try again later.', 409);

        $normal = (float)($page['base_price'] ?? 0);
        if ($normal <= 0 && $type === 'course') $normal = (float)($page['price_inr'] ?? 0);
        $offerOn = (float)($page['offer_price'] ?? 0) > 0 && (int)($page['offer_minutes'] ?? 0) > 0 && ly_marketing_offer_active($page);
        return [
            'purchase_type' => $type, 'course_id' => $courseId, 'marketing_id' => $marketingId, 'bundle_courses' => null,
            'title' => (string)($type === 'course' ? ($page['course_title'] ?: $page['title']) : $page['title']),
            'amount' => $offerOn ? (float)$page['offer_price'] : $normal,
        ];
    }

    $courseId = (int)($params['course_id'] ?? 0);
    $course = ly_marketing_fetch_one('SELECT * FROM courses WHERE id=? AND status IN '.LY_PUBLIC_COURSE_STATUSES.' LIMIT 1', 'i', $courseId);
    if (!$course) throw new LyCheckoutException('Course not found.', 404);
    $amount = (float)($course['price_inr'] ?? $course['price'] ?? $course['fees'] ?? 0);
    $title = (string)($course['title'] ?? 'Laughter Yogi Course');
    if (!empty($params['preview_offer'])) {
        $active = $_SESSION['preview_course_offers'][$courseId] ?? null;
        $expires = is_array($active) ? (int)($active['expires'] ?? 0) : 0;
        $saved = is_array($active) ? (float)($active['price'] ?? 0) : 0;
        $configured = (float)($course['preview_offer_price'] ?? 0);
        if ($expires <= time() || $saved <= 0 || abs($saved - $configured) >= 0.01) throw new LyCheckoutException('Preview offer expired. Please watch the preview again.', 200);
        $amount = $configured;
        $title .= ' - Preview Offer';
    }
    return ['purchase_type' => 'course', 'course_id' => $courseId, 'marketing_id' => 0, 'bundle_courses' => null, 'title' => $title, 'amount' => $amount];
}

// ---- Razorpay ----

// Creates the Razorpay order and our razorpay_orders row. Returns the Razorpay order id.
function ly_create_checkout_order(int $userId, array $purchase, int $amountPaise): string {
    $db = ly_db();
    ly_razorpay_bootstrap($db);
    $receipt = 'ly_'.($userId ?: 'guest').'_'.time().'_'.bin2hex(random_bytes(3));
    $order = ly_razorpay_request('POST', '/orders', [
        'amount' => $amountPaise,
        'currency' => 'INR',
        'receipt' => substr($receipt, 0, 40),
        'notes' => ['course_id' => (string)$purchase['course_id'], 'marketing_page_id' => (string)$purchase['marketing_id'], 'bundle_courses' => (string)($purchase['bundle_courses'] ?? '')],
    ]);
    $orderId = (string)($order['id'] ?? '');
    if ($orderId === '') throw new RuntimeException('Razorpay order was not created.');

    $save = mysqli_prepare($db, "INSERT INTO razorpay_orders(razorpay_order_id,user_id,course_id,bundle_courses,marketing_page_id,purchase_type,amount_paise,currency,title) VALUES(?,?,?,?,?,?,?,'INR',?)");
    $userValue = $userId > 0 ? $userId : null;
    $courseValue = $purchase['course_id'] > 0 ? $purchase['course_id'] : null;
    $marketingValue = $purchase['marketing_id'] > 0 ? $purchase['marketing_id'] : null;
    mysqli_stmt_bind_param($save, 'siisisis', $orderId, $userValue, $courseValue, $purchase['bundle_courses'], $marketingValue, $purchase['purchase_type'], $amountPaise, $purchase['title']);
    if (!mysqli_stmt_execute($save)) throw new RuntimeException('Payment order could not be saved.');
    return $orderId;
}

// Checks the signature and asks Razorpay that the payment is captured for the right amount.
// On success the order is marked verified and its claim token stored in the session,
// so the logged-in (or next logged-in) student receives access via ly_claim_verified_payment().
function ly_verify_checkout_payment(string $paymentId, string $orderId, string $signature): void {
    $db = ly_db();
    ly_razorpay_bootstrap($db);
    $find = mysqli_prepare($db, 'SELECT * FROM razorpay_orders WHERE razorpay_order_id=? LIMIT 1');
    mysqli_stmt_bind_param($find, 's', $orderId);
    mysqli_stmt_execute($find);
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($find));
    if (!$order || ($order['status'] ?? '') !== 'created' || !ly_razorpay_verify_signature((string)$order['razorpay_order_id'], $paymentId, $signature)) {
        throw new LyCheckoutException('Payment verification failed. Course access was not granted.', 400);
    }

    try {
        $payment = ly_razorpay_request('GET', '/payments/'.rawurlencode($paymentId));
    } catch (Throwable $error) {
        throw new LyCheckoutException('Payment status could not be confirmed. Please contact support with your payment ID.', 502);
    }
    $valid = ($payment['status'] ?? '') === 'captured'
        && hash_equals((string)$order['razorpay_order_id'], (string)($payment['order_id'] ?? ''))
        && (int)($payment['amount'] ?? 0) === (int)$order['amount_paise']
        && strtoupper((string)($payment['currency'] ?? '')) === 'INR';
    if (!$valid) throw new LyCheckoutException('Payment is not captured yet. Course access was not granted.', 409);

    $claimToken = bin2hex(random_bytes(32));
    $rowId = (int)$order['id'];
    $verified = mysqli_prepare($db, "UPDATE razorpay_orders SET status='verified',payment_id=?,claim_token=?,paid_at=NOW(),user_id=NULL WHERE id=? AND status='created'");
    mysqli_stmt_bind_param($verified, 'ssi', $paymentId, $claimToken, $rowId);
    if (!mysqli_stmt_execute($verified) || mysqli_stmt_affected_rows($verified) !== 1) {
        throw new LyCheckoutException('Payment was verified but could not be saved. Please contact support with your payment ID.', 500);
    }
    $_SESSION['verified_payment'] = ['order_id' => $orderId, 'claim_token' => $claimToken];
}
