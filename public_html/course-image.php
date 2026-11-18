<?php
// Safe thumbnail resolver: supports old database paths and new uploads.
$requested=basename((string)($_GET['file']??''));
$root=__DIR__;
$candidates=[];
if($requested!==''){$candidates[]=$root.'/uploads/course/'.$requested;$candidates[]=$root.'/admin/uploads/course/'.$requested;$candidates[]=$root.'/images/'.$requested;}
$candidates[]=$root.'/images/gallery2.jpg';$candidates[]=$root.'/images/dip.jpeg';$candidates[]=$root.'/images/Logo.png';
$file='';foreach($candidates as $candidate){if(is_file($candidate)){ $file=$candidate;break; }}
$mime='image/jpeg';$ext=strtolower(pathinfo($file,PATHINFO_EXTENSION));if($ext==='png')$mime='image/png';elseif($ext==='webp')$mime='image/webp';elseif($ext==='gif')$mime='image/gif';header('Content-Type: '.$mime);header('Cache-Control: public, max-age=3600');readfile($file);exit;
