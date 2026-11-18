<?php
session_start();
if (!isset($_SESSION['admin'])) { header('Location: login.php'); exit; }
require '../config.php';
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);
if (empty($_SESSION['admin_csrf'])) $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['admin_csrf'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($csrf, (string)($_POST['csrf_token'] ?? ''))) { http_response_code(403); exit('Security check failed.'); }

$pdfColumn = @mysqli_query($conn, "SHOW COLUMNS FROM lessons LIKE 'pdf_file'");
if (!$pdfColumn || mysqli_num_rows($pdfColumn) === 0) @mysqli_query($conn, "ALTER TABLE lessons ADD COLUMN pdf_file VARCHAR(255) NULL AFTER video_url");

$notice = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? 'add');
    $cid = (int)($_POST['course_id'] ?? 0);
    $title = trim((string)($_POST['title'] ?? ''));
    $url = trim((string)($_POST['video_url'] ?? ''));
    $position = max(1, (int)($_POST['position'] ?? 1));
    $pdfName = '';

    if (!empty($_FILES['lesson_pdf']['name'])) {
        $tmp = (string)($_FILES['lesson_pdf']['tmp_name'] ?? '');
        $size = (int)($_FILES['lesson_pdf']['size'] ?? 0);
        $uploadError = (int)($_FILES['lesson_pdf']['error'] ?? UPLOAD_ERR_NO_FILE);
        $header = '';
        if ($tmp && is_uploaded_file($tmp)) {
            $handle = @fopen($tmp, 'rb');
            if ($handle) { $header = (string)fread($handle, 5); fclose($handle); }
        }
        if ($uploadError !== UPLOAD_ERR_OK || $size < 5 || $size > 20 * 1024 * 1024 || $header !== '%PDF-') {
            $error = 'Please upload a valid PDF file up to 20 MB.';
        } else {
            $uploadDir = '../uploads/lesson-pdfs';
            if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);
            $pdfName = 'lesson-'.bin2hex(random_bytes(12)).'.pdf';
            if (!@move_uploaded_file($tmp, $uploadDir.'/'.$pdfName)) {
                $error = 'PDF could not be uploaded. Please check folder permissions.';
                $pdfName = '';
            }
        }
    }

    if (!$error && $action === 'attach_pdf') {
        $lessonId = (int)($_POST['lesson_id'] ?? 0);
        if ($lessonId > 0 && $pdfName !== '') {
            $oldQuery = mysqli_query($conn, "SELECT pdf_file FROM lessons WHERE id=$lessonId LIMIT 1");
            $oldRow = $oldQuery ? mysqli_fetch_assoc($oldQuery) : null;
            $update = mysqli_prepare($conn, 'UPDATE lessons SET pdf_file=? WHERE id=?');
            mysqli_stmt_bind_param($update, 'si', $pdfName, $lessonId);
            if (mysqli_stmt_execute($update)) {
                $notice = 'PDF attached to lesson successfully.';
                $oldFile = basename((string)($oldRow['pdf_file'] ?? ''));
                if ($oldFile !== '' && is_file('../uploads/lesson-pdfs/'.$oldFile)) @unlink('../uploads/lesson-pdfs/'.$oldFile);
            } else $error = 'PDF could not be attached.';
        } else $error = 'Please choose a valid PDF file.';
    } elseif (!$error && $cid > 0 && $title !== '' && ($url !== '' || $pdfName !== '')) {
        $s = mysqli_prepare($conn, 'INSERT INTO lessons(course_id,title,video_url,pdf_file,position,is_preview,is_locked) VALUES(?,?,?,?,?,0,1)');
        if ($s) {
            mysqli_stmt_bind_param($s, 'isssi', $cid, $title, $url, $pdfName, $position);
            if (mysqli_stmt_execute($s)) $notice = 'Lesson added successfully.';
            else $error = 'Lesson could not be saved.';
        } else $error = 'Lesson PDF database field is not ready.';
    } elseif (!$error) $error = 'Please complete all required fields.';
}
$courses = @mysqli_query($conn, 'SELECT id,title FROM courses ORDER BY title');
$lessons = @mysqli_query($conn, 'SELECT l.*,c.title course_title FROM lessons l JOIN courses c ON c.id=l.course_id ORDER BY c.title,l.position');
?>
<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Lessons</title><link rel="stylesheet" href="css/admin.css"><style>.notice{padding:12px;border-radius:10px;background:#e8f4df;color:#287a43;margin-bottom:15px}.notice.error{background:#ffe7e1;color:#a53a27}.pdf-badge{display:inline-block;padding:5px 9px;border-radius:999px;background:#fff0e2;color:#a94f20;font-weight:700;font-size:12px}</style></head><body>
<?php include 'sidebar.php'; ?>
<main class="main"><header class="topbar"><div><span class="eyebrow">Course content</span><h1>Manage lessons</h1></div></header><section class="content">
<form class="form-box" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf)?>"><input type="hidden" name="action" value="add"><h2>Add lesson</h2>
<?php if ($notice): ?><p class="notice"><?=htmlspecialchars($notice)?></p><?php endif; ?><?php if ($error): ?><p class="notice error"><?=htmlspecialchars($error)?></p><?php endif; ?>
<div class="form-group"><label>Course</label><select name="course_id" required><?php if ($courses) while ($c=mysqli_fetch_assoc($courses)): ?><option value="<?=$c['id']?>"><?=htmlspecialchars($c['title'])?></option><?php endwhile; ?></select></div>
<div class="form-group"><label>Lesson title</label><input name="title" required></div>
<div class="form-group"><label>YouTube video link (optional)</label><input type="url" name="video_url" placeholder="https://www.youtube.com/watch?v=..."></div>
<div class="form-group"><label>Lesson PDF (optional)</label><input type="file" name="lesson_pdf" accept="application/pdf,.pdf"><small>Add a YouTube link, a PDF, or both. Only PDF, maximum 20 MB.</small></div>
<div class="form-group"><label>Lesson number</label><input type="number" name="position" min="1" value="1" required></div><button class="btn btn-primary">Add lesson</button></form>
<div class="table-box" style="margin-top:24px"><table><thead><tr><th>Course</th><th>Lesson</th><th>Order</th><th>Video</th><th>PDF</th><th>Action</th></tr></thead><tbody><?php if ($lessons) while ($l=mysqli_fetch_assoc($lessons)): ?><tr><td><?=htmlspecialchars($l['course_title'])?></td><td><?=htmlspecialchars($l['title'])?></td><td><?=htmlspecialchars($l['position'])?></td><td><?=htmlspecialchars($l['video_url'])?></td><td><?=!empty($l['pdf_file'])?'<span class="pdf-badge">PDF added</span>':'—'?><form method="post" enctype="multipart/form-data" style="display:flex;gap:6px;align-items:center;margin-top:7px"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf)?>"><input type="hidden" name="action" value="attach_pdf"><input type="hidden" name="lesson_id" value="<?=(int)$l['id']?>"><input type="file" name="lesson_pdf" accept="application/pdf,.pdf" required style="max-width:190px"><button class="btn btn-blue" type="submit"><?=!empty($l['pdf_file'])?'Replace':'Add'?> PDF</button></form></td><td><form method="post" action="delete-lesson.php" onsubmit="return confirm('Permanently delete this lesson and its uploaded PDF?')"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf)?>"><input type="hidden" name="id" value="<?=(int)$l['id']?>"><button class="btn btn-red" type="submit">Delete</button></form></td></tr><?php endwhile; ?></tbody></table></div>
</section></main></body></html>
