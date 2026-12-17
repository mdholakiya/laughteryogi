<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Program Video Offer</title><link rel="stylesheet" href="<?= ly_asset('css/admin.css') ?>"><style>
.notice{padding:13px 16px;border-radius:12px;margin:0 0 16px;font-weight:600;background:var(--coral-soft);color:var(--coral-dark)}.notice.bad{background:#fbe6e3;color:#a8322a}.notice.warn{background:var(--leaf-soft);color:var(--leaf)}
.po-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px;align-items:start}.po-grid .form-box{max-width:none;margin:0}
.po-card h2{margin:0 0 4px;display:flex;align-items:center;gap:10px;flex-wrap:wrap}.po-card .hint{margin:0 0 16px;color:var(--ink-soft);font-size:.9rem}
.status{display:inline-block;padding:4px 10px;border-radius:999px;font-size:12px;font-weight:700}.status.on{background:var(--coral-soft);color:var(--coral-dark)}.status.off{background:#eee;color:#666}
.video-preview{display:block;width:100%;aspect-ratio:16/9;border-radius:12px;background:#000;margin:0 0 12px}
.video-empty{display:grid;place-items:center;aspect-ratio:16/9;border:2px dashed var(--line);border-radius:12px;margin:0 0 14px;color:var(--ink-soft);text-align:center;padding:16px}
.remove-row{display:flex;align-items:center;gap:8px;margin:0 0 12px;font-weight:600}.remove-row input{width:auto}
.remove-warn{margin:0 0 14px;padding:10px 12px;border-radius:10px;background:#fbe6e3;color:#a8322a;font-size:.9rem}.remove-warn[hidden]{display:none}
.course-choice{display:flex;align-items:center;gap:10px;padding:11px 12px;margin:8px 0;border:1px solid var(--line);border-radius:12px}.course-choice input{width:auto}.course-choice span{margin-left:auto;color:var(--ink);font-weight:700}
.switch-row{display:flex;align-items:center;gap:10px;margin:6px 0 16px;font-weight:600}.switch-row input{width:auto}
.po-row{display:grid;grid-template-columns:1fr 1fr;gap:0 14px}.po-card .form-group{margin-bottom:14px}
.po-save{position:sticky;bottom:0;z-index:2;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-top:20px;padding:14px 22px;background:var(--paper);border:1px solid var(--line);border-radius:var(--radius);box-shadow:var(--shadow)}.po-save p{margin:0;color:var(--ink-soft);font-size:.9rem}
.limit-note{display:block;margin-top:6px;color:#a8322a;font-size:.88rem}.limit-note[hidden]{display:none}
@media(max-width:1000px){.po-grid{grid-template-columns:minmax(0,1fr)}}@media(max-width:600px){.po-row{grid-template-columns:minmax(0,1fr)}}
</style></head><body><?php ly_partial('layouts/admin/sidebar');?><main class="main"><header class="topbar"><div><span class="eyebrow">Programs page</span><h1>Video bundle offer</h1></div></header><section class="content">
<?php if($notice):?><p class="notice"><?=htmlspecialchars($notice)?></p><?php endif;?><?php if($warning):?><p class="notice warn"><?=htmlspecialchars($warning)?></p><?php endif;?><?php if($error):?><p class="notice bad"><?=htmlspecialchars($error)?></p><?php endif;?>
<form method="post" enctype="multipart/form-data" id="offerForm" data-save-when-changed><input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf)?>">
<div class="po-grid">
<div class="form-box po-card"><h2>Program video <span class="status <?=$programVideo?'on':'off'?>"><?=$programVideo?'Live':'Not added'?></span></h2><p class="hint">Shown on the Programs page as “Watch: what you’ll learn”. The bundle offer opens when this video ends.</p>
<?php if($programVideo):?><video class="video-preview" src="../<?=htmlspecialchars($programVideo, ENT_QUOTES)?>" controls preload="metadata"></video>
<label class="remove-row"><input type="checkbox" name="remove_video" value="1" id="removeVideo"> Remove this video from the Programs page</label>
<p class="remove-warn" id="removeWarn" hidden>When you press Save, this video will be deleted. The video section and the bundle offer will be hidden on the Programs page.</p>
<?php else:?><div class="video-empty"><div><b>No video yet</b><br>The video section and the bundle offer are hidden on the Programs page.</div></div><?php endif;?>
<label class="fl"><span><?=$programVideo?'Replace video (optional)':'Upload video'?></span><input type="file" name="video" id="videoFile" accept="video/mp4,video/webm"></label><small style="display:block;margin-top:6px;color:var(--ink-soft)">MP4 or WebM, maximum 100 MB.</small></div>
<div class="form-box po-card"><h2>Bundle offer <span class="status <?=$values['program_offer_enabled']==='1'?'on':'off'?>"><?=$values['program_offer_enabled']==='1'?'On':'Off'?></span></h2><p class="hint">After the video ends, visitors see these 3 courses at one special price with a countdown.</p>
<label class="switch-row"><input type="checkbox" name="enabled" value="1"<?=$values['program_offer_enabled']==='1'?' checked':''?>> Enable offer after main program video</label>
<div class="form-group"><label>Offer heading</label><input name="title" maxlength="180" value="<?=htmlspecialchars($values['program_offer_title'])?>" required></div>
<div class="po-row"><div class="form-group"><label>Bundle offer price (INR ₹)</label><input type="number" name="price" min="1" step="0.01" value="<?=htmlspecialchars($values['program_offer_price'])?>" required></div><div class="form-group"><label>Countdown minutes</label><input type="number" name="minutes" min="1" max="1440" value="<?=htmlspecialchars($values['program_offer_minutes'])?>" required></div></div>
<div class="form-group"><label>Select exactly 3 courses <span id="pickCount" style="color:var(--ink-soft);font-weight:400"></span></label><?php foreach($courses as $course):?><label class="course-choice"><input type="checkbox" name="course_ids[]" value="<?=$course['id']?>"<?=in_array((int)$course['id'],$selectedIds,true)?' checked':''?>><b><?=htmlspecialchars($course['title'])?></b><span>₹<?=number_format((float)$course['price'])?></span></label><?php endforeach;?><small class="limit-note" id="limitNote" hidden>Only 3 courses can be selected. Untick one first.</small></div></div>
</div>
<div class="po-save"><p>Saves the program video and the bundle offer together.</p><button class="btn btn-primary" type="submit">Save changes</button></div>
</form>
</section></main><script>
(function(){var boxes=document.querySelectorAll('input[name="course_ids[]"]'),count=document.getElementById('pickCount');
function upd(){count.textContent='('+document.querySelectorAll('input[name="course_ids[]"]:checked').length+' of 3 selected)'}
boxes.forEach(function(box){box.addEventListener('change',function(){var over=document.querySelectorAll('input[name="course_ids[]"]:checked').length>3;if(over)box.checked=false;document.getElementById('limitNote').hidden=!over;upd()})});upd();
var rm=document.getElementById('removeVideo'),warn=document.getElementById('removeWarn'),file=document.getElementById('videoFile');
if(rm){rm.addEventListener('change',function(){warn.hidden=!rm.checked;if(rm.checked)file.value=''});file.addEventListener('change',function(){if(file.files.length){rm.checked=false;warn.hidden=true}})}
var form=document.getElementById('offerForm'),ok=false;
form.addEventListener('submit',function(e){if(rm&&rm.checked&&!ok){e.preventDefault();lyConfirm('The video will be deleted and the “Watch: what you’ll learn” section and bundle offer will be hidden on the Programs page. The offer settings stay saved.',{title:'Remove program video?',ok:'Yes, remove video'}).then(function(yes){if(!yes)return;ok=true;if(form.requestSubmit)form.requestSubmit();else form.submit()})}});})();
</script></body></html>
