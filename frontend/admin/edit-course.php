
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

<form method="POST" enctype="multipart/form-data" data-save-when-changed>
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

<?php $previewFile = basename((string)($course['video_url'] ?? '')); $hasPreview = $previewFile !== '' && is_file(LY_PUBLIC_DIR.'/uploads/course-preview/'.$previewFile); ?>
<div class="form-group"><label>Current course preview</label><?php if ($hasPreview): ?><div class="media-current"><video src="../uploads/course-preview/<?= htmlspecialchars($previewFile) ?>" controls preload="metadata" width="240"></video><button class="btn btn-danger" type="submit" form="removePreviewForm">Remove preview</button></div><?php else: ?><p class="media-none">No preview video. The course page shows the thumbnail instead.</p><?php endif; ?></div>

<div class="form-group"><label>Change 2-minute course preview (MP4)</label><input type="file" name="preview_video" accept="video/mp4,.mp4"><small>Optional: upload a new MP4 to replace the current preview.</small></div>

<?php $offerVal = (float)($course['preview_offer_price'] ?? 0); ?>
<div class="form-group"><label>Offer price after preview (INR ₹, optional)</label><input type="number" name="preview_offer_price" min="0" step="0.01" placeholder="Leave empty for no offer" value="<?= $offerVal > 0 ? htmlspecialchars((string)$course['preview_offer_price']) : '' ?>"><small>If set, this lower price appears after a visitor watches the whole preview video. Must be less than the fees. Leave empty for no offer.</small></div>

<div class="form-group"><label>Offer countdown (minutes)</label><input type="number" name="preview_offer_minutes" min="1" max="1440" placeholder="10" value="<?= htmlspecialchars((string)($course['preview_offer_minutes'] ?? 10)) ?>"><small>Only used when an offer price is set. Empty = 10 minutes.</small></div>

<div class="form-group">
<label>Description</label>
<textarea name="description" rows="6"><?= htmlspecialchars($course['description']); ?></textarea>
</div>

<div class="form-group">
<label>Current Thumbnail</label><br><br>

<?php $thumbFile = basename((string)($course['thumbnail'] ?? '')); if ($thumbFile !== ''): ?><div class="media-current"><img src="../uploads/course/<?= htmlspecialchars($thumbFile); ?>" onerror="this.onerror=null;this.src='../images/dip.jpeg'" width="180" alt="Current thumbnail"><button class="btn btn-danger" type="submit" form="removeThumbForm">Remove thumbnail</button></div><?php else: ?><p class="media-none">No thumbnail. The website shows a default photo until you upload one.</p><?php endif; ?>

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
<!-- Remove buttons above submit these (forms cannot be nested). -->
<form id="removeThumbForm" method="post" hidden data-confirm="The current thumbnail will be deleted. The website will show a default photo until you upload a new one." data-confirm-title="Remove thumbnail?" data-confirm-ok="Yes, remove"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf)?>"><input type="hidden" name="remove_media" value="thumbnail"></form>
<form id="removePreviewForm" method="post" hidden data-confirm="The current preview video will be deleted. The course page will show the thumbnail instead, and the preview offer will not run." data-confirm-title="Remove preview video?" data-confirm-ok="Yes, remove"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf)?>"><input type="hidden" name="remove_media" value="preview"></form>
<style>.media-current{display:flex;align-items:center;gap:16px;flex-wrap:wrap}.media-current img,.media-current video{border-radius:10px;max-width:100%;background:#000}.media-none{margin:6px 0 0;color:var(--ink-soft)}</style>

</div>

</div>

</div>

</body>

</html>
