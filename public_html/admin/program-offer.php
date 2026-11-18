<?php
session_start();
if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; }
require '../config.php';
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);
if (empty($_SESSION['admin_csrf'])) $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['admin_csrf'];
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS site_settings(setting_key VARCHAR(120) PRIMARY KEY,setting_value TEXT NULL)");
$keys = array('program_offer_enabled','program_offer_title','program_offer_price','program_offer_minutes','program_offer_course_ids');
$values = array('program_offer_enabled'=>'0','program_offer_title'=>'Special 3 Course Bundle','program_offer_price'=>'','program_offer_minutes'=>'15','program_offer_course_ids'=>'');
$notice='';$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!hash_equals($csrf,(string)($_POST['csrf_token']??''))) $error='Security check failed.';
    else {
        $selected=array_values(array_unique(array_filter(array_map('intval',(array)($_POST['course_ids']??array())))));
        $enabled=isset($_POST['enabled'])?'1':'0';$title=trim((string)($_POST['title']??''));$price=(float)($_POST['price']??0);$minutes=(int)($_POST['minutes']??0);
        if ($enabled==='1' && count($selected)!==3) $error='Please select exactly 3 courses.';
        elseif ($enabled==='1' && ($title==='' || $price<1 || $minutes<1 || $minutes>1440)) $error='Enter a valid title, price and countdown time.';
        else {
            $saveValues=array('program_offer_enabled'=>$enabled,'program_offer_title'=>$title,'program_offer_price'=>(string)$price,'program_offer_minutes'=>(string)$minutes,'program_offer_course_ids'=>implode(',',$selected));
            $stmt=mysqli_prepare($conn,'INSERT INTO site_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
            foreach($saveValues as $key=>$value){mysqli_stmt_bind_param($stmt,'ss',$key,$value);mysqli_stmt_execute($stmt);}
            $notice='Program video offer saved successfully.';
        }
    }
}
foreach($keys as $key){$safe=mysqli_real_escape_string($conn,$key);$q=mysqli_query($conn,"SELECT setting_value FROM site_settings WHERE setting_key='$safe' LIMIT 1");if($q&&mysqli_num_rows($q))$values[$key]=(string)mysqli_fetch_assoc($q)['setting_value'];}
$selectedIds=array_values(array_filter(array_map('intval',explode(',',$values['program_offer_course_ids']))));
$courseColumns=mysqli_query($conn,'SHOW COLUMNS FROM courses');$hasPriceInr=false;$hasPrice=false;if($courseColumns)while($column=mysqli_fetch_assoc($courseColumns)){if($column['Field']==='price_inr')$hasPriceInr=true;if($column['Field']==='price')$hasPrice=true;}
$priceExpression=$hasPriceInr?'price_inr':($hasPrice?'price':'0');
$courses=mysqli_query($conn,"SELECT id,title,$priceExpression AS price FROM courses WHERE status IN('published','Active','active') ORDER BY title");
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Program Video Offer</title><link rel="stylesheet" href="css/admin.css"><style>.notice{padding:12px;border-radius:10px;background:#e8f4df;color:#287a43}.bad{background:#ffe7e1;color:#a53a27}.course-choice{display:flex;align-items:center;gap:10px;padding:12px;margin:8px 0;border:1px solid #eadfd2;border-radius:12px}.course-choice input{width:auto}.course-choice span{margin-left:auto;color:#70452d;font-weight:700}.switch-row{display:flex;align-items:center;gap:10px;margin:15px 0}.switch-row input{width:auto}</style></head><body><?php include'sidebar.php';?><main class="main"><header class="topbar"><div><span class="eyebrow">Programs page</span><h1>Video bundle offer</h1></div></header><section class="content"><form class="form-box" method="post"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf)?>"><?php if($notice):?><p class="notice"><?=htmlspecialchars($notice)?></p><?php endif;?><?php if($error):?><p class="notice bad"><?=htmlspecialchars($error)?></p><?php endif;?><label class="switch-row"><input type="checkbox" name="enabled" value="1"<?=$values['program_offer_enabled']==='1'?' checked':''?>> Enable offer after main program video</label><div class="form-group"><label>Offer heading</label><input name="title" value="<?=htmlspecialchars($values['program_offer_title'])?>" required></div><div class="form-group"><label>Bundle offer price (INR ₹)</label><input type="number" name="price" min="1" step="0.01" value="<?=htmlspecialchars($values['program_offer_price'])?>" required></div><div class="form-group"><label>Countdown minutes</label><input type="number" name="minutes" min="1" max="1440" value="<?=htmlspecialchars($values['program_offer_minutes'])?>" required></div><div class="form-group"><label>Select exactly 3 courses</label><?php if($courses)while($course=mysqli_fetch_assoc($courses)):?><label class="course-choice"><input type="checkbox" name="course_ids[]" value="<?=$course['id']?>"<?=in_array((int)$course['id'],$selectedIds,true)?' checked':''?>><b><?=htmlspecialchars($course['title'])?></b><span>₹<?=number_format((float)$course['price'])?></span></label><?php endwhile;?></div><button class="btn btn-primary" type="submit">Save bundle offer →</button></form></section></main><script>document.querySelectorAll('input[name="course_ids[]"]').forEach(function(box){box.addEventListener('change',function(){var checked=document.querySelectorAll('input[name="course_ids[]"]:checked');if(checked.length>3){box.checked=false;alert('Only 3 courses can be selected.');}})});</script></body></html>
