<?php
// Streams a lesson PDF to enrolled students only (supports range requests for PDF viewers).
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_session_start();
if (empty($_SESSION['student'])) ly_redirect('login');

$notFound = function (): void { http_response_code(404); exit('PDF not found.'); };

$lessonId = (int)($_GET['id'] ?? 0);
if ($lessonId < 1) $notFound();
$lesson = ly_find_enrolled_lesson(ly_student_id(), $lessonId);
if (!$lesson || empty($lesson['pdf_file'])) $notFound();

$base = realpath(LY_PUBLIC_DIR.'/uploads/lesson-pdfs');
$file = $base ? realpath($base.DIRECTORY_SEPARATOR.basename((string)$lesson['pdf_file'])) : false;
if (!$base || !$file || strpos($file, $base.DIRECTORY_SEPARATOR) !== 0 || !is_file($file)) $notFound();

$displayName = preg_replace('/[^a-z0-9_-]+/i', '-', (string)$lesson['title']);
if ($displayName === '') $displayName = 'lesson-notes';

session_write_close();
ly_stream_file($file, 'application/pdf', $displayName.'.pdf');
