<?php
session_start();
if (empty($_SESSION['student'])) { header('Location: login.php'); exit; }
require '../config.php';
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);
$uid=(int)$_SESSION['student'];$lessonId=(int)($_GET['id']??0);
if($lessonId<1){http_response_code(404);exit('PDF not found.');}
$stmt=mysqli_prepare($conn,'SELECT l.title,l.pdf_file FROM lessons l JOIN enrollments e ON e.course_id=l.course_id AND e.user_id=? WHERE l.id=? LIMIT 1');
if(!$stmt){http_response_code(404);exit('PDF not found.');}
mysqli_stmt_bind_param($stmt,'ii',$uid,$lessonId);mysqli_stmt_execute($stmt);$lesson=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if(!$lesson||empty($lesson['pdf_file'])){http_response_code(404);exit('PDF not found.');}
$base=realpath('../uploads/lesson-pdfs');$filename=basename((string)$lesson['pdf_file']);$file=$base?realpath($base.DIRECTORY_SEPARATOR.$filename):false;
if(!$base||!$file||strpos($file,$base.DIRECTORY_SEPARATOR)!==0||!is_file($file)){http_response_code(404);exit('PDF not found.');}
$size=filesize($file);$start=0;$end=$size-1;$status=200;
if(!empty($_SERVER['HTTP_RANGE'])&&preg_match('/bytes=(\d*)-(\d*)/',$_SERVER['HTTP_RANGE'],$match)){
    if($match[1]!=='' )$start=(int)$match[1];
    if($match[2]!=='' )$end=min((int)$match[2],$size-1);
    if($match[1]===''&&$match[2]!==''){$length=min((int)$match[2],$size);$start=$size-$length;$end=$size-1;}
    if($start>$end||$start>=$size){header('Content-Range: bytes */'.$size);http_response_code(416);exit;}
    $status=206;
}
$displayName=preg_replace('/[^a-z0-9_-]+/i','-',(string)$lesson['title']);if($displayName==='')$displayName='lesson-notes';
http_response_code($status);header('Content-Type: application/pdf');header('Content-Disposition: inline; filename="'.$displayName.'.pdf"');header('Accept-Ranges: bytes');header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-cache, must-revalidate');
if($status===206)header('Content-Range: bytes '.$start.'-'.$end.'/'.$size);header('Content-Length: '.($end-$start+1));
$handle=fopen($file,'rb');fseek($handle,$start);$remaining=$end-$start+1;while($remaining>0&&!feof($handle)){ $chunk=fread($handle,min(8192,$remaining));if($chunk===false)break;echo $chunk;$remaining-=strlen($chunk);if(connection_aborted())break;}fclose($handle);exit;
