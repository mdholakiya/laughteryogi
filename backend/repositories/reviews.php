<?php
// Course reviews: a student who completed a course can rate it once (1-5 stars) with a short comment.
// Reviews cannot be edited. New reviews are hidden; admin "Show" puts one on its course page and in the
// home page slider, "Hide" takes it off both. "Delete" removes it from the website (the student still
// sees their own review and cannot write another one).

const LY_REVIEW_MIN = 10;   // comment length, characters
const LY_REVIEW_MAX = 1000;

function ly_ensure_reviews_table(): void {
    static $done = false;
    if ($done) return;
    $done = true;
    @mysqli_query(ly_db(), "CREATE TABLE IF NOT EXISTS course_reviews(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,course_id BIGINT UNSIGNED NOT NULL,rating TINYINT UNSIGNED NOT NULL,comment TEXT NOT NULL,status VARCHAR(10) NOT NULL DEFAULT 'approved',show_home TINYINT(1) NOT NULL DEFAULT 0,created_at DATETIME NOT NULL,updated_at DATETIME NOT NULL,UNIQUE KEY user_course(user_id,course_id),KEY course_status(course_id,status))");
}

// "Priya Shah" -> "Priya S." (first name + last initial), shown publicly.
function ly_review_name(string $fullName): string {
    $parts = preg_split('/\s+/u', trim($fullName), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (!$parts) return 'Laughter Yogi student';
    $first = mb_convert_case(mb_strtolower($parts[0]), MB_CASE_TITLE);
    return count($parts) > 1 ? $first.' '.mb_strtoupper(mb_substr(end($parts), 0, 1)).'.' : $first;
}

// Returns an error message, or '' when the rating and comment are fine.
function ly_review_error(int $rating, string $comment): string {
    if ($rating < 1 || $rating > 5) return 'Please choose a star rating (1 to 5 stars).';
    $length = mb_strlen($comment);
    if ($length < LY_REVIEW_MIN) return 'Please write a little more (at least '.LY_REVIEW_MIN.' characters).';
    if ($length > LY_REVIEW_MAX) return 'Your review is too long (max '.LY_REVIEW_MAX.' characters).';
    return '';
}

function ly_student_review(int $userId, int $courseId): ?array {
    ly_ensure_reviews_table();
    $q = mysqli_prepare(ly_db(), 'SELECT id,rating,comment,status,show_home,created_at,updated_at FROM course_reviews WHERE user_id=? AND course_id=? LIMIT 1');
    mysqli_stmt_bind_param($q, 'ii', $userId, $courseId);
    mysqli_stmt_execute($q);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($q)) ?: null;
}

// Course ids the student has already reviewed.
function ly_student_reviewed_course_ids(int $userId): array {
    ly_ensure_reviews_table();
    $ids = [];
    $q = mysqli_query(ly_db(), "SELECT course_id FROM course_reviews WHERE user_id=$userId");
    if ($q) while ($row = mysqli_fetch_row($q)) $ids[(int)$row[0]] = true;
    return $ids;
}

// Saves the student's one review for the course. It stays hidden until admin clicks "Show".
// A review cannot be changed later: returns false if the student already reviewed this course.
function ly_save_review(int $userId, int $courseId, int $rating, string $comment): bool {
    ly_ensure_reviews_table();
    $now = date('Y-m-d H:i:s');
    $q = mysqli_prepare(ly_db(), "INSERT IGNORE INTO course_reviews(user_id,course_id,rating,comment,status,created_at,updated_at) VALUES(?,?,?,?,'approved',?,?)");
    mysqli_stmt_bind_param($q, 'iiisss', $userId, $courseId, $rating, $comment, $now, $now);
    return mysqli_stmt_execute($q) && mysqli_stmt_affected_rows($q) === 1;
}

// Reviews admin set to "Show" for the course page, newest first.
function ly_course_reviews(int $courseId, int $limit = 50): array {
    ly_ensure_reviews_table();
    $q = mysqli_prepare(ly_db(), "SELECT r.rating,r.comment,r.updated_at,u.full_name FROM course_reviews r JOIN users u ON u.id=r.user_id WHERE r.course_id=? AND r.show_home=1 AND r.status<>'deleted' ORDER BY r.updated_at DESC LIMIT ?");
    mysqli_stmt_bind_param($q, 'ii', $courseId, $limit);
    mysqli_stmt_execute($q);
    return mysqli_fetch_all(mysqli_stmt_get_result($q), MYSQLI_ASSOC);
}

