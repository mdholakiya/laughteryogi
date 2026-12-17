<section class="courses-top"><span class="eyebrow">Learn with us</span><h1>Laughter Yogi programs</h1><p>Guided practices for more joy and everyday energy, at your own pace.</p>
<label class="course-search"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input type="search" id="courseSearch" placeholder="Search programs…" aria-label="Search programs" autocomplete="off"></label></section>
<?php if ($programVideo): ?><section class="program-intro"><div class="container"><h2>Watch: what you’ll learn</h2><div class="premium-video-frame native-video-player program-feature-video" ><video id="mainProgramVideo" controls playsinline preload="auto" controlslist="nodownload"><source src="<?=htmlspecialchars($programVideo, ENT_QUOTES)?>#t=0.1" type="video/mp4"></video></div></div></section><?php endif; ?>
<section class="course-list"><div class="container">
<?php if ($categories): ?><div class="course-chips" id="courseChips" role="group" aria-label="Filter by category"><button type="button" class="active" data-cat="">All</button><?php foreach ($categories as $cat): ?><button type="button" data-cat="<?=htmlspecialchars(mb_strtolower($cat))?>"><?=htmlspecialchars($cat)?></button><?php endforeach; ?></div><?php endif; ?>
<p class="course-count" id="courseCount">Showing <strong><?=count($courses)?></strong> <?=count($courses)===1?'program':'programs'?></p>
<div class="course-grid">
<?php foreach ($courses as $course):
    $price = $course['price_inr'] ?? $course['price'] ?? 0;
    $thumb = trim((string)($course['thumbnail'] ?? ''));
    $title = (string)($course['title'] ?? 'Course');
    $cid = (int)$course['id'];
    $lessonCount = (int)($courseMeta[$cid]['lessons'] ?? 0);
    $duration = (string)($courseMeta[$cid]['duration'] ?? '');
    $owned = !empty($enrolled[$cid]);
    $original = (float)($course['original_price'] ?? 0);
    $off = ly_percent_off($price, $original);
?>
<article class="course-card" data-title="<?=htmlspecialchars(mb_strtolower($title.' '.($course['description'] ?? '')))?>" data-category="<?=htmlspecialchars(mb_strtolower(trim((string)($course['category'] ?? ''))))?>">
    <div class="course-media"><img src="course-image?file=<?=urlencode($thumb)?>" onerror="this.onerror=null;this.src='images/dip.jpeg'" alt="" loading="lazy"><?php if($owned):?><span class="course-badge">✓ Enrolled</span><?php elseif($off):?><span class="course-badge off"><?=$off?>% OFF</span><?php endif;?></div>
    <div class="course-body"><?php if($lessonCount||$duration):?><p class="course-meta"><?=$lessonCount?$lessonCount.' lessons':''?><?=$lessonCount&&$duration?' · ':''?><?=htmlspecialchars($duration)?></p><?php endif;?><h2><a class="course-link" href="course-detail?id=<?=$cid?>"><?=htmlspecialchars($title)?></a></h2>
    <?php if($owned):?><a class="course-cta" href="student/course-player?id=<?=$cid?>">Continue learning &rarr;</a><?php else:?><p class="course-price">&#8377;<?=number_format((float)$price)?><?php if($off):?> <del>&#8377;<?=number_format($original)?></del><?php endif;?></p><a class="course-cta" href="payment?course_id=<?=$cid?>">Enroll now &rarr;</a><?php endif;?></div>
</article>
<?php endforeach; ?>
</div><p class="course-empty" id="courseEmpty" hidden>No programs match your search.</p></div></section>
<script>(function(){
  var input=document.getElementById('courseSearch'),chips=document.getElementById('courseChips'),cards=[].slice.call(document.querySelectorAll('.course-card')),count=document.getElementById('courseCount'),empty=document.getElementById('courseEmpty'),cat='';
  function filter(){var q=input?input.value.trim().toLowerCase():'',shown=0;cards.forEach(function(card){var match=(!q||card.getAttribute('data-title').indexOf(q)>-1)&&(!cat||card.getAttribute('data-category')===cat);card.hidden=!match;if(match)shown++;});count.innerHTML='Showing <strong>'+shown+'</strong> '+(shown===1?'program':'programs');empty.hidden=shown>0;}
  if(input)input.addEventListener('input',filter);
  if(chips)chips.addEventListener('click',function(e){var b=e.target.closest('button');if(!b)return;cat=b.getAttribute('data-cat');[].forEach.call(chips.children,function(x){x.classList.toggle('active',x===b);});filter();});
})();</script>


