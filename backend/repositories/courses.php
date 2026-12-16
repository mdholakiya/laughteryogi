<?php
// Course queries used by the public pages.

const LY_PUBLIC_COURSE_STATUSES = "('Active','active','published')";

// True when the column exists (cached per request).
function ly_column_exists(string $table, string $column): bool {
    static $cache = [];
    $key = "$table.$column";
    if (!isset($cache[$key])) {
        $q = @mysqli_query(ly_db(), "SHOW COLUMNS FROM `$table` LIKE '".mysqli_real_escape_string(ly_db(), $column)."'");
        $cache[$key] = $q && mysqli_num_rows($q) > 0;
    }
    return $cache[$key];
}

// Columns added after launch: original price + category (courses) and FAQ (course page). Added once, automatically.
function ly_ensure_course_columns(): void {
    static $done = false;
    if ($done) return;
    $done = true;
    $db = ly_db();
    if (!ly_column_exists('courses', 'original_price')) @mysqli_query($db, 'ALTER TABLE courses ADD COLUMN original_price DECIMAL(10,2) NULL AFTER price_inr');
    if (!ly_column_exists('courses', 'category')) @mysqli_query($db, 'ALTER TABLE courses ADD COLUMN category VARCHAR(60) NULL AFTER status');
    @mysqli_query($db, "CREATE TABLE IF NOT EXISTS course_page_content(course_id BIGINT UNSIGNED PRIMARY KEY,instructor VARCHAR(120) NULL,duration_text VARCHAR(80) NULL,about_text TEXT NULL,practice_points TEXT NULL,curriculum LONGTEXT NULL,includes_text TEXT NULL,includes_images LONGTEXT NULL,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)");
    if (!ly_column_exists('course_page_content', 'faq')) @mysqli_query($db, 'ALTER TABLE course_page_content ADD COLUMN faq TEXT NULL');
}

// Admin checks for original price and category. Returns an error message, or '' when fine.
function ly_course_extra_error(string $originalPrice, string $price, string $category): string {
    if ($originalPrice !== '' && (!is_numeric($originalPrice) || (float)$originalPrice > 1000000)) return 'Please enter a valid original price.';
    if ($originalPrice !== '' && (float)$originalPrice <= (float)$price) return 'Original price must be more than the course fees (it is shown crossed out).';
    if (mb_strlen($category) > 60) return 'Category must be 60 characters or less.';
    if ($category !== '' && !preg_match("/^[\p{L}\p{N}][\p{L}\p{N} &'\-]*$/u", $category)) return 'Category can use letters, numbers, spaces, & and - only.';
    return '';
}

// FAQ text: one "Question | Answer" per line -> [[question, answer], ...].
function ly_faq_items(string $text): array {
    $items = [];
    foreach (preg_split('/\R/', $text) as $line) {
        $parts = array_map('trim', explode('|', $line, 2));
        if (($parts[0] ?? '') !== '' && ($parts[1] ?? '') !== '') $items[] = [$parts[0], $parts[1]];
    }
    return $items;
}

function ly_faq_error(string $text): string {
    if (mb_strlen($text) > 8000) return 'FAQ is too long (max 8000 characters).';
    foreach (preg_split('/\R/', $text) as $i => $line) {
        if (trim($line) === '') continue;
        $parts = array_map('trim', explode('|', $line, 2));
        if (($parts[0] ?? '') === '' || ($parts[1] ?? '') === '') return 'FAQ line '.($i + 1).' needs a question and an answer: Question | Answer';
    }
    return '';
}

// Percent off when the original price is higher than the price; 0 otherwise.
function ly_percent_off($price, $originalPrice): int {
    $price = (float)$price;
    $originalPrice = (float)$originalPrice;
    return ($originalPrice > $price && $price > 0) ? (int)round((1 - $price / $originalPrice) * 100) : 0;
}

function ly_published_courses(): array {
    ly_ensure_course_columns();
    $courses = [];
    $q = @mysqli_query(ly_db(), "SELECT * FROM courses WHERE status IN ".LY_PUBLIC_COURSE_STATUSES." ORDER BY id DESC");
    if ($q) while ($row = mysqli_fetch_assoc($q)) $courses[] = $row;
    return $courses;
}

// [course_id => ['lessons' => n, 'duration' => text]] for the programs grid.
function ly_course_card_meta(): array {
    $meta = [];
    $q = @mysqli_query(ly_db(), 'SELECT course_id, COUNT(*) AS n FROM lessons GROUP BY course_id');
    if ($q) while ($row = mysqli_fetch_assoc($q)) $meta[(int)$row['course_id']]['lessons'] = (int)$row['n'];
    $q = @mysqli_query(ly_db(), 'SELECT course_id, duration_text FROM course_page_content');
    if ($q) while ($row = mysqli_fetch_assoc($q)) $meta[(int)$row['course_id']]['duration'] = trim((string)$row['duration_text']);
    return $meta;
}

