<?php
$button = function (int $id, string $action, string $label, string $class, string $extra = '') use ($csrf) {
    return '<form method="post" action="reels"'.$extra.'><input type="hidden" name="csrf_token" value="'.ly_e($csrf).'"><input type="hidden" name="reel_id" value="'.$id.'"><button class="btn '.$class.'" name="action" value="'.$action.'" type="submit">'.$label.'</button></form>';
};
$shownCount = count(array_filter($reels, fn($r) => !empty($r['is_shown'])));
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Video Reels</title><link rel="stylesheet" href="<?= ly_asset('css/admin.css') ?>">
<style>.reel-layout{display:grid;grid-template-columns:minmax(300px,380px) minmax(0,1fr);gap:22px;align-items:start}.reel-form{max-width:none;position:sticky;top:16px}.reel-form h2{margin:0 0 4px}.reel-form .hint{margin:0 0 14px;color:var(--ink-soft);font-size:.86rem}.reel-or{display:flex;align-items:center;gap:10px;margin:4px 0 12px;color:var(--ink-soft);font-size:.8rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em}.reel-or:before,.reel-or:after{content:"";flex:1;height:1px;background:var(--line)}.field-help{display:block;color:var(--ink-soft);font-size:.76rem;margin-top:5px}.reel-form .btn{width:100%;margin-top:6px}.reel-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:16px}.reel-item{display:flex;flex-direction:column;border:1px solid var(--line);border-radius:16px;background:#fff;overflow:hidden}.reel-item.is-hidden{opacity:.72}.reel-thumb{position:relative;aspect-ratio:9/16;max-height:300px;background:#1d2a1e;overflow:hidden}.reel-thumb img,.reel-thumb video{width:100%;height:100%;object-fit:cover;display:block}.reel-thumb img.yt-thumb{position:absolute;left:0;top:-16.7%;height:133.4%}.reel-thumb .tag{position:absolute;left:8px;top:8px;padding:3px 9px;border-radius:999px;font-size:.72rem;font-weight:800;background:#fff;color:var(--ink)}.reel-thumb .tag.on{background:var(--coral);color:#fff}.reel-thumb .src{position:absolute;right:8px;top:8px;padding:3px 8px;border-radius:999px;font-size:.7rem;font-weight:700;background:rgba(0,0,0,.6);color:#fff}.reel-thumb .pos{position:absolute;left:8px;bottom:8px;width:28px;height:28px;display:grid;place-items:center;border-radius:50%;background:rgba(0,0,0,.65);color:#fff;font-weight:800;font-size:.85rem}.reel-info{padding:10px 12px 12px;display:grid;gap:8px}.reel-title{margin:0;font-weight:700;font-size:.92rem;line-height:1.35;min-height:1.3em;overflow-wrap:anywhere}.reel-title.empty{color:var(--ink-soft);font-weight:500;font-style:italic}.reel-btns{display:grid;grid-template-columns:1fr 1fr;gap:6px}.reel-btns form{margin:0}.reel-btns .btn{width:100%;padding:7px 8px;font-size:.8rem}.reel-btns .wide{grid-column:1/-1}.reel-empty{padding:40px 20px;text-align:center;color:var(--ink-soft);border:1px dashed var(--line);border-radius:16px;background:#fff}.reel-count{margin:0 0 12px;color:var(--ink-soft);font-size:.9rem}.upload-wait{position:fixed;inset:0;z-index:9999;display:grid;place-items:center;background:rgba(20,30,20,.55)}.upload-wait[hidden]{display:none}.upload-wait div{display:grid;gap:6px;max-width:340px;padding:22px 26px;border-radius:16px;background:#fff;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,.3)}@media(max-width:900px){.reel-layout{grid-template-columns:1fr}.reel-form{position:static}}@media(max-width:480px){.reel-list{grid-template-columns:1fr 1fr;gap:10px}}</style></head><body>
<?php ly_partial('layouts/admin/sidebar'); ?>
<main class="main"><header class="topbar"><div><span class="eyebrow">Home page</span><h1>Video reels</h1></div><div class="actions"><a class="btn btn-blue" target="_blank" href="../#student-stories">View on home page</a></div></header><section class="content">
<?php if ($notice): ?><p class="notice<?= $noticeError ? ' error' : '' ?>"><?= ly_e($notice) ?></p><?php endif; ?>
<?php if ($error): ?><p class="notice error"><?= ly_e($error) ?></p><?php endif; ?>
<div class="reel-layout">
<form class="form-box reel-form" method="post" action="reels" enctype="multipart/form-data">
 <input type="hidden" name="csrf_token" value="<?= ly_e($csrf) ?>"><input type="hidden" name="action" value="add">
 <h2>Add a reel</h2>
 <p class="hint">Vertical videos (9:16) look best — like Instagram reels.</p>
 <div class="form-group"><label>Video file</label><input type="file" name="video" accept="video/mp4,video/webm,video/quicktime" data-max-mb="<?= (int)$limitMb ?>"><small class="field-help">MP4, MOV or WebM · up to <?= (int)$limitMb ?> MB</small></div>
 <div class="reel-or">or</div>
 <div class="form-group"><label>YouTube link</label><input name="youtube" value="<?= ly_e($form['youtube']) ?>" placeholder="https://youtube.com/shorts/..."><small class="field-help">YouTube Short or video link</small></div>
 <div class="form-group"><label>Title <small>(optional)</small></label><input name="title" maxlength="<?= LY_REEL_TITLE_MAX ?>" value="<?= ly_e($form['title']) ?>" placeholder="e.g. Priya's 21-day journey"></div>
 <div class="form-group"><label>Cover picture <small>(optional)</small></label><input type="file" name="cover" accept="image/jpeg,image/png,image/webp"><small class="field-help">JPG, PNG or WebP · up to 5 MB. Without one, the video's first frame (or YouTube picture) is used.</small></div>
 <button class="btn btn-primary" type="submit">+ Add reel</button>
</form>
<div>
<?php if ($reels): ?>
<p class="reel-count"><?= count($reels) ?> reel<?= count($reels) === 1 ? '' : 's' ?> · <?= $shownCount ?> shown on the home page (in this order).</p>
<div class="reel-list">
<?php foreach ($reels as $i => $r): $id = (int)$r['id']; $shown = !empty($r['is_shown']); ?>
 <article class="reel-item<?= $shown ? '' : ' is-hidden' ?>">
  <div class="reel-thumb">
   <?php if ($r['cover_image'] !== ''): ?><img src="../uploads/reel-covers/<?= rawurlencode($r['cover_image']) ?>" alt="" loading="lazy">
   <?php elseif ($r['youtube_id'] !== ''): ?><img class="yt-thumb" src="https://i.ytimg.com/vi/<?= ly_e($r['youtube_id']) ?>/hqdefault.jpg" alt="" loading="lazy">
   <?php else: ?><video src="../uploads/reels/<?= rawurlencode($r['video_file']) ?>#t=0.5" preload="metadata" muted playsinline></video><?php endif; ?>
   <span class="tag<?= $shown ? ' on' : '' ?>"><?= $shown ? 'Shown' : 'Hidden' ?></span>
   <span class="src"><?= $r['youtube_id'] !== '' ? 'YouTube' : 'Video file' ?></span>
   <span class="pos"><?= $i + 1 ?></span>
  </div>
  <div class="reel-info">
   <p class="reel-title<?= trim((string)$r['title']) === '' ? ' empty' : '' ?>"><?= trim((string)$r['title']) !== '' ? ly_e($r['title']) : 'No title' ?></p>
   <div class="reel-btns">
    <?= $shown ? $button($id, 'hide', 'Hide', 'btn-ghost wide') : $button($id, 'show', 'Show', 'btn-primary wide') ?>
    <?= $button($id, 'up', '↑ Up', 'btn-ghost') ?>
    <?= $button($id, 'down', '↓ Down', 'btn-ghost') ?>
    <?= $button($id, 'delete', 'Delete', 'btn-red wide', ' data-confirm="This reel and its video file will be deleted for good." data-confirm-title="Delete reel?" data-confirm-ok="Yes, delete"') ?>
   </div>
  </div>
 </article>
<?php endforeach; ?>
</div>
<?php else: ?><p class="reel-empty">No reels yet. Add your first one with the form — it will show on the home page right away.</p><?php endif; ?>
</div>
</div>
</section></main>
<div id="uploadWait" class="upload-wait" hidden><div><b>Uploading video…</b><span>Please keep this page open. Big videos can take a few minutes.</span></div></div>
<script>
document.querySelector('.reel-form').addEventListener('submit',function(e){
  var v=this.querySelector('input[name="video"]'),f=v.files&&v.files[0],max=+v.getAttribute('data-max-mb')||0;
  if(f&&max&&f.size>max*1048576){e.preventDefault();alert('This video is '+Math.ceil(f.size/1048576)+' MB. The maximum is '+max+' MB. Please make it smaller or use a YouTube link.');return;}
  if(f)document.getElementById('uploadWait').hidden=false;
});
</script>
</body></html>