// ['average' => 4.8, 'count' => 12] over the course's shown reviews.
function ly_course_rating(int $courseId): array {
    ly_ensure_reviews_table();
    $q = mysqli_query(ly_db(), "SELECT COUNT(*) total, AVG(r.rating) average FROM course_reviews r JOIN users u ON u.id=r.user_id WHERE r.course_id=$courseId AND r.show_home=1 AND r.status<>'deleted'");
    $row = $q ? mysqli_fetch_assoc($q) : null;
    return ['count' => (int)($row['total'] ?? 0), 'average' => round((float)($row['average'] ?? 0), 1)];
}

// Up to $limit reviews admin set to "Show" (home page), in a new random order on each visit.
function ly_home_reviews(int $limit = 4): array {
    ly_ensure_reviews_table();
    $q = mysqli_query(ly_db(), "SELECT r.rating,r.comment,u.full_name,c.title course_title FROM course_reviews r JOIN users u ON u.id=r.user_id JOIN courses c ON c.id=r.course_id WHERE r.show_home=1 AND r.status<>'deleted' ORDER BY RAND() LIMIT ".max(1, $limit));
    return $q ? mysqli_fetch_all($q, MYSQLI_ASSOC) : [];
}

// ---- Admin: each review is either shown on the website ("Show") or not ("Hide", the default). ----

const LY_REVIEW_FILTERS = ['shown' => 1, 'hidden' => 0];

function ly_admin_reviews(string $filter = ''): array {
    ly_ensure_reviews_table();
    $where = "WHERE r.status<>'deleted'".(isset(LY_REVIEW_FILTERS[$filter]) ? ' AND r.show_home='.LY_REVIEW_FILTERS[$filter] : '');
    $q = mysqli_query(ly_db(), "SELECT r.*,u.full_name,u.email,c.title course_title FROM course_reviews r JOIN users u ON u.id=r.user_id JOIN courses c ON c.id=r.course_id $where ORDER BY r.created_at DESC");
    return $q ? mysqli_fetch_all($q, MYSQLI_ASSOC) : [];
}

// ['shown' => n, 'hidden' => n] (on / not on the website).
function ly_review_counts(): array {
    ly_ensure_reviews_table();
    $counts = ['shown' => 0, 'hidden' => 0];
    $q = mysqli_query(ly_db(), 'SELECT r.show_home,COUNT(*) FROM course_reviews r JOIN users u ON u.id=r.user_id JOIN courses c ON c.id=r.course_id WHERE r.status<>\'deleted\' GROUP BY r.show_home');
    if ($q) while ($row = mysqli_fetch_row($q)) $counts[(int)$row[0] ? 'shown' : 'hidden'] += (int)$row[1];
    return $counts;
}

function ly_set_review_home(int $id, bool $show): bool {
    ly_ensure_reviews_table();
    $value = $show ? 1 : 0;
    $q = mysqli_prepare(ly_db(), "UPDATE course_reviews SET show_home=? WHERE id=? AND status<>'deleted'");
    mysqli_stmt_bind_param($q, 'ii', $value, $id);
    return mysqli_stmt_execute($q);
}

// Admin "Delete": the review disappears from the website and the admin list, but the student still
// sees their own review (and cannot write another one for that course).
function ly_delete_review(int $id): bool {
    ly_ensure_reviews_table();
    $q = mysqli_prepare(ly_db(), "UPDATE course_reviews SET status='deleted',show_home=0 WHERE id=?");
    mysqli_stmt_bind_param($q, 'i', $id);
    return mysqli_stmt_execute($q);
}

// Used when a student loses access to a course (refund / payment deleted).
function ly_delete_student_review(int $userId, int $courseId): void {
    ly_ensure_reviews_table();
    $q = mysqli_prepare(ly_db(), 'DELETE FROM course_reviews WHERE user_id=? AND course_id=?');
    mysqli_stmt_bind_param($q, 'ii', $userId, $courseId);
    mysqli_stmt_execute($q);
}