// Lesson titles shown on the public course page (no video links).
function ly_course_lesson_titles(int $courseId): array {
    $rows = [];
    $query = @mysqli_prepare(ly_db(), 'SELECT title, is_preview, duration_seconds FROM lessons WHERE course_id=? ORDER BY position, id');
    if (!$query) return $rows;
    mysqli_stmt_bind_param($query, 'i', $courseId);
    if (mysqli_stmt_execute($query)) $rows = mysqli_fetch_all(mysqli_stmt_get_result($query), MYSQLI_ASSOC);
    return $rows;
}

// Published course joined with its sales-page content (course_page_content).
function ly_find_course_page(int $id): ?array {
    $db = ly_db();
    if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);
    // TODO: move these schema checks into db/migrations once live DB is confirmed up to date.
    @mysqli_query($db, "CREATE TABLE IF NOT EXISTS course_page_content(course_id BIGINT UNSIGNED PRIMARY KEY,instructor VARCHAR(120) NULL,duration_text VARCHAR(80) NULL,about_text TEXT NULL,practice_points TEXT NULL,curriculum LONGTEXT NULL,includes_text TEXT NULL,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)");
    $imageColumn = mysqli_query($db, "SHOW COLUMNS FROM course_page_content LIKE 'includes_images'");
    if (!$imageColumn || mysqli_num_rows($imageColumn) === 0) @mysqli_query($db, "ALTER TABLE course_page_content ADD COLUMN includes_images LONGTEXT NULL AFTER includes_text");
    $imageColumn = mysqli_query($db, "SHOW COLUMNS FROM course_page_content LIKE 'includes_images'");
    $imageSelect = ($imageColumn && mysqli_num_rows($imageColumn) > 0) ? 'p.includes_images' : 'NULL AS includes_images';
    ly_ensure_course_columns();
    $imageSelect .= ly_column_exists('course_page_content', 'faq') ? ',p.faq' : ',NULL AS faq';

    $query = mysqli_prepare($db, "SELECT c.*,p.instructor,p.duration_text,p.about_text,p.practice_points,p.curriculum,p.includes_text,$imageSelect FROM courses c LEFT JOIN course_page_content p ON p.course_id=c.id WHERE c.id=? AND c.status IN ".LY_PUBLIC_COURSE_STATUSES." LIMIT 1");
    if (!$query) return null;
    mysqli_stmt_bind_param($query, 'i', $id);
    if (!mysqli_stmt_execute($query)) return null;
    return mysqli_fetch_assoc(mysqli_stmt_get_result($query)) ?: null;
}

// Any status; used by checkout.
function ly_find_course(int $id): ?array {
    ly_ensure_course_columns();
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

// ---- Admin ----

function ly_admin_courses(): array {
    ly_ensure_course_columns();
    $rows = [];
    $q = mysqli_query(ly_db(), "SELECT * FROM courses ORDER BY id DESC");
    if ($q) while ($row = mysqli_fetch_assoc($q)) $rows[] = $row;
    return $rows;
}

// Categories in use, A-Z (published courses only unless $all).
function ly_course_categories(bool $all = false): array {
    ly_ensure_course_columns();
    if (!ly_column_exists('courses', 'category')) return [];
    $where = $all ? '' : ' AND status IN '.LY_PUBLIC_COURSE_STATUSES;
    $rows = [];
    $q = @mysqli_query(ly_db(), "SELECT DISTINCT category FROM courses WHERE category IS NOT NULL AND category<>''$where ORDER BY category");
    if ($q) while ($row = mysqli_fetch_assoc($q)) $rows[] = $row['category'];
    return $rows;
}

// [id, title] pairs for dropdowns.
function ly_course_options(): array {
    $rows = [];
    $q = @mysqli_query(ly_db(), 'SELECT id,title FROM courses ORDER BY title');
    if ($q) while ($row = mysqli_fetch_assoc($q)) $rows[] = $row;
    return $rows;
}

function ly_slugify(string $text): string {
    return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(trim($text))), '-');
}