<?php if($programVideo):?><div class="bundle-offer-modal" id="bundleOfferModal" aria-hidden="true"><div class="bundle-offer-card" role="dialog" aria-modal="true" aria-labelledby="bundleOfferTitle"><button class="bundle-offer-close" id="bundleOfferClose" type="button" aria-label="Close">×</button><span class="eyebrow">Video viewer special</span><h2 id="bundleOfferTitle">Special 3 Course Bundle</h2><p>Get instant access to all three selected courses.</p><ul id="bundleOfferCourses"></ul><div class="bundle-offer-price"><s id="bundleOfferRegular" hidden></s><span id="bundleOfferPrice"></span></div><p class="bundle-offer-save" id="bundleOfferSave" hidden></p><div class="bundle-offer-time"><span>Offer ends in</span><strong id="bundleOfferCountdown">00:00</strong></div><a class="button orange" id="bundleOfferPay" href="payment?bundle_offer=1">Pay now &amp; unlock all 3 →</a><button class="bundle-offer-later" id="bundleOfferLater" type="button">Maybe later</button></div></div><button class="bundle-offer-reopen" id="bundleOfferReopen" type="button" hidden>🎁 Bundle offer · <b id="bundleOfferReopenTime">00:00</b> left</button><?php endif;?>

<?php if($programVideo):?><script>(function(){var $=function(id){return document.getElementById(id)},video=$('mainProgramVideo'),modal=$('bundleOfferModal'),title=$('bundleOfferTitle'),list=$('bundleOfferCourses'),price=$('bundleOfferPrice'),regular=$('bundleOfferRegular'),save=$('bundleOfferSave'),countdown=$('bundleOfferCountdown'),pay=$('bundleOfferPay'),reopen=$('bundleOfferReopen'),reopenTime=$('bundleOfferReopenTime'),timer=null,expires=0,initial=<?=json_encode($activeOffer ?? null, JSON_HEX_TAG|JSON_HEX_AMP|JSON_UNESCAPED_UNICODE)?>;if(!video)return;video.volume=1;video.addEventListener('play',function(){video.muted=false;video.volume=1;});if(!modal)return;
function inr(n){return '₹'+Number(n).toLocaleString('en-IN')}
function isOpen(){return modal.classList.contains('open')}
function left(){return Math.max(0,expires-Math.floor(Date.now()/1000))}
function flag(on){document.body.classList.toggle('bundle-offer-active',on)}
function show(){flag(true);modal.classList.add('open');modal.setAttribute('aria-hidden','false');reopen.hidden=true}
function hide(){if(!isOpen())return;modal.classList.remove('open');modal.setAttribute('aria-hidden','true');if(left()>0)reopen.hidden=false}
function tick(){var l=left(),t=String(Math.floor(l/60)).padStart(2,'0')+':'+String(l%60).padStart(2,'0');countdown.textContent=t;reopenTime.textContent=t;if(l<=0){clearInterval(timer);pay.classList.add('disabled');pay.removeAttribute('href');pay.textContent='Offer expired';reopen.hidden=true;flag(false)}}
function fill(data){title.textContent=data.title;price.textContent=inr(data.price);if(data.regular>data.price){regular.textContent=inr(data.regular);regular.hidden=false;save.textContent='You save '+inr(data.regular-data.price);save.hidden=false}else{regular.hidden=true;save.hidden=true}list.innerHTML='';data.courses.forEach(function(course){var item=document.createElement('li');item.textContent=course;list.appendChild(item)});pay.href='payment?bundle_offer=1';pay.classList.remove('disabled');pay.textContent='Pay now & unlock all 3 →';expires=Number(data.expires);clearInterval(timer);tick();timer=setInterval(tick,1000)}
if(initial){fill(initial);if(left()>0){reopen.hidden=false;flag(true)}}
video.addEventListener('ended',function(){fetch('start-program-offer',{method:'POST',headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(response){return response.json().then(function(data){if(!response.ok||!data.ok)throw new Error(data.message||'Offer unavailable');return data})}).then(function(data){fill(data);show()}).catch(function(){})});
reopen.addEventListener('click',show);$('bundleOfferClose').addEventListener('click',hide);$('bundleOfferLater').addEventListener('click',hide);modal.addEventListener('click',function(event){if(event.target===modal)hide()});document.addEventListener('keydown',function(event){if(event.key==='Escape')hide()});})();</script><?php endif;?>
