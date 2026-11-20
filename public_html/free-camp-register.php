<?php
// Handles the "Sunday free camp" popup form (AJAX, returns JSON).
require_once dirname(__DIR__).'/backend/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') ly_json(405, ['ok' => false, 'message' => 'Method not allowed.']);

// Spam protection: page token, hidden bot field, and max 5 registrations per IP per 10 minutes.
ly_session_start();
$token = (string)($_POST['form_token'] ?? '');
if (empty($_SESSION['public_form_token']) || !hash_equals($_SESSION['public_form_token'], $token)) {
    ly_json(403, ['ok' => false, 'message' => 'Your form session expired. Refresh the page and try again.']);
}
if (trim((string)($_POST['website_url'] ?? '')) !== '') ly_json(200, ['ok' => true, 'message' => 'Thank you for registration.']);
$limitKeys = ['ip:'.ly_client_ip() => 5];
if (ly_rate_limited('free_register', $limitKeys, 600)) ly_json(429, ['ok' => false, 'message' => 'Too many registrations. Please try again after some time.']);

$name = trim((string)($_POST['name'] ?? ''));
$email = filter_var(trim((string)($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
$phone = ly_clean_phone((string)($_POST['phone'] ?? ''));
$eventName = trim((string)($_POST['event_name'] ?? 'Sunday Free Camp'));

if ($name === '' || !$email || trim((string)($_POST['phone'] ?? '')) === '') ly_json(422, ['ok' => false, 'message' => 'Please enter your name, valid email and phone number.']);
if (strlen($name) <= 120 && !ly_valid_name($name)) ly_json(422, ['ok' => false, 'message' => LY_NAME_ERROR]);
if ($phone === '') ly_json(422, ['ok' => false, 'message' => LY_PHONE_ERROR]);
if (strlen($name) > 120 || strlen($phone) > 30 || strlen($eventName) > 180) ly_json(422, ['ok' => false, 'message' => 'Submitted information is too long.']);
if ($eventName === '') $eventName = 'Sunday Free Camp';

if (!ly_save_lead($name, $email, $phone, 'Event Registration - '.$eventName, 'Registered from the homepage event form.')) {
    ly_json(500, ['ok' => false, 'message' => 'Registration could not be saved.']);
}
ly_rate_hit('free_register', $limitKeys);

$safeEvent = htmlspecialchars($eventName, ENT_QUOTES, 'UTF-8');
$visitor = ly_email_template('Thank you for registration', 'Hello '.$name.', your seat request is registered.', '<p>We are happy to have you with us.</p><p><strong>Event:</strong> '.$safeEvent.'</p><p>Our team will email the reminder and joining details before the session.</p>', 'Visit Laughter Yogi', 'https://laughteryogi.in');
$visitorSent = ly_send_email($email, 'Thank you for registration - '.$eventName, $visitor);

$admin = ly_email_template('New event registration', $name.' registered from the homepage.', '<p><strong>Event:</strong> '.$safeEvent.'<br><strong>Name:</strong> '.htmlspecialchars($name, ENT_QUOTES, 'UTF-8').'<br><strong>Email:</strong> '.htmlspecialchars($email, ENT_QUOTES, 'UTF-8').'<br><strong>Phone:</strong> '.htmlspecialchars($phone, ENT_QUOTES, 'UTF-8').'</p>', 'Open leads', 'https://laughteryogi.in/admin/contacts');
ly_send_email(LY_ADMIN_EMAIL, 'New registration - '.$eventName.' - '.$name, $admin, $email);

ly_json(200, ['ok' => true, 'message' => $visitorSent ? 'Thank you for registration. Please check your email.' : 'Registration saved. Confirmation email may take a few minutes.']);
