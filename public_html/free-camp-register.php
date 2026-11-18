<?php
require_once 'config.php';
require_once 'includes/email-automation.php';
header('Content-Type: application/json; charset=utf-8');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo json_encode(['ok'=>false,'message'=>'Method not allowed.']);exit;}
$name=trim((string)($_POST['name']??''));$email=filter_var(trim((string)($_POST['email']??'')),FILTER_VALIDATE_EMAIL);$phone=trim((string)($_POST['phone']??''));$eventName=trim((string)($_POST['event_name']??'Sunday Free Camp'));
if($name===''||!$email||$phone===''){http_response_code(422);echo json_encode(['ok'=>false,'message'=>'Please enter your name, valid email and phone number.']);exit;}
if(strlen($name)>120||strlen($phone)>30||strlen($eventName)>180){http_response_code(422);echo json_encode(['ok'=>false,'message'=>'Submitted information is too long.']);exit;}
if($eventName==='')$eventName='Sunday Free Camp';$subject='Event Registration - '.$eventName;$message='Registered from the homepage event form.';
$stmt=mysqli_prepare($conn,'INSERT INTO contact_leads(name,email,phone,subject,message) VALUES(?,?,?,?,?)');
if(!$stmt){http_response_code(500);echo json_encode(['ok'=>false,'message'=>'Registration could not be saved.']);exit;}
mysqli_stmt_bind_param($stmt,'sssss',$name,$email,$phone,$subject,$message);
if(!mysqli_stmt_execute($stmt)){http_response_code(500);echo json_encode(['ok'=>false,'message'=>'Registration could not be saved.']);exit;}
$safeEvent=htmlspecialchars($eventName,ENT_QUOTES,'UTF-8');$visitor=ly_email_template('Thank you for registration','Hello '.$name.', your seat request is registered.','<p>We are happy to have you with us.</p><p><strong>Event:</strong> '.$safeEvent.'</p><p>Our team will email the reminder and joining details before the session.</p>','Visit Laughter Yogi','https://laughteryogi.in');
$visitorSent=ly_send_email($email,'Thank you for registration - '.$eventName,$visitor);
$admin=ly_email_template('New event registration',$name.' registered from the homepage.','<p><strong>Event:</strong> '.$safeEvent.'<br><strong>Name:</strong> '.htmlspecialchars($name,ENT_QUOTES,'UTF-8').'<br><strong>Email:</strong> '.htmlspecialchars($email,ENT_QUOTES,'UTF-8').'<br><strong>Phone:</strong> '.htmlspecialchars($phone,ENT_QUOTES,'UTF-8').'</p>','Open leads','https://laughteryogi.in/admin/contacts.php');
ly_send_email(LY_ADMIN_EMAIL,'New registration - '.$eventName.' - '.$name,$admin,$email);
echo json_encode(['ok'=>true,'message'=>$visitorSent?'Thank you for registration. Please check your email.':'Registration saved. Confirmation email may take a few minutes.']);
