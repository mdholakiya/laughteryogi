<?php
require_once 'layout.php';
student_top('Your joyful space');
require_once '../config.php';
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);

$uid = (int)($_SESSION['student'] ?? 0);
$courses = false;
$enrolled = array();
if (isset($conn) && $conn instanceof mysqli) {
    $courses = @mysqli_query($conn, "SELECT * FROM courses WHERE status IN ('published','Active','active') ORDER BY id DESC");
    $enrol = @mysqli_query($conn, 'SELECT course_id FROM enrollments WHERE user_id=' . $uid);
    if ($enrol) while ($row = mysqli_fetch_assoc($enrol)) $enrolled[(int)$row['course_id']] = true;
}
$available = $courses ? mysqli_num_rows($courses) : 0;
?>
<section class="portal-grid">
<div class="portal-stat"><p>Available programs</p><strong><?= $available ?></strong></div>
<div class="portal-stat"><p>Unlocked programs</p><strong><?= count($enrolled) ?></strong></div>
<div class="portal-stat"><p>Learning access</p><strong>Secure</strong></div>
<?php if ($courses && $available): while ($course = mysqli_fetch_assoc($courses)):
    $cid = (int)($course['id'] ?? 0); $open = isset($enrolled[$cid]);
    $title = (string)($course['title'] ?? 'Laughter Yogi program');
    $description = (string)($course['description'] ?? '');
    $thumb = '../course-image.php?file=' . urlencode((string)($course['thumbnail'] ?? ''));
    $totalLessons=0; $doneLessons=0;
    $pq=@mysqli_query($conn,"SELECT COUNT(*) total, COALESCE(SUM(lp.completed_at IS NOT NULL),0) done FROM lessons l LEFT JOIN lesson_progress lp ON lp.lesson_id=l.id AND lp.user_id=$uid WHERE l.course_id=$cid");
    if($pq&&($pr=mysqli_fetch_assoc($pq))){$totalLessons=(int)$pr['total'];$doneLessons=(int)$pr['done'];}
    $progress=$totalLessons?round($doneLessons/$totalLessons*100):0;
?>
<article class="learning-card library-card"><div class="library-thumb"><img src="<?= htmlspecialchars($thumb, ENT_QUOTES, 'UTF-8') ?>" onerror="this.onerror=null;this.src='../images/dip.jpeg'" alt="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>"><?php if (!$open): ?><b>Locked</b><?php endif; ?></div>
<span class="pill"><?= $open ? 'Unlocked course' : 'Available course' ?></span><h2><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h2><p><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></p><?php if($open): ?><div class="course-mini-progress"><div><span>Course progress</span><strong><?=$doneLessons?>/<?=$totalLessons?> lessons · <?=$progress?>%</strong></div><i><b style="width:<?=$progress?>%"></b></i></div><?php endif; ?>
<?php if ($open): ?><a class="button orange" href="course-player.php?id=<?= $cid ?>">Open course &rarr;</a><?php else: ?><a class="button orange" href="../payment.php?course_id=<?= $cid ?>">Enroll now &rarr;</a><?php endif; ?></article>
<?php endwhile; else: ?><article class="learning-card"><h2>No programs available right now</h2><p>Please check again soon.</p></article><?php endif; ?>
</section>
<style>
.portal-grid{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr));gap:22px;align-items:start}
.portal-stat{min-height:112px!important;padding:22px 26px!important}
.portal-stat strong{font-size:2.2rem!important}
.library-card{position:relative;grid-column:auto!important;min-width:0!important;padding:0 20px 20px!important;overflow:hidden}
.library-thumb{position:relative;margin:0 -20px 16px!important}
.library-thumb img{display:block;width:100%;height:145px;object-fit:cover;border-radius:16px 16px 0 0}
.library-thumb b{position:absolute;right:12px;top:12px;background:#2c211a;color:#fff;padding:7px 11px;border-radius:999px;font-size:.76rem}
.library-card h2{font-size:1.35rem!important;margin:10px 0 6px!important}.library-card p{font-size:.92rem!important;min-height:40px}
.course-mini-progress{margin:14px 0;color:#765f4d;font-size:.78rem}.course-mini-progress>div{display:flex;justify-content:space-between;gap:8px}.course-mini-progress strong{color:#70452d}.course-mini-progress i{display:block;height:7px;background:#f2e9df;border-radius:8px;overflow:hidden;margin-top:7px}.course-mini-progress i b{display:block;height:100%;background:#ef7431;border-radius:8px}
.library-card .button{display:inline-block;margin-top:12px!important;padding:11px 16px!important;font-size:.9rem!important}
@media(max-width:1050px){.portal-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.portal-stat:last-of-type{grid-column:span 2}}
@media(max-width:680px){.portal-grid{grid-template-columns:1fr}.portal-stat:last-of-type{grid-column:auto}.library-thumb img{height:170px}}
</style>
<?php student_bottom(); ?>
