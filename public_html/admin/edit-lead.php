<?php
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_require_admin();
$csrf = ly_admin_csrf();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$error = '';

$lead = ly_find_lead($id);
if (!$lead) { http_response_code(404); exit('Lead not found'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $rawPhone = trim($_POST['phone'] ?? '');
    $phone = $rawPhone === '' ? '' : ly_clean_phone($rawPhone);
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (!ly_csrf_valid('admin_csrf', $_POST['csrf_token'] ?? '')) { http_response_code(403); $error = 'Security check failed. Refresh and try again.'; }
    elseif (strlen($name) < 2 || strlen($name) > 120 || !$email || ($rawPhone !== '' && $phone === '') || strlen($subject) > 150 || strlen($message) > 5000) $error = 'Please enter valid information within the allowed length.';
    elseif (ly_update_lead($id, $name, $email, $phone, $subject, $message)) ly_redirect('contacts');
    else $error = 'Lead could not be saved.';
}

ly_render('admin/edit-lead', ['csrf' => $csrf, 'id' => $id, 'error' => $error, 'lead' => $lead], null);
