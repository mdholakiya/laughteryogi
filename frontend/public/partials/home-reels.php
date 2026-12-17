<?php
// Home page "Student stories" reel slider. $reels = shown reels in admin order.
// Videos load only after a click: an uploaded file plays in the card, a YouTube reel opens its player in the card.
?>
<section class="section reels-section" id="student-stories">
  <div class="shell">
    <div class="section-head"><span class="eyebrow">Student stories</span><h2>Hear from people who found their laugh again</h2><p class="muted">Real students, real smiles — tap a reel to watch.</p></div>
    <div class="reel-slider" id="reelSlider">
      <button class="reel-arrow prev" type="button" aria-label="Previous videos" hidden>&#8249;</button>
      <div class="reel-track" id="reelTrack">
        <?php foreach ($reels as $i => $reel):
            $title = trim((string)$reel['title']);
            $file = (string)$reel['video_file'];
            $yt = (string)$reel['youtube_id'];
            $cover = $reel['cover_image'] !== '' ? 'uploads/reel-covers/'.rawurlencode($reel['cover_image']) : ($yt !== '' ? 'https://i.ytimg.com/vi/'.$yt.'/hqdefault.jpg' : '');
        ?>
        <figure class="reel-card c<?= $i % 4 ?>"<?= $yt !== '' ? ' data-yt="'.ly_e($yt).'"' : ' data-src="uploads/reels/'.ly_e(rawurlencode($file)).'"' ?>>
          <div class="reel-media">
            <?php if ($cover !== ''): ?><img src="<?= ly_e($cover) ?>" alt="" loading="lazy"<?= $reel['cover_image'] === '' ? ' class="yt-thumb"' : '' ?>>
            <?php else: ?><video src="uploads/reels/<?= ly_e(rawurlencode($file)) ?>#t=2" preload="metadata" muted playsinline tabindex="-1" aria-hidden="true"></video><?php endif; ?>
            <button class="reel-play" type="button" aria-label="Play video<?= $title !== '' ? ': '.ly_e($title) : '' ?>"><span class="reel-play-icon" aria-hidden="true"></span><span class="reel-play-text">Watch</span></button>
          </div>
          <figcaption><?php if ($title !== ''): ?><strong title="<?= ly_e($title) ?>"><?= ly_e($title) ?></strong><?php endif; ?><button class="reel-full" type="button" aria-label="Watch full screen" title="Full screen"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg></button></figcaption>
        </figure>
        <?php endforeach; ?>
      </div>
      <button class="reel-arrow next" type="button" aria-label="Next videos" hidden>&#8250;</button>
      <div class="reel-dots" id="reelDots" aria-hidden="true"></div>
    </div>
  </div>
</section>
<script>(function(){
  var box=document.getElementById('reelSlider'),track=document.getElementById('reelTrack'),dots=document.getElementById('reelDots');
  if(!box||!track)return;
  var prev=box.querySelector('.reel-arrow.prev'),next=box.querySelector('.reel-arrow.next');
  function step(){var c=track.firstElementChild;return c?c.getBoundingClientRect().width+parseFloat(getComputedStyle(track).columnGap||0):track.clientWidth;}
  function pages(){return Math.max(1,Math.round((track.scrollWidth-track.clientWidth)/step())+1);}
  function page(){return Math.round(track.scrollLeft/step());}
  function draw(){var n=pages(),p=page(),many=n>1;prev.hidden=next.hidden=dots.hidden=!many;prev.disabled=p<=0;next.disabled=p>=n-1;
    if(dots.children.length!==n){dots.innerHTML='';for(var i=0;i<n;i++)dots.appendChild(document.createElement('i'));}
    [].forEach.call(dots.children,function(d,i){d.className=i===p?'on':'';});}
  function go(dir){var n=pages(),p=Math.min(n-1,Math.max(0,page()+dir));track.scrollTo({left:p*step(),behavior:'smooth'});}
  prev.addEventListener('click',function(){go(-1);});next.addEventListener('click',function(){go(1);});
  track.addEventListener('scroll',function(){requestAnimationFrame(draw);},{passive:true});
  window.addEventListener('resize',draw);draw();

  // Play inside the card; only one reel plays at a time.
  var playing=null;
  function stop(card){if(!card)return;var media=card.querySelector('.reel-media');var v=media.querySelector('video.reel-live');if(v)v.pause();var f=media.querySelector('iframe');if(f){f.remove();media.querySelectorAll('img,video').forEach(function(el){el.hidden=false;});card.classList.remove('is-playing');}}
  function play(card){
    if(playing&&playing!==card)stop(playing);
    playing=card;card.classList.add('is-playing');
    var media=card.querySelector('.reel-media'),live=media.querySelector('video.reel-live');
    if(card.dataset.yt){
      media.querySelectorAll('img,video').forEach(function(el){el.hidden=true;});
      var f=document.createElement('iframe');
      f.src='https://www.youtube-nocookie.com/embed/'+encodeURIComponent(card.dataset.yt)+'?autoplay=1&playsinline=1&rel=0&modestbranding=1';
      f.allow='autoplay; encrypted-media; picture-in-picture; fullscreen';f.allowFullscreen=true;f.title='Student story video';
      media.appendChild(f);return;
    }
    if(!live){
      live=document.createElement('video');live.className='reel-live';live.src=card.dataset.src;live.controls=true;live.playsInline=true;live.setAttribute('playsinline','');live.preload='auto';
      live.addEventListener('ended',function(){card.classList.remove('is-playing');});
      live.addEventListener('play',function(){if(playing&&playing!==card)stop(playing);playing=card;card.classList.add('is-playing');});
      media.querySelectorAll('img,video:not(.reel-live)').forEach(function(el){el.hidden=true;});
      media.appendChild(live);
    }
    var p=live.play();if(p&&p.catch)p.catch(function(){});
  }
  // Full screen button under each card: starts the reel if needed, then opens it full screen.
  function full(card){
    if(!card.classList.contains('is-playing')||(card.dataset.yt&&!card.querySelector('iframe')))play(card);
    var el=card.querySelector('iframe')||card.querySelector('video.reel-live');if(!el)return;
    var req=el.requestFullscreen||el.webkitRequestFullscreen;
    if(req){var r=req.call(el);if(r&&r.catch)r.catch(function(){});}
    else if(el.webkitEnterFullscreen)el.webkitEnterFullscreen(); // iPhone video
    else if(card.dataset.yt)window.open('https://www.youtube.com/shorts/'+encodeURIComponent(card.dataset.yt),'_blank','noopener'); // iPhone YouTube
  }
  track.querySelectorAll('.reel-card').forEach(function(card){card.querySelector('.reel-play').addEventListener('click',function(){play(card);});card.querySelector('.reel-full').addEventListener('click',function(){full(card);});});
})();</script>
