<?php
session_start(); include 'config.php';
$id=(int)($_GET['id']??0); $result=@mysqli_query($conn,"SELECT * FROM courses WHERE id=$id LIMIT 1");
if(!$result || !mysqli_num_rows($result)) die('Course not found.'); $course=mysqli_fetch_assoc($result); $price=$course['price_inr']??$course['price']??0;
include 'header.php';
?>
<section class="course-details"><div class="container"><div class="course-box">
<div class="course-image"><img src="course-image.php?file=<?= urlencode((string)($course['thumbnail']??'')) ?>" onerror="this.onerror=null;this.src='images/dip.jpeg'" alt="<?= htmlspecialchars($course['title']) ?>"></div>
<div class="course-content"><span class="pill">Online course</span><h1><?= htmlspecialchars($course['title']) ?></h1><h2>₹<?= number_format((float)$price) ?></h2><p><?= nl2br(htmlspecialchars($course['description']??'')) ?></p><div style="margin-top:30px"><a class="button orange" href="payment.php?course_id=<?= $id ?>">Enroll now · Pay securely →</a></div><small style="display:block;margin-top:14px">After payment, your student account and course access will be activated.</small></div>
</div></div></section><?php include 'footer.php'; ?>
