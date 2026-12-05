<?php
// Downloads the student's certificate (PDF) for a completed course.
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
$uid = ly_require_student();
$cid = (int)($_GET['course_id'] ?? 0);

$cert = $cid ? ly_student_certificate($uid, $cid) : null;
if (!$cert) ly_redirect($cid ? 'course-player?id='.$cid : 'my-courses');

$pdf = ly_certificate_pdf((string)$cert['full_name'], (string)$cert['title'], date('d F Y', strtotime((string)$cert['issued_at'])), (string)$cert['certificate_code']);
$file = 'Laughter-Yogi-Certificate-'.trim(preg_replace('/[^A-Za-z0-9]+/', '-', (string)$cert['title']), '-').'.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="'.$file.'"');
header('Content-Length: '.strlen($pdf));
header('Cache-Control: private, no-store');
echo $pdf;
