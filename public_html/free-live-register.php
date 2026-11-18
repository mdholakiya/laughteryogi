<?php
ob_start();
header('Content-Type: application/json; charset=utf-8');
function live_json($status, $ok, $message) {
    if (ob_get_length()) ob_clean();
    http_response_code($status);
    echo json_encode(array('ok'=>$ok,'message'=>$message));
    exit;
}
register_shutdown_function(function(){
    $error=error_get_last();
    if($error && in_array($error['type'],array(E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR),true)){
        if(ob_get_length())ob_clean();
        http_response_code(500);
        echo json_encode(array('ok'=>false,'message'=>'Registration server error. Please contact support.'));
    }
});
if($_SERVER['REQUEST_METHOD']!=='POST')live_json(405,false,'Method not allowed.');
require_once 'config.php';
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);
require_once 'includes/email-automation.php';
$id=(int)(isset($_POST['marketing_id'])?$_POST['marketing_id']:0);
$name=trim((string)(isset($_POST['name'])?$_POST['name']:''));
$email=filter_var(trim((string)(isset($_POST['email'])?$_POST['email']:'')),FILTER_VALIDATE_EMAIL);
$phone=trim((string)(isset($_POST['phone'])?$_POST['phone']:''));
if($id<1||$name===''||!$email||$phone==='')live_json(422,false,'Please enter your name, valid email and phone number.');
if(strlen($name)>120||strlen($phone)>30)live_json(422,false,'Submitted information is too long.');
$find=mysqli_prepare($conn,"SELECT title,session_starts_at FROM marketing_pages WHERE id=? AND page_type='live' AND booking_mode='free' LIMIT 1");
if(!$find)live_json(500,false,'Live booking setup is incomplete. Open and save this page once from Admin.');
mysqli_stmt_bind_param($find,'i',$id);
if(!mysqli_stmt_execute($find))live_json(500,false,'Live class could not be checked.');
$result=mysqli_stmt_get_result($find);$page=$result?mysqli_fetch_assoc($result):null;
if(!$page)live_json(404,false,'Free live class is not available.');
$subject='Live Class - '.$page['title'];
$when=!empty($page['session_starts_at'])?date('d M Y, h:i A',strtotime($page['session_starts_at'])).' IST':'To be announced';
$message='Free live class registration. Session: '.$when.' | Marketing page ID: '.$id;
$save=mysqli_prepare($conn,'INSERT INTO contact_leads(name,email,phone,subject,message) VALUES(?,?,?,?,?)');
if(!$save)live_json(500,false,'Contact Leads database is not ready.');
mysqli_stmt_bind_param($save,'sssss',$name,$email,$phone,$subject,$message);
if(!mysqli_stmt_execute($save))live_json(500,false,'Registration could not be saved.');
$safeTitle=htmlspecialchars($page['title'],ENT_QUOTES,'UTF-8');
$visitor=ly_email_template('Your free live-class seat is reserved','Hello '.$name.', thank you for registering.','<p><strong>Live class:</strong> '.$safeTitle.'<br><strong>Session:</strong> '.htmlspecialchars($when,ENT_QUOTES,'UTF-8').'</p><p>We will email the private joining details before the session.</p>','Visit Laughter Yogi','https://laughteryogi.in');
$sent=ly_send_email($email,'Free live class registration - '.$page['title'],$visitor);
$admin=ly_email_template('New free live-class registration',$name.' reserved a free seat.','<p><strong>Class:</strong> '.$safeTitle.'<br><strong>Session:</strong> '.htmlspecialchars($when,ENT_QUOTES,'UTF-8').'<br><strong>Email:</strong> '.htmlspecialchars($email,ENT_QUOTES,'UTF-8').'<br><strong>Phone:</strong> '.htmlspecialchars($phone,ENT_QUOTES,'UTF-8').'</p>','Open Live Class leads','https://laughteryogi.in/admin/contacts.php');
ly_send_email(LY_ADMIN_EMAIL,'New live class lead - '.$page['title'],$admin,$email);
live_json(200,true,$sent?'Seat reserved. Please check your email.':'Seat reserved. Confirmation email may take a few minutes.');
