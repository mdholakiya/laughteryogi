<?php
$d = fn($v) => $v ? date('d M Y, h:i A', strtotime((string)$v)) : '—';
$verified = !empty($student['first_login_at']);
$paidTotal = array_sum(array_map(fn($p) => $p['status'] === 'paid' ? (float)$p['amount'] : 0, $payments));
$doneCourses = count(array_filter($courses, fn($c) => !empty($c['completed_at'])));
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Student details</title><link rel="stylesheet" href="<?= ly_asset('css/admin.css') ?>"><style>
.vs-top{display:flex;gap:10px;flex-wrap:wrap}
.vs-profile{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:14px 24px;margin-bottom:20px}
.vs-profile div span{display:block;color:var(--ink-soft);font-size:.85rem;margin-bottom:3px}.vs-profile div b{font-size:1rem;word-break:break-word}
.vs-head{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin:0 0 16px}.vs-head h2{margin:0}
.tag{display:inline-block;padding:4px 10px;border-radius:999px;font-size:12px;font-weight:700;white-space:nowrap}.tag.ok{background:var(--coral-soft);color:var(--coral-dark)}.tag.no{background:#fbe6e3;color:#a8322a}.tag.mid{background:var(--marigold-soft);color:var(--ink)}
.stats.vs-stats{margin-bottom:20px}
.vs-block{margin-bottom:20px}.vs-block h2{margin:0 0 12px;font-size:1.25rem}.vs-empty{color:var(--ink-soft);margin:0}
.bar{width:140px;height:8px;border-radius:99px;background:var(--line);overflow:hidden;display:inline-block;vertical-align:middle;margin-right:8px}.bar i{display:block;height:100%;background:var(--coral)}
.vs-msg{max-width:420px;color:var(--ink-soft);font-size:.9rem}
</style></head><body><?php ly_partial('layouts/admin/sidebar'); ?><main class="main"><header class="topbar"><div><span class="eyebrow">Students</span><h1><?=htmlspecialchars($student['full_name'])?></h1></div><div class="vs-top"><a class="btn btn-blue" href="edit-student?id=<?=(int)$student['id']?>">Edit</a><a class="btn btn-primary" href="students">← Back to students</a></div></header><section class="content">

<div class="form-box vs-block" style="max-width:none"><div class="vs-head"><h2>Profile</h2><span class="tag <?=$verified?'ok':'no'?>"><?=$verified?'Email verified':'Email not verified yet'?></span></div>
<div class="vs-profile">
<div><span>Email</span><b><?=htmlspecialchars($student['email'])?></b></div>
<div><span>Phone</span><b><?=htmlspecialchars($student['phone'] ?: '—')?></b></div>
<div><span>Student ID</span><b>#<?=(int)$student['id']?></b></div>
<div><span>Joined</span><b><?=$d($student['created_at'])?></b></div>
<div><span>First login (OTP verified)</span><b><?=$d($student['first_login_at'])?></b></div>
<div><span>Last login</span><b><?=$d($student['last_login_at'] ?? null)?></b></div>
</div></div>

<div class="stats vs-stats"><article><span>Courses owned</span><strong><?=count($courses)?></strong></article><article><span>Courses completed</span><strong><?=$doneCourses?></strong></article><article><span>Total paid</span><strong>₹<?=number_format($paidTotal)?></strong></article><article><span>Forms filled</span><strong><?=count($leads)?></strong></article></div>

<div class="table-box vs-block"><h2>Courses &amp; progress</h2><?php if($courses):?><div class="scroll-box"><table><thead><tr><th>Course</th><th>Access since</th><th>Progress</th><th>Status</th></tr></thead><tbody><?php foreach($courses as $c):$total=(int)$c['total_lessons'];$done=min((int)$c['done_lessons'],$total);$pct=$total?round($done*100/$total):0;?><tr><td><?=htmlspecialchars($c['title'])?></td><td><?=$d($c['enrolled_at'])?></td><td><span class="bar"><i style="width:<?=$pct?>%"></i></span><?=$done?> of <?=$total?> lessons</td><td><?php if(!empty($c['completed_at'])):?><span class="tag ok">Completed <?=htmlspecialchars(date('d M Y',strtotime($c['completed_at'])))?></span><?php elseif($done>0):?><span class="tag mid">In progress</span><?php else:?><span class="tag no">Not started</span><?php endif;?></td></tr><?php endforeach;?></tbody></table></div><?php else:?><p class="vs-empty">No course access yet.</p><?php endif;?></div>

<div class="table-box vs-block"><h2>Payments</h2><?php if($payments):?><div class="scroll-box"><table><thead><tr><th>Program</th><th>Type</th><th>Amount</th><th>Status</th><th>Payment ID</th><th>Date</th></tr></thead><tbody><?php foreach($payments as $p):?><tr><td><?=htmlspecialchars($p['title'])?></td><td><?=htmlspecialchars(ucfirst((string)$p['purchase_type']))?></td><td>₹<?=number_format((float)$p['amount'],2)?></td><td><span class="tag <?=$p['status']==='paid'?'ok':($p['status']==='pending'?'mid':'no')?>"><?=htmlspecialchars(ucfirst((string)$p['status']))?></span></td><td><?=htmlspecialchars($p['gateway_payment_id'] ?: '—')?></td><td><?=$d($p['created_at'])?></td></tr><?php endforeach;?></tbody></table></div><?php else:?><p class="vs-empty">No payments yet.</p><?php endif;?></div>

<div class="table-box vs-block"><h2>Forms filled (same email)</h2><?php if($leads):?><div class="scroll-box"><table><thead><tr><th>Form / subject</th><th>Message</th><th>Status</th><th>Date</th></tr></thead><tbody><?php foreach($leads as $l):?><tr><td><?=htmlspecialchars($l['subject'] ?: 'Contact form')?></td><td class="vs-msg"><?=nl2br(htmlspecialchars(mb_strimwidth((string)$l['message'],0,220,'…')))?></td><td><?=htmlspecialchars(ucfirst((string)$l['status']))?></td><td><?=$d($l['created_at'])?></td></tr><?php endforeach;?></tbody></table></div><?php else:?><p class="vs-empty">No free class, camp or contact form filled with this email.</p><?php endif;?></div>

</section></main></body></html>
