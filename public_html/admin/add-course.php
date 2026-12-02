<?php
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_require_admin();
$csrf = ly_admin_csrf();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !ly_csrf_valid('admin_csrf', $_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    $message = 'Security check failed. Refresh and try again.';
}

if (isset($_POST['save_course']) && $message === '') {
    $saved = false;
    // Thumbnail (required): must be a real image.
    $thumbnail = '';
    $image = $_FILES['thumbnail'] ?? [];
    if (!empty($image['name']) && ($image['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        if (@getimagesize($image['tmp_name']) !== false && is_uploaded_file($image['tmp_name'])) {
            $ext = strtolower(pathinfo($image['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) $ext = 'jpg';
            $thumbnail = time().'_'.substr(md5(uniqid('', true)), 0, 6).'.'.$ext;
            if (!move_uploaded_file($image['tmp_name'], ly_upload_dir('course').'/'.$thumbnail)) $thumbnail = '';
        } else {
            $message = 'Thumbnail must be a JPG, PNG, WebP or GIF image.';
        }
    } elseif (!empty($image['name'])) {
        $message = 'Image upload failed. Please use a JPG/PNG under your hosting upload limit.';
    }

    // Preview video (optional): MP4 only. Checked only if the thumbnail was fine, so its error is not hidden.
    $videoUrl = '';
    $video = $_FILES['preview_video'] ?? [];
    if ($message === '' && !empty($video['name'])) {
        if (($video['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $message = 'Preview video upload failed. It may be bigger than your hosting upload limit.';
        } elseif (strtolower(pathinfo($video['name'], PATHINFO_EXTENSION)) === 'mp4' && is_uploaded_file($video['tmp_name'])) {
            $previewName = time().'_'.substr(md5(uniqid('', true)), 0, 8).'.mp4';
            if (move_uploaded_file($video['tmp_name'], ly_upload_dir('course-preview').'/'.$previewName)) $videoUrl = 'course-preview/'.$previewName;
            else $message = 'Preview video upload failed. Please try again.';
        } else {
            $message = 'Preview video must be an MP4 file.';
        }
    }

    // Title and price are checked here too, not only in the browser.
    $priceInput = trim((string)($_POST['price'] ?? ''));
    if ($message === '' && trim((string)($_POST['title'] ?? '')) === '') $message = 'Please enter a course title.';
    elseif ($message === '' && (!is_numeric($priceInput) || (float)$priceInput < 1 || (float)$priceInput > 1000000)) $message = 'Please enter a valid price (₹1 or more).';
    // Optional: original price (shown crossed out with "% OFF") and category (filter chips).
    $originalPrice = trim((string)($_POST['original_price'] ?? ''));
    $category = trim((string)($_POST['category'] ?? ''));
    if ($message === '') $message = ly_course_extra_error($originalPrice, $priceInput, $category);
    $offerInput = trim((string)($_POST['preview_offer_price'] ?? ''));
    $minutesInput = trim((string)($_POST['preview_offer_minutes'] ?? ''));
    if ($message === '') $message = ly_preview_offer_error($offerInput, $priceInput);

    if ($message === '') {
        $saved = ly_create_course([
            'title' => (string)$_POST['title'],
            'description' => (string)$_POST['description'],
            'price' => (string)$_POST['price'],
            'original_price' => $originalPrice,
            'category' => $category,
            'video_url' => $videoUrl,
            'preview_offer_price' => $offerInput === '' ? 0 : max(0, (float)$offerInput),
            'preview_offer_minutes' => $minutesInput === '' ? 10 : min(1440, max(1, (int)$minutesInput)),
            'thumbnail' => $thumbnail,
            'status' => (string)$_POST['status'],
        ]);
        $message = $saved ? '✅ Course Added Successfully.' : 'Database error: '.mysqli_error(ly_db());
    }
    // Not saved: remove the files this request uploaded, so they do not pile up on the server.
    if (!$saved) {
        if ($thumbnail !== '') ly_delete_upload('course', $thumbnail);
        if ($videoUrl !== '') ly_delete_upload('course-preview', $videoUrl);
    }
}

ly_render('admin/add-course', ['csrf' => $csrf, 'message' => $message, 'categories' => ly_course_categories(true)], null);
