<?php
$title = (string)$course['title'];
$shortText = trim((string)($course['description'] ?? ''));
$aboutText = trim((string)($course['about_text'] ?? ''));
if ($shortText === '') { $shortText = $aboutText; $aboutText = ''; }
if ($aboutText === $shortText) $aboutText = '';
$hasVideo = $preview && is_file($preview);
$off = ly_percent_off($price, $original);
?>
<div class="cd-sticky" id="cdSticky" aria-hidden="true"><div class="cd-sticky-in"><span class="cd-sticky-title"><?=htmlspecialchars($title)?></span><?php if($owned):?><a class="button orange" href="student/course-player?id=<?=$id?>">Go to my course →</a><?php else:?><strong class="js-bar-price">₹<?=number_format($price)?></strong><a class="button orange js-enroll" href="payment?course_id=<?=$id?>">Enroll now →</a><?php endif;?></div></div>

<section class="cd"><div class="cd-wrap">

<header class="cd-head">
  <span class="detail-kicker">Laughter Yogi program</span>
  <h1 class="detail-title"><?=htmlspecialchars($title)?></h1>
  <?php if(!empty($rating['count'])):?><a class="cd-rating-link" href="#reviews"><span aria-hidden="true">★</span> <?=number_format((float)$rating['average'],1)?> <small>(<?=$rating['count']?> review<?=$rating['count']===1?'':'s'?>)</small></a><?php endif;?>
  <?php if($shortText!==''):?><p class="cd-clamp" id="cdIntro"><?=nl2br(htmlspecialchars($shortText))?></p><button class="cd-more" type="button" data-more="cdIntro" hidden>See more</button><?php endif;?>
</header>

<div class="detail-media"><?php if($hasVideo):?><video id="coursePreviewVideo" controls onplay="this.muted=false;this.volume=1" playsinline preload="metadata" poster="<?=$thumb?>"><source src="<?=htmlspecialchars($preview)?>" type="video/mp4"></video><?php else:?><img src="<?=$thumb?>" onerror="this.onerror=null;this.src='images/dip.jpeg'" alt="<?=htmlspecialchars($title)?>"><?php endif;?></div>

<div class="cd-card cd-buy" id="cdBuy">
  <div class="preview-offer" id="previewOffer"><span>🎁 Your exclusive offer · ends in</span><strong id="previewTimer"></strong></div>
  <span class="price-label">Complete course access</span>
  <div class="detail-price"><span id="detailCurrentPrice">₹<?=number_format($price)?></span><del id="detailOldPrice" hidden>₹<?=number_format($price)?></del><?php if($off):?><span class="cd-original" id="detailOriginal"><del>₹<?=number_format($original)?></del><span class="cd-off"><?=$off?>% OFF</span></span><?php endif;?></div>
  <?php if($owned):?><a class="button orange" href="student/course-player?id=<?=$id?>">Go to my course →</a><p class="secure-note">✓ You are enrolled in this course</p>
  <?php else:?><a class="button orange js-enroll" href="payment?course_id=<?=$id?>">Enroll now →</a><p class="secure-note">🔒 Secure payment · Instant course access</p><?php endif;?>
  <div class="cd-chips"><span>◷ <?=htmlspecialchars($course['duration_text']?:'Self-paced')?></span><span>♙ <?=htmlspecialchars($course['instructor']?:'Laughter Yogi')?></span><?php if($lessons):?><span>▷ <?=count($lessons)?> lessons</span><?php endif;?></div>
</div>

<?php if($points):?><section class="cd-card"><h2>What you’ll practise</h2><ul class="cd-checks"><?php foreach($points as $point):?><li><?=htmlspecialchars($point)?></li><?php endforeach;?></ul></section><?php endif;?>

<?php if($lessons):?><section class="cd-card lesson-list"><h2>Course lessons</h2><p class="lesson-count"><?=count($lessons)?> lessons</p><ol><?php foreach($lessons as $lesson):?><li><span><?=htmlspecialchars($lesson['title'])?></span><?php if(!empty($lesson['is_preview'])):?><small class="free">Free preview</small><?php elseif(!$owned):?><small>🔒</small><?php endif;?></li><?php endforeach;?></ol></section><?php endif;?>

<?php if($groups):?><section class="cd-card"><h2>Inside the course</h2><p class="lesson-count"><?=count($groups)?> parts · <?=array_sum(array_map('count',$groups))?> sessions</p><?php foreach($groups as $name=>$groupLessons):?><details class="course-part"><summary><?=htmlspecialchars($name)?><span><?=count($groupLessons)?> sessions</span></summary><?php foreach($groupLessons as $lesson):?><div class="lesson-row"><span>▷ <?=htmlspecialchars($lesson[0])?></span><small><?=htmlspecialchars($lesson[1])?></small></div><?php endforeach;?></details><?php endforeach;?></section><?php endif;?>

