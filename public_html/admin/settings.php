<?php
// Homepage "next program" banner.
require_once dirname(__DIR__, 2).'/app/bootstrap.php';
ly_require_admin();
$csrf = ly_admin_csrf();

$defaults = ['event_starts_at' => '', 'event_title' => 'Free Online Laughter Yoga Workshop', 'event_details' => '8:00 AM IST · Live on Zoom · Beginner-friendly', 'event_enabled' => '0', 'sunday_attendance' => '0'];
$notice = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!ly_csrf_valid('admin_csrf', $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        $error = 'Security check failed. Page refresh करके फिर कोशिश करें।';
    } else {
        $starts = trim(str_replace('T', ' ', $_POST['event_starts_at'] ?? ''));
        $title = trim($_POST['event_title'] ?? '');
        $details = trim($_POST['event_details'] ?? '');
        $enabled = isset($_POST['event_enabled']) ? '1' : '0';
        $validDate = $starts !== '' && DateTime::createFromFormat('Y-m-d H:i', $starts) !== false;

        if ($enabled === '1' && (!$validDate || !$title || !$details)) $error = 'Event दिखाने के लिए सही future date/time, title और details भरें।';
        elseif ($enabled === '1' && strtotime($starts) <= time()) $error = 'Expired date save नहीं होगी। कृपया future event date चुनें।';
        else {
            ly_save_settings(['event_starts_at' => $starts, 'event_title' => $title, 'event_details' => $details, 'event_enabled' => $enabled]);
            $notice = 'Homepage event updated successfully.';
        }
        // Laughs counter: saved even if the event fields have an error.
        if (isset($_POST['sunday_attendance'])) ly_save_settings(['sunday_attendance' => (string) max(0, min(100000, (int)$_POST['sunday_attendance']))]);
    }
}

$values = array_merge($defaults, ly_settings(array_keys($defaults)));
ly_render('admin/settings', [
    'csrf' => $csrf,
    'notice' => $notice,
    'error' => $error,
    'defaults' => $values,
    'dateValue' => $values['event_starts_at'] ? date('Y-m-d\TH:i', strtotime($values['event_starts_at'])) : '',
], null);
