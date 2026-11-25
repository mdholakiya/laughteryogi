<?php
// Content of the public course sales page (course-detail.php).
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_require_admin();

$id = (int)($_GET['id'] ?? 0);
if ($id < 1) ly_redirect('manage-courses');
$course = ly_find_course($id);
if (!$course) die('Course not found');

$csrf = ly_csrf('course_page_csrf');
$notice = '';
$noticeClass = 'notice';
$imagesOf = function (array $page): array {
    $images = json_decode((string)($page['includes_images'] ?? ''), true);
    return is_array($images) ? $images : [];
};
$p = ly_course_page_content($id);
$savedImages = $imagesOf($p);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ly_csrf_valid('course_page_csrf', $_POST['csrf_token'] ?? '')) {
        $notice = 'Security check failed.';
        $noticeClass = 'notice error';
    } else {
        $oldImages = $savedImages;
        if (!empty($_POST['remove_include_images'])) $savedImages = [];

        // New "includes" photos replace the current set (JPG/PNG/WEBP, max 5 MB each).
        $uploaded = [];
        $files = $_FILES['includes_images'] ?? [];
        if (!empty($files['name']) && is_array($files['name'])) {
            $mimeExtensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            foreach ($files['name'] as $key => $originalName) {
                if ($originalName === '' || ($files['error'][$key] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
                $tmp = $files['tmp_name'][$key] ?? '';
                $imageInfo = $tmp && is_uploaded_file($tmp) ? @getimagesize($tmp) : false;
                $mime = $imageInfo['mime'] ?? '';
                if (!$imageInfo || !isset($mimeExtensions[$mime]) || (int)($files['size'][$key] ?? 0) > 5 * 1024 * 1024) continue;
                $filename = 'include-'.$id.'-'.bin2hex(random_bytes(7)).'.'.$mimeExtensions[$mime];
                if (@move_uploaded_file($tmp, ly_upload_dir('course-includes').'/'.$filename)) $uploaded[] = $filename;
            }
            if ($uploaded) $savedImages = $uploaded;
        }

        // Same limits as the database columns.
        $tooLong = mb_strlen(trim((string)($_POST['instructor'] ?? ''))) > 120 || mb_strlen(trim((string)($_POST['duration_text'] ?? ''))) > 80;
        $faq = trim((string)($_POST['faq'] ?? ''));
        $faqError = ly_faq_error($faq);
        $saved = !$tooLong && $faqError === '' && ly_save_course_page($id, [
            'faq' => $faq,
            'instructor' => trim((string)($_POST['instructor'] ?? '')),
            'duration_text' => trim((string)($_POST['duration_text'] ?? '')),
            'about_text' => trim((string)($_POST['about_text'] ?? '')),
            'practice_points' => trim((string)($_POST['practice_points'] ?? '')),
            'curriculum' => trim((string)($_POST['curriculum'] ?? '')),
            'includes_text' => trim((string)($_POST['includes_text'] ?? '')),
            'includes_images' => json_encode(array_values($savedImages)),
        ]);
        $notice = $saved ? 'Course page saved successfully.' : ($tooLong ? 'Instructor (max 120) or duration (max 80) is too long.' : ($faqError ?: 'Save failed.'));
        if (!$saved) $noticeClass = 'notice error';
        // On success remove replaced photos; on failure remove what this request uploaded.
        foreach ($saved ? array_diff($oldImages, $savedImages) : $uploaded as $file) ly_delete_upload('course-includes', $file);

        $p = ly_course_page_content($id);
        $savedImages = $imagesOf($p);
        // Not saved: keep what the admin typed so nothing has to be re-entered.
        if (!$saved) foreach (['instructor', 'duration_text', 'about_text', 'practice_points', 'curriculum', 'includes_text', 'faq'] as $field) $p[$field] = (string)($_POST[$field] ?? '');
    }
}

ly_render('admin/course-page', [
    'id' => $id,
    'course' => $course,
    'csrf' => $csrf,
    'notice' => $notice,
    'noticeClass' => $noticeClass,
    'p' => $p,
    'savedImages' => $savedImages,
], null);
