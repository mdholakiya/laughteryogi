<?php
// Admin: create and list live-class marketing pages (paid or free).
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_require_admin();
$csrf = ly_admin_csrf();
$err = '';
$msg = '';

$waError = '';
$waValue = null;
$waNotice = (string)($_SESSION['wa_notice'] ?? '');
unset($_SESSION['wa_notice']);

// WhatsApp group link card (form=whatsapp) - separate from creating a live page.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'whatsapp') {
    if (!ly_csrf_valid('admin_csrf', $_POST['csrf_token'] ?? '')) { http_response_code(403); exit('Security check failed. Please refresh and try again.'); }
    [$waError, $waValue] = ly_admin_save_whatsapp_group('live-marketing');
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ly_csrf_valid('admin_csrf', $_POST['csrf_token'] ?? '')) $err = 'Security check failed.';
    $title = trim($_POST['title'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $mode = ($_POST['booking_mode'] ?? 'paid') === 'free' ? 'free' : 'paid';
    $price = max(0, (float)($_POST['price'] ?? 0));
    $offer = max(0, (float)($_POST['offer_price'] ?? 0));
    $mins = max(0, (int)($_POST['offer_minutes'] ?? 0));
    $session = trim(str_replace('T', ' ', $_POST['session_starts_at'] ?? ''));
    $join = trim($_POST['join_url'] ?? '');

    if (!$title || !$desc) $err = 'Title aur description bharna zaroori hai.';
    elseif (!$session || strtotime($session) === false || strtotime($session) <= time()) $err = 'Live class ki future date aur time chunein.';
    elseif (!filter_var($join, FILTER_VALIDATE_URL) || stripos($join, 'https://') !== 0) $err = 'Poora private Google Meet/Zoom HTTPS link dalein.';
    elseif ($mode === 'paid' && $price < 1) $err = 'Paid live booking ke liye price kam se kam ₹1 rakhein.';
    elseif ($mode === 'paid' && $offer > 0 && ($mins < 1 || $offer >= $price)) $err = 'Offer price normal price se kam rakhein aur offer minutes bharein.';

    // Benefit cards: any number; empty cards are skipped.
    $benefits = [];
    $uploaded = [];
    $unused = [];
    if (!$err) $benefits = ly_marketing_collect_benefits([], $err, $uploaded, $unused);
    $video = $err ? '' : ly_marketing_upload_video($err);

    if (!$err && $video) {
        if ($mode === 'free') { $price = 0; $offer = 0; $mins = 0; }
        $saved = ly_save_marketing_page([
            'slug' => ly_marketing_slug($_POST['slug'] ?? $title), 'title' => $title, 'description' => $desc, 'video_path' => $video,
            'course_id' => null, 'page_type' => 'live', 'base_price' => $price, 'offer_price' => $offer, 'offer_minutes' => $mins,
            'session_starts_at' => $session, 'join_url' => $join, 'booking_mode' => $mode,
            'benefits_heading' => trim($_POST['benefits_heading'] ?? 'Everything you need to begin.'),
            'benefits_subheading' => trim($_POST['benefits_subheading'] ?? ''),
            'benefits_json' => json_encode($benefits, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
        if ($saved) $msg = 'Live marketing page created successfully.';
        else { $err = 'Page save failed. URL slug alag rakhein.'; ly_delete_marketing_file($video); }
    }
    if ($err) foreach ($uploaded as $file) ly_delete_marketing_file($file);
}

ly_render('admin/live-marketing', ['csrf' => $csrf, 'msg' => $msg, 'err' => $err, 'pages' => ly_marketing_pages('live'),
    'waNotice' => $waNotice, 'waError' => $waError, 'waValue' => $waValue ?? ly_whatsapp_group_link(), 'waLink' => ly_whatsapp_group_link()], null);
