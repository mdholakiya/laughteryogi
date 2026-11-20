<?php
// Admin: create and list course marketing pages.
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_require_admin();
$csrf = ly_admin_csrf();
$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ly_csrf_valid('admin_csrf', $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        $err = 'Security check failed. Refresh and try again.';
    } else {
        $title = trim($_POST['title'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $cid = (int)($_POST['course_id'] ?? 0);
        $price = max(0, (float)($_POST['price'] ?? 0));
        $offer = max(0, (float)($_POST['offer_price'] ?? 0));
        $mins = max(0, (int)($_POST['offer_minutes'] ?? 0));

        if (!$title || !$desc || $cid < 1) $err = 'Title, description और connected course चुनना जरूरी है।';
        elseif ($price < 1) $err = 'Course marketing page के लिए price कम से कम ₹1 रखें।';
        elseif ($offer > 0 && ($mins < 1 || $offer >= $price)) $err = 'Offer price normal price से कम रखें और offer minutes भरें।';

        // Course pages always keep 4 benefit slots, even if empty.
        $benefits = [];
        $uploadedImages = [];
        if (!$err) for ($i = 1; $i <= 4; $i++) {
            $image = ly_marketing_upload_image('benefit_image_'.$i, $err);
            if ($image) $uploadedImages[] = $image;
            $benefits[] = ['title' => trim($_POST['benefit_title_'.$i] ?? ''), 'text' => trim($_POST['benefit_text_'.$i] ?? ''), 'image' => $image];
            if ($err) break;
        }
        $video = $err ? '' : ly_marketing_upload_video($err);

        if (!$err && $video) {
            $saved = ly_save_marketing_page([
                'slug' => ly_marketing_slug($_POST['slug'] ?? $title), 'title' => $title, 'description' => $desc, 'video_path' => $video,
                'course_id' => $cid, 'page_type' => 'course', 'base_price' => $price, 'offer_price' => $offer, 'offer_minutes' => $mins,
                'session_starts_at' => null, 'join_url' => null, 'booking_mode' => 'paid',
                'benefits_heading' => trim($_POST['benefits_heading'] ?? 'Everything you need to begin.'),
                'benefits_subheading' => trim($_POST['benefits_subheading'] ?? ''),
                'benefits_json' => json_encode($benefits, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
            if ($saved) $msg = 'Course marketing page created successfully.';
            else { $err = 'Page save failed. URL slug अलग रखें।'; ly_delete_marketing_file($video); }
        }
        if ($err) foreach ($uploadedImages as $image) ly_delete_marketing_file($image);
    }
}

$courses = [];
$q = @mysqli_query(ly_db(), 'SELECT id,title FROM courses ORDER BY id DESC');
if ($q) while ($row = mysqli_fetch_assoc($q)) $courses[] = $row;

ly_render('admin/marketing', ['csrf' => $csrf, 'msg' => $msg, 'err' => $err, 'courses' => $courses, 'pages' => ly_marketing_pages('course')], null);
