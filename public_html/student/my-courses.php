<?php
require 'layout.php';
student_top('My programs', 'courses');
require '../config.php';

$uid = (int) $_SESSION['student'];
$q = @mysqli_query($conn, "SELECT c.* FROM enrollments e JOIN courses c ON c.id=e.course_id WHERE e.user_id=$uid ORDER BY e.enrolled_at DESC");
?>
<section class="portal-grid">
<?php if ($q && mysqli_num_rows($q)): while ($course = mysqli_fetch_assoc($q)):
    $cid = (int) $course['id'];
    $totalLessons = 0;
    $doneLessons = 0;
    $pq = @mysqli_query($conn, "SELECT COUNT(*) total, COALESCE(SUM(lp.completed_at IS NOT NULL),0) done FROM lessons l LEFT JOIN lesson_progress lp ON lp.lesson_id=l.id AND lp.user_id=$uid WHERE l.course_id=$cid");
    if ($pq && ($progressRow = mysqli_fetch_assoc($pq))) {
        $totalLessons = (int) $progressRow['total'];
        $doneLessons = (int) $progressRow['done'];
    }
    $progress = $totalLessons ? round($doneLessons / $totalLessons * 100) : 0;
?>
<article class="learning-card">
    <img src="../course-image.php?file=<?=urlencode((string)($course['thumbnail'] ?? ''))?>" onerror="this.onerror=null;this.src='../images/dip.jpeg'" alt="<?=htmlspecialchars($course['title'])?>">
    <span class="pill">Unlocked</span>
    <h2><?=htmlspecialchars($course['title'])?></h2>
    <p><?=htmlspecialchars($course['description'] ?? '')?></p>
    <div class="my-course-progress-head"><span>Course progress</span><strong><?=$doneLessons?>/<?=$totalLessons?> lessons &middot; <?=$progress?>%</strong></div>
    <div class="progress"><span style="width:<?=$progress?>%"></span></div>
    <a class="button orange" href="course-player.php?id=<?=$cid?>">Open course &rarr;</a>
</article>
<?php endwhile; else: ?>
<article class="learning-card"><h2>No purchased programs yet.</h2><a class="button orange" href="../course.php">Explore programs &rarr;</a></article>
<?php endif; ?>
</section>
<style>.my-course-progress-head{display:flex;justify-content:space-between;gap:12px;margin-top:14px;color:#765f4d;font-size:.82rem}.my-course-progress-head strong{color:#70452d;text-align:right}@media(max-width:520px){.my-course-progress-head{align-items:flex-start;flex-direction:column;gap:2px}.my-course-progress-head strong{text-align:left}}</style>
<?php student_bottom(); ?>
