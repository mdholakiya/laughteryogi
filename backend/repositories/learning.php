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

// Adds the optional lesson file columns on older databases. TODO: move into db/migrations.
function ly_ensure_lesson_columns(): void {
    static $done = false;
    if ($done) return;
    $done = true;
    $db = ly_db();
    foreach (['pdf_file' => 'video_url', 'video_file' => 'pdf_file'] as $column => $after) {
        $exists = @mysqli_query($db, "SHOW COLUMNS FROM lessons LIKE '$column'");
        if (!$exists || mysqli_num_rows($exists) === 0) @mysqli_query($db, "ALTER TABLE lessons ADD COLUMN $column VARCHAR(255) NULL AFTER $after");
    }
}

// Lessons in order, each with a 0/1 'completed' flag for this student.
function ly_course_lessons_with_progress(int $userId, int $courseId): array {
    $db = ly_db();
    ly_ensure_lesson_columns();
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

// Completed = marked complete AND every current lesson is done
// (if lessons are added later, the course is open again until those are finished too).
function ly_course_completed(int $userId, int $courseId): bool {
    ly_ensure_course_completions_table();
    $q = @mysqli_query(ly_db(), "SELECT user_id FROM course_completions WHERE user_id=$userId AND course_id=$courseId LIMIT 1");
    if (!$q || mysqli_num_rows($q) === 0) return false;
    $progress = ly_course_progress($userId, $courseId);
    return $progress['total'] > 0 && $progress['done'] >= $progress['total'];
}

function ly_mark_course_complete(int $userId, int $courseId): bool {
    ly_ensure_course_completions_table();
    $query = mysqli_prepare(ly_db(), 'INSERT INTO course_completions(user_id,course_id,completed_at) VALUES(?,?,NOW()) ON DUPLICATE KEY UPDATE completed_at=VALUES(completed_at)');
    mysqli_stmt_bind_param($query, 'ii', $userId, $courseId);
    return mysqli_stmt_execute($query);
}

// ---- Admin: lessons ----

function ly_admin_lessons(): array {
    ly_ensure_lesson_columns();
    $rows = [];
    $q = @mysqli_query(ly_db(), 'SELECT l.*,c.title course_title FROM lessons l JOIN courses c ON c.id=l.course_id ORDER BY c.title,l.position');
    if ($q) while ($row = mysqli_fetch_assoc($q)) $rows[] = $row;
    return $rows;
}

function ly_add_lesson(int $courseId, string $title, string $videoUrl, string $pdfFile, int $position, string $videoFile = ''): bool {
    ly_ensure_lesson_columns();
    $query = mysqli_prepare(ly_db(), 'INSERT INTO lessons(course_id,title,video_url,pdf_file,video_file,position,is_preview,is_locked) VALUES(?,?,?,?,?,?,0,1)');
    if (!$query) return false;
    mysqli_stmt_bind_param($query, 'issssi', $courseId, $title, $videoUrl, $pdfFile, $videoFile, $position);
    return mysqli_stmt_execute($query);
}

// Attaches an uploaded video file and deletes the one it replaces.
function ly_attach_lesson_video(int $lessonId, string $videoFile): bool {
    ly_ensure_lesson_columns();
    $db = ly_db();
    $old = ly_learning_fetch_one('SELECT video_file FROM lessons WHERE id=? LIMIT 1', 'i', $lessonId);
    if (!$old) return false;
    $update = mysqli_prepare($db, 'UPDATE lessons SET video_file=? WHERE id=?');
    mysqli_stmt_bind_param($update, 'si', $videoFile, $lessonId);
    if (!mysqli_stmt_execute($update)) return false;
    if ((string)($old['video_file'] ?? '') !== $videoFile) ly_delete_upload('lesson-videos', $old['video_file'] ?? '');
    return true;
}

// Removes the uploaded video file from a lesson (a lesson keeps at least a link or a PDF).
function ly_remove_lesson_video(int $lessonId): bool {
    ly_ensure_lesson_columns();
    $old = ly_learning_fetch_one('SELECT video_file,video_url,pdf_file FROM lessons WHERE id=? LIMIT 1', 'i', $lessonId);
    if (!$old || empty($old['video_file'])) return false;
    if (trim((string)$old['video_url']) === '' && trim((string)$old['pdf_file']) === '') return false;
    $update = mysqli_prepare(ly_db(), "UPDATE lessons SET video_file='' WHERE id=?");
    mysqli_stmt_bind_param($update, 'i', $lessonId);
    if (!mysqli_stmt_execute($update)) return false;
    ly_delete_upload('lesson-videos', $old['video_file']);
    return true;
}

// Attaches a PDF and deletes the one it replaces.
function ly_attach_lesson_pdf(int $lessonId, string $pdfFile): bool {
    $db = ly_db();
    $oldQuery = mysqli_query($db, "SELECT pdf_file FROM lessons WHERE id=$lessonId LIMIT 1");
    $oldRow = $oldQuery ? mysqli_fetch_assoc($oldQuery) : null;
    $update = mysqli_prepare($db, 'UPDATE lessons SET pdf_file=? WHERE id=?');
    mysqli_stmt_bind_param($update, 'si', $pdfFile, $lessonId);
    if (!mysqli_stmt_execute($update)) return false;
    ly_delete_upload('lesson-pdfs', $oldRow['pdf_file'] ?? '');
    return true;
}

function ly_delete_lesson(int $id): void {
    $db = ly_db();
    ly_ensure_lesson_columns();
    $find = mysqli_prepare($db, 'SELECT pdf_file,video_file FROM lessons WHERE id=? LIMIT 1');
    mysqli_stmt_bind_param($find, 'i', $id);
    mysqli_stmt_execute($find);
    $files = mysqli_fetch_assoc(mysqli_stmt_get_result($find)) ?: [];
    $pdfFile = (string)($files['pdf_file'] ?? '');

    mysqli_begin_transaction($db);
    $progress = mysqli_prepare($db, 'DELETE FROM lesson_progress WHERE lesson_id=?');
    mysqli_stmt_bind_param($progress, 'i', $id);
    $ok = mysqli_stmt_execute($progress);
    $delete = mysqli_prepare($db, 'DELETE FROM lessons WHERE id=?');
    mysqli_stmt_bind_param($delete, 'i', $id);
    $ok = $ok && mysqli_stmt_execute($delete) && mysqli_stmt_affected_rows($delete) === 1;
    if (!$ok) { mysqli_rollback($db); return; }
    mysqli_commit($db);
    ly_delete_upload('lesson-pdfs', $pdfFile);
    ly_delete_upload('lesson-videos', $files['video_file'] ?? '');
}
