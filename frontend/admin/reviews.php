<?php
$tabs = ['' => 'All', 'shown' => 'Shown', 'hidden' => 'Hidden'];
$stars = fn(int $n) => str_repeat('★', $n).str_repeat('☆', 5 - $n);
$button = function (int $id, string $action, string $label, string $class, bool $current = false, string $confirm = '') use ($csrf, $filter) {
    $ask = $confirm !== '' ? ' data-confirm="'.ly_e($confirm).'" data-confirm-title="Delete review?" data-confirm-ok="Yes, delete"' : '';
    $state = $current ? ' disabled aria-pressed="true"' : '';
    return '<form method="post" action="reviews'.($filter !== '' ? '?filter='.ly_e($filter) : '').'"'.$ask.'><input type="hidden" name="csrf_token" value="'.ly_e($csrf).'"><input type="hidden" name="review_id" value="'.$id.'"><button class="btn '.$class.($current ? ' is-current' : '').'" name="action" value="'.$action.'" type="submit"'.$state.'>'.$label.'</button></form>';
};
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Course Reviews</title><link rel="stylesheet" href="<?= ly_asset('css/admin.css') ?>">
<style>.rv-tabs{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px}.rv-tabs a{padding:8px 14px;border-radius:999px;border:1px solid var(--line);background:#fff;color:var(--ink);font-weight:700;font-size:.85rem;text-decoration:none}.rv-tabs a.on{background:var(--coral);border-color:var(--coral);color:#fff}.rv-tabs b{margin-left:4px;opacity:.75}.rv-help{margin:0 0 16px;color:var(--ink-soft);font-size:.9rem}.rv-list{display:grid;gap:14px}.rv-item{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:16px;padding:16px 18px;border:1px solid var(--line);border-radius:14px;background:#fff}.rv-head{display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px;margin-bottom:6px}.rv-stars{color:#f5b301;font-size:1.1rem;letter-spacing:1px}.rv-name{font-weight:700}.rv-meta{color:var(--ink-soft);font-size:.82rem}.rv-text{margin:6px 0 0;white-space:pre-line;line-height:1.55}.rv-badge{padding:3px 10px;border-radius:999px;font-size:.75rem;font-weight:700;background:#fff3cd;color:#7a5600}.rv-badge.approved{background:#e3f2dc;color:#2f6a32}.rv-badge.hidden{background:#f1f1f1;color:#666}.rv-badge.home{background:#e7f0ff;color:#1f4e9c}.rv-actions{display:flex;gap:6px;align-items:flex-start}.rv-actions form{margin:0}.rv-actions .btn{min-width:78px}.rv-actions .btn.is-current{opacity:1;cursor:default;box-shadow:inset 0 0 0 2px rgba(0,0,0,.18)}.rv-actions .btn-ghost.is-current{background:#eceee6;color:#555}.rv-actions .btn:not(.is-current).btn-primary{background:#fff;color:var(--coral-dark);border:1px solid var(--coral)}.rv-item.is-shown{border-color:#9fcf96;background:#fbfef9}.rv-empty{padding:30px;text-align:center;color:var(--ink-soft);border:1px dashed var(--line);border-radius:14px;background:#fff}@media(max-width:760px){.rv-item{grid-template-columns:1fr}.rv-actions{flex-wrap:wrap}}</style></head><body>
<?php ly_partial('layouts/admin/sidebar'); ?>
<main class="main"><header class="topbar"><div><span class="eyebrow">Student feedback</span><h1>Course reviews</h1></div></header><section class="content">
<?php if ($notice): ?><p class="notice<?= $noticeError ? ' error' : '' ?>"><?= ly_e($notice) ?></p><?php endif; ?>
<nav class="rv-tabs"><?php foreach ($tabs as $key => $label): $n = $key === '' ? array_sum($counts) : $counts[$key]; ?><a class="<?= $filter === $key ? 'on' : '' ?>" href="reviews<?= $key !== '' ? '?filter='.$key : '' ?>"><?= $label ?><b><?= $n ?></b></a><?php endforeach; ?></nav>
<p class="rv-help"><b>Show</b> = on the course page and home page · <b>Hide</b> = not on the website (new reviews start hidden) · <b>Delete</b> = removed for good.</p>
<?php if ($reviews): ?><div class="rv-list">
<?php foreach ($reviews as $r): $id = (int)$r['id']; $shown = !empty($r['show_home']); ?>
<article class="rv-item<?= $shown ? ' is-shown' : '' ?>">
 <div>
  <div class="rv-head"><span class="rv-stars" title="<?= (int)$r['rating'] ?> of 5"><?= $stars((int)$r['rating']) ?></span><span class="rv-name"><?= ly_e($r['full_name']) ?></span><span class="rv-badge <?= $shown ? 'home' : 'hidden' ?>"><?= $shown ? 'On website' : 'Hidden' ?></span></div>
  <div class="rv-meta"><?= ly_e(trim((string)$r['course_title'])) ?> · <?= ly_e($r['email']) ?> · <?= ly_e(date('d M Y', strtotime((string)$r['created_at']))) ?> · shown as <?= ly_e(ly_review_name((string)$r['full_name'])) ?></div>
  <p class="rv-text"><?= ly_e($r['comment']) ?></p>
 </div>
 <div class="rv-actions">
  <?= $button($id, 'hide', 'Hide', 'btn-ghost', !$shown) ?>
  <?= $button($id, 'show', 'Show', 'btn-primary', $shown) ?>
  <?= $button($id, 'delete', 'Delete', 'btn-red', false, 'This review will be removed from the website. The student will not be told.') ?>
 </div>
</article>
<?php endforeach; ?></div>
<?php else: ?><p class="rv-empty"><?= $filter !== '' ? 'No reviews here.' : 'No reviews yet. They appear here when students finish a course and write one.' ?></p><?php endif; ?>
</section></main></body></html>