<?php if($includes):?><section class="cd-includes"><h2>This course includes</h2><div class="cd-slider"><div class="cd-track" id="cdTrack"><?php foreach($includes as $includeIndex=>$item):$includeImage=!empty($includeImages[$includeIndex])?'uploads/course-includes/'.rawurlencode(basename($includeImages[$includeIndex])):$thumb;?><figure class="cd-slide"><img src="<?=$includeImage?>" onerror="this.onerror=null;this.src='<?=$thumb?>'" alt="" loading="lazy"><figcaption><?=htmlspecialchars($item)?></figcaption></figure><?php endforeach;?></div><?php if(count($includes)>1):?><span class="cd-counter" id="cdCounter">1/<?=count($includes)?></span><button class="cd-arrow prev" type="button" data-dir="-1" aria-label="Previous">‹</button><button class="cd-arrow next" type="button" data-dir="1" aria-label="Next">›</button><?php endif;?></div></section><?php endif;?>

<?php if($aboutText!==''):?><section class="cd-card about-box"><h2>About this course</h2><p class="cd-clamp" id="cdAbout"><?=nl2br(htmlspecialchars($aboutText))?></p><button class="cd-more" type="button" data-more="cdAbout" hidden>Read more</button></section><?php endif;?>

<section class="cd-card cd-mentor"><h2>Your mentor</h2><div class="cd-mentor-row"><img src="images/dip.jpeg" alt="Dip Tarsariya" loading="lazy"><span><strong>Dip Tarsariya</strong><small>Laughter Yoga Coach · Founder, Laughter Yogi</small></span></div></section>

<?php if($reviews):$avg=(float)$rating['average'];?><section class="cd-card cd-reviews" id="reviews"><h2>Student reviews</h2>
  <div class="cd-rating"><strong><?=number_format($avg,1)?></strong><span class="cd-stars" role="img" aria-label="<?=number_format($avg,1)?> out of 5 stars"><span style="width:<?=round($avg/5*100)?>%">★★★★★</span>★★★★★</span><small><?=$rating['count']?> review<?=$rating['count']===1?'':'s'?></small></div>
  <div class="cd-review-list"><?php foreach($reviews as $ri=>$r):$rn=ly_review_name((string)$r['full_name']);$rs=max(1,min(5,(int)$r['rating']));?><article class="cd-review"<?=$ri>=4?' hidden':''?>><header><span class="cd-avatar" aria-hidden="true"><?=htmlspecialchars(mb_strtoupper(mb_substr($rn,0,1)))?></span><span><b><?=htmlspecialchars($rn)?></b><small><?=date('M Y',strtotime((string)$r['updated_at']))?></small></span><span class="cd-review-stars" role="img" aria-label="<?=$rs?> out of 5 stars"><?=str_repeat('★',$rs)?><i><?=str_repeat('★',5-$rs)?></i></span></header><p><?=nl2br(htmlspecialchars((string)$r['comment']))?></p></article><?php endforeach;?></div>
  <?php if(count($reviews)>4):?><button class="cd-more cd-reviews-more" type="button" id="cdReviewsMore">Show all <?=count($reviews)?> reviews</button><?php endif;?>
</section><?php endif;?>

<?php if($faqs):?><section class="cd-card cd-faq"><h2>Frequently asked questions</h2><?php foreach($faqs as [$question,$answer]):?><details><summary><?=htmlspecialchars($question)?></summary><p><?=nl2br(htmlspecialchars($answer))?></p></details><?php endforeach;?></section><?php endif;?>

</div>

<?php if($related):?><section class="cd-related"><div class="cd-related-in"><h2>You may also like</h2><div class="cd-slider"><div class="cd-related-row"><?php foreach($related as $r):$rid=(int)$r['id'];?><a class="cd-mini" href="course-detail?id=<?=$rid?>"><img src="course-image?file=<?=urlencode(trim((string)($r['thumbnail']??'')))?>" onerror="this.onerror=null;this.src='images/dip.jpeg'" alt="" loading="lazy"><span class="cd-mini-body"><span class="cd-mini-title"><?=htmlspecialchars((string)$r['title'])?></span><?php $rPrice=(float)($r['price_inr']??$r['price']??0);$rOriginal=(float)($r['original_price']??0);?><strong>₹<?=number_format($rPrice)?><?php if(ly_percent_off($rPrice,$rOriginal)):?> <del>₹<?=number_format($rOriginal)?></del><?php endif;?></strong></span></a><?php endforeach;?></div><button class="cd-arrow prev" type="button" data-dir="-1" aria-label="Previous">‹</button><button class="cd-arrow next" type="button" data-dir="1" aria-label="Next">›</button></div></div></section><?php endif;?>
</section>

