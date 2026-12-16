<?php
// Admin: course reviews. Show = on the course page + home page, Hide = not on the website (default), Delete = removed.
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_require_admin();

$filter = (string)($_GET['filter'] ?? '');
if (!isset(LY_REVIEW_FILTERS[$filter])) $filter = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ly_require_admin_post();
    $id = (int)($_POST['review_id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');
    $ok = $id > 0 && match ($action) {
        'show' => ly_set_review_home($id, true),
        'hide' => ly_set_review_home($id, false),
        'delete' => ly_delete_review($id),
        default => false,
    };
    $done = ['show' => 'Review is now shown on the course page and home page.', 'hide' => 'Review is hidden from the website.', 'delete' => 'Review deleted.'];
    $_SESSION['review_notice'] = $ok ? ($done[$action] ?? '') : 'Something went wrong. Please try again.';
    $_SESSION['review_notice_error'] = !$ok;
    ly_redirect('reviews'.($filter !== '' ? '?filter='.$filter : ''));
}

$notice = (string)($_SESSION['review_notice'] ?? '');
$noticeError = !empty($_SESSION['review_notice_error']);
unset($_SESSION['review_notice'], $_SESSION['review_notice_error']);

ly_render('admin/reviews', [
    'csrf' => ly_admin_csrf(),
    'filter' => $filter,
    'reviews' => ly_admin_reviews($filter),
    'counts' => ly_review_counts(),
    'notice' => $notice,
    'noticeError' => $noticeError,
], null);
