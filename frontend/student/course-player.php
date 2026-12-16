<?php
// Course page: video on the left, lesson list on the right (video on top on phones).
// A video lesson is completed automatically when it ends; then "Next lesson" appears.
$total = count($lessons);
$esc = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<article class="settings-card course-shell lp-page">
<div class="lp-head">
 <div><span class="pill">Unlocked course</span><h2><?=$esc($course['title'] ?? 'Your course')?></h2></div>
 <div class="lp-progress-box"><div class="course-progress-head"><span>Course progress</span><strong id="lpProgressText"><?=$done?>/<?=$total?> lessons · <?=$pct?>%</strong></div><div class="course-progress"><span id="lpProgressBar" style="width:<?=$pct?>%"></span></div></div>
</div>
<div class="course-complete-area" id="lpCourseDone"<?=$courseComplete ? '' : ' hidden'?>><span class="course-complete-badge">Course completed ✓</span><a class="button orange" href="certificate?course_id=<?=(int)$cid?>">Download certificate ⬇</a><?php if (!empty($hasReview)): ?><span class="review-done">Reviewed ✓</span><?php else: ?><a class="button review-link" href="review?course_id=<?=(int)$cid?>">Write a review ⭐</a><?php endif; ?></div>
<?php if (!$lessons): ?>
<p class="lp-empty">Lessons for this course are coming soon. Please check again later.</p>
<?php else: ?>
<div class="lp-layout">
<section class="lp-main" aria-label="Lesson">
 <div class="lp-stage" id="lpStage"><div class="lp-video" id="lpVideo">
  <div class="lp-media" id="lpMedia"></div>
  <div class="lp-shield" id="lpShield" aria-hidden="true"></div>
  <div class="lp-spinner" id="lpSpinner" aria-hidden="true" hidden></div>
  <button class="lp-big" id="lpBig" type="button" aria-label="Play video"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.5v13l11-6.5z"/></svg></button>
  <p class="lp-hint" id="lpHint" hidden>Tap the video to start</p>
  <div class="lp-end" id="lpEnd" hidden><div>
   <p class="lp-end-title" id="lpEndTitle">Lesson completed ✓</p>
   <div class="lp-end-actions"><button class="button orange" id="lpEndNext" type="button">Next lesson →</button><a class="button orange" id="lpEndCert" href="certificate?course_id=<?=(int)$cid?>" hidden>Download certificate ⬇</a><button class="lp-replay" id="lpReplay" type="button">↺ Watch again</button></div>
  </div></div>
  <div class="lp-bar" id="lpBar">
   <button class="lp-btn" id="lpPlay" type="button" aria-label="Play"><svg class="i-play" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.5v13l11-6.5z"/></svg><svg class="i-pause" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/></svg></button>
   <span class="lp-time" id="lpTime">0:00 / 0:00</span>
   <input class="lp-seek" id="lpSeek" type="range" min="0" max="1000" step="1" value="0" aria-label="Video progress">
   <button class="lp-btn" id="lpMute" type="button" aria-label="Mute"><svg class="i-vol" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9.5h3.5L12 5.5v13l-4.5-4H4z"/><path d="M15 9a4 4 0 0 1 0 6M17.5 6.5a7.5 7.5 0 0 1 0 11" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg><svg class="i-mute" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9.5h3.5L12 5.5v13l-4.5-4H4z"/><path d="M15.5 9.5l5 5m0-5l-5 5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></button>
   <button class="lp-btn" id="lpFull" type="button" aria-label="Full screen"><svg class="i-full" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9V4h5M15 4h5v5M20 15v5h-5M9 20H4v-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><svg class="i-exit" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 4v5H4M20 9h-5V4M15 20v-5h5M4 15h5v5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button>
  </div>
 </div></div>
 <div class="lp-doc" id="lpDoc" hidden><span aria-hidden="true">📄</span><p>This lesson is a PDF. Open it with <b>Open lesson PDF</b>, read it, then tick the box next to this lesson in the list.</p></div>
 <div class="lp-info">
  <div class="lp-info-text"><span class="lp-now" id="lpNow"></span><h3 id="lpTitle"></h3></div>
  <div class="lp-actions">
   <span class="lp-done" id="lpDone" hidden>Completed ✓</span>
   <a class="lesson-pdf-link" id="lpPdf" href="#" target="_blank" rel="noopener" hidden>Open lesson PDF →</a>
   <button class="button orange" id="lpNext" type="button" hidden>Next lesson →</button>
  </div>
  <p class="lp-msg" id="lpMsg" hidden></p>
 </div>
