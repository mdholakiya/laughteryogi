<?php
$benefitIcons = [
    'calm' => '<path d="M3 12c3-4 6-4 9 0s6 4 9 0"/><path d="M3 17c3-4 6-4 9 0s6 4 9 0" opacity=".5"/>',
    'heart' => '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>',
    'moon' => '<path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z"/>',
    'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
    'mind' => '<path d="M9 3a4 4 0 0 0-4 4v1a3 3 0 0 0 0 6v1a4 4 0 0 0 7 2.6A4 4 0 0 0 19 15v-1a3 3 0 0 0 0-6V7a4 4 0 0 0-7-2.6A4 4 0 0 0 9 3z"/>',
    'star' => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
    'move' => '<circle cx="13" cy="4" r="2"/><path d="M8 21l3-7 3 3v5M6 12l4-4 4 2 3 3"/>',
    'people' => '<circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6M15 20c0-2 1-4 4-4"/>',
];
$benefits = [
    ['calm', 'Stress relief', 'Create a calmer daily rhythm.'],
    ['heart', 'BP support', 'A gentle practice for heart health.'],
    ['moon', 'Better sleep', 'Unwind the day with ease.'],
    ['sun', 'More energy', 'Feel awake, open and alive.'],
    ['mind', 'Mental wellness', 'Build a more resilient mind.'],
    ['star', 'Confidence', 'Take up space with joy.'],
    ['move', 'Weight support', 'Move with more consistency.'],
    ['people', 'Connection', 'Feel part of something warm.'],
];
$testimonials = [
    ['t1.jpeg', 'Juhi Virwani', '21-Day Reset student', 'The 21-day challenge changed the way I move through stressful days. I feel lighter, calmer and more like myself.'],
    ['t2.jpeg', 'Jaymeet Ambaliya', 'Laughter Yoga student', 'The sessions are simple, warm and full of positive energy. I now start my mornings with a smile.'],
    ['t3.jpeg', 'Yashika Goidani', 'Wellness workshop student', 'I joined for stress relief and found a joyful community. My confidence and sleep have both improved.'],
];
$whatsapp = 'https://wa.me/919909925133';
?>
<!-- 1. Hero -->
<section class="hero">
  <div class="shell">
    <div class="hero-grid">
      <div>
        <span class="eyebrow">A lighter way to live</span>
        <h1><span class="w" style="--i:0">Make</span> <span class="w" style="--i:1">space</span> <span class="w" style="--i:2">for</span> <span class="w" style="--i:3"><span class="scribble">joy</span>,</span> <span class="w" style="--i:4">one</span> <span class="w" style="--i:5">laugh</span> <span class="w" style="--i:6">at</span> <span class="w" style="--i:7">a</span> <span class="w" style="--i:8">time.</span></h1>
        <p class="lead">Laughter yoga, conscious breathwork and simple daily rituals for a calmer mind, brighter energy and a more connected life.</p>
        <div class="hero-actions">
          <svg class="hero-arrow doodle-draw reveal" viewBox="0 0 120 60" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path pathLength="1" d="M112 10C80 0 40 6 20 40M20 40l-3-15M20 40l14-5"/></svg>
          <a class="btn btn-whatsapp" href="<?= $whatsapp ?>" target="_blank" rel="noopener">Join us on WhatsApp →</a>
          <a class="btn btn-primary btn-pulse" href="course">Watch free class ▷</a>
        </div>
        <p class="hero-note"><span class="dot"></span>No yoga experience needed · Join from your phone</p>
      </div>
      <div class="hero-media">
        <div class="hero-blob" aria-hidden="true"></div>
        <div class="hero-photo"><img src="images/dip.jpeg" alt="Dip, founder of Laughter Yogi, laughing outdoors" width="470" height="588" fetchpriority="high"></div>
        <span class="bubble b1" aria-hidden="true">Ha ha!</span>
        <span class="bubble b2" aria-hidden="true">Ho ho!</span>
        <span class="bubble b3" aria-hidden="true">He he he</span>
      </div>
    </div>
    <div class="trust">
      <div><strong data-count="10000" data-suffix="+">10,000+</strong><span>joyful lives, online &amp; offline</span></div>
      <div><strong data-count="10" data-suffix="+ yrs">10+ yrs</strong><span>of practice</span></div>
      <div><strong data-count="100" data-suffix="+">100+</strong><span>live workshops</span></div>
      <div><strong data-count="4.9" data-decimals="1" data-suffix="/5">4.9/5</strong><span>community love · 2+ countries</span></div>
    </div>
  </div>
</section>

