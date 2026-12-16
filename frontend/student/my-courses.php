<?php if ($courses): ?>
<section class="mc-grid">
<?php foreach ($courses as $course):
    $cid = (int) $course['id'];
    ['total' => $totalLessons, 'done' => $doneLessons, 'percent' => $progress] = $course['progress'];
    $completed = !empty($course['completed']);
    $state = $completed ? ['done', 'Completed ✓'] : ($doneLessons > 0 ? ['going', 'In progress'] : ['new', 'Not started']);
?>
<article class="mc-card">
    <a class="mc-thumb" href="course-player?id=<?=$cid?>" tabindex="-1" aria-hidden="true">
        <img src="../course-image?file=<?=urlencode((string)($course['thumbnail'] ?? ''))?>" onerror="this.onerror=null;this.src='../images/dip.jpeg'" alt="" loading="lazy">
        <span class="mc-state is-<?=$state[0]?>"><?=$state[1]?></span>
    </a>
    <div class="mc-body">
        <h2><a href="course-player?id=<?=$cid?>"><?=htmlspecialchars(trim((string)$course['title']))?></a></h2>
        <?php if (trim((string)($course['description'] ?? '')) !== ''): ?><p class="mc-desc"><?=htmlspecialchars(trim((string)$course['description']))?></p><?php endif; ?>
        <div class="mc-progress" title="<?=$doneLessons?> of <?=$totalLessons?> lessons done">
            <div><span><?=$doneLessons?>/<?=$totalLessons?> lessons</span><b><?=$progress?>%</b></div>
            <i><b style="width:<?=$progress?>%"></b></i>
        </div>
        <div class="mc-actions">
            <a class="mc-btn mc-main" href="course-player?id=<?=$cid?>"><?= $completed ? 'Open course' : ($doneLessons > 0 ? 'Continue' : 'Start course') ?> &rarr;</a>
            <?php if ($completed): ?>
            <a class="mc-btn mc-cert" href="certificate?course_id=<?=$cid?>">&#11015; Certificate</a>
            <?php if (!empty($course['reviewed'])): ?><span class="mc-btn mc-reviewed">&#10003; Reviewed</span>
            <?php else: ?><a class="mc-btn mc-review" href="review?course_id=<?=$cid?>">&#11088; Write a review</a><?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</article>
<?php endforeach; ?>
</section>
<?php else: ?>
<section class="portal-grid"><article class="learning-card"><h2>No purchased programs yet.</h2><a class="button orange" href="../course">Explore programs &rarr;</a></article></section>
<?php endif; ?>
