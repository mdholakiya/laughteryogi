<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Lessons</title><link rel="stylesheet" href="<?= ly_asset('css/admin.css') ?>"><style>
.notice{padding:12px;border-radius:10px;background:var(--coral-soft);color:var(--coral-dark);margin:0 0 14px}.notice.error{background:#fbe6e3;color:#a8322a}
.lesson-form{max-width:none}.lesson-form h2{margin:0 0 14px}
.lesson-grid{display:grid;grid-template-columns:2fr 1fr;gap:14px 16px}.lesson-grid .full{grid-column:1/-1}.lesson-grid .form-group{margin:0}
.lesson-grid input,.lesson-grid select{width:100%;box-sizing:border-box}.lesson-grid small{display:block;margin-top:6px;color:var(--ink-soft);font-size:12px}
.lesson-form .btn{margin-top:16px}
.list-head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin:26px 0 12px}.list-head h2{margin:0}
.course-filter{display:flex;align-items:center;gap:10px;font-weight:700;font-size:.9rem;white-space:nowrap}.course-filter select{min-width:240px;padding:10px 14px;border:1px solid var(--line);border-radius:999px;background:#fff;font:inherit;font-weight:400}
.lesson-table td{vertical-align:middle}.lesson-table .num{width:44px;font-weight:700;color:var(--coral-dark)}
.lesson-table .lt small{display:block;margin-top:3px;color:var(--ink-soft);font-size:12px}
.watch{font-weight:700;color:var(--coral-dark);white-space:nowrap}.muted-dash{color:var(--ink-soft)}
.pdf-badge{display:inline-block;padding:4px 9px;border-radius:999px;background:var(--marigold-soft);color:var(--coral-dark);font-weight:700;font-size:12px;white-space:nowrap}
.pdf-cell{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.pdf-cell form{display:inline}.pdf-pick{position:relative;overflow:hidden}.pdf-pick input{position:absolute;inset:0;opacity:0;cursor:pointer}
.lesson-table tr[hidden]{display:none}.pos-badge{display:inline-block;padding:4px 10px;border-radius:999px;background:var(--coral-soft);color:var(--coral-dark);font-size:12px;font-weight:700;white-space:nowrap}
.lesson-scroll{max-height:560px;overflow:auto;overscroll-behavior:contain;padding-top:0}.lesson-scroll thead th{position:sticky;top:0;z-index:1;background:var(--paper);box-shadow:0 1px 0 var(--line)}
@media(max-width:700px){.lesson-grid{grid-template-columns:1fr}.course-filter select{min-width:0;width:100%}.course-filter{width:100%}}
</style></head><body>
<?php ly_partial('layouts/admin/sidebar'); ?>
<main class="main"><header class="topbar"><div><span class="eyebrow">Course content</span><h1>Manage lessons</h1></div></header><section class="content">
<form class="form-box lesson-form" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf)?>"><input type="hidden" name="action" value="add"><h2>Add lesson</h2>
<?php if ($notice): ?><p class="notice"><?=htmlspecialchars($notice)?></p><?php endif; ?><?php if ($error): ?><p class="notice error"><?=htmlspecialchars($error)?></p><?php endif; ?>
<div class="lesson-grid">
<div class="form-group"><label>Course</label><select name="course_id" id="lessonCourse" required><?php foreach ($courses as $c): ?><option value="<?=$c['id']?>"><?=htmlspecialchars($c['title'])?></option><?php endforeach; ?></select></div>
<div class="form-group"><label>Lesson number</label><input type="number" name="position" id="lessonPos" min="1" value="1" required><small id="posHint"></small></div>
<div class="form-group full"><label>Lesson title</label><input name="title" maxlength="180" required></div>
<div class="form-group"><label>YouTube video link (optional)</label><input type="url" name="video_url" maxlength="500" pattern="https?://.+" placeholder="https://www.youtube.com/watch?v=..."></div>
<div class="form-group"><label>Lesson PDF (optional)</label><input type="file" name="lesson_pdf" accept="application/pdf,.pdf"></div>
<small class="full">Add a YouTube link, a PDF, or both. Only PDF, maximum 20 MB.</small>
</div><button class="btn btn-primary">Add lesson</button></form>

<div class="list-head"><h2>All lessons <span class="muted-dash" id="lessonCount" style="font-size:1rem;font-weight:600"></span></h2>
<label class="course-filter">Show course <select id="courseFilter"><option value="">All courses</option><?php foreach ($courses as $c): ?><option value="<?=$c['id']?>"><?=htmlspecialchars($c['title'])?></option><?php endforeach; ?></select></label></div>
<div class="table-box lesson-scroll"><table class="lesson-table"><thead><tr><th>#</th><th>Lesson</th><th>Lesson no.</th><th>Video</th><th>PDF</th><th>Action</th></tr></thead><tbody><?php foreach ($lessons as $l): ?><tr data-course="<?=(int)$l['course_id']?>" data-pos="<?=(int)$l['position']?>"><td class="num" data-serial></td><td class="lt"><?=htmlspecialchars($l['title'])?><small><?=htmlspecialchars($l['course_title'])?></small></td><td><span class="pos-badge">Lesson <?=(int)$l['position']?></span></td><td><?php if (!empty($l['video_url'])): ?><a class="watch" href="<?=htmlspecialchars($l['video_url'])?>" target="_blank" rel="noopener" title="<?=htmlspecialchars($l['video_url'])?>">▶ Watch</a><?php else: ?><span class="muted-dash">—</span><?php endif; ?></td><td><div class="pdf-cell"><?=!empty($l['pdf_file'])?'<span class="pdf-badge">PDF added</span>':''?><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf)?>"><input type="hidden" name="action" value="attach_pdf"><input type="hidden" name="lesson_id" value="<?=(int)$l['id']?>"><label class="btn btn-blue pdf-pick"><?=!empty($l['pdf_file'])?'Replace':'Add'?> PDF<input type="file" name="lesson_pdf" accept="application/pdf,.pdf" required onchange="if(this.files.length)this.form.submit()"></label></form></div></td><td><form method="post" action="delete-lesson" data-confirm="This lesson and its uploaded PDF will be deleted permanently." data-confirm-title="Delete lesson?" data-confirm-ok="Yes, delete"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf)?>"><input type="hidden" name="id" value="<?=(int)$l['id']?>"><button class="btn btn-red" type="submit">Delete</button></form></td></tr><?php endforeach; ?><?php if (!$lessons): ?><tr><td colspan="6">No lessons yet.</td></tr><?php endif; ?></tbody></table><p class="muted-dash" id="noLessons" hidden style="margin:14px 0 0">No lessons in this course yet.</p></div>
</section></main>
<script>
(function(){var f=document.getElementById('courseFilter'),rows=[].slice.call(document.querySelectorAll('.lesson-table tbody tr[data-course]')),count=document.getElementById('lessonCount'),none=document.getElementById('noLessons'),add=document.getElementById('lessonCourse');
function show(){var v=f.value,n=0;rows.forEach(function(r){var ok=!v||r.getAttribute('data-course')===v;r.hidden=!ok;if(ok){n++;r.querySelector("[data-serial]").textContent=n}});count.textContent='('+n+')';none.hidden=!(v&&n===0);try{sessionStorage.setItem('lessonFilter',v)}catch(e){}}
function nextPos(){var c=add.value,max=0;rows.forEach(function(r){if(r.getAttribute("data-course")===c)max=Math.max(max,+r.getAttribute("data-pos"))});document.getElementById("lessonPos").value=max+1;document.getElementById("posHint").textContent=max?"This course has lessons up to "+max+".":"First lesson of this course."}
f.addEventListener("change",function(){show();if(f.value){add.value=f.value;nextPos()}});add.addEventListener("change",nextPos);
try{var s=sessionStorage.getItem('lessonFilter');if(s&&f.querySelector('option[value="'+s+'"]')){f.value=s;add.value=s}}catch(e){}
show();nextPos();})();
</script></body></html>
