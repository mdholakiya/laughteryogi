<?php
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location:contact.php');exit;}
require 'config.php';require_once 'includes/email-automation.php';
$ajax=isset($_SERVER['HTTP_X_REQUESTED_WITH'])||isset($_POST['ajax']);
$respond=function(bool $ok,string $message,int $status=200,array $extra=[])use($ajax){if($ajax){http_response_code($status);header('Content-Type:application/json; charset=utf-8');echo json_encode(array_merge(['ok'=>$ok,'message'=>$message],$extra));exit;}header('Location:contact.php?'.($ok?'success=1':'error=mail'));exit;};
$token=(string)($_POST['form_token']??'');
if(empty($_SESSION['public_form_token'])||!hash_equals($_SESSION['public_form_token'],$token))$respond(false,'Your form session expired. Refresh the page and try again.',403);
if(trim((string)($_POST['website_url']??''))!=='')$respond(true,'Thank you.');
$now=time();if(!empty($_SESSION['last_public_form_at'])&&$now-(int)$_SESSION['last_public_form_at']<8)$respond(false,'Please wait a few seconds before submitting again.',429);$_SESSION['last_public_form_at']=$now;
$name=trim($_POST['name']??'Website visitor');$email=filter_var(trim($_POST['email']??''),FILTER_VALIDATE_EMAIL);$phone=trim($_POST['phone']??'');$subject=trim($_POST['subject']??'Website enquiry');$message=trim($_POST['message']??'');$isNewsletter=stripos($subject,'newsletter')!==false;
if(!$email)$respond(false,'Please enter a valid email address.',422);
if(strlen($name)>120||strlen($phone)>40||strlen($subject)>150||strlen($message)>5000)$respond(false,'Submitted information is too long.',422);
$lead=mysqli_prepare($conn,'INSERT INTO contact_leads(name,email,phone,subject,message) VALUES(?,?,?,?,?)');
if(!$lead)$respond(false,'Your request could not be saved. Please try again.',500);
mysqli_stmt_bind_param($lead,'sssss',$name,$email,$phone,$subject,$message);
if(!mysqli_stmt_execute($lead))$respond(false,'Your request could not be saved. Please try again.',500);
$leadId=(int)mysqli_insert_id($conn);
$adminContent='<p><strong>Name:</strong> '.htmlspecialchars($name).'<br><strong>Email:</strong> '.htmlspecialchars($email).'<br><strong>Phone:</strong> '.htmlspecialchars($phone?:'Not provided').'<br><strong>Interest:</strong> '.htmlspecialchars($subject).'</p>';
if($message!=='')$adminContent.='<p><strong>Message:</strong><br>'.nl2br(htmlspecialchars($message)).'</p>';
$adminHtml=ly_email_template($isNewsletter?'New newsletter subscriber':'New website enquiry',$name.' submitted a website form.',$adminContent,'View contact leads','https://laughteryogi.in/admin/contacts.php');
$adminSent=ly_send_email(LY_ADMIN_EMAIL,($isNewsletter?'New newsletter subscriber':'New website enquiry').' - '.$name,$adminHtml,$email);
if($isNewsletter){$visitorHtml=ly_email_template('You are on the joyful list','Hello '.$name.', thank you for subscribing.','<p>We will send thoughtful updates about laughter yoga, upcoming sessions and new learning programs.</p>','Explore Laughter Yogi','https://laughteryogi.in');$visitorSent=ly_send_email($email,'Welcome to the Laughter Yogi community',$visitorHtml);}
else{$visitorHtml=ly_email_template('We received your message','Hello '.$name.', thank you for connecting with us.','<p>Your enquiry is safely received. Our team will review it and connect with you soon.</p><p><strong>Your interest:</strong> '.htmlspecialchars($subject).'</p>','Explore our programs','https://laughteryogi.in/course.php');$visitorSent=ly_send_email($email,'Thank you for connecting - Laughter Yogi',$visitorHtml);}
if(!$adminSent||!$visitorSent)$respond(false,'Your form was saved, but confirmation email could not be sent. Our team can still see your request.',502,['lead_saved'=>true,'lead_id'=>$leadId]);
$respond(true,$isNewsletter?'Subscription confirmed. Please check your email.':'Message received. Please check your confirmation email.',200,['mail_sent'=>true,'lead_id'=>$leadId]);
