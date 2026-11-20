<?php
// Admin: the 3-course bundle offer shown after the programs video.
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_require_admin();
$csrf = ly_admin_csrf();

$defaults = ['program_offer_enabled' => '0', 'program_offer_title' => 'Special 3 Course Bundle', 'program_offer_price' => '', 'program_offer_minutes' => '15', 'program_offer_course_ids' => ''];
$notice = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ly_csrf_valid('admin_csrf', $_POST['csrf_token'] ?? '')) {
        $error = 'Security check failed.';
    } else {
        $selected = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['course_ids'] ?? [])))));
        $enabled = isset($_POST['enabled']) ? '1' : '0';
        $title = trim((string)($_POST['title'] ?? ''));
        $price = (float)($_POST['price'] ?? 0);
        $minutes = (int)($_POST['minutes'] ?? 0);
        if (mb_strlen($title) > 180) $error = 'Offer title must be 180 characters or less.';
        elseif ($enabled === '1' && count($selected) !== 3) $error = 'Please select exactly 3 courses.';
        elseif ($enabled === '1' && ($title === '' || $price < 1 || $minutes < 1 || $minutes > 1440)) $error = 'Enter a valid title, price and countdown time.';
        else {
            ly_save_settings(['program_offer_enabled' => $enabled, 'program_offer_title' => $title, 'program_offer_price' => (string)$price, 'program_offer_minutes' => (string)$minutes, 'program_offer_course_ids' => implode(',', $selected)]);
            $notice = 'Program video offer saved successfully.';
        }
    }
}

$values = array_merge($defaults, array_map('strval', ly_settings(array_keys($defaults))));
$courses = [];
$q = mysqli_query(ly_db(), 'SELECT id,title,price_inr AS price FROM courses WHERE status IN '.LY_PUBLIC_COURSE_STATUSES.' ORDER BY title');
if ($q) while ($row = mysqli_fetch_assoc($q)) $courses[] = $row;

ly_render('admin/program-offer', [
    'csrf' => $csrf,
    'notice' => $notice,
    'error' => $error,
    'values' => $values,
    'selectedIds' => array_values(array_filter(array_map('intval', explode(',', $values['program_offer_course_ids'])))),
    'courses' => $courses,
], null);
