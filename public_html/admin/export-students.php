<?php
// Admin: download all students as a CSV file (opens in Excel / Google Sheets).
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_require_admin();

$rows = ly_admin_students_export();
// A cell starting with = + - @ could run as a formula in Excel, so it is prefixed with '.
$cell = function ($value): string {
    $value = (string)($value ?? '');
    return ($value !== '' && strpos('=+-@', $value[0]) !== false) ? "'".$value : $value;
};
$date = fn($v) => $v ? date('d-m-Y h:i A', strtotime((string)$v)) : '';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="students-'.date('Y-m-d').'.csv"');
header('Cache-Control: no-store');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // lets Excel read Hindi/Gujarati names correctly
fputcsv($out, ['ID', 'Name', 'Email', 'Phone', 'Joined', 'Email verified', 'First login', 'Last login', 'Courses', 'Total paid (INR)'], ',', '"', '');
foreach ($rows as $r) {
    fputcsv($out, [
        (int)$r['id'], $cell($r['full_name']), $cell($r['email']), $cell($r['phone']),
        $date($r['created_at']), $r['first_login_at'] ? 'Yes' : 'No', $date($r['first_login_at']), $date($r['last_login_at']),
        $cell($r['courses']), number_format((float)$r['total_paid'], 2, '.', ''),
    ], ',', '"', '');
}
fclose($out);
