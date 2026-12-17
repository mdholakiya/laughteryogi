<?php
// Handles free live-class bookings from marketing pages (AJAX, returns JSON).
ob_start();
header('Content-Type: application/json; charset=utf-8');

function live_json($status, $ok, $message) {
    if (ob_get_length()) ob_clean();
    http_response_code($status);
    echo json_encode(array('ok' => $ok, 'message' => $message));
    exit;
}

// Always answer with JSON, even if PHP crashes.
register_shutdown_function(function () {
    $error = error_get_last();
    if ($error && in_array($error['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR), true)) {
        if (ob_get_length()) ob_clean();
        http_response_code(500);
        echo json_encode(array('ok' => false, 'message' => 'Registration server error. Please contact support.'));
    }
});

if ($_SERVER['REQUEST_METHOD'] !== 'POST') live_json(405, false, 'Method not allowed.');
require_once dirname(__DIR__).'/backend/bootstrap.php';

// Spam protection: page token, hidden bot field, and max 5 registrations per IP per 10 minutes.
ly_session_start();
$token = (string)($_POST['form_token'] ?? '');
if (empty($_SESSION['public_form_token']) || !hash_equals($_SESSION['public_form_token'], $token)) live_json(403, false, 'Your form session expired. Refresh the page and try again.');
if (trim((string)($_POST['website_url'] ?? '')) !== '') live_json(200, true, 'Seat reserved.');
$limitKeys = array('ip:'.ly_client_ip() => 5);
if (ly_rate_limited('free_register', $limitKeys, 600)) live_json(429, false, 'Too many registrations. Please try again after some time.');

$id = (int)($_POST['marketing_id'] ?? 0);
$name = trim((string)($_POST['name'] ?? ''));
$email = filter_var(trim((string)($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
$phone = ly_clean_phone((string)($_POST['phone'] ?? ''));
if ($id < 1 || $name === '' || !$email || trim((string)($_POST['phone'] ?? '')) === '') live_json(422, false, 'Please enter your name, valid email and phone number.');
if (strlen($name) <= 120 && !ly_valid_name($name)) live_json(422, false, LY_NAME_ERROR);
if ($phone === '') live_json(422, false, LY_PHONE_ERROR);
if (strlen($name) > 120 || strlen($phone) > 30) live_json(422, false, 'Submitted information is too long.');

try {
    $page = ly_find_free_live_page($id);
} catch (RuntimeException $e) {
    live_json(500, false, $e->getMessage());
}
if (!$page) live_json(404, false, 'Free live class is not available.');

$when = !empty($page['session_starts_at']) ? date('d M Y, h:i A', strtotime($page['session_starts_at'])).' IST' : 'To be announced';
$message = 'Free live class registration. Session: '.$when.' | Marketing page ID: '.$id;
if (!ly_save_lead($name, $email, $phone, 'Live Class - '.$page['title'], $message)) live_json(500, false, 'Registration could not be saved.');
ly_rate_hit('free_register', $limitKeys);

$safeTitle = htmlspecialchars($page['title'], ENT_QUOTES, 'UTF-8');
$safeWhen = htmlspecialchars($when, ENT_QUOTES, 'UTF-8');
// Admin > Settings > WhatsApp group: join button in the booking email (empty link = no button).
$group = ly_whatsapp_group_link();
$groupHtml = $group !== '' ? '<div style="margin:22px 0 4px;padding:18px 20px;border-radius:16px;background:#eafaee;border:1px solid #bfe3c6"><p style="margin:0 0 12px;color:#1f5e23;font-weight:700">Join our WhatsApp group for class reminders, the joining link and a daily dose of joy.</p><a href="'.htmlspecialchars($group, ENT_QUOTES, 'UTF-8').'" style="display:inline-block;background:#1fa855;color:#fff;text-decoration:none;padding:12px 20px;border-radius:999px;font-weight:700">Join WhatsApp group</a></div>' : '';
$visitor = ly_email_template('Your free live-class seat is reserved', 'Hello '.$name.', thank you for registering.', '<p><strong>Live class:</strong> '.$safeTitle.'<br><strong>Session:</strong> '.$safeWhen.'</p><p>We will email the private joining details before the session.</p>'.$groupHtml, 'Visit Laughter Yogi', 'https://laughteryogi.in');
$sent = ly_send_email($email, 'Free live class registration - '.$page['title'], $visitor);

$admin = ly_email_template('New free live-class registration', $name.' reserved a free seat.', '<p><strong>Class:</strong> '.$safeTitle.'<br><strong>Session:</strong> '.$safeWhen.'<br><strong>Email:</strong> '.htmlspecialchars($email, ENT_QUOTES, 'UTF-8').'<br><strong>Phone:</strong> '.htmlspecialchars($phone, ENT_QUOTES, 'UTF-8').'</p>', 'Open Live Class leads', 'https://laughteryogi.in/admin/contacts');
ly_send_email(LY_ADMIN_EMAIL, 'New live class lead - '.$page['title'], $admin, $email);

live_json(200, true, $sent ? 'Seat reserved. Please check your email.' : 'Seat reserved. Confirmation email may take a few minutes.');
