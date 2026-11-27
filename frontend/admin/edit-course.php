
<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Course</title>

<link rel="stylesheet" href="<?= ly_asset('css/admin.css') ?>">

</head>

<body>

<?php ly_partial('layouts/admin/sidebar'); ?>

<div class="main">

<header class="topbar"><div><span class="eyebrow">Courses</span><h1>Edit course</h1></div><a class="btn btn-primary" href="manage-courses">← Back to courses</a></header>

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
<input type="number" min="1" max="1000000" step="0.01" name="price" required value="<?= htmlspecialchars($course['price_inr'] ?? $course['price'] ?? 0); ?>" required>
</div>

<div class="form-group"><label>Original price (INR ₹, optional)</label><input type="number" min="1" max="1000000" step="0.01" name="original_price" value="<?= htmlspecialchars((string)($course['original_price'] ?? '')) ?>"><small>Shown crossed out next to the fees with a “% OFF” badge. Must be more than the fees. Leave empty for no discount.</small></div>

<div class="form-group"><label>Category (optional)</label><input type="text" name="category" maxlength="60" list="courseCategories" autocomplete="off" value="<?= htmlspecialchars((string)($course['category'] ?? '')) ?>"><datalist id="courseCategories"><?php foreach ($categories as $cat): ?><option value="<?= htmlspecialchars($cat) ?>"><?php endforeach; ?></datalist><small>Used for the filter buttons on the Programs page, e.g. Beginners, Corporate, Seniors.</small></div>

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

<?php $isActive = in_array((string)$course['status'], ['Active', 'active', 'published'], true); ?><option value="Active" <?= $isActive ? "selected" : ""; ?>>Active</option>

<option value="Inactive" <?= $isActive ? "" : "selected"; ?>>Inactive</option>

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
