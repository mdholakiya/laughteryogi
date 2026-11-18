<section class="portal-grid">
<?php if ($courses): foreach ($courses as $course):
    $cid = (int) $course['id'];
    ['total' => $totalLessons, 'done' => $doneLessons, 'percent' => $progress] = $course['progress'];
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
<?php endforeach; else: ?>
<article class="learning-card"><h2>No purchased programs yet.</h2><a class="button orange" href="../course.php">Explore programs &rarr;</a></article>
<?php endif; ?>
</section>