<!-- 2. About -->
<section class="section">
  <div class="shell about">
    <div class="about-photo reveal">
      <img src="images/dip1.jpeg" alt="A joyful Laughter Yogi gathering" loading="lazy">
      <span class="stamp">10+<small>years of<br>laughter</small></span>
    </div>
    <div>
      <span class="eyebrow">Meet Laughter Yogi</span>
      <h2>A joyful practice for real, everyday wellbeing.</h2>
      <p class="muted">We believe wellbeing does not need to be complicated. Laughter Yoga brings together intentional laughter, gentle movement and breathwork to help you feel better from the inside out.</p>
      <ul class="checks">
        <li>No yoga experience needed</li>
        <li>Simple &amp; science-informed</li>
        <li>Learn from anywhere</li>
        <li>A warm global community</li>
      </ul>
      <a class="btn btn-ghost" href="about">Discover our story →</a>
    </div>
  </div>
</section>

<!-- 3. Programs -->
<section class="section" style="background:var(--paper)">
  <div class="shell">
    <div class="section-head"><span class="eyebrow">Feel-good for everyone</span><h2>Wellness programs that meet you where you are.</h2><p class="muted">Start small, go deeper, or share the ripple of laughter with your community.</p></div>
    <div class="bento three">
      <article class="card reveal">
        <div class="card-media"><img src="images/d3.gif" alt="Sunday Joy Circle live session" loading="lazy"></div>
        <div class="card-body">
          <span class="pill free">Free to join</span>
          <h3>Sunday Joy Circle</h3>
          <p>A 45-minute live reset to lift your mood and recharge your week.</p>
          <div class="card-foot"><span class="meta">Every Sunday · 8 AM IST</span><button class="btn btn-primary" type="button" data-open-camp>Reserve →</button></div>
        </div>
      </article>
      <article class="card reveal">
        <div class="card-media"><img src="images/d2.gif" alt="21-Day Laughter Reset course" loading="lazy"></div>
        <div class="card-body">
          <span class="pill">Most loved</span>
          <h3>21-Day Laughter Reset</h3>
          <p>Build a consistent happiness practice with short guided sessions.</p>
          <div class="card-foot"><span class="meta">21 days · Online</span><a class="btn btn-ghost" href="course">Explore →</a></div>
        </div>
      </article>
      <article class="card reveal">
        <div class="card-media"><img src="images/d1.gif" alt="Corporate laughter wellness session" loading="lazy"></div>
        <div class="card-body">
          <span class="pill team">For teams</span>
          <h3>Corporate Wellness</h3>
          <p>Bring more energy, connection and ease to your workplace.</p>
          <div class="card-foot"><span class="meta">Custom sessions</span><a class="btn btn-ghost" href="contact">Enquire →</a></div>
        </div>
      </article>
    </div>
  </div>
</section>

<!-- 4. Benefits -->
<section class="section">
  <div class="shell">
    <div class="section-head center"><span class="eyebrow">Feel the difference</span><h2>Little shifts that support a fuller life. <svg class="spark doodle-draw reveal" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path pathLength="1" d="M24 6v10M24 32v10M6 24h10M32 24h10M11 11l6 6M31 31l6 6M37 11l-6 6M17 31l-6 6"/></svg></h2></div>
    <div class="benefits">
      <?php foreach ($benefits as [$icon, $title, $text]): ?>
      <div class="benefit reveal">
        <span class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $benefitIcons[$icon] ?></svg></span>
        <h3><?= ly_e($title) ?></h3>
        <p><?= ly_e($text) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
    <p class="note">Laughter yoga supports wellbeing and is not a replacement for medical treatment.</p>
  </div>
</section>

<?php if ($showNextProgram): ?>
<!-- Next program (managed in Admin > Next calendar event) -->
<section class="section" style="padding-top:0">
  <div class="shell">
    <div class="section-head"><span class="eyebrow">Come laugh with us</span><h2>Next on the calendar.</h2></div>
    <div class="event reveal">
      <div class="event-date"><?= ly_e($nextProgram['date']) ?><small><?= ly_e($nextProgram['month']) ?></small></div>
      <div><h3><?= ly_e($nextProgram['title']) ?></h3><p class="muted" style="margin:0"><?= ly_e($nextProgram['details']) ?></p></div>
      <button class="btn btn-primary" type="button" data-open-camp data-event-name="<?= ly_e($nextProgram['title']) ?>">Book your spot →</button>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- 4b. Student story reels (admin: Video reels) -->
<?php if (!empty($homeReels)) ly_partial('public/partials/home-reels', ['reels' => $homeReels]); ?>

