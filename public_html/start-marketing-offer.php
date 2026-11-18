<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo json_encode(['ok'=>false,'message'=>'Method not allowed']);exit;}
require 'config.php';
$id=(int)($_POST['marketing_id']??0);
$stmt=mysqli_prepare($conn,'SELECT offer_price,offer_minutes FROM marketing_pages WHERE id=? LIMIT 1');
mysqli_stmt_bind_param($stmt,'i',$id); mysqli_stmt_execute($stmt); $row=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$price=(float)($row['offer_price']??0); $minutes=(int)($row['offer_minutes']??0);
if(!$row||$price<=0||$minutes<1){http_response_code(400);echo json_encode(['ok'=>false,'message'=>'Offer is not configured']);exit;}
$expires=time()+min($minutes,1440)*60;
$_SESSION['marketing_offers'][$id]=['expires'=>$expires,'price'=>$price];
echo json_encode(['ok'=>true,'expires'=>$expires,'price'=>$price]);
