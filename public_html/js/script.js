document.addEventListener('DOMContentLoaded',()=>{const t=document.querySelector('.menu-toggle'),n=document.querySelector('.primary-nav');if(t&&n)t.addEventListener('click',()=>{const o=n.classList.toggle('is-open');t.setAttribute('aria-expanded',String(o))});document.querySelectorAll('[data-accordion]').forEach(b=>b.addEventListener('click',()=>{const i=b.closest('.accordion-item');i.classList.toggle('open');b.setAttribute('aria-expanded',String(i.classList.contains('open')))}))});

document.addEventListener('DOMContentLoaded',function(){
  document.querySelectorAll('.marketing-video .sound-btn').forEach(function(button){
    button.classList.add('ly-sound-control');
    button.innerHTML='<span class="ly-sound-icon" aria-hidden="true">&#128266;</span><span><b>Tap for sound</b><small>Video is playing</small></span>';
  });
  var video=document.getElementById('mainProgramVideo');
  if(!video||video.closest('.marketing-video'))return;
  video.volume=1;
  video.addEventListener('play',function(){video.muted=false;video.volume=1;});
});
