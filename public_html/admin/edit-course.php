<?php
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_require_admin();
$csrf = ly_admin_csrf();

if (!isset($_GET['id'])) ly_redirect('manage-courses');
$id = (int)$_GET['id'];
$course = ly_find_course($id);
if (!$course) die("Course Not Found");

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !ly_csrf_valid('admin_csrf', $_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    $message = 'Security check failed. Refresh and try again.';
}

// Remove the current thumbnail or preview video (separate small forms with a confirm popup).
$removeWhat = (string)($_POST['remove_media'] ?? '');
if ($removeWhat !== '' && $message === '') {
    if (ly_remove_course_media($id, $removeWhat)) ly_redirect('edit-course?id='.$id.'&removed='.($removeWhat === 'thumbnail' ? 'thumbnail' : 'preview'));
    $message = 'Could not remove it. Please try again.';
}
if ($message === '' && isset($_GET['removed'])) $message = $_GET['removed'] === 'thumbnail' ? 'Thumbnail removed.' : 'Course preview video removed.';

if (isset($_POST['update_course']) && $message === '') {
    $newThumbnail = $newVideo = '';
    // Optional new thumbnail: must be a real image, same rule as add-course.
    $thumbnail = $course['thumbnail'];
    $image = $_FILES['thumbnail'] ?? [];
    if (!empty($image['name'])) {
        if (($image['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $message = 'Image upload failed. Please use a JPG/PNG under your hosting upload limit.';
        } elseif (@getimagesize($image['tmp_name']) === false || !is_uploaded_file($image['tmp_name'])) {
            $message = 'Invalid Image File.';
        } else {
            $ext = strtolower(pathinfo($image['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) $ext = 'jpg';
            $newName = time().'_'.bin2hex(random_bytes(3)).'.'.$ext;
            if (move_uploaded_file($image['tmp_name'], ly_upload_dir('course').'/'.$newName)) $thumbnail = $newThumbnail = $newName;
        }
    }

    // Optional new preview video (MP4 only).
    $videoUrl = (string)($course['video_url'] ?? '');
    $video = $_FILES['preview_video'] ?? [];
    if (!empty($video['name'])) {
        if (strtolower(pathinfo($video['name'], PATHINFO_EXTENSION)) === 'mp4' && ($video['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && is_uploaded_file($video['tmp_name'])) {
            $previewName = time().'_'.substr(md5(uniqid('', true)), 0, 8).'.mp4';
            if (move_uploaded_file($video['tmp_name'], ly_upload_dir('course-preview').'/'.$previewName)) $videoUrl = $newVideo = 'course-preview/'.$previewName;
            else $message = 'Preview video upload failed.';
        } else {
            $message = 'Please upload preview video in MP4 format only.';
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
        $saved = ly_update_course($id, [
            'title' => (string)$_POST['title'],
            'description' => (string)$_POST['description'],
            'price' => (string)$_POST['price'],
            'original_price' => $originalPrice,
            'category' => $category,
            'video_url' => $videoUrl,
            'preview_offer_price' => $offerInput === '' ? 0 : max(0, (float)$offerInput),
            'preview_offer_minutes' => $minutesInput === '' ? 10 : min(1440, max(1, (int)$minutesInput)),
            'thumbnail' => (string)$thumbnail,
            'status' => (string)$_POST['status'],
        ]);
        if ($saved) {
            // Remove files that were replaced.
            $oldThumbnail = basename((string)($course['thumbnail'] ?? ''));
            $oldPreview = basename((string)($course['video_url'] ?? ''));
            if ($oldThumbnail !== '' && $oldThumbnail !== basename((string)$thumbnail)) ly_delete_upload('course', $oldThumbnail);
            if ($oldPreview !== '' && $oldPreview !== basename($videoUrl)) ly_delete_upload('course-preview', $oldPreview);
            ly_redirect('manage-courses');
        }
        $message = mysqli_error(ly_db());
    }
    // Not saved: remove the files this request uploaded (the old ones stay in use).
    if ($newThumbnail !== '') ly_delete_upload('course', $newThumbnail);
    if ($newVideo !== '') ly_delete_upload('course-preview', $newVideo);
}

ly_render('admin/edit-course', ['csrf' => $csrf, 'message' => $message, 'course' => $course, 'categories' => ly_course_categories(true)], null);
