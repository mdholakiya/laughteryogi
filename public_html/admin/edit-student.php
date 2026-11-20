<?php
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_require_admin();
$csrf = ly_admin_csrf();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$error = '';

$student = ly_find_student($id);
if (!$student) { http_response_code(404); exit('Student not found'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['full_name'] ?? '');
    $email = filter_var(strtolower(trim($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
    $rawPhone = trim((string)($_POST['phone'] ?? ''));
    $phone = $rawPhone === '' ? '' : ly_clean_phone($rawPhone);
    $password = (string)($_POST['password'] ?? '');

    if (!ly_csrf_valid('admin_csrf', $_POST['csrf_token'] ?? '')) { http_response_code(403); $error = 'Security check failed. Refresh and try again.'; }
    elseif (strlen($name) < 2 || strlen($name) > 120 || !$email || !ly_valid_name($name) || ($rawPhone !== '' && $phone === '')) $error = 'Please enter a valid name, email and phone number.';
    elseif ($password !== '' && (strlen($password) < 8 || strlen($password) > 72 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password))) $error = 'New password must be 8–72 characters with a letter and number.';
    elseif (ly_email_taken($email, $id)) $error = 'This email is already used by another account.';
    elseif (ly_admin_save_student($id, $name, $email, $phone, $password)) ly_redirect('students');
    else $error = 'Student could not be saved.';
}

ly_render('admin/edit-student', ['csrf' => $csrf, 'id' => $id, 'error' => $error, 'student' => $student], null);
