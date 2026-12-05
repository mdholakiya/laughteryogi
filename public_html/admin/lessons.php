<?php
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_require_admin();
$csrf = ly_admin_csrf();
$notice = '';
$error = '';
$uploadLimitMb = (int)floor(ly_server_upload_limit() / 1048576);

// A file bigger than the server allows makes PHP drop the whole form (no CSRF token either).
if (ly_post_too_large()) {
    $error = "This file is too big for the server (maximum $uploadLimitMb MB). Please make the video smaller or use a YouTube link.";
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && !ly_csrf_valid('admin_csrf', $_POST['csrf_token'] ?? '')) {
    http_response_code(403); exit('Security check failed.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    $action = (string)($_POST['action'] ?? 'add');
    $cid = (int)($_POST['course_id'] ?? 0);
    $title = trim((string)($_POST['title'] ?? ''));
    $url = trim((string)($_POST['video_url'] ?? ''));
    $position = max(1, (int)($_POST['position'] ?? 1));

    // Optional PDF: real PDF header, max 20 MB.
    $pdfName = '';
    $pdf = $_FILES['lesson_pdf'] ?? [];
    if (!empty($pdf['name'])) {
        $tmp = (string)($pdf['tmp_name'] ?? '');
        $size = (int)($pdf['size'] ?? 0);
        $header = '';
        if ($tmp && is_uploaded_file($tmp) && ($handle = @fopen($tmp, 'rb'))) { $header = (string)fread($handle, 5); fclose($handle); }
        if ((int)($pdf['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || $size < 5 || $size > 20 * 1024 * 1024 || $header !== '%PDF-') {
            $error = 'Please upload a valid PDF file up to 20 MB.';
        } else {
            $pdfName = 'lesson-'.bin2hex(random_bytes(12)).'.pdf';
            if (!@move_uploaded_file($tmp, ly_upload_dir('lesson-pdfs').'/'.$pdfName)) {
                $error = 'PDF could not be uploaded. Please check folder permissions.';
                $pdfName = '';
            }
        }
    }

    // Optional video file (MP4 / MOV / WebM). Students watch it inside the site, it cannot be opened directly.
    $videoName = '';
    if (!$error && in_array($action, ['add', 'attach_video'], true)) [$videoName, $error] = ly_save_lesson_video($_FILES['lesson_video'] ?? []);

    if (!$error && $action === 'remove_video') {
        if (ly_remove_lesson_video((int)($_POST['lesson_id'] ?? 0))) $notice = 'Video file removed from the lesson.';
        else $error = 'Video could not be removed. A lesson needs a YouTube link or a PDF if it has no video file.';
    } elseif (!$error && $action === 'attach_video') {
        $lessonId = (int)($_POST['lesson_id'] ?? 0);
        if ($lessonId < 1 || $videoName === '') $error = 'Please choose a video file (MP4, MOV or WebM).';
        elseif (ly_attach_lesson_video($lessonId, $videoName)) $notice = 'Video uploaded to the lesson successfully.';
        else { ly_delete_upload('lesson-videos', $videoName); $error = 'Video could not be attached.'; }
    } elseif (!$error && $action === 'attach_pdf') {
        $lessonId = (int)($_POST['lesson_id'] ?? 0);
        if ($lessonId < 1 || $pdfName === '') $error = 'Please choose a valid PDF file.';
        elseif (ly_attach_lesson_pdf($lessonId, $pdfName)) $notice = 'PDF attached to lesson successfully.';
        else $error = 'PDF could not be attached.';
    } elseif (!$error && mb_strlen($title) > 180) {
        $error = 'Lesson title must be 180 characters or less.';
    } elseif (!$error && $url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('~^https?://~i', $url) || strlen($url) > 500)) {
        $error = 'Please enter a full video link starting with https://';
    } elseif (!$error && $cid > 0 && !ly_find_course($cid)) {
        $error = 'Please choose a valid course.';
    } elseif (!$error && $cid > 0 && $title !== '' && ($url !== '' || $pdfName !== '' || $videoName !== '')) {
        if (ly_add_lesson($cid, $title, $url, $pdfName, $position, $videoName)) $notice = 'Lesson added successfully.';
        else $error = 'Lesson could not be saved.';
    } elseif (!$error && $title === '') {
        $error = 'Please enter a lesson title.';
    } elseif (!$error) {
        $error = 'Please add a YouTube link, a video file or a PDF for this lesson.';
    }
    // Nothing was saved: do not keep uploaded files.
    if ($error) {
        if ($videoName !== '') ly_delete_upload('lesson-videos', $videoName);
        if ($pdfName !== '' && $action === 'add') ly_delete_upload('lesson-pdfs', $pdfName);
    }
}

ly_render('admin/lessons', [
    'csrf' => $csrf,
    'notice' => $notice,
    'error' => $error,
    'courses' => ly_course_options(),
    'lessons' => ly_admin_lessons(),
    'uploadLimitMb' => $uploadLimitMb,
], null);
