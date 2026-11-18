<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

include("../config.php");
if(empty($_SESSION['admin_csrf']))$_SESSION['admin_csrf']=bin2hex(random_bytes(32));
$csrf=$_SESSION['admin_csrf'];

if(!isset($_GET['id'])){
    header("Location: manage-courses.php");
    exit;
}

$id = (int)$_GET['id'];

$result = mysqli_query($conn,"SELECT * FROM courses WHERE id=$id");

if(mysqli_num_rows($result)==0){
    die("Course Not Found");
}

$course = mysqli_fetch_assoc($result);
$oldThumbnail = basename((string)($course['thumbnail'] ?? ''));
$oldPreview = basename((string)($course['video_url'] ?? ''));

function delete_replaced_upload($directory, $filename) {
    $filename = basename((string)$filename);
    $base = realpath($directory);
    if (!$base || $filename === '') return;
    $target = realpath($base.DIRECTORY_SEPARATOR.$filename);
    if ($target && is_file($target) && strpos($target, $base.DIRECTORY_SEPARATOR) === 0) @unlink($target);
}

$message = "";
if($_SERVER['REQUEST_METHOD']==='POST'&&!hash_equals($csrf,(string)($_POST['csrf_token']??''))){http_response_code(403);$message='Security check failed. Refresh and try again.';}

if(isset($_POST['update_course'])&&$message===''){

$title = mysqli_real_escape_string($conn,$_POST['title']);
$description = mysqli_real_escape_string($conn,$_POST['description']);
$price = mysqli_real_escape_string($conn,$_POST['price']);
$video_url = (string)($course['video_url'] ?? '');
$preview_offer_price = max(0, (float)($_POST['preview_offer_price'] ?? 0));
$preview_offer_minutes = max(1, (int)($_POST['preview_offer_minutes'] ?? 10));
$status = mysqli_real_escape_string($conn,$_POST['status']);

$imageName = $course['thumbnail'];
$uploadDir = __DIR__ . '/../uploads/course';
if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0755, true); }

if(!empty($_FILES['thumbnail']['name'])){

$ext = strtolower(pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION));
if(!in_array($ext, ['jpg','jpeg','png','webp','gif'], true)) $ext='jpg';
$imageName = time().'_'.bin2hex(random_bytes(3)).'.'.$ext;
if(!move_uploaded_file($_FILES['thumbnail']['tmp_name'], $uploadDir.'/'.$imageName)) $imageName = $course['thumbnail'];

}

$previewDir = __DIR__ . '/../uploads/course-preview';
if (!is_dir($previewDir)) { @mkdir($previewDir, 0755, true); }
if (!empty($_FILES['preview_video']['name'])) {
    $previewExt = strtolower(pathinfo($_FILES['preview_video']['name'], PATHINFO_EXTENSION));
    if ($previewExt === 'mp4' && ($_FILES['preview_video']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && is_uploaded_file($_FILES['preview_video']['tmp_name'])) {
        $previewName = time() . '_' . substr(md5(uniqid('', true)), 0, 8) . '.mp4';
        if (move_uploaded_file($_FILES['preview_video']['tmp_name'], $previewDir . '/' . $previewName)) {
            $video_url = 'course-preview/' . $previewName;
        } else { $message = 'Preview video upload failed.'; }
    } else { $message = 'Please upload preview video in MP4 format only.'; }
}
$video_url = mysqli_real_escape_string($conn, $video_url);

$hasInr=false; $hasVideo=false; $hasPreviewOffer=false; $hasPreviewMinutes=false; $cols=@mysqli_query($conn,'SHOW COLUMNS FROM courses'); if($cols){while($col=mysqli_fetch_assoc($cols)){if($col['Field']==='price_inr')$hasInr=true;if($col['Field']==='video_url')$hasVideo=true;if($col['Field']==='preview_offer_price')$hasPreviewOffer=true;if($col['Field']==='preview_offer_minutes')$hasPreviewMinutes=true;}}
if(!$hasPreviewOffer || !$hasPreviewMinutes) $message = 'Please run database/preview-offer.sql in phpMyAdmin first.';
$priceColumn=$hasInr?'price_inr':'price'; $statusValue=$hasInr?($status==='Active'?'published':'draft'):$status; $videoSet=$hasVideo?",video_url='$video_url'":''; $offerSet=$hasPreviewOffer?",preview_offer_price='$preview_offer_price'":''; $minutesSet=$hasPreviewMinutes?",preview_offer_minutes='$preview_offer_minutes'":'';
$sql = "UPDATE courses SET title='$title',description='$description',$priceColumn='$price'$videoSet$offerSet$minutesSet,thumbnail='$imageName',status='$statusValue' WHERE id=$id";

if($message === '' && mysqli_query($conn,$sql)){

if($oldThumbnail !== '' && $oldThumbnail !== basename((string)$imageName)) delete_replaced_upload($uploadDir, $oldThumbnail);
if($oldPreview !== '' && $oldPreview !== basename((string)$video_url)) delete_replaced_upload($previewDir, $oldPreview);

header("Location: manage-courses.php");
exit;

}elseif($message === ''){

$message=mysqli_error($conn);

}

}
?>