<div class="detail-mobile-buy"><?php if($owned):?><span><small>You are enrolled</small></span><a class="button orange" href="student/course-player?id=<?=$id?>">Go to my course →</a><?php else:?><span><small>Complete access</small><strong class="js-bar-price">₹<?=number_format($price)?><?php if($off):?> <del>₹<?=number_format($original)?></del><?php endif;?></strong></span><a class="button orange js-enroll" href="payment?course_id=<?=$id?>">Enroll now →</a><?php endif;?></div>

<script>(function(){
  // "See more" / "Read more": only shown when the text is longer than the clamp.
  document.querySelectorAll('.cd-more').forEach(function(btn){var text=document.getElementById(btn.getAttribute('data-more'));if(!text)return;if(text.scrollHeight>text.clientHeight+4)btn.hidden=false;var label=btn.textContent;btn.addEventListener('click',function(){var open=text.classList.toggle('open');btn.textContent=open?'Show less':label;});});
  // Photo slider: counter + arrows.
  var track=document.getElementById('cdTrack'),counter=document.getElementById('cdCounter');
  if(track&&counter){var slides=track.children,current=0;var update=function(){var best=0,dist=1e9;for(var i=0;i<slides.length;i++){var d=Math.abs(slides[i].offsetLeft-track.scrollLeft);if(d<dist){dist=d;best=i;}}current=best;counter.textContent=(best+1)+'/'+slides.length;};track.addEventListener('scroll',function(){requestAnimationFrame(update);},{passive:true});}
  document.querySelectorAll('.cd-arrow').forEach(function(b){b.addEventListener('click',function(){var row=b.parentNode.querySelector('.cd-track,.cd-related-row'),card=row.firstElementChild;row.scrollBy({left:Number(b.getAttribute('data-dir'))*(card?card.offsetWidth+12:240),behavior:'smooth'});});});
  // Reviews: first 4 shown, the rest after "Show all".
  var moreReviews=document.getElementById('cdReviewsMore');
  if(moreReviews)moreReviews.addEventListener('click',function(){document.querySelectorAll('.cd-review[hidden]').forEach(function(r){r.hidden=false;});moreReviews.remove();});
  // Desktop: price bar at the top once the price card has scrolled away.
  var buy=document.getElementById('cdBuy'),bar=document.getElementById('cdSticky');
  if(buy&&bar&&'IntersectionObserver' in window){new IntersectionObserver(function(entries){var e=entries[0],gone=!e.isIntersecting&&e.boundingClientRect.top<0;bar.classList.toggle('show',gone);bar.setAttribute('aria-hidden',gone?'false':'true');}).observe(buy);}
})();</script>
<?php if($hasVideo&&$offer>0):?><script>(function(){var video=document.getElementById('coursePreviewVideo'),box=document.getElementById('previewOffer'),timer=document.getElementById('previewTimer'),current=document.getElementById('detailCurrentPrice'),old=document.getElementById('detailOldPrice'),original=document.getElementById('detailOriginal'),loop;if(!video)return;var links=document.querySelectorAll('.js-enroll'),bars=document.querySelectorAll('.js-bar-price'),barHtml=[].map.call(bars,function(b){return b.innerHTML});function offerMode(on,price){links.forEach(function(a){a.href='payment?course_id='+<?=json_encode($id)?>+(on?'&preview_offer=1':'')});bars.forEach(function(b,i){if(on){b.textContent=format(price)+' ';var d=document.createElement('del');d.textContent=format(<?=json_encode($price)?>);b.appendChild(d)}else b.innerHTML=barHtml[i]})}video.volume=1;video.addEventListener('play',function(){video.muted=false;video.volume=1;});function format(value){return '₹'+Number(value).toLocaleString('en-IN')}function run(expires){clearInterval(loop);function tick(){var left=Math.max(0,Number(expires)-Math.floor(Date.now()/1000));if(left<=0){clearInterval(loop);box.classList.remove('show');current.textContent=format(<?=json_encode($price)?>);old.hidden=true;if(original)original.hidden=false;offerMode(false);return}timer.textContent=Math.floor(left/60)+'m '+String(left%60).padStart(2,'0')+'s';}tick();loop=setInterval(tick,1000)}video.addEventListener('ended',function(){fetch('start-preview-offer',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded','X-Requested-With':'XMLHttpRequest'},body:new URLSearchParams({course_id:<?=json_encode($id)?>})}).then(function(response){return response.json().then(function(data){if(!response.ok||!data.ok)throw new Error(data.message||'Offer unavailable');return data})}).then(function(data){current.textContent=format(data.price);old.hidden=false;if(original)original.hidden=true;box.classList.add('show');offerMode(true,data.price);run(data.expires);box.scrollIntoView({behavior:'smooth',block:'nearest'});}).catch(function(){});});})();</script><?php endif;?>
