<?php
session_start();
require 'config.php';
require_once 'includes/razorpay.php';
require_once 'includes/payment-claim.php';
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Invalid payment request.'); }

$paymentId=trim((string)($_POST['razorpay_payment_id']??''));
$returnedOrderId=trim((string)($_POST['razorpay_order_id']??''));
$signature=trim((string)($_POST['razorpay_signature']??''));
if(!preg_match('/^pay_[A-Za-z0-9]+$/',$paymentId)||!preg_match('/^order_[A-Za-z0-9]+$/',$returnedOrderId)||$signature===''){http_response_code(400);exit('Incomplete payment response.');}

ly_razorpay_bootstrap($conn);
$orderQuery=mysqli_prepare($conn,'SELECT * FROM razorpay_orders WHERE razorpay_order_id=? LIMIT 1');
mysqli_stmt_bind_param($orderQuery,'s',$returnedOrderId);mysqli_stmt_execute($orderQuery);
$order=mysqli_fetch_assoc(mysqli_stmt_get_result($orderQuery));
if(!$order||($order['status']??'')!=='created'||!ly_razorpay_verify_signature((string)$order['razorpay_order_id'],$paymentId,$signature)){http_response_code(400);exit('Payment verification failed. Course access was not granted.');}

try{$payment=ly_razorpay_request('GET','/payments/'.rawurlencode($paymentId));}catch(Throwable $error){http_response_code(502);exit('Payment status could not be confirmed. Please contact support with your payment ID.');}
$valid=($payment['status']??'')==='captured'&&hash_equals((string)$order['razorpay_order_id'],(string)($payment['order_id']??''))&&(int)($payment['amount']??0)===(int)$order['amount_paise']&&strtoupper((string)($payment['currency']??''))==='INR';
if(!$valid){http_response_code(409);exit('Payment is not captured yet. Course access was not granted.');}

$claimToken=bin2hex(random_bytes(32));$rowId=(int)$order['id'];
$verified=mysqli_prepare($conn,"UPDATE razorpay_orders SET status='verified',payment_id=?,claim_token=?,paid_at=NOW(),user_id=NULL WHERE id=? AND status='created'");
mysqli_stmt_bind_param($verified,'ssi',$paymentId,$claimToken,$rowId);
if(!mysqli_stmt_execute($verified)||mysqli_stmt_affected_rows($verified)!==1){http_response_code(500);exit('Payment was verified but could not be saved. Please contact support with your payment ID.');}
$_SESSION['verified_payment']=array('order_id'=>$returnedOrderId,'claim_token'=>$claimToken);

$uid=(int)($_SESSION['student']??0);
if($uid>0&&ly_claim_verified_payment($conn,$uid)){header('Location: student/dashboard.php?purchase=success');exit;}
header('Location: student/login.php?payment=success');
exit;
