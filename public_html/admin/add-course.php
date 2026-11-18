<?php
mysqli_report(MYSQLI_REPORT_OFF);
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

include("../config.php");
if(empty($_SESSION['admin_csrf']))$_SESSION['admin_csrf']=bin2hex(random_bytes(32));
$csrf=$_SESSION['admin_csrf'];

$message = "";
if($_SERVER['REQUEST_METHOD']==='POST'&&!hash_equals($csrf,(string)($_POST['csrf_token']??''))){http_response_code(403);$message='Security check failed. Refresh and try again.';}

if(isset($_POST['save_course'])&&$message===''){

$title = mysqli_real_escape_string($conn,$_POST['title']);

$slug = strtolower(trim($title));
$slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
$slug = trim($slug, '-');


$description = mysqli_real_escape_string($conn,$_POST['description']);
$price = mysqli_real_escape_string($conn,$_POST['price']);
$video_url = '';
$preview_offer_price = max(0, (float)($_POST['preview_offer_price'] ?? 0));
$preview_offer_minutes = max(1, (int)($_POST['preview_offer_minutes'] ?? 10));
$status = mysqli_real_escape_string($conn,$_POST['status']);

$imageName = "";
$uploadDir = __DIR__ . '/../uploads/course';
if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0755, true); }

if(!empty($_FILES['thumbnail']['name']) && ($_FILES['thumbnail']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK){

    $check = @getimagesize($_FILES['thumbnail']['tmp_name']);
    if($check !== false && is_uploaded_file($_FILES['thumbnail']['tmp_name'])){
        $ext = strtolower(pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION));
        if(!in_array($ext, ['jpg','jpeg','png','webp','gif'], true)) $ext='jpg';
        $imageName = time().'_'.substr(md5(uniqid('', true)),0,6).'.'.$ext;
        if(!move_uploaded_file($_FILES['thumbnail']['tmp_name'], $uploadDir.'/'.$imageName)) $imageName='';
    } else { $message = "Invalid Image File."; }
} elseif (!empty($_FILES['thumbnail']['name'])) {
    $message = 'Image upload failed. Please use a JPG/PNG under your hosting upload limit.';

}

$previewDir = __DIR__ . '/../uploads/course-preview';
if (!is_dir($previewDir)) { @mkdir($previewDir, 0755, true); }
if (!empty($_FILES['preview_video']['name']) && ($_FILES['preview_video']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
    $previewExt = strtolower(pathinfo($_FILES['preview_video']['name'], PATHINFO_EXTENSION));
    if ($previewExt === 'mp4' && is_uploaded_file($_FILES['preview_video']['tmp_name'])) {
        $previewName = time() . '_' . substr(md5(uniqid('', true)), 0, 8) . '.mp4';
        if (move_uploaded_file($_FILES['preview_video']['tmp_name'], $previewDir . '/' . $previewName)) {
            $video_url = mysqli_real_escape_string($conn, 'course-preview/' . $previewName);
        } else { $message = 'Preview video upload failed.'; }
    } else { $message = 'Please upload preview video in MP4 format only.'; }
} else {
    $message = 'Please select a 2-minute MP4 preview video.';
}


$hasInr = false; $hasVideo = false; $hasPreviewOffer = false; $hasPreviewMinutes = false; $cols = @mysqli_query($conn,'SHOW COLUMNS FROM courses');
if($cols){ while($col=mysqli_fetch_assoc($cols)){ if($col['Field']==='price_inr')$hasInr=true; if($col['Field']==='video_url')$hasVideo=true; if($col['Field']==='preview_offer_price')$hasPreviewOffer=true; if($col['Field']==='preview_offer_minutes')$hasPreviewMinutes=true; } }
if(!$hasPreviewOffer || !$hasPreviewMinutes) $message = 'Please run database/preview-offer.sql in phpMyAdmin first.';
$priceColumn = $hasInr ? 'price_inr' : 'price'; $statusValue = $hasInr ? ($status==='Active'?'published':'draft') : $status;
$videoPart = $hasVideo ? ",video_url" : ''; $videoValue = $hasVideo ? ",'$video_url'" : '';
$offerPart = $hasPreviewOffer ? ',preview_offer_price' : ''; $offerValue = $hasPreviewOffer ? ",'$preview_offer_price'" : '';
$minutesPart = $hasPreviewMinutes ? ',preview_offer_minutes' : ''; $minutesValue = $hasPreviewMinutes ? ",'$preview_offer_minutes'" : '';
$sql = "INSERT INTO courses(title,slug,description,$priceColumn$videoPart$offerPart$minutesPart,thumbnail,status) VALUES('$title','$slug','$description','$price'$videoValue$offerValue$minutesValue,'$imageName','$statusValue')";

if($message === '' && mysqli_query($conn,$sql)){

$message = "✅ Course Added Successfully.";

}elseif($message === ''){

$message = 'Database error: '.mysqli_error($conn);

}

}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Add Course</title>

<link rel="stylesheet" href="css/admin.css">

</head>

<body>

<?php include("sidebar.php"); ?>

<div class="main">

<div class="topbar">

<h2>Add Course</h2>

<div class="admin-name">

Laughter Yogi Admin

</div>

</div>

<div class="content">

<?php

if($message!=""){

echo "<div style='background:#d4edda;padding:15px;border-radius:8px;margin-bottom:20px;'>$message</div>";

}

?>

<div class="form-box">

<form method="POST" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf)?>">

<div class="form-group">
<label>Course Title</label>
<input type="text" name="title" required>
</div>

<div class="form-group">
<label>Fees (INR ₹)</label>
<input type="number" step="0.01" name="price" required>
</div>

<div class="form-group"><label>2-minute course preview (MP4)</label><input type="file" name="preview_video" accept="video/mp4,.mp4" required><small>Upload an MP4 up to 2 minutes. It opens when visitors click the course thumbnail.</small></div>

<div class="form-group"><label>Offer price after preview (INR ₹)</label><input type="number" name="preview_offer_price" min="1" step="0.01" required><small>This price appears only after the preview video finishes.</small></div>

<div class="form-group"><label>Offer countdown (minutes)</label><input type="number" name="preview_offer_minutes" min="1" max="1440" value="10" required><small>The countdown starts when the preview video ends.</small></div>

<div class="form-group">
<label>Description</label>
<textarea name="description" rows="6" required></textarea>
</div>

<div class="form-group">
<label>Course Thumbnail</label>
<input type="file" name="thumbnail" accept="image/*" required>
</div>

<div class="form-group">
<label>Status</label>
<select name="status">
<option value="Active">Active</option>
<option value="Inactive">Inactive</option>
</select>
</div>

<button type="submit" name="save_course" class="btn btn-green">
💾 Save Course
</button>

</form>

</div>

</div>

</div>

</body>

</html>
