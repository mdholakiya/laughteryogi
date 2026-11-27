<?php
// Admin: edit a course or live marketing page.
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_require_admin();
$csrf = ly_admin_csrf();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$page = ly_find_marketing_page($id);
if (!$page) { http_response_code(404); exit('Page not found'); }
$err = '';
$benefits = json_decode((string)($page['benefits_json'] ?? ''), true);
if (!is_array($benefits)) $benefits = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ly_csrf_valid('admin_csrf', $_POST['csrf_token'] ?? '')) $err = 'Security check failed.';
    $type = ($_POST['page_type'] ?? '') === 'live' ? 'live' : 'course';
    $mode = ($_POST['booking_mode'] ?? 'paid') === 'free' ? 'free' : 'paid';
    $title = trim($_POST['title'] ?? '');
    $slug = ly_marketing_slug($_POST['slug'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $cid = (int)($_POST['course_id'] ?? 0);
    $price = max(0, (float)($_POST['price'] ?? 0));
    $offer = max(0, (float)($_POST['offer_price'] ?? 0));
    $mins = max(0, (int)($_POST['offer_minutes'] ?? 0));
    $session = trim(str_replace('T', ' ', $_POST['session_starts_at'] ?? ''));
    $join = trim($_POST['join_url'] ?? '');
    $video = $page['video_path'];
    $newVideo = '';
    $newBenefits = [];
    $uploaded = [];
    $oldDelete = [];

    if (!$title || !$desc || !$slug || ($type === 'course' && !$cid)) $err = 'Please fill all required fields.';
    elseif ($type === 'live' && (!$session || !filter_var($join, FILTER_VALIDATE_URL) || stripos($join, 'https://') !== 0)) $err = 'Live session needs date/time and a secure HTTPS joining link.';
    elseif ($type === 'live' && $mode === 'paid' && $price < 1) $err = 'Paid live session needs a price of at least ₹1.';

    // Benefit cards: keep, edit, remove or add cards; each photo can be kept, removed or replaced.
    if (!$err) $newBenefits = ly_marketing_collect_benefits($benefits, $err, $uploaded, $oldDelete);
    if (!$err && !empty($_FILES['video']) && (int)$_FILES['video']['error'] !== UPLOAD_ERR_NO_FILE) {
        $newVideo = ly_marketing_upload_video($err);
        if ($newVideo) $video = $newVideo;
    }

    if (!$err) {
        if ($type === 'live' && $mode === 'free') { $price = 0; $offer = 0; $mins = 0; }
        $saved = ly_save_marketing_page([
            'slug' => $slug, 'title' => $title, 'description' => $desc, 'video_path' => $video,
            'course_id' => $cid ?: null, 'page_type' => $type, 'base_price' => $price, 'offer_price' => $offer, 'offer_minutes' => $mins,
            'session_starts_at' => $type === 'live' ? $session : null, 'join_url' => $type === 'live' ? $join : null, 'booking_mode' => $mode,
            'benefits_heading' => trim($_POST['benefits_heading'] ?? ''), 'benefits_subheading' => trim($_POST['benefits_subheading'] ?? ''),
            'benefits_json' => json_encode($newBenefits, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ], $id);
        if ($saved) {
            if ($newVideo && !empty($page['video_path'])) $oldDelete[] = $page['video_path'];
            foreach ($oldDelete as $file) ly_delete_marketing_file($file);
            ly_redirect($type === 'live' ? 'live-marketing' : 'marketing');
        }
        $err = 'Save failed.';
    }
    if ($err) {
        if ($newVideo) ly_delete_marketing_file($newVideo);
        foreach ($uploaded as $file) ly_delete_marketing_file($file);
    }
}

ly_render('admin/edit-marketing', ['csrf' => $csrf, 'id' => $id, 'page' => $page, 'err' => $err, 'benefits' => $benefits, 'courses' => ly_course_options()], null);