<!DOCTYPE html>
<html>

<head>

<title>Edit Course</title>

<link rel="stylesheet" href="css/admin.css">

</head>

<body>

<?php include("sidebar.php"); ?>

<div class="main">

<div class="topbar">

<h2>Edit Course</h2>

<div class="admin-name">

Laughter Yogi Admin

</div>

</div>

<div class="content">

<?php

if($message!=""){
echo "<div class='form-box'>$message</div>";
}

?>

<div class="form-box">

<form method="POST" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf)?>">
    
    <div class="form-group">
<label>Course Title</label>
<input type="text" name="title" value="<?= htmlspecialchars($course['title']); ?>" required>
</div>

<div class="form-group">
<label>Fees (INR ₹)</label>
<input type="number" step="0.01" name="price" value="<?= htmlspecialchars($course['price_inr'] ?? $course['price'] ?? 0); ?>" required>
</div>

<div class="form-group"><label>Change 2-minute course preview (MP4)</label><input type="file" name="preview_video" accept="video/mp4,.mp4"><small>Optional: upload a new MP4 to replace the current preview.</small></div>

<div class="form-group"><label>Offer price after preview (INR ₹)</label><input type="number" name="preview_offer_price" min="1" step="0.01" value="<?= htmlspecialchars($course['preview_offer_price'] ?? '') ?>" required></div>

<div class="form-group"><label>Offer countdown (minutes)</label><input type="number" name="preview_offer_minutes" min="1" max="1440" value="<?= htmlspecialchars($course['preview_offer_minutes'] ?? 10) ?>" required></div>

<div class="form-group">
<label>Description</label>
<textarea name="description" rows="6"><?= htmlspecialchars($course['description']); ?></textarea>
</div>

<div class="form-group">
<label>Current Thumbnail</label><br><br>

<img src="../uploads/course/<?= htmlspecialchars(basename((string)($course['thumbnail'] ?? ''))); ?>" onerror="this.onerror=null;this.src='../images/gallery2.jpg'" width="180" style="border-radius:10px;">

</div>

<div class="form-group">
<label>Change Thumbnail (Optional)</label>
<input type="file" name="thumbnail">
</div>

<div class="form-group">
<label>Status</label>

<select name="status">

<option value="Active" <?= $course['status']=="Active"?"selected":""; ?>>Active</option>

<option value="Inactive" <?= $course['status']=="Inactive"?"selected":""; ?>>Inactive</option>

</select>

</div>

<button type="submit" name="update_course" class="btn btn-green">
💾 Update Course
</button>

</form>

</div>

</div>

</div>

</body>

</html>
