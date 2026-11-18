<?php
session_start();
if(empty($_SESSION['admin'])){header('Location:login.php');exit;}
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Method not allowed');}
$token=(string)($_POST['csrf_token']??'');
if(empty($_SESSION['admin_csrf'])||!hash_equals($_SESSION['admin_csrf'],$token)){http_response_code(403);exit('Security check failed');}
require '../config.php'; if(function_exists('mysqli_report'))mysqli_report(MYSQLI_REPORT_OFF);
$id=(int)($_POST['id']??0);
$find=mysqli_prepare($conn,'SELECT user_id,course_id,purchase_type,gateway_payment_id FROM payments WHERE id=? LIMIT 1'); mysqli_stmt_bind_param($find,'i',$id); mysqli_stmt_execute($find); $row=mysqli_fetch_assoc(mysqli_stmt_get_result($find));
if($row){
 $uid=(int)$row['user_id'];$cid=(int)$row['course_id'];$purchaseType=(string)($row['purchase_type']??'course');$gatewayPayment=(string)($row['gateway_payment_id']??'');$bundleIds=array();
 if($purchaseType==='bundle'&&$gatewayPayment!==''){$bundleQuery=mysqli_prepare($conn,'SELECT bundle_courses FROM razorpay_orders WHERE payment_id=? AND user_id=? LIMIT 1');mysqli_stmt_bind_param($bundleQuery,'si',$gatewayPayment,$uid);mysqli_stmt_execute($bundleQuery);$bundleRow=mysqli_fetch_assoc(mysqli_stmt_get_result($bundleQuery));$bundleIds=array_values(array_unique(array_filter(array_map('intval',explode(',',(string)($bundleRow['bundle_courses']??''))))));}
 mysqli_begin_transaction($conn);
 $delete=mysqli_prepare($conn,'DELETE FROM payments WHERE id=?');mysqli_stmt_bind_param($delete,'i',$id);$ok=mysqli_stmt_execute($delete)&&mysqli_stmt_affected_rows($delete)===1;
 $remaining=false;if($cid>0){$remaining=mysqli_prepare($conn,"SELECT id FROM payments WHERE user_id=? AND course_id=? AND status='paid' LIMIT 1");mysqli_stmt_bind_param($remaining,'ii',$uid,$cid);mysqli_stmt_execute($remaining);$remaining=mysqli_stmt_get_result($remaining);}
 if($ok&&$cid>0&&(!$remaining||mysqli_num_rows($remaining)===0)){
  $progress=mysqli_prepare($conn,'DELETE lp FROM lesson_progress lp JOIN lessons l ON l.id=lp.lesson_id WHERE lp.user_id=? AND l.course_id=?');mysqli_stmt_bind_param($progress,'ii',$uid,$cid);$ok=mysqli_stmt_execute($progress);
  $exists=mysqli_query($conn,"SHOW TABLES LIKE 'course_completions'");if($ok&&$exists&&mysqli_num_rows($exists)){$complete=mysqli_prepare($conn,'DELETE FROM course_completions WHERE user_id=? AND course_id=?');mysqli_stmt_bind_param($complete,'ii',$uid,$cid);$ok=mysqli_stmt_execute($complete);}
  if($ok){$enroll=mysqli_prepare($conn,'DELETE FROM enrollments WHERE user_id=? AND course_id=?');mysqli_stmt_bind_param($enroll,'ii',$uid,$cid);$ok=mysqli_stmt_execute($enroll);}
 }
 if($ok&&$purchaseType==='bundle')foreach($bundleIds as $bundleCid){
  $direct=mysqli_prepare($conn,"SELECT id FROM payments WHERE user_id=? AND course_id=? AND status='paid' LIMIT 1");mysqli_stmt_bind_param($direct,'ii',$uid,$bundleCid);mysqli_stmt_execute($direct);$hasDirect=mysqli_num_rows(mysqli_stmt_get_result($direct))>0;
  $other=mysqli_prepare($conn,"SELECT id FROM razorpay_orders WHERE user_id=? AND status='paid' AND payment_id<>? AND FIND_IN_SET(?,bundle_courses)>0 LIMIT 1");mysqli_stmt_bind_param($other,'isi',$uid,$gatewayPayment,$bundleCid);mysqli_stmt_execute($other);$hasBundle=mysqli_num_rows(mysqli_stmt_get_result($other))>0;
  if(!$hasDirect&&!$hasBundle){$progress=mysqli_prepare($conn,'DELETE lp FROM lesson_progress lp JOIN lessons l ON l.id=lp.lesson_id WHERE lp.user_id=? AND l.course_id=?');mysqli_stmt_bind_param($progress,'ii',$uid,$bundleCid);$ok=mysqli_stmt_execute($progress);$exists=mysqli_query($conn,"SHOW TABLES LIKE 'course_completions'");if($ok&&$exists&&mysqli_num_rows($exists)){$complete=mysqli_prepare($conn,'DELETE FROM course_completions WHERE user_id=? AND course_id=?');mysqli_stmt_bind_param($complete,'ii',$uid,$bundleCid);$ok=mysqli_stmt_execute($complete);}if($ok){$enroll=mysqli_prepare($conn,'DELETE FROM enrollments WHERE user_id=? AND course_id=?');mysqli_stmt_bind_param($enroll,'ii',$uid,$bundleCid);$ok=mysqli_stmt_execute($enroll);}}
 }
 if($ok)mysqli_commit($conn);else mysqli_rollback($conn);
}
header('Location:payments.php');exit;
