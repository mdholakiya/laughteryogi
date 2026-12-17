<?php
// Admin: video reels for the home page "Student stories" slider.
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_require_admin();
$csrf = ly_admin_csrf();
$limitMb = min(LY_REEL_MAX_MB, (int)floor(ly_server_upload_limit() / 1048576));
$error = '';
$form = ['title' => '', 'youtube' => ''];

// A file bigger than the server allows makes PHP drop the whole form (no CSRF token either).
if (ly_post_too_large()) {
    $error = "This file is too big for the server (maximum $limitMb MB). Please make the video smaller or use a YouTube link.";
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ly_require_admin_post();
    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['reel_id'] ?? 0);

    if ($action === 'add') {
        $form['title'] = trim((string)($_POST['title'] ?? ''));
        $form['youtube'] = trim((string)($_POST['youtube'] ?? ''));
        $hasFile = !empty($_FILES['video']['name']);
        $youtubeId = $form['youtube'] !== '' ? ly_youtube_id($form['youtube']) : '';
        if (mb_strlen($form['title']) > LY_REEL_TITLE_MAX) $error = 'The title is too long (max '.LY_REEL_TITLE_MAX.' characters).';
        elseif (!$hasFile && $form['youtube'] === '') $error = 'Please upload a video file or paste a YouTube link.';
        elseif ($hasFile && $form['youtube'] !== '') $error = 'Please choose only one: a video file or a YouTube link.';
        elseif ($form['youtube'] !== '' && $youtubeId === '') $error = 'This YouTube link is not valid. Please copy the link of the video or Short again.';
        if (!$error) {
            [$video, $error] = $hasFile ? ly_save_reel_video($_FILES['video']) : ['', ''];
            $cover = '';
            if (!$error) [$cover, $error] = ly_save_reel_cover($_FILES['cover'] ?? []);
            if (!$error && !ly_add_reel($form['title'], $video, $youtubeId, $cover)) $error = 'The reel could not be saved. Please try again.';
            if ($error) { // never leave half-saved files behind
                if ($video) ly_delete_upload('reels', $video);
                if ($cover) ly_delete_upload('reel-covers', $cover);
            } else {
                $_SESSION['reel_notice'] = 'Reel added. It is now shown on the home page.';
                ly_redirect('reels');
            }
        }
    } else {
        $ok = $id > 0 && ly_find_reel($id) && match ($action) {
            'show' => ly_set_reel_shown($id, true),
            'hide' => ly_set_reel_shown($id, false),
            'up' => ly_move_reel($id, -1),
            'down' => ly_move_reel($id, 1),
            'delete' => ly_delete_reel($id),
            default => false,
        };
        $done = ['show' => 'Reel is now shown on the home page.', 'hide' => 'Reel is hidden from the home page.', 'up' => 'Order updated.', 'down' => 'Order updated.', 'delete' => 'Reel deleted.'];
        $_SESSION['reel_notice'] = $ok ? $done[$action] : 'Something went wrong. Please try again.';
        $_SESSION['reel_notice_error'] = !$ok;
        ly_redirect('reels');
    }
}

$notice = (string)($_SESSION['reel_notice'] ?? '');
$noticeError = !empty($_SESSION['reel_notice_error']);
unset($_SESSION['reel_notice'], $_SESSION['reel_notice_error']);

ly_render('admin/reels', [
    'csrf' => $csrf,
    'reels' => ly_admin_reels(),
    'limitMb' => $limitMb,
    'form' => $form,
    'error' => $error,
    'notice' => $notice,
    'noticeError' => $noticeError,
], null);
