<?php
session_start();
if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; }
require '../config.php';
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);
$id = (int)($_GET['id'] ?? 0);
if ($id < 1) { header('Location: manage-courses.php'); exit; }
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS course_page_content(course_id BIGINT UNSIGNED PRIMARY KEY,instructor VARCHAR(120) NULL,duration_text VARCHAR(80) NULL,about_text TEXT NULL,practice_points TEXT NULL,curriculum LONGTEXT NULL,includes_text TEXT NULL,includes_images LONGTEXT NULL,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)");
@mysqli_query($conn, "ALTER TABLE course_page_content ADD COLUMN includes_images LONGTEXT NULL AFTER includes_text");
$cq = mysqli_query($conn, "SELECT id,title FROM courses WHERE id=$id LIMIT 1");
$course = $cq ? mysqli_fetch_assoc($cq) : null;
if (!$course) die('Course not found');
if (empty($_SESSION['course_page_csrf'])) $_SESSION['course_page_csrf'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['course_page_csrf'];
$notice = '';
$noticeClass = 'notice';
$pq = mysqli_query($conn, "SELECT * FROM course_page_content WHERE course_id=$id LIMIT 1");
$p = $pq ? (mysqli_fetch_assoc($pq) ?: array()) : array();
$savedImages = json_decode((string)($p['includes_images'] ?? ''), true);
if (!is_array($savedImages)) $savedImages = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string)($_POST['csrf_token'] ?? ''))) {
        $notice = 'Security check failed.';
        $noticeClass = 'notice error';
    } else {
        $oldImages = $savedImages;
        $uploadedThisRequest = array();
        $instructor = trim((string)($_POST['instructor'] ?? ''));
        $duration = trim((string)($_POST['duration_text'] ?? ''));
        $about = trim((string)($_POST['about_text'] ?? ''));
        $practice = trim((string)($_POST['practice_points'] ?? ''));
        $curriculum = trim((string)($_POST['curriculum'] ?? ''));
        $includes = trim((string)($_POST['includes_text'] ?? ''));
        if (!empty($_POST['remove_include_images'])) $savedImages = array();
        $newImages = array();
        if (!empty($_FILES['includes_images']['name']) && is_array($_FILES['includes_images']['name'])) {
            $uploadDir = '../uploads/course-includes';
            if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);
            $mimeExtensions = array('image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp');
            foreach ($_FILES['includes_images']['name'] as $key => $originalName) {
                if ($originalName === '' || ($_FILES['includes_images']['error'][$key] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
                $tmp = $_FILES['includes_images']['tmp_name'][$key] ?? '';
                $size = (int)($_FILES['includes_images']['size'][$key] ?? 0);
                $imageInfo = $tmp && is_uploaded_file($tmp) ? @getimagesize($tmp) : false;
                $mime = $imageInfo['mime'] ?? '';
                if (!$imageInfo || !isset($mimeExtensions[$mime]) || $size > 5 * 1024 * 1024) continue;
                $filename = 'include-'.$id.'-'.bin2hex(random_bytes(7)).'.'.$mimeExtensions[$mime];
                if (@move_uploaded_file($tmp, $uploadDir.'/'.$filename)) { $newImages[] = $filename; $uploadedThisRequest[] = $filename; }
            }
            if ($newImages) $savedImages = $newImages;
        }
        $imagesJson = json_encode(array_values($savedImages));
        $sql = 'INSERT INTO course_page_content(course_id,instructor,duration_text,about_text,practice_points,curriculum,includes_text,includes_images) VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE instructor=VALUES(instructor),duration_text=VALUES(duration_text),about_text=VALUES(about_text),practice_points=VALUES(practice_points),curriculum=VALUES(curriculum),includes_text=VALUES(includes_text),includes_images=VALUES(includes_images)';
        $s = mysqli_prepare($conn, $sql);
        if ($s) {
            mysqli_stmt_bind_param($s, 'isssssss', $id, $instructor, $duration, $about, $practice, $curriculum, $includes, $imagesJson);
            $saved = mysqli_stmt_execute($s);
            $notice = $saved ? 'Course page saved successfully.' : 'Save failed.';
            $deleteImages = $saved ? array_diff($oldImages, $savedImages) : $uploadedThisRequest;
            $imageBase = realpath('../uploads/course-includes');
            if ($imageBase) foreach ($deleteImages as $deleteImage) {
                $target = realpath($imageBase.DIRECTORY_SEPARATOR.basename((string)$deleteImage));
                if ($target && is_file($target) && strpos($target,$imageBase.DIRECTORY_SEPARATOR)===0) @unlink($target);
            }
        } else $notice = 'Save failed.';
        if ($notice === 'Save failed.') $noticeClass = 'notice error';
        $pq = mysqli_query($conn, "SELECT * FROM course_page_content WHERE course_id=$id LIMIT 1");
        $p = $pq ? (mysqli_fetch_assoc($pq) ?: array()) : array();
        $savedImages = json_decode((string)($p['includes_images'] ?? ''), true);
        if (!is_array($savedImages)) $savedImages = array();
    }
}
?>
<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Edit Course Page</title><link rel="stylesheet" href="css/admin.css"><style>.wide{max-width:920px}.help{display:block;color:#746b64;font-size:.78rem;margin-top:6px}.actions{display:flex;gap:10px;flex-wrap:wrap}.notice{padding:12px;background:#e8f4df;color:#287a43;border-radius:10px}.notice.error{background:#ffe6e0;color:#a02c1d}.current-images{display:flex;gap:10px;flex-wrap:wrap;margin:12px 0}.current-images img{width:120px;height:82px;object-fit:cover;border-radius:10px;border:1px solid #eadfd2}.check-row{display:flex;align-items:center;gap:8px;margin-top:10px}.check-row input{width:auto}</style></head><body>
<?php include 'sidebar.php'; ?>
<main class="main"><header class="topbar"><div><span class="eyebrow">Course sales page</span><h1><?=htmlspecialchars($course['title'])?></h1></div><div class="actions"><a class="btn btn-blue" target="_blank" href="../course-detail.php?id=<?=$id?>">Preview page</a><a class="btn btn-blue" href="edit-course.php?id=<?=$id?>">Edit price & image</a></div></header>
<section class="content"><form class="form-box wide" method="post" enctype="multipart/form-data">
<?php if ($notice): ?><p class="<?=$noticeClass?>"><?=htmlspecialchars($notice)?></p><?php endif; ?>
<h2>Page content</h2>
<div class="form-group"><label>Instructor name</label><input name="instructor" value="<?=htmlspecialchars($p['instructor'] ?? 'Laughter Yogi')?>"></div>
<div class="form-group"><label>Duration text</label><input name="duration_text" placeholder="24 days" value="<?=htmlspecialchars($p['duration_text'] ?? '')?>"></div>
<div class="form-group"><label>About this course</label><textarea name="about_text" rows="5"><?=htmlspecialchars($p['about_text'] ?? '')?></textarea></div>
<div class="form-group"><label>What you’ll practise</label><textarea name="practice_points" rows="6" placeholder="Breathing practice&#10;Stress relief&#10;Emotional balance"><?=htmlspecialchars($p['practice_points'] ?? '')?></textarea><small class="help">Write one point on each line.</small></div>
<div class="form-group"><label>Inside the course curriculum (optional)</label><textarea name="curriculum" rows="10" placeholder="Foundations | Introduction to laughter yoga | 15 min&#10;Foundations | Breathing practice | 20 min"><?=htmlspecialchars($p['curriculum'] ?? '')?></textarea><small class="help">When this is empty, the entire “Inside the course” section stays hidden.</small></div>
<div class="form-group"><label>This course includes — text</label><textarea name="includes_text" rows="6" placeholder="24 powerful lessons&#10;PDF and detailed notes&#10;Practice audios"><?=htmlspecialchars($p['includes_text'] ?? '')?></textarea><small class="help">Write one item on each line.</small></div>
<div class="form-group"><label>This course includes — photos</label><input type="file" name="includes_images[]" accept="image/jpeg,image/png,image/webp" multiple><small class="help">Select photos together in the same order as the text lines. JPG, PNG or WEBP; maximum 5 MB each. Uploading new photos replaces the current photo set.</small>
<?php if ($savedImages): ?><div class="current-images"><?php foreach ($savedImages as $image): ?><img src="../uploads/course-includes/<?=rawurlencode(basename($image))?>" alt="Uploaded include photo"><?php endforeach; ?></div><label class="check-row"><input type="checkbox" name="remove_include_images" value="1"> Remove all current photos</label><?php endif; ?>
</div><input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf)?>"><button class="btn btn-primary" type="submit">Save course page →</button>
</form></section></main></body></html>
