<?php
// Uploads for marketing pages: one video plus up to 4 benefit photos.
// Stored paths are relative to public_html, e.g. "uploads/marketing/m_123_ab.mp4".

function ly_marketing_slug($value) {
    $slug = trim(preg_replace('/-+/', '-', preg_replace('/[^a-z0-9]+/', '-', strtolower(trim((string)$value)))), '-');
    return $slug !== '' ? $slug : 'page-'.time();
}

// Returns the stored path, or '' (with $error set if something went wrong).
function ly_marketing_upload_image($field, &$error) {
    if (empty($_FILES[$field]) || (int)$_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return '';
    if ((int)$_FILES[$field]['error'] !== UPLOAD_ERR_OK) { $error = 'Photo upload nahi ho paya.'; return ''; }
    if ((int)$_FILES[$field]['size'] > 5 * 1024 * 1024) { $error = 'Har photo adhiktam 5 MB ki ho sakti hai.'; return ''; }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES[$field]['tmp_name']);
    if (!isset($allowed[$mime])) { $error = 'Photo JPG, PNG ya WebP me upload karein.'; return ''; }
    $name = 'benefit_'.time().'_'.bin2hex(random_bytes(6)).'.'.$allowed[$mime];
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], ly_upload_dir('marketing').'/'.$name)) { $error = 'Photo upload nahi ho paya.'; return ''; }
    return 'uploads/marketing/'.$name;
}

function ly_marketing_upload_video(&$error) {
    if (empty($_FILES['video']) || (int)$_FILES['video']['error'] !== UPLOAD_ERR_OK) { $error = 'MP4 या WebM video upload करना जरूरी है।'; return ''; }
    if ((int)$_FILES['video']['size'] > 100 * 1024 * 1024) { $error = 'Video अधिकतम 100 MB का हो सकता है।'; return ''; }
    $allowed = ['video/mp4' => 'mp4', 'video/webm' => 'webm'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['video']['tmp_name']);
    if (!isset($allowed[$mime])) { $error = 'केवल असली MP4 या WebM video upload करें।'; return ''; }
    $name = 'm_'.time().'_'.bin2hex(random_bytes(6)).'.'.$allowed[$mime];
    if (!move_uploaded_file($_FILES['video']['tmp_name'], ly_upload_dir('marketing').'/'.$name)) { $error = 'Video upload नहीं हो पाया।'; return ''; }
    return 'uploads/marketing/'.$name;
}

// Deletes a stored "uploads/marketing/..." path; anything outside that folder is ignored.
function ly_delete_marketing_file($path): void {
    ly_delete_upload('marketing', $path);
}
