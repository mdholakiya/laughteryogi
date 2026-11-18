<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD']!=='POST') { http_response_code(405); echo json_encode(array('ok'=>false,'message'=>'Method not allowed.')); exit; }
require 'config.php';
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);
$wanted=array('program_offer_enabled','program_offer_title','program_offer_price','program_offer_minutes','program_offer_course_ids');$settings=array();
$q=mysqli_query($conn,"SELECT setting_key,setting_value FROM site_settings WHERE setting_key IN ('program_offer_enabled','program_offer_title','program_offer_price','program_offer_minutes','program_offer_course_ids')");
if($q)while($row=mysqli_fetch_assoc($q))$settings[$row['setting_key']]=$row['setting_value'];
$ids=array_values(array_unique(array_filter(array_map('intval',explode(',',(string)($settings['program_offer_course_ids']??''))))));$price=(float)($settings['program_offer_price']??0);$minutes=(int)($settings['program_offer_minutes']??0);
if(($settings['program_offer_enabled']??'0')!=='1'||count($ids)!==3||$price<1||$minutes<1){http_response_code(404);echo json_encode(array('ok'=>false,'message'=>'This offer is not available.'));exit;}
$idList=implode(',',$ids);$courses=array();$cq=mysqli_query($conn,"SELECT id,title FROM courses WHERE id IN ($idList) AND status IN('published','Active','active')");if($cq)while($course=mysqli_fetch_assoc($cq))$courses[(int)$course['id']]=$course['title'];
if(count($courses)!==3){http_response_code(409);echo json_encode(array('ok'=>false,'message'=>'One of the selected courses is unavailable.'));exit;}
$expires=time()+($minutes*60);$title=(string)($settings['program_offer_title']??'Special 3 Course Bundle');$_SESSION['program_bundle_offer']=array('course_ids'=>$ids,'price'=>$price,'expires'=>$expires,'title'=>$title);
echo json_encode(array('ok'=>true,'title'=>$title,'price'=>$price,'expires'=>$expires,'courses'=>array_values($courses)));
