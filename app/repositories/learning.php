<?php
// Enrollments, lessons and lesson progress for logged-in students.

function ly_learning_fetch_one(string $sql, string $types, ...$params): ?array {
    $query = mysqli_prepare(ly_db(), $sql);
    if (!$query) return null;
    mysqli_stmt_bind_param($query, $types, ...$params);
    if (!mysqli_stmt_execute($query)) return null;
    return mysqli_fetch_assoc(mysqli_stmt_get_result($query)) ?: null;
}

// [course_id => true] for every course the student has unlocked.
function ly_enrolled_course_ids(int $userId): array {
    $ids = [];
    $q = @mysqli_query(ly_db(), 'SELECT course_id FROM enrollments WHERE user_id='.$userId);
    if ($q) while ($row = mysqli_fetch_assoc($q)) $ids[(int)$row['course_id']] = true;
    return $ids;
}

function ly_is_enrolled(int $userId, int $courseId): bool {
    return ly_learning_fetch_one('SELECT 1 AS ok FROM enrollments WHERE user_id=? AND course_id=? LIMIT 1', 'ii', $userId, $courseId) !== null;
}

// Unlocked courses, newest enrollment first.
function ly_student_courses(int $userId): array {
    $courses = [];
    $q = @mysqli_query(ly_db(), "SELECT c.* FROM enrollments e JOIN courses c ON c.id=e.course_id WHERE e.user_id=$userId ORDER BY e.enrolled_at DESC");
    if ($q) while ($row = mysqli_fetch_assoc($q)) $courses[] = $row;
    return $courses;
}

function ly_find_enrolled_course(int $userId, int $courseId): ?array {
    $q = @mysqli_query(ly_db(), "SELECT c.* FROM enrollments e JOIN courses c ON c.id=e.course_id WHERE e.user_id=$userId AND c.id=$courseId LIMIT 1");
    return ($q ? mysqli_fetch_assoc($q) : null) ?: null;
}

// ['total' => lessons, 'done' => completed, 'percent' => 0-100]
function ly_course_progress(int $userId, int $courseId): array {
    $total = 0; $done = 0;
    $q = @mysqli_query(ly_db(), "SELECT COUNT(*) total, COALESCE(SUM(lp.completed_at IS NOT NULL),0) done FROM lessons l LEFT JOIN lesson_progress lp ON lp.lesson_id=l.id AND lp.user_id=$userId WHERE l.course_id=$courseId");
    if ($q && ($row = mysqli_fetch_assoc($q))) { $total = (int)$row['total']; $done = (int)$row['done']; }
    return ['total' => $total, 'done' => $done, 'percent' => $total ? round($done / $total * 100) : 0];
}

// Lessons in order, each with a 0/1 'completed' flag for this student.
function ly_course_lessons_with_progress(int $userId, int $courseId): array {
    $db = ly_db();
    // TODO: move into database/migrations.
    $pdfColumn = @mysqli_query($db, "SHOW COLUMNS FROM lessons LIKE 'pdf_file'");
    if (!$pdfColumn || mysqli_num_rows($pdfColumn) === 0) @mysqli_query($db, "ALTER TABLE lessons ADD COLUMN pdf_file VARCHAR(255) NULL AFTER video_url");
    $lessons = [];
    $q = @mysqli_query($db, "SELECT l.*,IF(lp.completed_at IS NULL,0,1) completed FROM lessons l LEFT JOIN lesson_progress lp ON lp.lesson_id=l.id AND lp.user_id=$userId WHERE l.course_id=$courseId ORDER BY l.position,l.id");
    if ($q) while ($row = mysqli_fetch_assoc($q)) $lessons[] = $row;
    return $lessons;
}

// A lesson from a course the student is enrolled in.
function ly_find_enrolled_lesson(int $userId, int $lessonId): ?array {
    return ly_learning_fetch_one('SELECT l.* FROM lessons l JOIN enrollments e ON e.course_id=l.course_id AND e.user_id=? WHERE l.id=? LIMIT 1', 'ii', $userId, $lessonId);
}

function ly_has_unfinished_lessons_before(int $userId, int $courseId, int $position): bool {
    return ly_learning_fetch_one('SELECT l.id FROM lessons l LEFT JOIN lesson_progress lp ON lp.lesson_id=l.id AND lp.user_id=? WHERE l.course_id=? AND l.position<? AND lp.completed_at IS NULL LIMIT 1', 'iii', $userId, $courseId, $position) !== null;
}

function ly_complete_lesson(int $userId, int $lessonId): bool {
    $db = ly_db();
    if (ly_learning_fetch_one('SELECT lesson_id FROM lesson_progress WHERE user_id=? AND lesson_id=? LIMIT 1', 'ii', $userId, $lessonId)) {
        $query = mysqli_prepare($db, 'UPDATE lesson_progress SET completed_at=NOW() WHERE user_id=? AND lesson_id=?');
    } else {
        $query = mysqli_prepare($db, 'INSERT INTO lesson_progress(user_id,lesson_id,watched_seconds,completed_at) VALUES(?,?,0,NOW())');
    }
    mysqli_stmt_bind_param($query, 'ii', $userId, $lessonId);
    return mysqli_stmt_execute($query);
}

function ly_ensure_course_completions_table(): void {
    @mysqli_query(ly_db(), 'CREATE TABLE IF NOT EXISTS course_completions(user_id BIGINT UNSIGNED NOT NULL,course_id BIGINT UNSIGNED NOT NULL,completed_at DATETIME NOT NULL,PRIMARY KEY(user_id,course_id))');
}

function ly_course_completed(int $userId, int $courseId): bool {
    ly_ensure_course_completions_table();
    $q = @mysqli_query(ly_db(), "SELECT user_id FROM course_completions WHERE user_id=$userId AND course_id=$courseId LIMIT 1");
    return $q && mysqli_num_rows($q) > 0;
}

function ly_mark_course_complete(int $userId, int $courseId): bool {
    ly_ensure_course_completions_table();
    $query = mysqli_prepare(ly_db(), 'INSERT INTO course_completions(user_id,course_id,completed_at) VALUES(?,?,NOW()) ON DUPLICATE KEY UPDATE completed_at=VALUES(completed_at)');
    mysqli_stmt_bind_param($query, 'ii', $userId, $courseId);
    return mysqli_stmt_execute($query);
}
