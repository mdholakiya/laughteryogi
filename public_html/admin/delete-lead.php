<?php
session_start();if(!isset($_SESSION['admin'])){header('Location:login.php');exit;}
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Method not allowed');}
if(empty($_SESSION['admin_csrf'])||!hash_equals($_SESSION['admin_csrf'],(string)($_POST['csrf_token']??''))){http_response_code(403);exit('Security check failed');}
require '../config.php';$id=(int)($_POST['id']??0);if($id>0){$delete=mysqli_prepare($conn,'DELETE FROM contact_leads WHERE id=?');mysqli_stmt_bind_param($delete,'i',$id);mysqli_stmt_execute($delete);}header('Location:contacts.php');exit;
