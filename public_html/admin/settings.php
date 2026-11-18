<?php
session_start();
if(!isset($_SESSION['admin'])){header('Location:login.php');exit;}
require '../config.php';
if(empty($_SESSION['admin_csrf']))$_SESSION['admin_csrf']=bin2hex(random_bytes(32));
$csrf=$_SESSION['admin_csrf'];
$keys=['event_starts_at','event_title','event_details','event_enabled'];
$defaults=['event_starts_at'=>'','event_title'=>'Free Online Laughter Yoga Workshop','event_details'=>'8:00 AM IST · Live on Zoom · Beginner-friendly','event_enabled'=>'0'];
$notice='';$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($csrf,(string)($_POST['csrf_token']??''))){http_response_code(403);$error='Security check failed. Page refresh करके फिर कोशिश करें।';}
 else{
  $starts=trim(str_replace('T',' ',$_POST['event_starts_at']??''));$title=trim($_POST['event_title']??'');$details=trim($_POST['event_details']??'');$enabled=isset($_POST['event_enabled'])?'1':'0';
  $validDate=$starts!==''&&DateTime::createFromFormat('Y-m-d H:i',$starts)!==false;
  if($enabled==='1'&&(!$validDate||!$title||!$details))$error='Event दिखाने के लिए सही future date/time, title और details भरें।';
  elseif($enabled==='1'&&strtotime($starts)<=time())$error='Expired date save नहीं होगी। कृपया future event date चुनें।';
  else{
   $values=['event_starts_at'=>$starts,'event_title'=>$title,'event_details'=>$details,'event_enabled'=>$enabled];
   $save=mysqli_prepare($conn,'INSERT INTO site_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
   foreach($values as $key=>$value){mysqli_stmt_bind_param($save,'ss',$key,$value);mysqli_stmt_execute($save);}
   $notice='Homepage event updated successfully.';
  }
 }
}
foreach($keys as $key){$safe=mysqli_real_escape_string($conn,$key);$q=@mysqli_query($conn,"SELECT setting_value FROM site_settings WHERE setting_key='$safe' LIMIT 1");if($q&&mysqli_num_rows($q))$defaults[$key]=mysqli_fetch_assoc($q)['setting_value'];}
$dateValue=$defaults['event_starts_at']?date('Y-m-d\TH:i',strtotime($defaults['event_starts_at'])):'';
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Homepage Settings</title><link rel="stylesheet" href="css/admin.css"><style>.notice{padding:12px;border-radius:10px;background:#edf7ed;color:#287a38}.bad{background:#fff0ed;color:#a53a27}.switch-row{display:flex;gap:10px;align-items:center;margin:18px 0}.switch-row input{width:auto}</style></head><body><?php include 'sidebar.php';?><main class="main"><header class="topbar"><div><span class="eyebrow">Homepage settings</span><h1>Next program</h1></div></header><section class="content"><form class="form-box" method="post"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf)?>"><h2>Calendar program</h2><?php if($notice):?><p class="notice"><?=htmlspecialchars($notice)?></p><?php endif;?><?php if($error):?><p class="notice bad"><?=htmlspecialchars($error)?></p><?php endif;?><label class="switch-row"><input type="checkbox" name="event_enabled" value="1"<?=$defaults['event_enabled']==='1'?' checked':''?>> Show this event on homepage</label><div class="form-group"><label>Event date and time (IST)</label><input type="datetime-local" name="event_starts_at" value="<?=htmlspecialchars($dateValue)?>"></div><div class="form-group"><label>Program title</label><input name="event_title" value="<?=htmlspecialchars($defaults['event_title'])?>"></div><div class="form-group"><label>Time and details</label><input name="event_details" value="<?=htmlspecialchars($defaults['event_details'])?>"></div><p><small>Event समाप्त होने के 6 घंटे बाद homepage से automatically hide हो जाएगा।</small></p><button class="btn btn-primary">Save changes</button></form></section></main></body></html>
