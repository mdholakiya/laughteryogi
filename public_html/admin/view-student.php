<?php
// Admin: everything about one student (profile, courses + progress, payments, forms filled).
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_require_admin();
ly_ensure_last_login_column();

$id = (int)($_GET['id'] ?? 0);
$student = ly_find_student($id);
if (!$student) { http_response_code(404); exit('Student not found'); }

ly_render('admin/view-student', [
    'csrf' => ly_admin_csrf(),
    'student' => $student,
    'courses' => ly_admin_student_courses($id),
    'payments' => ly_admin_student_payments($id),
    'leads' => ly_admin_student_leads((string)$student['email']),
], null);