</section>
<aside class="lp-list" aria-label="Course lessons">
 <div class="lp-list-head"><b>Course lessons</b><span id="lpCount"><?=$done?>/<?=$total?> done</span></div>
 <div class="lesson-timeline">
<?php foreach ($lessons as $i => $lesson):
  $locked = $i > 0 && !$lessons[$i-1]['completed'];
  // What the player shows: an uploaded video file, a YouTube video, another video link, or nothing (PDF only).
  $url = trim((string)($lesson['video_url'] ?? '')); $kind = 'none'; $src = '';
  if (!empty($lesson['video_file'])) { $kind = 'file'; $src = 'lesson-video?id='.(int)$lesson['id']; }
  elseif (preg_match('~(?:youtu\.be/|(?:www\.)?youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([\w-]{6,})~i', $url, $match)) { $kind = 'youtube'; $src = $match[1]; }
  elseif ($url !== '' && preg_match('~\.(mp4|m4v|webm|mov)(\?|#|$)~i', $url)) { $kind = 'file'; $src = $url; }
  elseif ($url !== '') { $kind = 'embed'; $src = $url; }
?>
  <div class="lp-row"><button class="lesson-item <?=$locked ? 'locked' : ''?>" type="button" <?=$locked ? 'disabled' : ''?> data-kind="<?=$kind?>" data-src="<?=$esc($src)?>" data-pdf="<?=!empty($lesson['pdf_file']) ? 'lesson-pdf?id='.(int)$lesson['id'] : ''?>" data-lesson="<?=(int)$lesson['id']?>" data-done="<?=!empty($lesson['completed']) ? 1 : 0?>" data-title="<?=$esc($lesson['title'])?>"><img class="lesson-thumb" src="../course-image?file=<?=urlencode((string)($course['thumbnail'] ?? ''))?>" alt=""><span class="lesson-index">L<?=$i + 1?></span><span class="lesson-title"><?=$esc($lesson['title'])?><?=!empty($lesson['pdf_file']) ? ' · PDF' : ''?></span></button><label class="lp-check<?=$locked ? ' is-locked' : ''?>" title="<?=$locked ? 'Finish the earlier lessons first' : (!empty($lesson['completed']) ? 'Completed' : 'Mark as complete')?>"><input type="checkbox" aria-label="Lesson <?=$i + 1?> completed" <?=!empty($lesson['completed']) ? 'checked disabled' : ($locked ? 'disabled' : '')?>><span aria-hidden="true"><?=$locked ? '🔒' : ''?></span></label></div>
<?php endforeach; ?>
 </div>
