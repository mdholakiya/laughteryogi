<section class="portal-grid">
<div class="portal-stat"><p>Available programs</p><strong><?= $available ?></strong></div>
<div class="portal-stat"><p>Unlocked programs</p><strong><?= count($enrolled) ?></strong></div>
<div class="portal-stat"><p>Learning access</p><strong>Secure</strong></div>
<?php if ($available): foreach ($courses as $course):
    $cid = (int)($course['id'] ?? 0); $open = isset($enrolled[$cid]);
    $title = (string)($course['title'] ?? 'Laughter Yogi program');
    $description = (string)($course['description'] ?? '');
    $thumb = '../course-image.php?file=' . urlencode((string)($course['thumbnail'] ?? ''));
    ['total' => $totalLessons, 'done' => $doneLessons, 'percent' => $progress] = $course['progress'];
?>
<article class="learning-card library-card"><div class="library-thumb"><img src="<?= htmlspecialchars($thumb, ENT_QUOTES, 'UTF-8') ?>" onerror="this.onerror=null;this.src='../images/dip.jpeg'" alt="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>"><?php if (!$open): ?><b>Locked</b><?php endif; ?></div>
<span class="pill"><?= $open ? 'Unlocked course' : 'Available course' ?></span><h2><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h2><p><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></p><?php if($open): ?><div class="course-mini-progress"><div><span>Course progress</span><strong><?=$doneLessons?>/<?=$totalLessons?> lessons · <?=$progress?>%</strong></div><i><b style="width:<?=$progress?>%"></b></i></div><?php endif; ?>
<?php if ($open): ?><a class="button orange" href="course-player.php?id=<?= $cid ?>">Open course &rarr;</a><?php else: ?><a class="button orange" href="../payment.php?course_id=<?= $cid ?>">Enroll now &rarr;</a><?php endif; ?></article>
<?php endforeach; else: ?><article class="learning-card"><h2>No programs available right now</h2><p>Please check again soon.</p></article><?php endif; ?>
</section>
