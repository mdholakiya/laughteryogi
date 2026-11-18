<?php $current=basename($_SERVER['PHP_SELF']); ?>
<aside class="sidebar">
 <a class="admin-brand" href="dashboard.php"><img src="../images/Logo.png" alt="Laughter Yogi"><span>Laughter<br>Yogi</span></a>
 <p class="side-label">Website management</p>
 <nav>
  <a class="<?=$current==='dashboard.php'?'active':''?>" href="dashboard.php">Overview</a>
  <a class="<?=in_array($current,['manage-courses.php','add-course.php','edit-course.php'])?'active':''?>" href="manage-courses.php">Courses</a>
  <a class="<?=$current==='lessons.php'?'active':''?>" href="lessons.php">Lessons</a>
  <a class="<?=$current==='payments.php'?'active':''?>" href="payments.php">Payments</a>
  <a class="<?=$current==='students.php'?'active':''?>" href="students.php">Students</a>
  <a class="<?=$current==='contacts.php'?'active':''?>" href="contacts.php">Contact leads</a>
  <a class="<?=$current==='messages.php'?'active':''?>" href="messages.php">Messages</a>
  <a class="<?=$current==='settings.php'?'active':''?>" href="settings.php">Homepage settings</a>
  <a class="<?=$current==='program-offer.php'?'active':''?>" href="program-offer.php">Program video offer</a>
  <a class="<?=in_array($current,['marketing.php'])?'active':''?>" href="marketing.php">Marketing Course Pages</a>
  <a class="<?=in_array($current,['live-marketing.php','edit-marketing.php'])?'active':''?>" href="live-marketing.php">Marketing Live Pages</a>
 </nav>
 <div class="side-bottom"><a href="../index.php" target="_blank">View website</a><a href="logout.php">Sign out</a></div>
</aside>