</aside>
</div>
<?php endif; ?>
</article>
<?php if ($lessons): ?>
<script>
(function(){
'use strict';
const $=id=>document.getElementById(id);
const items=[...document.querySelectorAll('.lesson-item')],stage=$('lpStage'),box=$('lpVideo'),media=$('lpMedia'),shield=$('lpShield'),big=$('lpBig'),hint=$('lpHint'),spinner=$('lpSpinner'),
 playBtn=$('lpPlay'),timeEl=$('lpTime'),seek=$('lpSeek'),muteBtn=$('lpMute'),fullBtn=$('lpFull'),
 endBox=$('lpEnd'),endTitle=$('lpEndTitle'),endNext=$('lpEndNext'),endCert=$('lpEndCert'),
 now=$('lpNow'),titleEl=$('lpTitle'),doneEl=$('lpDone'),pdfLink=$('lpPdf'),nextBtn=$('lpNext'),msg=$('lpMsg'),
 csrf=<?=json_encode($courseCsrf)?>,courseId=<?=(int)$cid?>;
let courseDone=<?=$courseComplete ? 'true' : 'false'?>;
let player=null,current=-1,timer=0,idleTimer=0,dragging=false,startTimer=0,saving=false;

// ---- helpers ----
function fmt(s){s=Math.max(0,Math.floor(s||0));const h=Math.floor(s/3600),m=Math.floor(s%3600/60),x=String(s%60).padStart(2,'0');return h?h+':'+String(m).padStart(2,'0')+':'+x:m+':'+x;}
function setState(st){box.dataset.state=st;const playing=st==='playing';playBtn.setAttribute('aria-label',playing?'Pause':'Play');big.hidden=playing||st==='loading'||st==='ended';spinner.hidden=st!=='loading';if(!playing)showBar();else idleSoon();if(playing){box.classList.remove('lp-tap');hint.hidden=true;endBox.hidden=true;clearTimeout(startTimer);}}
function update(){if(!player||dragging)return;const d=player.duration()||0,t=player.time()||0;timeEl.textContent=fmt(t)+' / '+fmt(d);const p=d?Math.min(1000,Math.round(t/d*1000)):0;seek.value=p;seek.style.setProperty('--p',(p/10)+'%');box.classList.toggle('lp-muted',player.muted());}
function showBar(){box.classList.remove('lp-idle');clearTimeout(idleTimer);}
function idleSoon(){clearTimeout(idleTimer);idleTimer=setTimeout(()=>{if(box.dataset.state==='playing'&&!dragging)box.classList.add('lp-idle');},2600);}
function say(text,ok){msg.textContent=text;msg.hidden=!text;msg.classList.toggle('ok',!!ok);}

// ---- players: same small interface for an uploaded file and for YouTube ----
function filePlayer(src){
 const v=document.createElement('video');
 v.src=src;v.preload='metadata';v.playsInline=true;v.setAttribute('playsinline','');v.setAttribute('webkit-playsinline','');
 v.setAttribute('controlsList','nodownload noplaybackrate noremoteplayback');v.disablePictureInPicture=true;v.oncontextmenu=e=>e.preventDefault();
 media.appendChild(v);
 const api={play(){const p=v.play();if(p&&p.catch)p.catch(()=>setState('paused'));},pause(){v.pause();},seek(t){v.currentTime=t;},time(){return v.currentTime;},duration(){return isFinite(v.duration)?v.duration:0;},
  paused(){return v.paused;},muted(){return v.muted;},setMuted(m){v.muted=m;},destroy(){v.pause();v.removeAttribute('src');v.load();v.remove();}};
 v.addEventListener('playing',()=>setState('playing'));v.addEventListener('pause',()=>{if(!v.ended)setState('paused');});v.addEventListener('ended',()=>ended(api));
 v.addEventListener('waiting',()=>{if(!v.paused)setState('loading')});v.addEventListener('loadedmetadata',update);v.addEventListener('timeupdate',update);
 v.addEventListener('error',()=>{setState('paused');showError('This video could not be loaded. Please refresh the page and try again.');});
 return api;
}
let ytReady=null;
function loadYT(){if(ytReady)return ytReady;ytReady=new Promise(res=>{if(window.YT&&YT.Player)return res();const prev=window.onYouTubeIframeAPIReady;window.onYouTubeIframeAPIReady=()=>{if(prev)prev();res();};const s=document.createElement('script');s.src='https://www.youtube.com/iframe_api';document.head.appendChild(s);});return ytReady;}
function ytPlayer(id,autoplay){
 const holder=document.createElement('div');media.appendChild(holder);
 let yt=null,ready=false,wantPlay=!!autoplay;
 const api={play(){wantPlay=true;if(ready){yt.playVideo();watchStart();}},pause(){wantPlay=false;if(ready)yt.pauseVideo();},seek(t){if(ready)yt.seekTo(t,true);},time(){return ready?yt.getCurrentTime():0;},duration(){return ready?yt.getDuration():0;},
  paused(){return !ready||yt.getPlayerState()!==1;},muted(){return ready&&yt.isMuted();},setMuted(m){if(ready)m?yt.mute():yt.unMute();},destroy(){wantPlay=false;try{yt&&yt.destroy();}catch(e){}media.innerHTML='';}};
 loadYT().then(()=>{if(player!==api)return;
  yt=new YT.Player(holder,{host:'https://www.youtube-nocookie.com',videoId:id,width:'100%',height:'100%',
   playerVars:{controls:0,rel:0,modestbranding:1,playsinline:1,disablekb:1,fs:0,iv_load_policy:3,cc_load_policy:0,origin:location.origin},
   events:{onReady(){ready=true;const f=yt.getIframe();f.setAttribute('tabindex','-1');f.title='Lesson video';update();setState('paused');if(wantPlay)api.play();},
    onStateChange(e){const s=e.data;if(s===1)setState('playing');else if(s===2)setState('paused');else if(s===0)ended(api);else if(s===3)setState('loading');update();},
    onError(){setState('paused');showError('This YouTube video cannot be played here. Please tell the Laughter Yogi team.');}}});
 }).catch(()=>showError('The video could not be loaded. Please check your internet connection.'));
 return api;
}
// Phones sometimes refuse to start YouTube from our button: then the student taps the video itself once.
function watchStart(){clearTimeout(startTimer);startTimer=setTimeout(()=>{if(player&&player.paused()&&box.dataset.state!=='playing'){box.classList.add('lp-tap');hint.hidden=false;big.hidden=true;spinner.hidden=true;}},1800);}
function showError(text){hint.textContent=text;hint.hidden=false;box.classList.add('lp-error');big.hidden=true;spinner.hidden=true;}

// ---- lessons ----
const checks=items.map(b=>b.parentNode.querySelector('.lp-check input'));
const isDone=i=>items[i].dataset.done==='1';
const hasNext=i=>i+1<items.length;
function refreshActions(){
 const i=current,done=isDone(i);
 doneEl.hidden=!done;
 nextBtn.hidden=!(done&&hasNext(i));
}
function select(i,autoplay){
 const btn=items[i];if(!btn||btn.disabled)return;
 closeMedia();current=i;
 if(isFull()&&!['file','youtube'].includes(btn.dataset.kind))exitFull();
 items.forEach((b,k)=>b.classList.toggle('active',k===i));
 const kind=btn.dataset.kind,src=btn.dataset.src;
 now.textContent='Lesson '+(i+1)+' of '+items.length;titleEl.textContent=btn.dataset.title;say('');
 if(btn.dataset.pdf){pdfLink.href=btn.dataset.pdf;pdfLink.hidden=false;}else{pdfLink.hidden=true;pdfLink.removeAttribute('href');}
 box.className='lp-video';hint.hidden=true;hint.textContent='Tap the video to start';endBox.hidden=true;stage.hidden=kind==='none';$('lpDoc').hidden=kind!=='none';
 if(kind==='file'){player=filePlayer(src);if(autoplay)player.play();}
 else if(kind==='youtube'){box.classList.add('lp-yt');player=ytPlayer(src,autoplay);}
 else if(kind==='embed'){box.classList.add('lp-embed');const f=document.createElement('iframe');f.src=src;f.title='Lesson video';f.allow='autoplay; encrypted-media; picture-in-picture; fullscreen';media.appendChild(f);}
 if(player){setState(kind==='youtube'||autoplay?'loading':'paused');timer=setInterval(update,250);update();}
 refreshActions();
 try{history.replaceState(null,'','?id='+courseId+'&lesson='+btn.dataset.lesson);}catch(e){}
}
function closeMedia(){clearInterval(timer);clearTimeout(idleTimer);clearTimeout(startTimer);if(player){player.destroy();player=null;}media.innerHTML='';seek.value=0;seek.style.setProperty('--p','0%');timeEl.textContent='0:00 / 0:00';}
items.forEach((btn,i)=>btn.addEventListener('click',()=>{select(i,true);if(matchMedia('(max-width:1000px)').matches)stage.scrollIntoView({behavior:'smooth',block:'start'});}));

// A video lesson ends: save it as completed, unlock the next one and offer "Next lesson".
function ended(api){
 if(api!==player)return;
 setState('ended');
 const i=current;
 if(isDone(i))return showEnd(i);
 endTitle.textContent='Saving your progress…';endNext.hidden=true;endCert.hidden=true;endBox.hidden=false;
 completeLesson(i).then(()=>showEnd(i)).catch(()=>{endBox.hidden=true;});
}
function showEnd(i){
 const last=!hasNext(i);
 endTitle.textContent=last?(courseDone?'Course completed 🎉':'Lesson completed ✓'):'Lesson completed ✓';
 endNext.hidden=last;endCert.hidden=!(last&&courseDone);endBox.hidden=false;big.hidden=true;
}
function completeLesson(i){
 if(saving)return Promise.reject();
 saving=true;checks[i].disabled=true;
 return fetch('complete-lesson',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({lesson_id:items[i].dataset.lesson,csrf_token:csrf})})
  .then(async r=>{const t=await r.text();if(!r.ok)throw new Error(t);return t;})
  .then(()=>{markDone(i);if(items.every(b=>b.dataset.done==='1')&&!courseDone)return finishCourse();})
  .catch(e=>{checks[i].checked=false;checks[i].disabled=false;say(e&&e.message==='complete previous lesson first'?'Please complete the previous lesson first.':'Your progress could not be saved. Please check your internet and tick the box again.');throw e;})
  .finally(()=>{saving=false;});
}
function markDone(i){
 const b=items[i];b.dataset.done='1';checks[i].checked=true;checks[i].disabled=true;checks[i].parentNode.title='Completed';
 const n=items[i+1];if(n&&n.disabled){n.disabled=false;n.classList.remove('locked');const c=checks[i+1],l=c.parentNode;c.disabled=false;l.classList.remove('is-locked');l.title='Mark as complete';l.querySelector('span').textContent='';}
 const done=items.filter(x=>x.dataset.done==='1').length,pct=Math.round(done/items.length*100);
 $('lpProgressText').textContent=done+'/'+items.length+' lessons · '+pct+'%';$('lpProgressBar').style.width=pct+'%';$('lpCount').textContent=done+'/'+items.length+' done';
 if(i===current)refreshActions();
}
function finishCourse(){
 return fetch('mark-course-complete',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({course_id:courseId,csrf_token:csrf})})
  .then(r=>{if(r.ok){courseDone=true;$('lpCourseDone').hidden=false;}});
}
// Tick box in the list: mark that lesson complete by hand (PDF lessons, other links, or any lesson).
checks.forEach((c,i)=>c.addEventListener('change',()=>{if(!c.checked)return;completeLesson(i).then(()=>{say('');if(items.every(b=>b.dataset.done==='1')&&courseDone)say('Course completed 🎉 You can now download your certificate.',true);}).catch(()=>{});}));
const goNext=()=>{if(hasNext(current))select(current+1,true);};
nextBtn.onclick=goNext;endNext.onclick=e=>{e.stopPropagation();goNext();};
$('lpReplay').onclick=e=>{e.stopPropagation();endBox.hidden=true;if(player){player.seek(0);player.play();}};

