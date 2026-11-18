<?php
// Course queries used by the public pages.

const LY_PUBLIC_COURSE_STATUSES = "('Active','active','published')";

function ly_published_courses(): array {
    $courses = [];
    $q = @mysqli_query(ly_db(), "SELECT * FROM courses WHERE status IN ".LY_PUBLIC_COURSE_STATUSES." ORDER BY id DESC");
    if ($q) while ($row = mysqli_fetch_assoc($q)) $courses[] = $row;
    return $courses;
}

// Published course joined with its sales-page content (course_page_content).
function ly_find_course_page(int $id): ?array {
    $db = ly_db();
    if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);
    // TODO: move these schema checks into database/migrations once live DB is confirmed up to date.
    @mysqli_query($db, "CREATE TABLE IF NOT EXISTS course_page_content(course_id BIGINT UNSIGNED PRIMARY KEY,instructor VARCHAR(120) NULL,duration_text VARCHAR(80) NULL,about_text TEXT NULL,practice_points TEXT NULL,curriculum LONGTEXT NULL,includes_text TEXT NULL,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)");
    $imageColumn = mysqli_query($db, "SHOW COLUMNS FROM course_page_content LIKE 'includes_images'");
    if (!$imageColumn || mysqli_num_rows($imageColumn) === 0) @mysqli_query($db, "ALTER TABLE course_page_content ADD COLUMN includes_images LONGTEXT NULL AFTER includes_text");
    $imageColumn = mysqli_query($db, "SHOW COLUMNS FROM course_page_content LIKE 'includes_images'");
    $imageSelect = ($imageColumn && mysqli_num_rows($imageColumn) > 0) ? 'p.includes_images' : 'NULL AS includes_images';

    $query = mysqli_prepare($db, "SELECT c.*,p.instructor,p.duration_text,p.about_text,p.practice_points,p.curriculum,p.includes_text,$imageSelect FROM courses c LEFT JOIN course_page_content p ON p.course_id=c.id WHERE c.id=? AND c.status IN ".LY_PUBLIC_COURSE_STATUSES." LIMIT 1");
    if (!$query) return null;
    mysqli_stmt_bind_param($query, 'i', $id);
    if (!mysqli_stmt_execute($query)) return null;
    return mysqli_fetch_assoc(mysqli_stmt_get_result($query)) ?: null;
}

// Any status; used by checkout.
function ly_find_course(int $id): ?array {
    $query = @mysqli_prepare(ly_db(), "SELECT * FROM courses WHERE id=? LIMIT 1");
    if (!$query) return null;
    mysqli_stmt_bind_param($query, 'i', $id);
    if (!mysqli_stmt_execute($query)) return null;
    return mysqli_fetch_assoc(mysqli_stmt_get_result($query)) ?: null;
}

function ly_published_course_ids(): array {
    $ids = [];
    $q = @mysqli_query(ly_db(), "SELECT id FROM courses WHERE status IN ".LY_PUBLIC_COURSE_STATUSES." ORDER BY id DESC");
    if ($q) while ($row = mysqli_fetch_assoc($q)) $ids[] = (int) $row['id'];
    return $ids;
}
