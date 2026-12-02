<article class="settings-card course-shell"><span class="pill">Unlocked course</span><h2><?=htmlspecialchars($course['title']??'Your course',ENT_QUOTES,'UTF-8')?></h2><div class="course-progress-head"><span>Course progress</span><strong><?=$done?>/<?=count($lessons)?> lessons · <?=$pct?>%</strong></div><div class="course-progress"><span style="width:<?=$pct?>%"></span></div><?php if($lessons&&$done===count($lessons)):?><div class="course-complete-area"><?php if($courseComplete):?><span class="course-complete-badge">Course completed ✓</span><?php else:?><button class="button orange" id="markCourseComplete" type="button">Mark course complete</button><?php endif;?></div><?php endif;?><div class="lesson-timeline">
<?php foreach($lessons as $i=>$lesson):$locked=$i>0&&!$lessons[$i-1]['completed'];$video=(string)($lesson['video_url']??'');if(preg_match('~(?:youtu\.be/|(?:www\.)?youtube\.com/(?:watch\?v=|embed/|shorts/))([\w-]{6,})~i',$video,$match))$video='https://www.youtube-nocookie.com/embed/'.$match[1].'?rel=0&modestbranding=1&playsinline=1&controls=0&disablekb=1&fs=0&enablejsapi=1&iv_load_policy=3';?><button class="lesson-item <?=$locked?'locked':''?>" <?=$locked?'disabled':''?> data-video="<?=htmlspecialchars($video,ENT_QUOTES,'UTF-8')?>" data-pdf="<?=!empty($lesson['pdf_file'])?'lesson-pdf?id='.(int)$lesson['id']:''?>" data-lesson="<?=$lesson['id']?>" data-title="<?=htmlspecialchars($lesson['title'],ENT_QUOTES,'UTF-8')?>"><img class="lesson-thumb" src="../course-image?file=<?=urlencode((string)($course['thumbnail']??''))?>" alt=""><span class="lesson-index">L<?=$i+1?></span><span class="lesson-title"><?=htmlspecialchars($lesson['title'],ENT_QUOTES,'UTF-8')?><?=!empty($lesson['pdf_file'])?' · PDF':''?></span><span class="lesson-state"><?=$locked?'🔒':(!empty($lesson['completed'])?'✓':'Open →')?></span></button><?php endforeach;?></div></article>
<div class="lesson-modal" id="lessonModal" aria-hidden="true"><div class="lesson-modal-card" role="dialog" aria-modal="true" aria-label="Lesson video"><button class="lesson-modal-close" id="closeModal" type="button" aria-label="Close lesson">×</button><div class="modal-brand">Laughter Yogi · <span id="modalTitle"></span></div><div class="modal-video" id="modalVideo"><iframe id="modalFrame" title="Lesson video" allow="autoplay; encrypted-media; picture-in-picture" tabindex="-1"></iframe><div class="video-glass" aria-hidden="true"><span class="glass-top"></span><span class="glass-right"></span><span class="glass-bottom"></span><span class="glass-left"></span></div><button class="video-glass-play" id="glassPlay" type="button" aria-label="Play video">▶</button><button class="video-fullscreen" id="videoFullscreen" type="button" aria-label="Fullscreen video">⛶</button></div><div class="modal-actions"><button class="button orange modal-complete" id="completeBtn" type="button">Mark lesson complete</button><a class="lesson-pdf-link" id="lessonPdfLink" href="#" hidden>Open lesson PDF →</a></div></div></div>
<script>
(function(){const modal=document.getElementById('lessonModal'),frame=document.getElementById('modalFrame'),title=document.getElementById('modalTitle'),complete=document.getElementById('completeBtn'),videoBox=document.getElementById('modalVideo'),csrf=<?=json_encode($courseCsrf)?>;function closePlayer(){modal.classList.remove('open');modal.setAttribute('aria-hidden','true');frame.src='';document.body.style.overflow='';}document.querySelectorAll('.lesson-item:not(.locked)').forEach(btn=>btn.addEventListener('click',()=>{let src=btn.dataset.video;if(src.indexOf('youtube')>-1||src.indexOf('youtu.be')>-1)src+=(src.indexOf('?')>-1?'&':'?')+'autoplay=1';frame.src=src;title.textContent=btn.dataset.title;complete.dataset.lesson=btn.dataset.lesson;modal.classList.add('open');modal.setAttribute('aria-hidden','false');document.body.style.overflow='hidden';}));document.getElementById('closeModal').onclick=closePlayer;modal.onclick=e=>{if(e.target===modal)closePlayer()};document.addEventListener('keydown',e=>{if(e.key==='Escape'&&modal.classList.contains('open'))closePlayer()});document.getElementById('videoFullscreen').onclick=()=>{if(!document.fullscreenElement){if(videoBox.requestFullscreen)videoBox.requestFullscreen().catch(()=>{});}else if(document.exitFullscreen)document.exitFullscreen().catch(()=>{});};complete.onclick=()=>{complete.disabled=true;complete.textContent='Saving…';fetch('complete-lesson',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({lesson_id:complete.dataset.lesson,csrf_token:csrf})}).then(async r=>{const message=await r.text();if(!r.ok)throw new Error(message||'Progress could not be saved');return message}).then(()=>location.reload()).catch(error=>{complete.disabled=false;complete.textContent='Mark lesson complete';alert(error.message||'Progress could not be saved. Please try again.')});};const finish=document.getElementById('markCourseComplete');if(finish)finish.onclick=()=>{finish.disabled=true;fetch('mark-course-complete',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({course_id:'<?=$cid?>',csrf_token:csrf})}).then(r=>{if(!r.ok)throw new Error();return r.text()}).then(()=>location.reload()).catch(()=>{finish.disabled=false;alert('Please complete every lesson first.')});};})();
</script>
<script>
(function(){
const box=document.getElementById('modalVideo'),button=document.getElementById('videoFullscreen'),close=document.getElementById('closeModal');
if(!box||!button)return;
const originalParent=box.parentNode,originalNext=box.nextSibling;
function pseudoEnter(){
 document.body.appendChild(box);
 box.classList.add('player-expanded');
 document.documentElement.classList.add('lesson-fullscreen-open');
 document.body.style.overflow='hidden';
 button.textContent='×';button.setAttribute('aria-label','Exit fullscreen');
}
function pseudoExit(){
 box.classList.remove('player-expanded');
 document.documentElement.classList.remove('lesson-fullscreen-open');
 if(originalNext&&originalNext.parentNode===originalParent)originalParent.insertBefore(box,originalNext);else originalParent.appendChild(box);
 button.textContent='⛶';button.setAttribute('aria-label','Fullscreen video');
}
// Real full screen where the browser allows it (Android, iPad, computers): browser bars hide and
// phones turn sideways. iPhone does not allow it for this player, so there the video fills the window.
const fsEl=()=>document.fullscreenElement||document.webkitFullscreenElement;
const canReal=!!(box.requestFullscreen||box.webkitRequestFullscreen)&&(document.fullscreenEnabled||document.webkitFullscreenEnabled);
function realEnter(){
 const req=box.requestFullscreen?box.requestFullscreen():box.webkitRequestFullscreen();
 Promise.resolve(req).then(function(){
  if(screen.orientation&&screen.orientation.lock&&window.matchMedia('(pointer:coarse)').matches)screen.orientation.lock('landscape').catch(function(){});
 }).catch(pseudoEnter);
}
function realExit(){(document.exitFullscreen?document.exitFullscreen():document.webkitExitFullscreen());}
function onFsChange(){
 const on=fsEl()===box;
 document.documentElement.classList.toggle('lesson-fullscreen-open',on);
 button.textContent=on?'×':'⛶';button.setAttribute('aria-label',on?'Exit fullscreen':'Fullscreen video');
 if(!on&&screen.orientation&&screen.orientation.unlock){try{screen.orientation.unlock();}catch(e){}}
}
document.addEventListener('fullscreenchange',onFsChange);document.addEventListener('webkitfullscreenchange',onFsChange);
button.onclick=function(event){event.preventDefault();event.stopPropagation();
 if(fsEl()===box)return realExit();
 if(box.classList.contains('player-expanded'))return pseudoExit();
 canReal?realEnter():pseudoEnter();
};
if(close)close.addEventListener('click',function(){if(fsEl()===box)realExit();pseudoExit();});
})();
</script>
<script>
(function(){
const frame=document.getElementById('modalFrame');
if(!frame)return;
document.querySelectorAll('.lesson-item:not(.locked)').forEach(item=>item.addEventListener('click',()=>{
 setTimeout(()=>{if(frame.src.indexOf('autoplay=1')!==-1)frame.src=frame.src.replace('autoplay=1','autoplay=0');},40);
}));
})();
</script>
<script>
(function(){
 const videoBox=document.getElementById('modalVideo'),pdfLink=document.getElementById('lessonPdfLink'),close=document.getElementById('closeModal');
 if(!videoBox||!pdfLink)return;
 document.querySelectorAll('.lesson-item:not(.locked)').forEach(function(item){item.addEventListener('click',function(){var pdf=item.dataset.pdf||'',video=item.dataset.video||'';videoBox.hidden=!video;if(pdf){pdfLink.href=pdf;pdfLink.hidden=false}else{pdfLink.hidden=true;pdfLink.removeAttribute('href')}});});
 if(close)close.addEventListener('click',function(){videoBox.hidden=false;pdfLink.hidden=true;pdfLink.removeAttribute('href');});
})();
</script>