// ---- controls ----
function toggle(){if(!player)return;if(player.paused()){if(box.dataset.state==='ended'){endBox.hidden=true;player.seek(0);}player.play();}else player.pause();}
big.onclick=toggle;playBtn.onclick=toggle;
let lastTap=0;
shield.addEventListener('click',()=>{const t=Date.now();if(t-lastTap<300){toggleFull();lastTap=0;return;}lastTap=t;if(box.classList.contains('lp-idle')&&matchMedia('(pointer:coarse)').matches){showBar();idleSoon();return;}toggle();});
muteBtn.onclick=()=>{if(player){player.setMuted(!player.muted());setTimeout(update,80);}};
seek.addEventListener('input',()=>{if(!player)return;dragging=true;const d=player.duration();seek.style.setProperty('--p',(seek.value/10)+'%');timeEl.textContent=fmt(d*seek.value/1000)+' / '+fmt(d);showBar();});
seek.addEventListener('change',()=>{if(!player)return;player.seek(player.duration()*seek.value/1000);dragging=false;idleSoon();setTimeout(update,150);});
['mousemove','touchstart'].forEach(ev=>box.addEventListener(ev,()=>{showBar();idleSoon();},{passive:true}));
document.addEventListener('keydown',e=>{
 if(e.key==='Escape'&&box.classList.contains('lp-expanded'))return exitFull();
 // Shortcuts only while the page itself or the player has focus (space still scrolls elsewhere).
 if(!player||!(e.target===document.body||box.contains(e.target))||e.target.tagName==='INPUT')return;
 if(e.key===' '||e.key==='k'){if(e.target.tagName==='BUTTON')return;e.preventDefault();toggle();}
 else if(e.key==='ArrowRight'||e.key==='ArrowLeft'){e.preventDefault();player.seek(Math.max(0,player.time()+(e.key==='ArrowRight'?10:-10)));setTimeout(update,150);showBar();idleSoon();}
 else if(e.key==='f')toggleFull();else if(e.key==='m')muteBtn.click();
});

