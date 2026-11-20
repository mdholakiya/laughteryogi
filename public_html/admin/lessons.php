<?php
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_require_admin();
$csrf = ly_admin_csrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !ly_csrf_valid('admin_csrf', $_POST['csrf_token'] ?? '')) { http_response_code(403); exit('Security check failed.'); }

$notice = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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

    if (!$error && $action === 'attach_pdf') {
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
    } elseif (!$error && $cid > 0 && $title !== '' && ($url !== '' || $pdfName !== '')) {
        if (ly_add_lesson($cid, $title, $url, $pdfName, $position)) $notice = 'Lesson added successfully.';
        else $error = 'Lesson could not be saved.';
    } elseif (!$error) {
        $error = 'Please complete all required fields.';
    }
}

ly_render('admin/lessons', [
    'csrf' => $csrf,
    'notice' => $notice,
    'error' => $error,
    'courses' => ly_course_options(),
    'lessons' => ly_admin_lessons(),
], null);
