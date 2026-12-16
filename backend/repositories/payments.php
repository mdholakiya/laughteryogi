<?php
// payments table (admin side). Payment creation lives in backend/services/payment-claim.php.

function ly_admin_payments(): array {
    $db = ly_db();
    // Older rows: fill in title/type so the history reads correctly even if the course was renamed or removed.
    @mysqli_query($db, "UPDATE payments p LEFT JOIN marketing_pages m ON m.id=p.marketing_page_id LEFT JOIN courses c ON c.id=p.course_id SET p.snapshot_title=COALESCE(m.title,c.title,p.snapshot_title),p.purchase_type=COALESCE(m.page_type,p.purchase_type,'course') WHERE p.snapshot_title IS NULL OR p.snapshot_title=''");
    $rows = [];
    $q = @mysqli_query($db, "SELECT p.*,u.full_name,u.email,c.title course_title,c.price_inr course_price,m.title marketing_title,m.page_type,m.offer_price,m.offer_minutes,m.base_price,o.bundle_courses FROM payments p LEFT JOIN users u ON u.id=p.user_id LEFT JOIN courses c ON c.id=p.course_id LEFT JOIN marketing_pages m ON m.id=p.marketing_page_id LEFT JOIN razorpay_orders o ON o.payment_id=p.gateway_payment_id AND p.gateway_payment_id<>'' ORDER BY p.id DESC");
    if ($q) while ($row = mysqli_fetch_assoc($q)) $rows[] = $row;

    // Course names for bundle payments.
    $titles = [];
    $t = @mysqli_query($db, 'SELECT id,title FROM courses');
    if ($t) while ($c = mysqli_fetch_assoc($t)) $titles[(int)$c['id']] = $c['title'];
    foreach ($rows as &$row) {
        $type = (string)($row['purchase_type'] ?? 'course');
        $row['bundle_titles'] = [];
        if ($type === 'bundle') {
            foreach (array_filter(array_map('intval', explode(',', (string)($row['bundle_courses'] ?? '')))) as $id) $row['bundle_titles'][] = $titles[$id] ?? ('Course #'.$id);
        }
        // Offer sale: paid less than the normal price (marketing page price, else course price), or a preview offer.
        $normal = (float)($row['base_price'] ?? 0);
        if ($normal <= 0) $normal = (float)($row['course_price'] ?? 0);
        $amount = (float)($row['amount'] ?? 0);
        $row['is_offer'] = $type !== 'bundle' && (($normal > 0 && $amount + 0.001 < $normal) || substr((string)($row['snapshot_title'] ?? ''), -15) === '- Preview Offer');
    }
    unset($row);
    return $rows;
}

function ly_has_paid_for_course(int $userId, int $courseId): bool {
    $query = mysqli_prepare(ly_db(), "SELECT id FROM payments WHERE user_id=? AND course_id=? AND status='paid' LIMIT 1");
    mysqli_stmt_bind_param($query, 'ii', $userId, $courseId);
    mysqli_stmt_execute($query);
    return mysqli_num_rows(mysqli_stmt_get_result($query)) > 0;
}

// Removes a student's access to one course: progress, completion and enrollment.
function ly_revoke_course_access(int $userId, int $courseId): bool {
    $db = ly_db();
    $progress = mysqli_prepare($db, 'DELETE lp FROM lesson_progress lp JOIN lessons l ON l.id=lp.lesson_id WHERE lp.user_id=? AND l.course_id=?');
    mysqli_stmt_bind_param($progress, 'ii', $userId, $courseId);
    $ok = mysqli_stmt_execute($progress);
    $exists = mysqli_query($db, "SHOW TABLES LIKE 'course_completions'");
    if ($ok && $exists && mysqli_num_rows($exists)) {
        $complete = mysqli_prepare($db, 'DELETE FROM course_completions WHERE user_id=? AND course_id=?');
        mysqli_stmt_bind_param($complete, 'ii', $userId, $courseId);
        $ok = mysqli_stmt_execute($complete);
    }
    if ($ok) {
        $enroll = mysqli_prepare($db, 'DELETE FROM enrollments WHERE user_id=? AND course_id=?');
        mysqli_stmt_bind_param($enroll, 'ii', $userId, $courseId);
        $ok = mysqli_stmt_execute($enroll);
    }
    if ($ok) { ly_delete_certificate($userId, $courseId); ly_delete_student_review($userId, $courseId); }
    return $ok;
}

// Deletes a payment and the course access it granted, unless another paid purchase still covers that course.
function ly_delete_payment(int $id): void {
    $db = ly_db();
    $find = mysqli_prepare($db, 'SELECT user_id,course_id,purchase_type,gateway_payment_id FROM payments WHERE id=? LIMIT 1');
    mysqli_stmt_bind_param($find, 'i', $id);
    mysqli_stmt_execute($find);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($find));
    if (!$row) return;

    $uid = (int)$row['user_id'];
    $cid = (int)$row['course_id'];
    $purchaseType = (string)($row['purchase_type'] ?? 'course');
    $gatewayPayment = (string)($row['gateway_payment_id'] ?? '');

    $bundleIds = [];
    if ($purchaseType === 'bundle' && $gatewayPayment !== '') {
        $bundleQuery = mysqli_prepare($db, 'SELECT bundle_courses FROM razorpay_orders WHERE payment_id=? AND user_id=? LIMIT 1');
        mysqli_stmt_bind_param($bundleQuery, 'si', $gatewayPayment, $uid);
        mysqli_stmt_execute($bundleQuery);
        $bundleRow = mysqli_fetch_assoc(mysqli_stmt_get_result($bundleQuery));
        $bundleIds = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)($bundleRow['bundle_courses'] ?? ''))))));
    }

    mysqli_begin_transaction($db);
    $delete = mysqli_prepare($db, 'DELETE FROM payments WHERE id=?');
    mysqli_stmt_bind_param($delete, 'i', $id);
    $ok = mysqli_stmt_execute($delete) && mysqli_stmt_affected_rows($delete) === 1;

    if ($ok && $cid > 0 && !ly_has_paid_for_course($uid, $cid)) $ok = ly_revoke_course_access($uid, $cid);

    if ($ok && $purchaseType === 'bundle') foreach ($bundleIds as $bundleCid) {
        $other = mysqli_prepare($db, "SELECT id FROM razorpay_orders WHERE user_id=? AND status='paid' AND payment_id<>? AND FIND_IN_SET(?,bundle_courses)>0 LIMIT 1");
        mysqli_stmt_bind_param($other, 'isi', $uid, $gatewayPayment, $bundleCid);
        mysqli_stmt_execute($other);
        $hasOtherBundle = mysqli_num_rows(mysqli_stmt_get_result($other)) > 0;
        if (!ly_has_paid_for_course($uid, $bundleCid) && !$hasOtherBundle) $ok = ly_revoke_course_access($uid, $bundleCid);
    }

    $ok ? mysqli_commit($db) : mysqli_rollback($db);
}
