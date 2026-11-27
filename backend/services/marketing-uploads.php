<?php
// Uploads for marketing pages: one video plus one optional photo per benefit card.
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

// Benefit cards from the admin forms: benefit_title_N, benefit_text_N, benefit_image_N (any number of cards, N = 1, 2, 3...).
function ly_marketing_benefit_indexes(): array {
    $found = [];
    foreach (array_merge(array_keys($_POST), array_keys($_FILES)) as $key) {
        if (preg_match('/^benefit_(?:title|text|image)_([1-9]\d{0,2})$/', (string)$key, $m)) $found[(int)$m[1]] = true;
    }
    $indexes = array_keys($found);
    sort($indexes);
    return $indexes;
}

// Reads every submitted benefit card. Empty cards are skipped.
// $old = cards already saved (edit page), card N = $old[N-1]. New photos go to $uploaded (deleted again if saving fails);
// replaced/removed photos go to $oldDelete (deleted only after a successful save).
function ly_marketing_collect_benefits(array $old, &$error, array &$uploaded, array &$oldDelete): array {
    $cards = [];
    $seen = [];
    foreach (ly_marketing_benefit_indexes() as $i) {
        $seen[$i] = true;
        $image = (string)($old[$i - 1]['image'] ?? '');
        if ($image !== '' && !empty($_POST['remove_benefit_image_'.$i])) { $oldDelete[] = $image; $image = ''; }
        $fresh = ly_marketing_upload_image('benefit_image_'.$i, $error);
        if ($fresh) { if ($image !== '') $oldDelete[] = $image; $image = $fresh; $uploaded[] = $fresh; }
        if ($error) return [];
        $title = trim((string)($_POST['benefit_title_'.$i] ?? ''));
        $text = trim((string)($_POST['benefit_text_'.$i] ?? ''));
        if ($title !== '' || $text !== '' || $image !== '') $cards[] = ['title' => $title, 'text' => $text, 'image' => $image];
    }
    // Cards removed on the edit page: delete their old photos after saving.
    foreach ($old as $n => $card) {
        if (!isset($seen[$n + 1]) && !empty($card['image'])) $oldDelete[] = (string)$card['image'];
    }
    return $cards;
}
