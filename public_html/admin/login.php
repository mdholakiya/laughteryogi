<?php
if(session_status()!==PHP_SESSION_ACTIVE){session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']),'samesite'=>'Lax']);session_start();}
if(!empty($_SESSION['admin'])){header('Location:dashboard.php');exit;}
require '../config.php';
if(empty($_SESSION['admin_login_csrf']))$_SESSION['admin_login_csrf']=bin2hex(random_bytes(32));
$csrf=$_SESSION['admin_login_csrf'];$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $now=time();$attempts=$_SESSION['admin_login_attempts']??[];$attempts=array_values(array_filter($attempts,fn($time)=>$now-(int)$time<900));
 if(count($attempts)>=5)$error='Too many login attempts. Please wait 15 minutes and try again.';
 elseif(!hash_equals($csrf,(string)($_POST['csrf_token']??'')))$error='Security check failed. Refresh the page and try again.';
 else{
  $email=filter_var(trim($_POST['email']??''),FILTER_VALIDATE_EMAIL);$password=(string)($_POST['password']??'');$admin=null;
  if($email){$hasAdmins=mysqli_query($conn,"SHOW TABLES LIKE 'admins'");
   if($hasAdmins&&mysqli_num_rows($hasAdmins)){$stmt=mysqli_prepare($conn,'SELECT id,password_hash FROM admins WHERE email=? LIMIT 1');mysqli_stmt_bind_param($stmt,'s',$email);mysqli_stmt_execute($stmt);$admin=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));$hash=(string)($admin['password_hash']??'');}
   else{$stmt=mysqli_prepare($conn,"SELECT id,password FROM users WHERE email=? AND role='admin' LIMIT 1");mysqli_stmt_bind_param($stmt,'s',$email);mysqli_stmt_execute($stmt);$admin=mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));$hash=(string)($admin['password']??'');}
  }
  if($admin&&!empty($hash)&&password_verify($password,$hash)){session_regenerate_id(true);$_SESSION['admin']=(int)$admin['id'];unset($_SESSION['admin_login_attempts'],$_SESSION['admin_login_csrf']);header('Location:dashboard.php');exit;}
  $attempts[]=$now;$_SESSION['admin_login_attempts']=$attempts;$error='Email or password is incorrect.';
 }
}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin Login | Laughter Yogi</title><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="css/admin.css"></head><body class="admin-login"><form class="login-card" method="post"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf)?>"><a class="admin-brand" href="../index.php"><img src="../images/Logo.png" alt="Laughter Yogi"><span>Laughter<br>Yogi</span></a><span class="eyebrow">Private admin area</span><h1>Welcome back.</h1><p>Manage your joyful website from one place.</p><?php if($error):?><p class="login-error"><?=htmlspecialchars($error)?></p><?php endif;?><label>Email address<input type="email" name="email" autocomplete="username" required></label><label>Password<input type="password" name="password" autocomplete="current-password" required></label><button class="btn btn-primary">Log in →</button></form></body></html>
