<?php
require_once __DIR__.'/razorpay.php';
require_once __DIR__.'/email-automation.php';

function ly_claim_verified_payment(mysqli $db, int $userId): bool {
    $pending = $_SESSION['verified_payment'] ?? null;
    if (!is_array($pending) || $userId < 1) return false;
    $orderId = (string)($pending['order_id'] ?? '');
    $claimToken = (string)($pending['claim_token'] ?? '');
    if (!preg_match('/^order_[A-Za-z0-9]+$/', $orderId) || !preg_match('/^[a-f0-9]{64}$/', $claimToken)) return false;
    ly_razorpay_bootstrap($db);
    $query = mysqli_prepare($db, "SELECT * FROM razorpay_orders WHERE razorpay_order_id=? AND claim_token=? AND status='verified' AND user_id IS NULL LIMIT 1");
    mysqli_stmt_bind_param($query, 'ss', $orderId, $claimToken); mysqli_stmt_execute($query);
    $order = mysqli_fetch_assoc(mysqli_stmt_get_result($query)); if (!$order) return false;
    $courseId=(int)($order['course_id']??0); $marketingId=(int)($order['marketing_page_id']??0); $purchaseType=(string)($order['purchase_type']??'course');
    $bundleIds=$purchaseType==='bundle'?array_values(array_unique(array_filter(array_map('intval',explode(',',(string)($order['bundle_courses']??'')))))):array();
    $paymentId=(string)($order['payment_id']??''); $amount=((int)$order['amount_paise'])/100; $rowId=(int)$order['id']; $snapshotTitle=(string)($order['title']??'Laughter Yogi Program');
    mysqli_begin_transaction($db);
    $assign=mysqli_prepare($db,"UPDATE razorpay_orders SET user_id=?,status='paid',claim_token=NULL WHERE id=? AND status='verified' AND user_id IS NULL AND claim_token=?");
    mysqli_stmt_bind_param($assign,'iis',$userId,$rowId,$claimToken); $ok=mysqli_stmt_execute($assign)&&mysqli_stmt_affected_rows($assign)===1;
    if($ok&&$purchaseType==='course'&&$courseId>0){$enroll=mysqli_prepare($db,'INSERT IGNORE INTO enrollments(user_id,course_id) VALUES(?,?)');mysqli_stmt_bind_param($enroll,'ii',$userId,$courseId);$ok=mysqli_stmt_execute($enroll);}
    if($ok&&$purchaseType==='bundle'&&count($bundleIds)===3){$enroll=mysqli_prepare($db,'INSERT IGNORE INTO enrollments(user_id,course_id) VALUES(?,?)');foreach($bundleIds as $bundleCourseId){mysqli_stmt_bind_param($enroll,'ii',$userId,$bundleCourseId);if(!mysqli_stmt_execute($enroll)){$ok=false;break;}}}
    elseif($ok&&$purchaseType==='bundle')$ok=false;
    if($ok){$gateway='razorpay';$currency='INR';$status='paid';$courseValue=$courseId>0?$courseId:null;$marketingValue=$marketingId>0?$marketingId:null;$save=mysqli_prepare($db,'INSERT INTO payments(user_id,course_id,marketing_page_id,purchase_type,snapshot_title,gateway,gateway_payment_id,amount,currency,status) VALUES(?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE user_id=VALUES(user_id),status=VALUES(status),amount=VALUES(amount),purchase_type=VALUES(purchase_type),snapshot_title=VALUES(snapshot_title)');mysqli_stmt_bind_param($save,'iiissssdss',$userId,$courseValue,$marketingValue,$purchaseType,$snapshotTitle,$gateway,$paymentId,$amount,$currency,$status);$ok=mysqli_stmt_execute($save);}
    if($ok)mysqli_commit($db);else mysqli_rollback($db); if(!$ok)return false;
    unset($_SESSION['verified_payment']);
    if($purchaseType==='bundle')unset($_SESSION['program_bundle_offer']);
    if($purchaseType==='course'&&$courseId>0)ly_send_purchase_emails($db,$userId,$courseId,$paymentId,$amount);
    elseif($purchaseType==='bundle')ly_send_bundle_purchase_emails($db,$userId,$bundleIds,$paymentId,$amount);
    else ly_send_marketing_purchase_emails($db,$userId,$marketingId,$paymentId,$amount);
    return true;
}