<!-- 5. Testimonials -->
<section class="section">
  <div class="shell">
    <div class="section-head"><span class="eyebrow">From our community</span><h2>“I started smiling before I even realised it.” <svg class="spark doodle-draw reveal" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path pathLength="1" d="M24 6v10M24 32v10M6 24h10M32 24h10M11 11l6 6M31 31l6 6M37 11l-6 6M17 31l-6 6"/></svg></h2><p class="muted">Small moments of joy can become a powerful way to care for yourself.</p></div>
    <?php if (!empty($homeReviews)): ?>
    <div class="rv-slider" id="rvSlider">
    <button class="rv-arrow prev" type="button" aria-label="Previous reviews" hidden>&#8249;</button>
    <div class="rv-track" id="rvTrack" tabindex="0" aria-label="Student reviews">
      <?php foreach ($testimonials as [$photo, $name, $role, $text]): /* fixed testimonials first, then real reviews */ ?>
      <figure class="quote reveal" style="margin:0">
        <p><?= ly_e($text) ?></p>
        <footer><img src="images/<?= $photo ?>" alt="" loading="lazy" width="56" height="56"><span><b><?= ly_e($name) ?></b><small><?= ly_e($role) ?></small></span></footer>
      </figure>
      <?php endforeach; ?>
      <?php foreach ($homeReviews as $review): $reviewName = ly_review_name((string)$review['full_name']); $rating = max(1, min(5, (int)$review['rating'])); ?>
      <figure class="quote review-quote reveal" style="margin:0">
        <span class="quote-stars" role="img" aria-label="<?= $rating ?> out of 5 stars"><?= str_repeat('★', $rating) ?><i><?= str_repeat('★', 5 - $rating) ?></i></span>
        <p><?= ly_e(mb_strimwidth((string)$review['comment'], 0, 260, '…')) ?></p>
        <footer><span class="quote-avatar" aria-hidden="true"><?= ly_e(mb_strtoupper(mb_substr($reviewName, 0, 1))) ?></span><span><b><?= ly_e($reviewName) ?></b><small><?= ly_e(trim((string)$review['course_title'])) ?> student</small></span></footer>
      </figure>
      <?php endforeach; ?>
    </div>
    <button class="rv-arrow next" type="button" aria-label="Next reviews" hidden>&#8250;</button>
    <div class="rv-dots" id="rvDots" aria-hidden="true"></div>
    </div>
    <script>(function(){
      var box=document.getElementById('rvSlider'),track=document.getElementById('rvTrack'),dots=document.getElementById('rvDots');
      if(!box||!track)return;
      var prev=box.querySelector('.rv-arrow.prev'),next=box.querySelector('.rv-arrow.next'),timer,still=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      function step(){var c=track.firstElementChild;return c?c.getBoundingClientRect().width+parseFloat(getComputedStyle(track).columnGap||0):track.clientWidth;}
      function pages(){return Math.max(1,Math.round((track.scrollWidth-track.clientWidth)/step())+1);}
      function page(){return Math.round(track.scrollLeft/step());}
      function draw(){var n=pages(),p=page(),many=n>1;prev.hidden=next.hidden=dots.hidden=!many;prev.disabled=p<=0;next.disabled=p>=n-1;
        if(dots.children.length!==n){dots.innerHTML='';for(var i=0;i<n;i++)dots.appendChild(document.createElement('i'));}
        [].forEach.call(dots.children,function(d,i){d.className=i===p?'on':'';});}
      function go(dir){var n=pages(),p=page()+dir;if(p>=n)p=0;if(p<0)p=n-1;track.scrollTo({left:p*step(),behavior:'smooth'});}
      function play(){stop();if(!still&&pages()>1)timer=setInterval(function(){go(1);},6000);}
      function stop(){clearInterval(timer);}
      prev.addEventListener('click',function(){go(-1);play();});next.addEventListener('click',function(){go(1);play();});
      track.addEventListener('scroll',function(){requestAnimationFrame(draw);},{passive:true});
      box.addEventListener('mouseenter',stop);box.addEventListener('mouseleave',play);
      track.addEventListener('touchstart',stop,{passive:true});track.addEventListener('focusin',stop);
      track.addEventListener('keydown',function(e){if(e.key==='ArrowRight'){e.preventDefault();go(1);}if(e.key==='ArrowLeft'){e.preventDefault();go(-1);}});
      window.addEventListener('resize',draw);draw();play();
    })();</script>
    <?php else: ?>
    <div class="quotes">
      <?php foreach ($testimonials as [$photo, $name, $role, $text]): ?>
      <figure class="quote reveal" style="margin:0">
        <p><?= ly_e($text) ?></p>
        <footer><img src="images/<?= $photo ?>" alt="" loading="lazy" width="56" height="56"><span><b><?= ly_e($name) ?></b><small><?= ly_e($role) ?></small></span></footer>
      </figure>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<!-- 6. Final call to action -->
<section class="shell">
  <div class="cta-band reveal">
    <span class="doodle d1" aria-hidden="true">ha ha</span><span class="doodle d2" aria-hidden="true">ho ho</span>
    <span class="eyebrow">Your happier chapter starts here</span>
    <h2>Give yourself one hour of joy this week.</h2>
    <p>Join our free live class and experience the power of intentional laughter for yourself.</p>
    <div class="cta-actions">
      <button class="btn btn-light" type="button" data-open-camp>Join the next free class →</button>
      <a class="btn btn-whatsapp" href="<?= $whatsapp ?>" target="_blank" rel="noopener">Ask on WhatsApp</a>
    </div>
  </div>
</section>
