<?php
session_start();
if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed'); }
if (empty($_SESSION['admin_csrf']) || !hash_equals($_SESSION['admin_csrf'], (string)($_POST['csrf_token'] ?? ''))) { http_response_code(403); exit('Security check failed'); }
require '../config.php';
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) { header('Location: manage-courses.php'); exit; }

$files = array();
$courseQuery = mysqli_query($conn, "SELECT thumbnail,video_url FROM courses WHERE id=$id LIMIT 1");
$course = $courseQuery ? mysqli_fetch_assoc($courseQuery) : null;
if (!$course) { header('Location: manage-courses.php'); exit; }

if (!empty($course['thumbnail'])) $files[] = array('../uploads/course', basename((string) $course['thumbnail']));
if (!empty($course['video_url'])) $files[] = array('../uploads/course-preview', basename((string) $course['video_url']));
$pdfColumn = mysqli_query($conn, "SHOW COLUMNS FROM lessons LIKE 'pdf_file'");
if ($pdfColumn && mysqli_num_rows($pdfColumn)) {
    $lessonPdfs = mysqli_query($conn, "SELECT pdf_file FROM lessons WHERE course_id=$id AND pdf_file IS NOT NULL AND pdf_file<>''");
    if ($lessonPdfs) while ($pdf = mysqli_fetch_assoc($lessonPdfs)) $files[] = array('../uploads/lesson-pdfs', basename((string)$pdf['pdf_file']));
}
$pageTable = mysqli_query($conn, "SHOW TABLES LIKE 'course_page_content'");
if ($pageTable && mysqli_num_rows($pageTable)) {
    $imageColumn = mysqli_query($conn, "SHOW COLUMNS FROM course_page_content LIKE 'includes_images'");
    if ($imageColumn && mysqli_num_rows($imageColumn)) {
        $includeQuery = mysqli_query($conn, "SELECT includes_images FROM course_page_content WHERE course_id=$id LIMIT 1");
        $includeRow = $includeQuery ? mysqli_fetch_assoc($includeQuery) : null;
        $includeImages = json_decode((string)($includeRow['includes_images'] ?? ''), true);
        if (is_array($includeImages)) foreach ($includeImages as $image) $files[] = array('../uploads/course-includes', basename((string)$image));
    }
}
$marketingFiles = mysqli_query($conn, "SELECT video_path FROM marketing_pages WHERE course_id=$id");
if ($marketingFiles) while ($item = mysqli_fetch_assoc($marketingFiles)) {
    if (!empty($item['video_path'])) $files[] = array('../uploads/marketing', basename((string) $item['video_path']));
}
$marketingIds = array();
$marketingRows = mysqli_query($conn, "SELECT id FROM marketing_pages WHERE course_id=$id");
if ($marketingRows) while ($item = mysqli_fetch_assoc($marketingRows)) $marketingIds[] = (int) $item['id'];

mysqli_begin_transaction($conn);
$ok = true;
$ok = $ok && (bool) mysqli_query($conn, "DELETE lp FROM lesson_progress lp JOIN lessons l ON l.id=lp.lesson_id WHERE l.course_id=$id");
foreach (array('course_completions', 'certificates', 'course_page_content') as $table) {
    $exists = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
    if ($exists && mysqli_num_rows($exists)) $ok = $ok && (bool) mysqli_query($conn, "DELETE FROM $table WHERE course_id=$id");
}
$ordersTable = mysqli_query($conn, "SHOW TABLES LIKE 'razorpay_orders'");
if ($ok && $ordersTable && mysqli_num_rows($ordersTable)) {
    $conditions = array();
    $courseColumn = mysqli_query($conn, "SHOW COLUMNS FROM razorpay_orders LIKE 'course_id'");
    if ($courseColumn && mysqli_num_rows($courseColumn)) $conditions[] = "course_id=$id";
    $bundleColumn = mysqli_query($conn, "SHOW COLUMNS FROM razorpay_orders LIKE 'bundle_courses'");
    if ($bundleColumn && mysqli_num_rows($bundleColumn)) $conditions[] = "FIND_IN_SET('$id',REPLACE(bundle_courses,' ',''))>0";
    $marketingColumn = mysqli_query($conn, "SHOW COLUMNS FROM razorpay_orders LIKE 'marketing_page_id'");
    if ($marketingColumn && mysqli_num_rows($marketingColumn) && $marketingIds) $conditions[] = 'marketing_page_id IN ('.implode(',', $marketingIds).')';
    if ($conditions) $ok = (bool) mysqli_query($conn, 'DELETE FROM razorpay_orders WHERE '.implode(' OR ', $conditions));
}
$ok = $ok && (bool) mysqli_query($conn, "DELETE FROM enrollments WHERE course_id=$id");
$ok = $ok && (bool) mysqli_query($conn, "DELETE FROM payments WHERE course_id=$id");
$ok = $ok && (bool) mysqli_query($conn, "DELETE FROM marketing_pages WHERE course_id=$id");
$ok = $ok && (bool) mysqli_query($conn, "DELETE FROM lessons WHERE course_id=$id");
$ok = $ok && (bool) mysqli_query($conn, "DELETE FROM courses WHERE id=$id");

$settingsTable = mysqli_query($conn, "SHOW TABLES LIKE 'site_settings'");
if ($ok && $settingsTable && mysqli_num_rows($settingsTable)) {
    $setting = mysqli_query($conn, "SELECT setting_value FROM site_settings WHERE setting_key='program_offer_course_ids' LIMIT 1");
    $settingRow = $setting ? mysqli_fetch_assoc($setting) : null;
    if ($settingRow) {
        $offerIds = array_values(array_filter(array_map('intval', explode(',', (string) $settingRow['setting_value'])), function ($courseId) use ($id) { return $courseId > 0 && $courseId !== $id; }));
        $offerValue = mysqli_real_escape_string($conn, implode(',', array_unique($offerIds)));
        $ok = (bool) mysqli_query($conn, "UPDATE site_settings SET setting_value='$offerValue' WHERE setting_key='program_offer_course_ids'");
        if ($ok && count($offerIds) !== 3) $ok = (bool) mysqli_query($conn, "UPDATE site_settings SET setting_value='0' WHERE setting_key='program_offer_enabled'");
    }
}

if ($ok) {
    mysqli_commit($conn);
    foreach ($files as $fileInfo) {
        $base = realpath($fileInfo[0]);
        if (!$base || $fileInfo[1] === '') continue;
        $target = $base.DIRECTORY_SEPARATOR.$fileInfo[1];
        if (is_file($target) && strpos(realpath($target), $base.DIRECTORY_SEPARATOR) === 0) @unlink($target);
    }
} else {
    mysqli_rollback($conn);
}
header('Location: manage-courses.php');
exit;
