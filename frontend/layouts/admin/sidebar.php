<?php $current=basename($_SERVER['PHP_SELF']); $liveEdit=$current==='edit-marketing.php'&&!empty($GLOBALS['adminLiveEdit']); ?>
<aside class="sidebar">
 <a class="admin-brand" href="dashboard"><img src="../images/Logo.png" alt="Laughter Yogi"><span>Laughter <br>Yogi</span></a>
 <button class="side-toggle" type="button" aria-expanded="false" aria-controls="adminNav" onclick="var s=this.closest('.sidebar'),o=s.classList.toggle('open');this.setAttribute('aria-expanded',o);this.textContent=o?'✕ Close':'☰ Menu'">☰ Menu</button>
 <p class="side-label">Website management</p>
 <nav id="adminNav">
  <a class="<?=$current==='dashboard.php'?'active':''?>" href="dashboard">Overview</a>
  <a class="<?=in_array($current,['manage-courses.php','add-course.php','edit-course.php','course-page.php'])?'active':''?>" href="manage-courses">Courses</a>
  <a class="<?=$current==='lessons.php'?'active':''?>" href="lessons">Lessons</a>
  <a class="<?=$current==='payments.php'?'active':''?>" href="payments">Payments</a>
  <a class="<?=$current==='reviews.php'?'active':''?>" href="reviews">Reviews</a>
  <a class="<?=$current==='reels.php'?'active':''?>" href="reels">Video reels</a>
  <a class="<?=in_array($current,['students.php','edit-student.php','view-student.php'])?'active':''?>" href="students">Students</a>
  <a class="<?=in_array($current,['contacts.php','edit-lead.php'])?'active':''?>" href="contacts">Contact leads</a>
  <a class="<?=$current==='messages.php'?'active':''?>" href="messages">Messages</a>
  <a class="<?=$current==='settings.php'?'active':''?>" href="settings">Next calendar event</a>
  <a class="<?=$current==='program-offer.php'?'active':''?>" href="program-offer">Program video offer</a>
  <a class="<?=($current==='marketing.php'||($current==='edit-marketing.php'&&!$liveEdit))?'active':''?>" href="marketing">Marketing Course Pages</a>
  <a class="<?=($current==='live-marketing.php'||$liveEdit)?'active':''?>" href="live-marketing">Marketing Live Pages</a>
 </nav>
 <div class="side-bottom"><a href="../" target="_blank">View website</a><a href="logout" data-confirm="You will need the admin email and password to log in again." data-confirm-title="Sign out?" data-confirm-ok="Yes, sign out" data-confirm-danger="0">Sign out</a></div>
</aside>
<script src="<?= ly_asset('../assets/js/forms.js') ?>" defer></script>
