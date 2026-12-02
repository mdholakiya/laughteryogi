
<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Add Course</title>

<link rel="stylesheet" href="<?= ly_asset('css/admin.css') ?>">

</head>

<body>

<?php ly_partial('layouts/admin/sidebar'); ?>

<div class="main">

<header class="topbar"><div><span class="eyebrow">Courses</span><h1>Add a course</h1></div><a class="btn btn-primary" href="manage-courses">← Back to courses</a></header>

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
<input type="number" min="1" max="1000000" step="0.01" name="price" required>
</div>

<div class="form-group"><label>Original price (INR ₹, optional)</label><input type="number" min="1" max="1000000" step="0.01" name="original_price"><small>Shown crossed out next to the fees with a “% OFF” badge. Must be more than the fees. Leave empty for no discount.</small></div>

<div class="form-group"><label>Category (optional)</label><input type="text" name="category" maxlength="60" list="courseCategories" autocomplete="off"><datalist id="courseCategories"><?php foreach ($categories as $cat): ?><option value="<?= htmlspecialchars($cat) ?>"><?php endforeach; ?></datalist><small>Used for the filter buttons on the Programs page, e.g. Beginners, Corporate, Seniors.</small></div>

<div class="form-group"><label>2-minute course preview (MP4, optional)</label><input type="file" name="preview_video" accept="video/mp4,.mp4"><small>Optional. Without a preview video, the course page shows the thumbnail and no preview offer runs. You can add one later in Edit course.</small></div>

<div class="form-group"><label>Offer price after preview (INR ₹, optional)</label><input type="number" name="preview_offer_price" min="0" step="0.01" placeholder="Leave empty for no offer"><small>If set, this lower price appears after a visitor watches the whole preview video. Must be less than the fees. Leave empty for no offer.</small></div>

<div class="form-group"><label>Offer countdown (minutes)</label><input type="number" name="preview_offer_minutes" min="1" max="1440" value="10"><small>The countdown starts when the preview video ends.</small></div>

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