// $data: title, description, price, original_price (''=none), category, video_url, preview_offer_price, preview_offer_minutes, thumbnail, status ('Active'|'Inactive').
function ly_create_course(array $data): bool {
    $slug = ly_slugify($data['title']);
    $status = $data['status'] === 'Active' ? 'published' : 'draft';
    ly_ensure_course_columns();
    $original = ($data['original_price'] ?? '') === '' ? null : (string)$data['original_price'];
    $category = trim((string)($data['category'] ?? '')) ?: null;
    $query = mysqli_prepare(ly_db(), 'INSERT INTO courses(title,slug,description,price_inr,original_price,category,video_url,preview_offer_price,preview_offer_minutes,thumbnail,status) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
    if (!$query) return false;
    mysqli_stmt_bind_param($query, 'sssssssdiss', $data['title'], $slug, $data['description'], $data['price'], $original, $category, $data['video_url'], $data['preview_offer_price'], $data['preview_offer_minutes'], $data['thumbnail'], $status);
    return mysqli_stmt_execute($query);
}

function ly_update_course(int $id, array $data): bool {
    $status = $data['status'] === 'Active' ? 'published' : 'draft';
    ly_ensure_course_columns();
    $original = ($data['original_price'] ?? '') === '' ? null : (string)$data['original_price'];
    $category = trim((string)($data['category'] ?? '')) ?: null;
    $query = mysqli_prepare(ly_db(), 'UPDATE courses SET title=?,description=?,price_inr=?,original_price=?,category=?,video_url=?,preview_offer_price=?,preview_offer_minutes=?,thumbnail=?,status=? WHERE id=?');
    if (!$query) return false;
    mysqli_stmt_bind_param($query, 'ssssssdissi', $data['title'], $data['description'], $data['price'], $original, $category, $data['video_url'], $data['preview_offer_price'], $data['preview_offer_minutes'], $data['thumbnail'], $status, $id);
    return mysqli_stmt_execute($query);
}

function ly_course_page_content(int $courseId): array {
    $db = ly_db();
    // TODO: move into db/migrations.
    @mysqli_query($db, "CREATE TABLE IF NOT EXISTS course_page_content(course_id BIGINT UNSIGNED PRIMARY KEY,instructor VARCHAR(120) NULL,duration_text VARCHAR(80) NULL,about_text TEXT NULL,practice_points TEXT NULL,curriculum LONGTEXT NULL,includes_text TEXT NULL,includes_images LONGTEXT NULL,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)");
    ly_ensure_course_columns();
    $q = mysqli_query($db, "SELECT * FROM course_page_content WHERE course_id=$courseId LIMIT 1");
    return $q ? (mysqli_fetch_assoc($q) ?: []) : [];
}

function ly_save_course_page(int $courseId, array $data): bool {
    ly_ensure_course_columns();
    $faq = (string)($data['faq'] ?? '');
    $sql = 'INSERT INTO course_page_content(course_id,instructor,duration_text,about_text,practice_points,curriculum,includes_text,includes_images,faq) VALUES(?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE instructor=VALUES(instructor),duration_text=VALUES(duration_text),about_text=VALUES(about_text),practice_points=VALUES(practice_points),curriculum=VALUES(curriculum),includes_text=VALUES(includes_text),includes_images=VALUES(includes_images),faq=VALUES(faq)';
    $query = mysqli_prepare(ly_db(), $sql);
    if (!$query) return false;
    mysqli_stmt_bind_param($query, 'issssssss', $courseId, $data['instructor'], $data['duration_text'], $data['about_text'], $data['practice_points'], $data['curriculum'], $data['includes_text'], $data['includes_images'], $faq);
    return mysqli_stmt_execute($query);
}

// Deletes a course with everything attached to it (lessons, access, payments, orders,
// marketing pages, page content) and then its uploaded files. All or nothing.
function ly_delete_course(int $id): void {
    $db = ly_db();
    $courseQuery = mysqli_query($db, "SELECT thumbnail,video_url FROM courses WHERE id=$id LIMIT 1");
    $course = $courseQuery ? mysqli_fetch_assoc($courseQuery) : null;
    if (!$course) return;

    $files = [];
    if (!empty($course['thumbnail'])) $files[] = ['course', $course['thumbnail']];
    if (!empty($course['video_url'])) $files[] = ['course-preview', $course['video_url']];
    $lessonPdfs = mysqli_query($db, "SELECT pdf_file FROM lessons WHERE course_id=$id AND pdf_file IS NOT NULL AND pdf_file<>''");
    if ($lessonPdfs) while ($pdf = mysqli_fetch_assoc($lessonPdfs)) $files[] = ['lesson-pdfs', $pdf['pdf_file']];
    ly_ensure_lesson_columns();
    $lessonVideos = mysqli_query($db, "SELECT video_file FROM lessons WHERE course_id=$id AND video_file IS NOT NULL AND video_file<>''");
    if ($lessonVideos) while ($video = mysqli_fetch_assoc($lessonVideos)) $files[] = ['lesson-videos', $video['video_file']];
    $includeQuery = mysqli_query($db, "SELECT includes_images FROM course_page_content WHERE course_id=$id LIMIT 1");
    $includeRow = $includeQuery ? mysqli_fetch_assoc($includeQuery) : null;
    $includeImages = json_decode((string)($includeRow['includes_images'] ?? ''), true);
    if (is_array($includeImages)) foreach ($includeImages as $image) $files[] = ['course-includes', $image];
    $marketingIds = [];
    $marketing = mysqli_query($db, "SELECT id,video_path FROM marketing_pages WHERE course_id=$id");
    if ($marketing) while ($item = mysqli_fetch_assoc($marketing)) {
        $marketingIds[] = (int)$item['id'];
        if (!empty($item['video_path'])) $files[] = ['marketing', $item['video_path']];
    }

    ly_ensure_reviews_table();
    mysqli_begin_transaction($db);
    $ok = (bool) mysqli_query($db, "DELETE lp FROM lesson_progress lp JOIN lessons l ON l.id=lp.lesson_id WHERE l.course_id=$id");
    foreach (['course_completions', 'certificates', 'course_page_content', 'course_reviews'] as $table) {
        $ok = $ok && (bool) mysqli_query($db, "DELETE FROM $table WHERE course_id=$id");
    }
    if ($ok) {
        $conditions = ["course_id=$id", "FIND_IN_SET('$id',REPLACE(bundle_courses,' ',''))>0"];
        if ($marketingIds) $conditions[] = 'marketing_page_id IN ('.implode(',', $marketingIds).')';
        $ok = (bool) mysqli_query($db, 'DELETE FROM razorpay_orders WHERE '.implode(' OR ', $conditions));
    }
    $deletes = [
        "DELETE FROM enrollments WHERE course_id=$id",
        "DELETE FROM payments WHERE course_id=$id",
        "DELETE FROM marketing_pages WHERE course_id=$id",
        "DELETE FROM lessons WHERE course_id=$id",
        "DELETE FROM courses WHERE id=$id",
    ];
    foreach ($deletes as $sql) $ok = $ok && (bool) mysqli_query($db, $sql);

    // Drop the course from the 3-course program offer; switch the offer off if it no longer has 3.
    if ($ok) {
        $setting = mysqli_query($db, "SELECT setting_value FROM site_settings WHERE setting_key='program_offer_course_ids' LIMIT 1");
        $settingRow = $setting ? mysqli_fetch_assoc($setting) : null;
        if ($settingRow) {
            $offerIds = array_values(array_filter(array_map('intval', explode(',', (string)$settingRow['setting_value'])), fn($courseId) => $courseId > 0 && $courseId !== $id));
            ly_save_settings(['program_offer_course_ids' => implode(',', array_unique($offerIds))]);
            if (count($offerIds) !== 3) ly_save_settings(['program_offer_enabled' => '0']);
        }
    }

    if (!$ok) { mysqli_rollback($db); return; }
    mysqli_commit($db);
    foreach ($files as [$folder, $file]) ly_delete_upload($folder, $file);
}

// Admin "Remove" button: clears the course thumbnail or preview video and deletes the file.
function ly_remove_course_media(int $id, string $what): bool {
    $course = ly_find_course($id);
    if (!$course || !in_array($what, ['thumbnail', 'preview'], true)) return false;
    $column = $what === 'thumbnail' ? 'thumbnail' : 'video_url';
    $old = basename((string)($course[$column] ?? ''));
    $st = mysqli_prepare(ly_db(), "UPDATE courses SET $column='' WHERE id=?");
    mysqli_stmt_bind_param($st, 'i', $id);
    if (!mysqli_stmt_execute($st)) return false;
    if ($old !== '') ly_delete_upload($what === 'thumbnail' ? 'course' : 'course-preview', $old);
    return true;
}

// Optional "offer price after preview": '' or 0 = no offer. Otherwise it must be ₹1+ and less than the course fees.
function ly_preview_offer_error(string $offer, string $price): string {
    if ($offer === '' || (is_numeric($offer) && (float)$offer == 0)) return '';
    if (!is_numeric($offer) || (float)$offer < 1) return 'Offer price must be ₹1 or more, or leave it empty for no offer.';
    if ((float)$offer >= (float)$price) return 'Offer price must be less than the course fees (or leave it empty for no offer).';
    return '';
}
