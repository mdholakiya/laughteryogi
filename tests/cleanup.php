<?php
// Removes leftovers of an interrupted test run (anything marked QA).
require __DIR__.'/lib.php';
$root = LY_TEST_ROOT.'/public_html/uploads/';
$r = q("SELECT id,thumbnail,video_url FROM courses WHERE title LIKE 'QA-TEST%'");
while ($c = $r->fetch_assoc()) {
    @unlink($root.'course/'.$c['thumbnail']); @unlink($root.$c['video_url']);
    $l = q('SELECT * FROM lessons WHERE course_id=?', [$c['id']]);
    while ($p = $l->fetch_assoc()) {
        if (!empty($p['pdf_file'])) @unlink($root.'lesson-pdfs/'.$p['pdf_file']);
        if (!empty($p['video_file'])) @unlink($root.'lesson-videos/'.$p['video_file']);
    }
    q('DELETE lp FROM lesson_progress lp JOIN lessons l ON l.id=lp.lesson_id WHERE l.course_id=?', [$c['id']]);
    foreach (['lessons', 'enrollments', 'course_completions', 'certificates', 'course_page_content', 'course_reviews'] as $t) q("DELETE FROM $t WHERE course_id=?", [$c['id']]);
    q('DELETE FROM courses WHERE id=?', [$c['id']]);
}
$r = q("SELECT video_path,benefits_json FROM marketing_pages WHERE slug LIKE 'qa-test-%'");
while ($m = $r->fetch_assoc()) { @unlink(LY_TEST_ROOT.'/public_html/'.$m['video_path']); foreach ((array) json_decode((string) $m['benefits_json'], true) as $b) if (!empty($b['image'])) @unlink(LY_TEST_ROOT.'/public_html/'.$b['image']); }
q("DELETE FROM marketing_pages WHERE slug LIKE 'qa-test-%'");
$r = q("SELECT id FROM users WHERE email LIKE 'qa%@example.test'");
while ($u = $r->fetch_assoc()) foreach (['lesson_progress', 'enrollments', 'course_completions', 'certificates', 'payments', 'course_reviews'] as $t) q("DELETE FROM $t WHERE user_id=?", [$u['id']]);
q("DELETE FROM users WHERE email LIKE 'qa%@example.test'");
q("DELETE FROM contact_leads WHERE email LIKE 'qa%@example.test'");
q("DELETE FROM razorpay_orders WHERE razorpay_order_id LIKE 'order_QA%'");
q("DELETE FROM payments WHERE gateway_payment_id LIKE 'pay_QA%'");
$t = q("SHOW TABLES LIKE 'home_reels'");
if ($t && $t->num_rows) {
    $r = q("SELECT video_file,cover_image FROM home_reels WHERE title LIKE 'QA-TEST%'");
    while ($m = $r->fetch_assoc()) { if ($m['video_file'] !== '') @unlink($root.'reels/'.$m['video_file']); if ($m['cover_image'] !== '') @unlink($root.'reel-covers/'.$m['cover_image']); }
    q("DELETE FROM home_reels WHERE title LIKE 'QA-TEST%'");
}
echo "QA leftovers removed\n";