// ---- full screen: real where the browser allows it, otherwise the player fills the window (iPhone) ----
const fsEl=()=>document.fullscreenElement||document.webkitFullscreenElement;
const canReal=!!(box.requestFullscreen||box.webkitRequestFullscreen)&&!!(document.fullscreenEnabled||document.webkitFullscreenEnabled);
function isFull(){return fsEl()===box||box.classList.contains('lp-expanded');}
function pseudoEnter(){document.body.appendChild(box);box.classList.add('lp-expanded');document.documentElement.classList.add('lesson-fullscreen-open');markFull(true);}
function pseudoExit(){box.classList.remove('lp-expanded');document.documentElement.classList.remove('lesson-fullscreen-open');stage.appendChild(box);markFull(false);}
function markFull(on){box.classList.toggle('lp-full',on);fullBtn.setAttribute('aria-label',on?'Exit full screen':'Full screen');}
function enterFull(){
 if(canReal){const r=box.requestFullscreen?box.requestFullscreen():box.webkitRequestFullscreen();Promise.resolve(r).then(()=>{if(screen.orientation&&screen.orientation.lock&&matchMedia('(pointer:coarse)').matches)screen.orientation.lock('landscape').catch(()=>{});}).catch(pseudoEnter);}
 else pseudoEnter();
}
function exitFull(){if(fsEl()===box){(document.exitFullscreen?document.exitFullscreen():document.webkitExitFullscreen());}else if(box.classList.contains('lp-expanded'))pseudoExit();}
function toggleFull(){isFull()?exitFull():enterFull();}
fullBtn.onclick=e=>{e.stopPropagation();toggleFull();};
function onFs(){const on=fsEl()===box;markFull(on);document.documentElement.classList.toggle('lesson-fullscreen-open',on);if(!on&&screen.orientation&&screen.orientation.unlock){try{screen.orientation.unlock();}catch(e){}}}
document.addEventListener('fullscreenchange',onFs);document.addEventListener('webkitfullscreenchange',onFs);

// ---- start: the lesson from the link, else the first unfinished one ----
const want=new URLSearchParams(location.search).get('lesson');
let start=items.findIndex(b=>b.dataset.lesson===want&&!b.disabled);
if(start<0)start=items.findIndex(b=>!b.disabled&&b.dataset.done!=='1');
if(start<0)start=0;
select(start,false);
})();
</script>
<?php endif; ?>
