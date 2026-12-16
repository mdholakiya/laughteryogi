<?php
// Write a review for a completed course (one per course, cannot be edited).
// Reached from My courses / the course page (no menu link).
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
$uid = ly_require_student();
$cid = (int)($_GET['course_id'] ?? $_POST['course_id'] ?? 0);

$course = $cid ? ly_find_enrolled_course($uid, $cid) : null;
if (!$course) ly_redirect('my-courses');
if (!ly_course_completed($uid, $cid)) ly_redirect('course-player?id='.$cid);

$csrf = ly_csrf('review_csrf');
$review = ly_student_review($uid, $cid);
$rating = 0;
$comment = '';
$message = '';

// Already reviewed: only the thank-you view is shown, nothing can be sent again.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$review) {
    $rating = (int)($_POST['rating'] ?? 0);
    $comment = (string)($_POST['comment'] ?? '');
    if (!mb_check_encoding($comment, 'UTF-8')) $comment = '';
    $comment = trim((string)preg_replace(["/\r\n?/", '/[ \t]+/u', "/\n{3,}/"], ["\n", ' ', "\n\n"], $comment));
    if (!ly_csrf_valid('review_csrf', $_POST['csrf_token'] ?? '')) $message = 'Your session expired. Please refresh the page and try again.';
    elseif (ly_rate_limited('course_review', ['user:'.$uid => 10], 3600)) $message = 'Too many attempts. Please try again after some time.';
    elseif ($error = ly_review_error($rating, $comment)) $message = $error;
    elseif (!ly_save_review($uid, $cid, $rating, $comment)) $message = 'Your review could not be saved. Please try again.';
    else {
        ly_rate_hit('course_review', ['user:'.$uid => 10]);
        ly_redirect('review?course_id='.$cid.'&sent=1'); // a refresh cannot send it twice
    }
}

ly_render('student/review', [
    'title' => 'Your review',
    'active' => 'courses',
    'cid' => $cid,
    'course' => $course,
    'csrf' => $csrf,
    'review' => $review,
    'justSent' => isset($_GET['sent']),
    'rating' => $rating,
    'comment' => $comment,
    'message' => $message,
    'publicName' => ly_review_name((string)(ly_find_student_profile($uid)['full_name'] ?? '')),
], 'student');
