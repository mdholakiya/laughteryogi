<?php
// Streams an uploaded lesson video to enrolled students only, once the earlier lessons are done.
// The file itself sits in uploads/lesson-videos, which blocks direct web access.
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_session_start();
if (empty($_SESSION['student'])) { http_response_code(401); exit('Please log in.'); }

$notFound = function (): void { http_response_code(404); exit('Video not found.'); };

$uid = ly_student_id();
$lessonId = (int)($_GET['id'] ?? 0);
if ($lessonId < 1) $notFound();
ly_ensure_lesson_columns();
$lesson = ly_find_enrolled_lesson($uid, $lessonId);
if (!$lesson || empty($lesson['video_file'])) $notFound();
if (ly_has_unfinished_lessons_before($uid, (int)$lesson['course_id'], (int)$lesson['position'])) { http_response_code(403); exit('Please finish the earlier lessons first.'); }

$base = realpath(LY_PUBLIC_DIR.'/uploads/lesson-videos');
$file = $base ? realpath($base.DIRECTORY_SEPARATOR.basename((string)$lesson['video_file'])) : false;
if (!$base || !$file || strpos($file, $base.DIRECTORY_SEPARATOR) !== 0 || !is_file($file)) $notFound();

session_write_close(); // let the student use other pages while the video streams
$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
ly_stream_file($file, $ext === 'webm' ? 'video/webm' : 'video/mp4', 'lesson-'.$lessonId.'.'.$ext);
