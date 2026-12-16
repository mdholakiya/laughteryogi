<?php if ($review): $stars = max(1, min(5, (int)$review['rating'])); ?>
<section class="settings-card review-card review-thanks">
<div class="review-thanks-icon" aria-hidden="true">🙏</div>
<h2>Thank you for your review!</h2>
<p class="review-thanks-text"><?= $justSent ? 'We really appreciate you taking the time to share your experience. It will appear on the website after a quick check.' : 'You have already reviewed this course. We really appreciate your feedback.' ?></p>
<div class="review-mine">
<p class="review-course"><?= ly_e(trim((string)$course['title'])) ?></p>
<span class="review-mine-stars" role="img" aria-label="<?= $stars ?> out of 5 stars"><?= str_repeat('★', $stars) ?><i><?= str_repeat('★', 5 - $stars) ?></i></span>
<p class="review-mine-text"><?= nl2br(ly_e($review['comment'])) ?></p>
</div>
<div class="review-actions">
<a class="button orange" href="my-courses">← My courses</a>
<?php if (!empty($review['show_home']) && ($review['status'] ?? '') !== 'deleted'): ?><a class="button review-back" href="../course-detail?id=<?= (int)$cid ?>#reviews">See it on the course page</a><?php endif; ?>
</div>
</section>
<?php else: ?>
<?php if ($message): ?><div class="profile-message error" role="alert"><?= ly_e($message) ?></div><?php endif; ?>
<form class="settings-card review-card" method="post" action="review?course_id=<?= (int)$cid ?>">
<input type="hidden" name="csrf_token" value="<?= ly_e($csrf) ?>">
<input type="hidden" name="course_id" value="<?= (int)$cid ?>">
<p class="review-course">Course completed ✓</p>
<h2><?= ly_e(trim((string)$course['title'])) ?></h2>

<fieldset class="review-stars">
<legend>How would you rate this course?</legend>
<div class="star-pick">
<?php for ($s = 5; $s >= 1; $s--): ?>
<input type="radio" id="star<?= $s ?>" name="rating" value="<?= $s ?>"<?= $rating === $s ? ' checked' : '' ?> required><label for="star<?= $s ?>" title="<?= $s ?> star<?= $s > 1 ? 's' : '' ?>">★</label>
<?php endfor; ?>
</div>
<span class="star-text" id="starText"></span>
</fieldset>

<label>Your review
<textarea name="comment" rows="6" minlength="<?= LY_REVIEW_MIN ?>" maxlength="<?= LY_REVIEW_MAX ?>" placeholder="What did you like? How did the course help you?" required><?= ly_e($comment) ?></textarea>
<small class="review-help"><span id="reviewCount"><?= mb_strlen($comment) ?></span>/<?= LY_REVIEW_MAX ?> · Shown on the website as <b><?= ly_e($publicName) ?></b> · You can send a review only once</small>
</label>

<div class="review-actions">
<button class="button orange" type="submit">Submit review</button>
<a class="button review-back" href="my-courses">← My courses</a>
</div>
</form>
<script>(function(){
var words={1:'Poor',2:'Fair',3:'Good',4:'Very good',5:'Excellent'},text=document.getElementById('starText');
function show(){var c=document.querySelector('.star-pick input:checked');text.textContent=c?words[c.value]:'';}
document.querySelectorAll('.star-pick input').forEach(function(i){i.addEventListener('change',show)});show();
var form=document.querySelector('.review-card'),area=form.querySelector('textarea'),count=document.getElementById('reviewCount');
area.addEventListener('input',function(){count.textContent=area.value.length});
form.addEventListener('submit',function(){var b=form.querySelector('button[type=submit]');setTimeout(function(){b.disabled=true;b.textContent='Sending…';},0);});
})();</script>
<?php endif; ?>
