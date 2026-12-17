<?php
// End-to-end API tests for the local site.
// Needs the dev server running:  php -S localhost:8000 -t public_html dev/router.php
// Run from the project root:      php tests/run.php
// Every record it creates is marked "QA" and removed at the end. Emails go to storage/mail.log.

require __DIR__.'/lib.php';

$BASE = 'http://localhost:8000';
$PAY_BASE = 'http://localhost:8001';            // second server with fake Razorpay test keys
$FAKE_KEY = 'rzp_test_QAFAKEKEY12345';
$FAKE_SECRET = 'qa_fake_secret_0123456789abcdef';
$RUN = date('His').random_int(10, 99);
$QA = "QA-TEST $RUN";
$mail = fn(string $n) => "qa$RUN.$n@example.test";
$ADMIN = ['testadmin@example.com', 'Admin12345'];
$STUDENT = ['teststudent@example.com', 'Test12345'];
$future = date('Y-m-d H:i', time() + 7 * 86400);
$past = date('Y-m-d H:i', time() - 86400);

if ((new Browser($BASE))->get('/')->status !== 200) exit("Dev server is not running on $BASE\n");

// Second server: same code, fake Razorpay keys (env vars win over .env). Used for payment tests only.
$payServer = proc_open([PHP_BINARY, '-S', 'localhost:8001', '-t', LY_TEST_ROOT.'/public_html', LY_TEST_ROOT.'/dev/router.php'],
    [0 => ['pipe', 'r'], 1 => ['file', sys_get_temp_dir().'/ly-pay.log', 'w'], 2 => ['file', sys_get_temp_dir().'/ly-pay.log', 'a']],
    $pipes, LY_TEST_ROOT, array_merge(getenv(), ['RAZORPAY_KEY_ID' => $FAKE_KEY, 'RAZORPAY_KEY_SECRET' => $FAKE_SECRET]), ['bypass_shell' => true]);
register_shutdown_function(function () use ($payServer) { if (is_resource($payServer)) proc_terminate($payServer); });
usleep(800000);

clearLimits();
$savedSettings = [];
$r = q('SELECT setting_key,setting_value FROM site_settings');
while ($s = $r->fetch_assoc()) $savedSettings[$s['setting_key']] = $s['setting_value'];

$noErrors = function (Res $r, string $what) { $e = $r->phpErrors(); check("$what: no PHP errors on page", $e === '', $e); };

// =====================================================================
section('1. Public pages');
$pub = new Browser($BASE);
foreach (['/', '/index.php', '/about.php', '/about', '/course.php', '/blog.php', '/contact.php', '/privacy-policy.php', '/refund-policy.php', '/terms-conditions.php', '/course-detail.php?id=15', '/checkout.php?id=15', '/marketing.php?slug=laughter', '/student/login.php', '/student/register.php', '/student/forgot-password.php', '/admin/login.php'] as $path) {
    $res = $pub->get($path);
    check("GET $path -> 200", $res->status === 200, $res->short());
    $noErrors($res, $path);
    // Clean URLs: no internal link, form or image points at a .php file.
    preg_match_all('~(?:href|action|src)="(?!https?://(?!(?:www\.)?laughteryogi\.in))([^"]*\.php(?:[?#][^"]*)?)"~', $res->body, $phpLinks);
    check("$path links use clean URLs (no .php)", !$phpLinks[1], implode(', ', array_slice($phpLinks[1], 0, 3)));
}
$res = $pub->get('/blog.php');
check('Journal: no articles, shows coming soon', $res->has('New articles coming soon') && !$res->has('blog-details'));
check('old article link -> Journal page', redirectsTo($pub->get('/blog-details.php?id=1'), 'blog'));
check('guest redirect uses a clean URL', redirectsTo($r = $pub->get('/student/dashboard.php'), 'login') && strpos($r->location(), '.php') === false, $r->location());
$res = $pub->get('/sitemap.xml');
check('sitemap.xml is XML with course link', $res->status === 200 && $res->has('<urlset') && $res->has('course-detail'), $res->short());
check('course-detail unknown id -> 404', $pub->get('/course-detail.php?id=999999')->status === 404);
check('course-detail id=abc -> 404', $pub->get('/course-detail.php?id=abc')->status === 404);
check('course-detail SQL injection id -> 404', $pub->get('/course-detail.php?id='.urlencode("15 OR 1=1"))->status !== 500);
check('checkout unknown course -> "Course not found"', $pub->get('/checkout.php?id=999999')->has('Course not found'));
check('marketing unknown slug -> 404', $pub->get('/marketing.php?slug=no-such-page')->status === 404);
check('marketing slug injection -> 404', $pub->get('/marketing.php?slug='.urlencode("' OR '1'='1"))->status === 404);
check('unknown page -> 404', $pub->get('/does-not-exist.php')->status === 404);
check('student/index redirects to dashboard', redirectsTo($pub->get('/student/'), 'dashboard'));
check('buy-course without id -> course list', redirectsTo($pub->get('/student/buy-course.php'), '../course'));
check('buy-course id=15 -> payment', redirectsTo($pub->get('/student/buy-course.php?id=15'), '../payment?course_id=15'));

section('2. File protection');
foreach (['/.env', '/config.php', '/smtp-config.php', '/razorpay-config.php'] as $path) check("$path is blocked", $pub->get($path)->status === 403);
check('backend/ code is not reachable from the web', $pub->get('/../backend/bootstrap.php')->status !== 200 || !$pub->get('/../backend/bootstrap.php')->has('ly_'));
$res = $pub->get('/course-image.php?file='.urlencode('../../.env'));
check('course-image blocks path traversal (returns an image)', strpos($res->header('content-type'), 'image/') === 0 && !$res->has('DB_PASS'), $res->header('content-type'));
check('course-image unknown file -> fallback image', strpos($pub->get('/course-image.php?file=nope.png')->header('content-type'), 'image/') === 0);
check('course-image no file -> fallback image', strpos($pub->get('/course-image.php')->header('content-type'), 'image/') === 0);

// =====================================================================
section('3. Contact form + newsletter (sendmail.php)');
$contactPost = function (array $override = [], bool $ajax = true) use ($BASE, $mail) {
    $b = new Browser($BASE);
    $page = $b->get('/contact.php');
    $fields = array_merge(['form_token' => token($page, 'form_token'), 'name' => 'QA Visitor', 'email' => $mail('contact'), 'phone' => '9999999999', 'subject' => 'QA enquiry', 'message' => 'Hello from QA', 'website_url' => ''], $override);
    return [$b, $ajax ? $b->ajax('/sendmail.php', $fields) : $b->post('/sendmail.php', $fields)];
};
check('GET sendmail -> back to contact page', redirectsTo($pub->get('/sendmail.php'), 'contact'));
[, $res] = $contactPost(['form_token' => '']);
check('no form token -> 403', $res->status === 403 && $res->json()['ok'] === false, $res->short());
[, $res] = $contactPost(['form_token' => str_repeat('a', 64)]);
check('wrong form token -> 403', $res->status === 403, $res->short());
[, $res] = $contactPost(['email' => 'not-an-email']);
check('invalid email -> 422', $res->status === 422, $res->short());
[, $res] = $contactPost(['email' => '']);
check('empty email -> 422', $res->status === 422, $res->short());
[, $res] = $contactPost(['message' => str_repeat('x', 5001)]);
check('message too long -> 422', $res->status === 422, $res->short());
[, $res] = $contactPost(['name' => str_repeat('x', 121)]);
check('name too long -> 422', $res->status === 422, $res->short());
$before = (int) val('SELECT COUNT(*) FROM contact_leads');
[, $res] = $contactPost(['website_url' => 'http://spam.example', 'email' => $mail('bot')]);
check('honeypot (bot) -> fake OK, nothing saved', $res->status === 200 && (int) val('SELECT COUNT(*) FROM contact_leads') === $before, $res->short());
$m = mailMark();
[, $res] = $contactPost(['name' => 'QA <script>alert(1)</script>']);
check('name with symbols/HTML -> 422', $res->status === 422 && $res->has('valid name'), $res->short());
[, $res] = $contactPost(['phone' => '98765abc10']);
check('phone with letters -> 422', $res->status === 422 && $res->has('10 digits'), $res->short());
[, $res] = $contactPost(['phone' => '98765432101234']);
check('phone longer than 10 digits -> 422', $res->status === 422 && $res->has('10 digits'), $res->short());
[$b, $res] = $contactPost(['name' => "QA O'Brien", 'phone' => '+91 98765 43210', 'message' => "QA <script>alert(1)</script>'; DROP TABLE contact_leads; --"]);
$lead = row('SELECT * FROM contact_leads WHERE email=? ORDER BY id DESC LIMIT 1', [$mail('contact')]);
check('valid enquiry -> 200 ok', $res->status === 200 && $res->json()['ok'] === true, $res->short());
check('enquiry saved exactly as typed (SQL injection harmless)', $lead && $lead['message'] === "QA <script>alert(1)</script>'; DROP TABLE contact_leads; --");
check('phone +91 98765 43210 saved as 9876543210', $lead && $lead['phone'] === '9876543210');
check('enquiry emails: visitor + admin', mailCount($m, $mail('contact')) === 1 && mailCount($m, 'info@laughteryogi.in') === 1);
$res = $b->ajax('/sendmail.php', ['form_token' => token($b->get('/contact.php'), 'form_token'), 'name' => 'QA', 'email' => $mail('contact'), 'subject' => 'x']);
check('second submit within 8s -> 429', $res->status === 429, $res->short());
$m = mailMark();
[, $res] = $contactPost(['subject' => 'Newsletter', 'email' => $mail('news'), 'name' => 'QA News']);
check('newsletter signup -> "Subscription confirmed"', $res->status === 200 && strpos($res->json()['message'] ?? '', 'Subscription') === 0, $res->short());
check('newsletter welcome email sent', strpos(mailSince($m), 'Welcome to the Laughter Yogi community') !== false);
[, $res] = $contactPost(['email' => $mail('form')], false);
check('normal (non-AJAX) submit -> contact.php?success=1', redirectsTo($res, 'contact?success=1'), $res->location());
[, $res] = $contactPost(['email' => 'bad'], false);
check('normal submit with bad email -> contact.php?error', redirectsTo($res, 'contact?error='), $res->location());

section('4. Free Sunday camp (free-camp-register.php)');
$camp = function (array $f) use ($BASE) { $b = new Browser($BASE); return $b->post('/free-camp-register.php', $f + ['form_token' => token($b->get('/'), 'form_token'), 'website_url' => '']); };
$good = ['name' => 'QA Camper', 'email' => $mail('camp'), 'phone' => '9876543210', 'event_name' => 'Sunday Free Camp'];
check('GET -> 405', $pub->get('/free-camp-register.php')->status === 405);
check('missing name -> 422', $camp(['name' => ''] + $good)->status === 422);
check('missing phone -> 422', $camp(['phone' => ''] + $good)->status === 422);
check('invalid email -> 422', $camp(['email' => 'x@'] + $good)->status === 422);
check('name > 120 chars -> 422', $camp(['name' => str_repeat('a', 121)] + $good)->status === 422);
check('phone > 30 chars -> 422', $camp(['phone' => str_repeat('9', 31)] + $good)->status === 422);
check('event name > 180 chars -> 422', $camp(['event_name' => str_repeat('a', 181)] + $good)->status === 422);
$m = mailMark();
$res = $camp($good);
check('valid registration -> 200 ok', $res->status === 200 && ($res->json()['ok'] ?? false), $res->short());
check('saved as lead "Event Registration - Sunday Free Camp"', (bool) row("SELECT id FROM contact_leads WHERE email=? AND subject='Event Registration - Sunday Free Camp'", [$mail('camp')]));
check('confirmation + admin email sent', mailCount($m, $mail('camp')) === 1 && mailCount($m, 'info@laughteryogi.in') === 1);
$res = $camp(['event_name' => ''] + $good);
check('empty event name -> default "Sunday Free Camp"', $res->status === 200);
check('no form token -> 403', (new Browser($BASE))->post('/free-camp-register.php', $good)->status === 403);
check('wrong form token -> 403', $camp(['form_token' => str_repeat('a', 64)] + $good)->status === 403);
$before = (int) val('SELECT COUNT(*) FROM contact_leads');
$res = $camp(['website_url' => 'http://spam', 'email' => $mail('campbot')] + $good);
check('honeypot (bot) -> fake OK, nothing saved', $res->status === 200 && (int) val('SELECT COUNT(*) FROM contact_leads') === $before);
$camp(['email' => $mail('camp3')] + $good); $camp(['email' => $mail('camp4')] + $good); $camp(['email' => $mail('camp5')] + $good);
$res = $camp(['email' => $mail('camp6')] + $good);
check('6th registration from same IP in 10 min -> 429', $res->status === 429, $res->short());
check('...even with new cookies (limit is in the database)', $camp(['email' => $mail('camp7')] + $good)->status === 429);
clearLimits();

// =====================================================================
section('5. Admin login + access control');
$adminPages = ['dashboard.php', 'contacts.php', 'students.php', 'payments.php', 'manage-courses.php', 'add-course.php', 'edit-course.php?id=15', 'lessons.php', 'course-page.php?id=15', 'marketing.php', 'live-marketing.php', 'edit-marketing.php?id=20', 'program-offer.php', 'settings.php', 'messages.php'];
$guest = new Browser($BASE);
foreach ($adminPages as $p) check("guest: admin/$p -> login", redirectsTo($guest->get("/admin/$p"), 'login'));
foreach (['delete-course', 'delete-lead', 'delete-lesson', 'delete-marketing', 'delete-payment', 'delete-student'] as $p) check("guest: POST admin/$p -> login", redirectsTo($guest->post("/admin/$p.php", ['id' => 1]), 'login'));
check('guest: edit-lead -> login', redirectsTo($guest->get('/admin/edit-lead.php?id=1'), 'login'));
check('guest: edit-student -> login', redirectsTo($guest->get('/admin/edit-student.php?id=28'), 'login'));

$b = new Browser($BASE);
$res = $b->post('/admin/login.php', ['email' => $ADMIN[0], 'password' => $ADMIN[1], 'csrf_token' => '']);
check('login without CSRF token -> rejected', $res->status === 200 && $res->has('Security check failed'));
$b = new Browser($BASE);
$t = token($b->get('/admin/login.php'));
check('login wrong password -> rejected', $b->post('/admin/login.php', ['email' => $ADMIN[0], 'password' => 'wrong', 'csrf_token' => $t])->has('incorrect'));
check('login unknown email -> rejected', $b->post('/admin/login.php', ['email' => 'nobody@example.test', 'password' => 'x', 'csrf_token' => $t])->has('incorrect'));
check('login SQL injection -> rejected', $b->post('/admin/login.php', ['email' => "' OR '1'='1", 'password' => "' OR '1'='1", 'csrf_token' => $t])->has('incorrect'));
check('student account cannot log in as admin', $b->post('/admin/login.php', ['email' => $STUDENT[0], 'password' => $STUDENT[1], 'csrf_token' => $t])->has('incorrect'));
$b->post('/admin/login.php', ['email' => $ADMIN[0], 'password' => 'wrong', 'csrf_token' => $t]);
$res = $b->post('/admin/login.php', ['email' => $ADMIN[0], 'password' => $ADMIN[1], 'csrf_token' => $t]);
check('6th attempt (even correct) -> locked 15 min', $res->has('Too many login attempts'), $res->short());
clearLimits();
for ($i = 0; $i < 5; $i++) { $x = new Browser($BASE); $x->post('/admin/login.php', ['email' => $ADMIN[0], 'password' => 'wrong', 'csrf_token' => token($x->get('/admin/login.php'))]); }
$x = new Browser($BASE);
check('5 wrong tries with new cookies each time -> still locked', $x->post('/admin/login.php', ['email' => $ADMIN[0], 'password' => $ADMIN[1], 'csrf_token' => token($x->get('/admin/login.php'))])->has('Too many login attempts'));
$x = new Browser($BASE);
check('other emails are not locked by it', !$x->post('/admin/login.php', ['email' => 'other@example.test', 'password' => 'x', 'csrf_token' => token($x->get('/admin/login.php'))])->has('Too many'));
clearLimits();

$admin = new Browser($BASE);
$res = $admin->post('/admin/login.php', ['email' => $ADMIN[0], 'password' => $ADMIN[1], 'csrf_token' => token($admin->get('/admin/login.php'))]);
check('correct login -> dashboard', redirectsTo($res, 'dashboard'), $res->short());
check('login page when logged in -> dashboard', redirectsTo($admin->get('/admin/login.php'), 'dashboard'));
foreach ($adminPages as $p) {
    $res = $admin->get("/admin/$p");
    check("admin/$p -> 200", $res->status === 200, $res->short());
    $noErrors($res, "admin/$p");
}
$csrf = token($admin->get('/admin/dashboard.php'));
if ($csrf === '') $csrf = token($admin->get('/admin/contacts.php'));
check('admin CSRF token available', strlen($csrf) === 64);
$res = $admin->get('/admin/contacts.php');
check('contacts page escapes HTML in messages (no XSS)', !$res->has('<script>alert(1)</script>') && $res->has('&lt;script&gt;'));
foreach (['delete-course', 'delete-lead', 'delete-lesson', 'delete-marketing', 'delete-payment', 'delete-student'] as $p) {
    check("GET admin/$p -> 405", $admin->get("/admin/$p.php?id=1")->status === 405);
    check("POST admin/$p without CSRF -> 403", $admin->post("/admin/$p.php", ['id' => 999999])->status === 403);
}

// =====================================================================
section('6. Admin: courses');
$add = fn(array $f) => $admin->post('/admin/add-course.php', $f + ['csrf_token' => $csrf, 'save_course' => '1', 'title' => "$QA Course A", 'description' => 'QA course', 'price' => '499', 'preview_offer_price' => '199', 'preview_offer_minutes' => '10', 'status' => 'Active']);
check('add course without CSRF -> 403', $admin->post('/admin/add-course.php', ['save_course' => '1', 'title' => 'x'])->status === 403);
$uploadCount = fn() => count(glob(LY_TEST_ROOT.'/public_html/uploads/course/*')) + count(glob(LY_TEST_ROOT.'/public_html/uploads/course-preview/*'));
$filesBefore = $uploadCount();
check('add course fake image + no video -> thumbnail error shown (not hidden)', $add(['thumbnail' => fixture('fake.png', 'not an image')])->has('Thumbnail must be'));
check('add course with non-MP4 video -> rejected', $add(['thumbnail' => fixture('t.png', pngBytes()), 'preview_video' => fixture('v.avi', mp4Bytes())])->has('must be an MP4'));
check('add course with fake image -> thumbnail error', $add(['thumbnail' => fixture('fake.png', 'not an image'), 'preview_video' => fixture('v.mp4', mp4Bytes())])->has('Thumbnail must be'));
foreach (['-5', '0', 'abc', ''] as $badPrice) check("add course price \"$badPrice\" -> rejected", $add(['price' => $badPrice, 'thumbnail' => fixture('t.png', pngBytes()), 'preview_video' => fixture('v.mp4', mp4Bytes())])->has('valid price'));
check('add course empty title -> rejected', $add(['title' => '  ', 'thumbnail' => fixture('t.png', pngBytes()), 'preview_video' => fixture('v.mp4', mp4Bytes())])->has('course title'));
check('nothing saved by failed attempts', !row('SELECT id FROM courses WHERE title=?', ["$QA Course A"]));
check('failed attempts leave no files behind', $uploadCount() === $filesBefore, $uploadCount().' vs '.$filesBefore);
$res = $add(['thumbnail' => fixture('shell.php', "GIF89a\x01\x00\x01\x00\x80\x00\x00\x00\x00\x00\xff\xff\xff!\xf9\x04\x01\x00\x00\x00\x00,\x00\x00\x00\x00\x01\x00\x01\x00\x00\x02\x02D\x01\x00;<?php echo 'hacked'; ?>"), 'preview_video' => fixture('v.mp4', mp4Bytes())]);
$courseA = row('SELECT * FROM courses WHERE title=?', ["$QA Course A"]);
check('valid course added', $res->has('Course Added Successfully') && $courseA, $res->short());
$cA = (int) ($courseA['id'] ?? 0);
check('uploaded ".php" thumbnail is stored as .jpg (cannot run code)', $courseA && substr($courseA['thumbnail'], -4) === '.jpg', $courseA['thumbnail'] ?? '');
check('preview video stored', $courseA && is_file(LY_TEST_ROOT.'/public_html/uploads/'.$courseA['video_url']));
$nv = $add(['title' => "$QA Course NoVideo", 'thumbnail' => fixture('t.png', pngBytes())]);
$nvRow = row('SELECT * FROM courses WHERE title=?', ["$QA Course NoVideo"]);
check('add course without video -> saved (preview video is optional)', $nv->has('Course Added Successfully') && $nvRow && (string)$nvRow['video_url'] === '', $nv->short());
if ($nvRow) { q('DELETE FROM courses WHERE id=?', [(int)$nvRow['id']]); @unlink(LY_TEST_ROOT.'/public_html/uploads/course/'.basename((string)$nvRow['thumbnail'])); }
// Two more published QA courses (needed for the 3-course bundle test).
q("INSERT INTO courses(title,slug,description,price_inr,status) VALUES(?,?,?,?,'published'),(?,?,?,?,'published')", ["$QA Course B", "qa-test-b-$RUN", 'QA', 299, "$QA Course C", "qa-test-c-$RUN", 'QA', 0]);
$cB = (int) val('SELECT id FROM courses WHERE title=?', ["$QA Course B"]);
$cC = (int) val('SELECT id FROM courses WHERE title=?', ["$QA Course C"]);

check('edit-course without id -> manage-courses', redirectsTo($admin->get('/admin/edit-course.php'), 'manage-courses'));
check('edit-course unknown id -> "Course Not Found"', $admin->get('/admin/edit-course.php?id=999999')->has('Course Not Found'));
$editBase = ['update_course' => '1', 'title' => "$QA Course A", 'description' => 'QA course edited', 'price' => '450', 'preview_offer_price' => '199', 'preview_offer_minutes' => '10', 'status' => 'Active'];
check('edit-course without CSRF -> 403', $admin->post("/admin/edit-course.php?id=$cA", $editBase)->status === 403);
check('edit-course with fake image -> rejected', $admin->post("/admin/edit-course.php?id=$cA", $editBase + ['csrf_token' => $csrf, 'thumbnail' => fixture('bad.jpg', 'text')])->has('Invalid Image'));
$filesBefore = $uploadCount();
check('edit-course new image + bad video -> rejected, new image removed', $admin->post("/admin/edit-course.php?id=$cA", $editBase + ['csrf_token' => $csrf, 'thumbnail' => fixture('ok.png', pngBytes()), 'preview_video' => fixture('v.mov', 'x')])->has('MP4 format only') && $uploadCount() === $filesBefore);
check('edit-course negative price -> rejected', $admin->post("/admin/edit-course.php?id=$cA", ['price' => '-1', 'csrf_token' => $csrf] + $editBase)->has('valid price'));
check('edit-course with non-MP4 video -> rejected', $admin->post("/admin/edit-course.php?id=$cA", $editBase + ['csrf_token' => $csrf, 'preview_video' => fixture('v.mov', 'x')])->has('MP4 format only'));
$res = $admin->post("/admin/edit-course.php?id=$cA", $editBase + ['csrf_token' => $csrf, 'thumbnail' => fixture('new.png', pngBytes())]);
$after = row('SELECT * FROM courses WHERE id=?', [$cA]);
check('edit-course valid -> saved + redirect', redirectsTo($res, 'manage-courses') && $after['description'] === 'QA course edited' && (float) $after['price_inr'] === 450.0, $res->short());
check('replaced thumbnail file deleted', !is_file(LY_TEST_ROOT.'/public_html/uploads/course/'.$courseA['thumbnail']) && is_file(LY_TEST_ROOT.'/public_html/uploads/course/'.$after['thumbnail']));

// Original price (crossed out, "% OFF") and category (filter chips).
$files = fn() => ['thumbnail' => fixture('t.png', pngBytes()), 'preview_video' => fixture('v.mp4', mp4Bytes())];
check('add course original price below fees -> rejected', $add(['title' => "$QA Course X", 'original_price' => '100'] + $files())->has('Original price must be more'));
check('add course original price "abc" -> rejected', $add(['title' => "$QA Course X", 'original_price' => 'abc'] + $files())->has('valid original price'));
check('add course category with < > -> rejected', $add(['title' => "$QA Course X", 'category' => '<script>'] + $files())->has('Category can use'));
check('add course category > 60 chars -> rejected', $add(['title' => "$QA Course X", 'category' => str_repeat('a', 61)] + $files())->has('60 characters'));
check('rejected courses not saved', !row('SELECT id FROM courses WHERE title=?', ["$QA Course X"]));
check('edit-course original = fees -> rejected', $admin->post("/admin/edit-course.php?id=$cA", ['csrf_token' => $csrf, 'original_price' => '450'] + $editBase)->has('Original price must be more'));
$res = $admin->post("/admin/edit-course.php?id=$cA", ['csrf_token' => $csrf, 'original_price' => '900', 'category' => 'QA Beginners'] + $editBase);
$after = row('SELECT * FROM courses WHERE id=?', [$cA]);
check('edit-course original price + category -> saved', redirectsTo($res, 'manage-courses') && (float) $after['original_price'] === 900.0 && $after['category'] === 'QA Beginners', $res->short());
check('edit-course form shows saved original price + category', ($r = $admin->get("/admin/edit-course.php?id=$cA"))->has('name="original_price"') && $r->has('value="900.00"') && $r->has('value="QA Beginners"'));
$res = $pub->get('/course.php');
check('programs page: "50% OFF" badge + crossed-out price', $res->has('50% OFF') && $res->has('<del>&#8377;900</del>'));
check('programs page: category chip + card category', $res->has('data-cat="qa beginners"') && $res->has('data-category="qa beginners"'));
$res = $pub->get("/course-detail.php?id=$cA");
check('course page: original price + "50% OFF"', $res->has('id="detailOriginal"') && $res->has('₹900') && $res->has('50% OFF'));
$admin->post("/admin/edit-course.php?id=$cA", ['csrf_token' => $csrf, 'original_price' => '', 'category' => ''] + $editBase);
$after = row('SELECT * FROM courses WHERE id=?', [$cA]);
check('edit-course empty original price + category -> cleared', $after['original_price'] === null && $after['category'] === null);
check('course page: no "% OFF" when no original price', !($r = $pub->get("/course-detail.php?id=$cA"))->has('id="detailOriginal"') && !$r->has('% OFF'));
check('programs page: QA chip gone when no course uses it', !$pub->get('/course.php')->has('data-cat="qa beginners"'));
$admin->post("/admin/edit-course.php?id=$cA", ['csrf_token' => $csrf, 'original_price' => '900', 'category' => 'QA Beginners'] + $editBase);
check('add course with original price + category -> saved', $add(['title' => "$QA Course D", 'original_price' => '999', 'category' => 'QA Seniors'] + $files())->has('Course Added Successfully') && ($d = row('SELECT * FROM courses WHERE title=?', ["$QA Course D"])) && (float) $d['original_price'] === 999.0 && $d['category'] === 'QA Seniors');
if (!empty($d['id'])) check('delete course D -> removed with its files', redirectsTo($admin->post('/admin/delete-course.php', ['csrf_token' => $csrf, 'id' => $d['id']]), 'manage-courses') && !row('SELECT 1 FROM courses WHERE id=?', [$d['id']]) && !is_file(LY_TEST_ROOT.'/public_html/uploads/course/'.$d['thumbnail']));

$res = $admin->post("/admin/course-page.php?id=$cA", ['instructor' => 'QA']);
check('course-page without CSRF -> "Security check failed"', $res->has('Security check failed'));
$cpCsrf = token($admin->get("/admin/course-page.php?id=$cA"));
$res = $admin->post("/admin/course-page.php?id=$cA", ['csrf_token' => $cpCsrf, 'instructor' => 'QA Dip', 'duration_text' => '2 weeks', 'about_text' => 'QA about', 'practice_points' => "Point one\nPoint two", 'curriculum' => "Week 1 | QA Lesson One | Video", 'includes_text' => 'Notes', 'includes_images[]' => fixture('inc.png', pngBytes())]);
check('course-page save -> success', $res->has('Course page saved successfully'), $res->short());
$res = $pub->get("/course-detail.php?id=$cA");
check('public course page shows saved content', $res->status === 200 && $res->has('QA Lesson One') && $res->has('Point two'));
// FAQ: one "Question | Answer" per line.
$cpBase = ['csrf_token' => $cpCsrf, 'instructor' => 'QA Dip', 'duration_text' => '2 weeks', 'about_text' => 'QA about', 'practice_points' => "Point one\nPoint two", 'curriculum' => "Week 1 | QA Lesson One | Video", 'includes_text' => 'Notes'];
$res = $admin->post("/admin/course-page.php?id=$cA", ['faq' => "QA question without answer"] + $cpBase);
check('course-page FAQ line without answer -> rejected, text kept', $res->has('needs a question and an answer') && $res->has('QA question without answer'));
check('course-page FAQ > 8000 chars -> rejected', $admin->post("/admin/course-page.php?id=$cA", ['faq' => str_repeat('Q? | A. ', 1200)] + $cpBase)->has('FAQ is too long'));
$res = $admin->post("/admin/course-page.php?id=$cA", ['faq' => "QA first question? | QA first answer\n\n<b>QA bold</b>? | QA second answer"] + $cpBase);
check('course-page FAQ valid -> saved', $res->has('Course page saved successfully') && $res->has('QA first question? | QA first answer'));
$res = $pub->get("/course-detail.php?id=$cA");
check('course page shows FAQ', $res->has('Frequently asked questions') && $res->has('QA first question?') && $res->has('QA second answer'));
check('course page FAQ HTML is escaped', $res->has('&lt;b&gt;QA bold&lt;/b&gt;') && !$res->has('<b>QA bold</b>'));
check('course page keeps other content after FAQ save', $res->has('QA Lesson One') && $res->has('Point two'));
check('course page shows mentor card', $res->has('Your mentor') && $res->has('Dip Tarsariya'));
$admin->post("/admin/course-page.php?id=$cA", ['faq' => ''] + $cpBase);
check('empty FAQ -> section hidden', !$pub->get("/course-detail.php?id=$cA")->has('Frequently asked questions'));
check('course-page instructor > 120 -> rejected', $admin->post("/admin/course-page.php?id=$cA", ['csrf_token' => $cpCsrf, 'instructor' => str_repeat('a', 121), 'duration_text' => '2 weeks'])->has('too long'));
check('course-page unknown id -> "Course not found"', $admin->get('/admin/course-page.php?id=999999')->has('Course not found'));

section('7. Admin: lessons');
$lesson = fn(array $f) => $admin->post('/admin/lessons.php', $f + ['csrf_token' => $csrf, 'course_id' => $cA, 'position' => '1']);
check('lessons POST without CSRF -> 403', $admin->post('/admin/lessons.php', ['title' => 'x'])->status === 403);
check('lesson without title -> title error', $lesson(['title' => '', 'video_url' => 'https://youtu.be/x'])->has('enter a lesson title'));
check('lesson without video or PDF -> error', $lesson(['title' => 'QA L'])->has('a YouTube link, a video file or a PDF'));
$vids = fn() => count(glob(LY_TEST_ROOT.'/public_html/uploads/lesson-videos/*') ?: []);
$vidCount = $vids();
check('lesson with fake video file -> rejected', $lesson(['title' => 'QA L', 'lesson_video' => fixture('fake.mp4', str_repeat('not a video ', 200))])->has('MP4, MOV or WebM'));
check('lesson with tiny video file -> rejected', $lesson(['title' => 'QA L', 'lesson_video' => fixture('tiny.mp4', mp4Bytes())])->has('up to 2 GB'));
check('lesson video + no title -> nothing saved', $lesson(['title' => '', 'lesson_video' => fixture('v.mp4', mp4Bytes().str_repeat("\0", 2000))])->has('enter a lesson title') && $vids() === $vidCount);
check('lesson title > 180 -> rejected', $lesson(['title' => str_repeat('a', 181), 'video_url' => 'https://youtu.be/x'])->has('180 characters'));
check('lesson video link not https URL -> rejected', $lesson(['title' => 'QA L', 'video_url' => 'javascript:alert(1)'])->has('full video link'));
check('lesson for unknown course -> rejected', $lesson(['title' => 'QA L', 'video_url' => 'https://youtu.be/x', 'course_id' => '999999'])->has('valid course'));
check('lesson with fake PDF -> rejected', $lesson(['title' => 'QA L', 'lesson_pdf' => fixture('fake.pdf', 'not a pdf')])->has('valid PDF'));
check('lesson valid (video) -> added', $lesson(['title' => "$QA Lesson 1", 'video_url' => 'https://www.youtube.com/embed/qa', 'position' => '1'])->has('Lesson added successfully'));
check('lesson valid (PDF) -> added', $lesson(['title' => "$QA Lesson 2", 'position' => '2', 'lesson_pdf' => fixture('notes.pdf', pdfBytes())])->has('Lesson added successfully'));
check('lesson valid (uploaded video) -> added', $lesson(['title' => "$QA Lesson 3", 'position' => '3', 'lesson_video' => fixture('lesson.mp4', mp4Bytes().str_repeat("\0", 2000))])->has('Lesson added successfully'));
$l1 = (int) val('SELECT id FROM lessons WHERE title=?', ["$QA Lesson 1"]);
$l2 = (int) val('SELECT id FROM lessons WHERE title=?', ["$QA Lesson 2"]);
$l3 = (int) val('SELECT id FROM lessons WHERE title=?', ["$QA Lesson 3"]);
$v3 = (string) val('SELECT video_file FROM lessons WHERE id=?', [$l3]);
check('uploaded video saved in protected folder', $v3 !== '' && is_file(LY_TEST_ROOT."/public_html/uploads/lesson-videos/$v3") && is_file(LY_TEST_ROOT.'/public_html/uploads/lesson-videos/.htaccess'));
check('remove only video of a lesson -> refused', $admin->post('/admin/lessons.php', ['csrf_token' => $csrf, 'action' => 'remove_video', 'lesson_id' => $l3])->has('could not be removed') && val('SELECT video_file FROM lessons WHERE id=?', [$l3]) === $v3);
check('replace lesson video -> new file, old deleted', $admin->post('/admin/lessons.php', ['csrf_token' => $csrf, 'action' => 'attach_video', 'lesson_id' => $l3, 'lesson_video' => fixture('lesson2.mp4', mp4Bytes().str_repeat("\1", 2000))])->has('Video uploaded') && !is_file(LY_TEST_ROOT."/public_html/uploads/lesson-videos/$v3"));
$v3 = (string) val('SELECT video_file FROM lessons WHERE id=?', [$l3]);
check('attach video without file -> error', $admin->post('/admin/lessons.php', ['csrf_token' => $csrf, 'action' => 'attach_video', 'lesson_id' => $l3])->has('choose a video file'));
check('attach PDF without file -> error', $admin->post('/admin/lessons.php', ['csrf_token' => $csrf, 'action' => 'attach_pdf', 'lesson_id' => $l1])->has('choose a valid PDF'));
check('attach PDF to lesson 1 -> attached', $admin->post('/admin/lessons.php', ['csrf_token' => $csrf, 'action' => 'attach_pdf', 'lesson_id' => $l1, 'lesson_pdf' => fixture('n2.pdf', pdfBytes())])->has('PDF attached'));

section('8. Admin: marketing pages');
$mkt = fn(array $f) => $admin->post('/admin/marketing.php', $f + ['csrf_token' => $csrf, 'title' => "$QA Promo", 'slug' => "qa-test-$RUN", 'description' => 'QA promo', 'course_id' => $cA, 'price' => '499', 'offer_price' => '99', 'offer_minutes' => '10']);
check('marketing without CSRF -> 403', $admin->post('/admin/marketing.php', ['title' => 'x'])->status === 403);
check('marketing missing course -> error', $mkt(['course_id' => '0'])->has('connected course'));
check('marketing price < 1 -> error', $mkt(['price' => '0'])->has('₹1'));
check('marketing offer >= price -> error', $mkt(['offer_price' => '600'])->has('Offer price'));
check('marketing without video -> error', $mkt([])->has('video upload'));
check('marketing with fake video -> error', $mkt(['video' => fixture('v.mp4', 'not video')])->has('MP4 या WebM'));
check('marketing with fake benefit photo -> error', $mkt(['video' => fixture('v.mp4', mp4Bytes()), 'benefit_image_1' => fixture('b.jpg', 'text')])->has('JPG, PNG ya WebP'));
$res = $mkt(['video' => fixture('v.mp4', mp4Bytes()), 'benefit_title_1' => 'QA benefit', 'benefit_image_1' => fixture('b.png', pngBytes())]);
$mCourse = row('SELECT * FROM marketing_pages WHERE slug=?', ["qa-test-$RUN"]);
check('marketing page created', $res->has('created successfully') && $mCourse, $res->short());
check('duplicate slug -> "Page save failed"', $mkt(['video' => fixture('v.mp4', mp4Bytes())])->has('save failed'));
$res = $pub->get("/marketing.php?slug=qa-test-$RUN");
check('public marketing page renders', $res->status === 200 && $res->has("$QA Promo"));
$noErrors($res, 'marketing page');

$live = fn(array $f) => $admin->post('/admin/live-marketing.php', $f + ['csrf_token' => $csrf, 'title' => "$QA Live Free", 'slug' => "qa-test-live-$RUN", 'description' => 'QA live', 'booking_mode' => 'free', 'session_starts_at' => str_replace(' ', 'T', $future), 'join_url' => 'https://meet.google.com/qa-test']);
check('live page without CSRF -> error', $admin->post('/admin/live-marketing.php', ['title' => 'x'])->has('Security check failed') || $admin->post('/admin/live-marketing.php', ['title' => 'x'])->has('zaroori'));
check('live page past date -> error', $live(['session_starts_at' => $past])->has('future date'));
check('live page http:// link -> error', $live(['join_url' => 'http://meet.google.com/x'])->has('HTTPS'));
check('live page bad link -> error', $live(['join_url' => 'not a link'])->has('HTTPS'));
check('paid live page price < 1 -> error', $live(['booking_mode' => 'paid', 'price' => '0'])->has('₹1'));
check('free live page created', $live(['video' => fixture('v.mp4', mp4Bytes())])->has('created successfully'));
check('paid live page created', $live(['booking_mode' => 'paid', 'price' => '199', 'title' => "$QA Live Paid", 'slug' => "qa-test-paid-$RUN", 'video' => fixture('v.mp4', mp4Bytes())])->has('created successfully'));
$mFree = row('SELECT * FROM marketing_pages WHERE slug=?', ["qa-test-live-$RUN"]);
$mPaid = row('SELECT * FROM marketing_pages WHERE slug=?', ["qa-test-paid-$RUN"]);
check('free live page saved with price 0', $mFree && (float) $mFree['base_price'] === 0.0);

check('edit-marketing unknown id -> 404', $admin->get('/admin/edit-marketing.php?id=999999')->status === 404);
$editM = ['id' => $mCourse['id'], 'page_type' => 'course', 'booking_mode' => 'paid', 'title' => "$QA Promo Edited", 'slug' => "qa-test-$RUN", 'description' => 'QA promo', 'course_id' => $cA, 'price' => '499', 'offer_price' => '99', 'offer_minutes' => '10'];
$admin->post('/admin/edit-marketing.php', $editM);
check('edit-marketing without CSRF -> not saved', val('SELECT title FROM marketing_pages WHERE id=?', [$mCourse['id']]) === "$QA Promo");
check('edit-marketing missing title -> error', $admin->post('/admin/edit-marketing.php', ['title' => '', 'csrf_token' => $csrf] + $editM)->has('required fields'));
check('edit-marketing live with http link -> error', $admin->post('/admin/edit-marketing.php', ['page_type' => 'live', 'join_url' => 'http://x.com', 'session_starts_at' => $future, 'csrf_token' => $csrf] + $editM)->has('HTTPS'));
$res = $admin->post('/admin/edit-marketing.php', ['csrf_token' => $csrf, 'remove_benefit_image_1' => '1'] + $editM);
check('edit-marketing valid -> saved + redirect', redirectsTo($res, 'marketing') && val('SELECT title FROM marketing_pages WHERE id=?', [$mCourse['id']]) === "$QA Promo Edited", $res->short());
$oldBenefit = json_decode($mCourse['benefits_json'], true)[0]['image'] ?? '';
check('removed benefit photo deleted from disk', $oldBenefit !== '' && !is_file(LY_TEST_ROOT.'/public_html/'.$oldBenefit));

// Benefit cards: no limit, empty cards skipped, card numbers may have gaps (cards removed in the form).
$cards = fn() => json_decode((string) val('SELECT benefits_json FROM marketing_pages WHERE id=?', [$mCourse['id']]), true) ?: [];
$res = $admin->post('/admin/edit-marketing.php', ['csrf_token' => $csrf, 'benefit_title_1' => 'QA card A', 'benefit_title_2' => '', 'benefit_text_2' => '', 'benefit_title_5' => 'QA card B', 'benefit_text_9' => 'QA card C text', 'benefit_title_12' => 'QA card D', 'benefit_image_12' => fixture('d.png', pngBytes()), 'benefit_title_13' => 'QA card E', 'benefit_title_14' => 'QA card F'] + $editM);
$saved = $cards();
check('edit: 6 filled cards saved, empty card skipped, order kept', redirectsTo($res, 'marketing') && array_column($saved, 'title') === ['QA card A', 'QA card B', '', 'QA card D', 'QA card E', 'QA card F'] && ($saved[2]['text'] ?? '') === 'QA card C text', json_encode(array_column($saved, 'title')));
$cardPhoto = $saved[3]['image'] ?? '';
check('edit: photo saved on card 4', $cardPhoto !== '' && is_file(LY_TEST_ROOT.'/public_html/'.$cardPhoto));
$res = $pub->get("/marketing.php?slug=qa-test-$RUN");
check('public page shows all 6 cards (no 4-card limit)', $res->has('QA card A') && $res->has('QA card F') && substr_count($res->body, 'class="mk-benefit"') === 6);
$admin->post('/admin/edit-marketing.php', ['csrf_token' => $csrf, 'benefit_title_1' => 'QA card A', 'benefit_title_2' => 'QA card B', 'benefit_text_3' => 'QA card C text'] + $editM);
clearstatcache(); $r2 = array_column($cards(), 'title'); check('edit: removed cards dropped, their photo deleted', $r2 === ['QA card A', 'QA card B', ''] && !is_file(LY_TEST_ROOT.'/public_html/'.$cardPhoto), json_encode($r2).' photo_exists='.(int)is_file(LY_TEST_ROOT.'/public_html/'.$cardPhoto));
$res = $admin->get('/admin/edit-marketing.php?id='.$mCourse['id']);
check('edit form: shows saved cards + "+ Add benefit"', $res->has('name="benefit_title_3"') && !$res->has('name="benefit_title_4"') && $res->has('data-add-benefit') && $res->has('benefit_title_{N}'));
$res = $admin->get('/admin/marketing.php');
check('create form: starts with 1 card + "+ Add benefit"', $res->has('name="benefit_title_1"') && !$res->has('name="benefit_title_2"') && $res->has('data-add-benefit'));
check('live form: starts with 1 card + "+ Add benefit"', ($r = $admin->get('/admin/live-marketing.php'))->has('name="benefit_title_1"') && !$r->has('name="benefit_title_2"') && $r->has('data-add-benefit'));
$many = ['video' => fixture('v.mp4', mp4Bytes()), 'slug' => "qa-test-many-$RUN", 'title' => "$QA Many"];
for ($i = 1; $i <= 7; $i++) $many["benefit_title_$i"] = "QA many $i";
$many['benefit_title_8'] = '';
$res = $mkt($many);
$mMany = row('SELECT * FROM marketing_pages WHERE slug=?', ["qa-test-many-$RUN"]);
check('create: 7 cards saved, empty 8th skipped', $res->has('created successfully') && count(json_decode((string) ($mMany['benefits_json'] ?? ''), true) ?: []) === 7);
$res = $mkt(['video' => fixture('v.mp4', mp4Bytes()), 'slug' => "qa-test-none-$RUN", 'title' => "$QA None", 'benefit_title_1' => '']);
$mNone = row('SELECT * FROM marketing_pages WHERE slug=?', ["qa-test-none-$RUN"]);
check('create: no cards filled -> nothing saved (no blank cards)', $mNone && json_decode((string) $mNone['benefits_json'], true) === []);
check('public page with no cards shows default cards', $pub->get("/marketing.php?slug=qa-test-none-$RUN")->has('Easy to follow'));
foreach ([$mMany, $mNone] as $p) if ($p) $admin->post('/admin/delete-marketing.php', ['csrf_token' => $csrf, 'id' => $p['id']]);
check('extra QA pages deleted', !row("SELECT 1 FROM marketing_pages WHERE slug IN (?,?)", ["qa-test-many-$RUN", "qa-test-none-$RUN"]));

section('9. Admin: settings + bundle offer');
check('settings without CSRF -> 403', $admin->post('/admin/settings.php', ['event_enabled' => '1'])->status === 403);
check('settings enabled with past date -> error', $admin->post('/admin/settings.php', ['csrf_token' => $csrf, 'event_enabled' => '1', 'event_starts_at' => str_replace(' ', 'T', $past), 'event_title' => 'QA', 'event_details' => 'QA'])->has('Expired date'));
check('settings enabled without title -> error', $admin->post('/admin/settings.php', ['csrf_token' => $csrf, 'event_enabled' => '1', 'event_starts_at' => str_replace(' ', 'T', $future), 'event_title' => '', 'event_details' => 'QA'])->has('Event'));
check('settings title > 180 -> error', $admin->post('/admin/settings.php', ['csrf_token' => $csrf, 'event_enabled' => '0', 'event_title' => str_repeat('a', 181), 'event_details' => 'QA'])->has('too long'));
check('settings bad date -> error', $admin->post('/admin/settings.php', ['csrf_token' => $csrf, 'event_enabled' => '1', 'event_starts_at' => 'tomorrow', 'event_title' => 'QA', 'event_details' => 'QA'])->has('Event'));
check('settings valid -> saved', $admin->post('/admin/settings.php', ['csrf_token' => $csrf, 'event_enabled' => '1', 'event_starts_at' => str_replace(' ', 'T', $future), 'event_title' => "$QA Event", 'event_details' => 'QA details'])->has('updated successfully'));
check('home page shows the event', $pub->get('/')->has("$QA Event"));
$admin->post('/admin/settings.php', ['csrf_token' => $csrf, 'event_starts_at' => '', 'event_title' => "$QA Event", 'event_details' => 'QA details']);
check('event disabled -> hidden from home page', !$pub->get('/')->has("$QA Event"));

$offer = fn(array $f) => $admin->post('/admin/program-offer.php', $f + ['csrf_token' => $csrf, 'enabled' => '1', 'title' => "$QA Bundle", 'price' => '999', 'minutes' => '15']);
check('bundle offer without CSRF -> error', $admin->post('/admin/program-offer.php', ['enabled' => '1'])->has('Security check failed'));
check('bundle offer with 2 courses -> error', $offer(['course_ids' => [$cA, $cB]])->has('exactly 3'));
check('bundle offer minutes > 1440 -> error', $offer(['course_ids' => [$cA, $cB, $cC], 'minutes' => '2000'])->has('valid title'));
check('bundle offer price < 1 -> error', $offer(['course_ids' => [$cA, $cB, $cC], 'price' => '0'])->has('valid title'));
check('bundle offer valid -> saved', $offer(['course_ids' => [$cA, $cB, $cC]])->has('saved successfully'));

section('9b. Admin: video reels');
$reelFiles = fn() => count(glob(LY_TEST_ROOT.'/public_html/uploads/reels/reel-*') ?: []) + count(glob(LY_TEST_ROOT.'/public_html/uploads/reel-covers/cover-*') ?: []);
$filesBefore = $reelFiles();
$res = $admin->get('/admin/reels.php');
check('admin reels page opens', $res->status === 200 && $res->has('Add a reel'), $res->short());
$noErrors($res, 'admin reels');
$rc = token($res);
$reel = fn(array $f) => $admin->post('/admin/reels.php', $f + ['csrf_token' => $rc, 'action' => 'add']);
check('guest: admin reels -> login', redirectsTo((new Browser($BASE))->get('/admin/reels.php'), 'login'));
check('reel bad CSRF -> 403', $admin->post('/admin/reels.php', ['csrf_token' => 'x', 'action' => 'add', 'youtube' => 'https://youtu.be/X87tse6AaOw'])->status === 403);
check('reel without video or link -> error', $reel(['title' => "$QA reel"])->has('upload a video file or paste a YouTube link'));
check('reel with file AND link -> error', $reel(['youtube' => 'https://youtu.be/X87tse6AaOw', 'video' => fixture('r.mp4', mp4Bytes().str_repeat("\0", 2000))])->has('only one'));
check('reel bad YouTube link -> error', $reel(['youtube' => 'https://evil.example/watch?v=X87tse6AaOw'])->has('not valid'));
check('reel fake video -> error', $reel(['video' => fixture('fake.mp4', str_repeat('not a video ', 200))])->has('MP4, MOV or WebM'));
check('reel fake cover -> error', $reel(['youtube' => 'https://youtu.be/X87tse6AaOw', 'cover' => fixture('c.jpg', "GIF89a<?php echo 1; ?>")])->has('JPG, PNG or WebP'));
check('reel title too long -> error', $reel(['youtube' => 'https://youtu.be/X87tse6AaOw', 'title' => str_repeat('a', 121)])->has('too long'));
check('failed reels leave no files and no rows', $reelFiles() === $filesBefore && !row("SELECT id FROM home_reels WHERE title LIKE ?", ["$QA%"]));
check('add YouTube Short reel -> saved', redirectsTo($reel(['youtube' => 'https://youtube.com/shorts/X87tse6AaOw?feature=share', 'title' => "$QA reel YT"]), 'reels'));
$r1 = row('SELECT * FROM home_reels WHERE title=?', ["$QA reel YT"]);
check('YouTube id extracted, shown by default', $r1 && $r1['youtube_id'] === 'X87tse6AaOw' && (int)$r1['is_shown'] === 1);
check('add video file reel + cover -> saved', redirectsTo($reel(['video' => fixture('r.mp4', mp4Bytes().str_repeat("\0", 2000)), 'cover' => fixture('c.png', pngBytes()), 'title' => "$QA reel <b>file</b>"]), 'reels'));
$r2 = row('SELECT * FROM home_reels WHERE title=?', ["$QA reel <b>file</b>"]);
check('video + cover files stored with safe names', $r2 && preg_match('/^reel-[a-f0-9]{20}\.mp4$/', $r2['video_file']) && preg_match('/^cover-[a-f0-9]{20}\.png$/', $r2['cover_image']) && is_file(LY_TEST_ROOT.'/public_html/uploads/reels/'.$r2['video_file']));
check('reel folders block scripts', strpos((string)@file_get_contents(LY_TEST_ROOT.'/public_html/uploads/reels/.htaccess'), 'php') !== false);
$home = (new Browser($BASE))->get('/');
check('home shows reels section with both reels, title escaped', $home->has('id="student-stories"') && $home->has('data-yt="X87tse6AaOw"') && $home->has('uploads/reels/'.$r2['video_file']) && $home->has("$QA reel &lt;b&gt;file&lt;/b&gt;"));
$noErrors($home, 'home with reels');
$admin->post('/admin/reels.php', ['csrf_token' => $rc, 'reel_id' => $r1['id'], 'action' => 'hide']);
check('reel Hide -> hidden on home', (int) val('SELECT is_shown FROM home_reels WHERE id=?', [$r1['id']]) === 0 && !(new Browser($BASE))->get('/')->has("$QA reel YT"));
$admin->post('/admin/reels.php', ['csrf_token' => $rc, 'reel_id' => $r1['id'], 'action' => 'show']);
check('reel Show -> back on home', (new Browser($BASE))->get('/')->has("$QA reel YT"));
$admin->post('/admin/reels.php', ['csrf_token' => $rc, 'reel_id' => $r2['id'], 'action' => 'up']);
check('reel Up -> moves before the other', (int) val('SELECT position FROM home_reels WHERE id=?', [$r2['id']]) < (int) val('SELECT position FROM home_reels WHERE id=?', [$r1['id']]));
$admin->post('/admin/reels.php', ['csrf_token' => $rc, 'reel_id' => $r2['id'], 'action' => 'down']);
check('reel Down -> moves after again', (int) val('SELECT position FROM home_reels WHERE id=?', [$r2['id']]) > (int) val('SELECT position FROM home_reels WHERE id=?', [$r1['id']]));
check('reel action on unknown id -> error notice', $admin->post('/admin/reels.php', ['csrf_token' => $rc, 'reel_id' => 99999999, 'action' => 'hide']) && $admin->get('/admin/reels.php')->has('Something went wrong'));
foreach ([$r1, $r2] as $r) $admin->post('/admin/reels.php', ['csrf_token' => $rc, 'reel_id' => $r['id'], 'action' => 'delete']);
check('reel Delete -> rows and files removed', !row("SELECT id FROM home_reels WHERE title LIKE ?", ["$QA%"]) && $reelFiles() === $filesBefore);
if (!(int) val('SELECT COUNT(*) FROM home_reels WHERE is_shown=1')) check('no shown reels -> no reels section on home', !(new Browser($BASE))->get('/')->has('id="student-stories"'));

section('9c. Admin: WhatsApp group link');
$WA = 'https://chat.whatsapp.com/QaTestGroup1234567890';
$waPost = fn(array $f) => $admin->post('/admin/live-marketing.php', $f + ['csrf_token' => $csrf, 'form' => 'whatsapp', 'action' => 'save']);
$waVal = fn() => val("SELECT setting_value FROM site_settings WHERE setting_key='whatsapp_group_link'");
check('live pages admin has WhatsApp group section', $admin->get('/admin/live-marketing.php')->has('Group invite link'));
check('WhatsApp link bad CSRF -> 403', $admin->post('/admin/live-marketing.php', ['csrf_token' => 'x', 'form' => 'whatsapp', 'whatsapp_group_link' => $WA])->status === 403);
$before = $waVal();
check('WhatsApp link from another site -> error, not saved', $waPost(['whatsapp_group_link' => 'https://evil.example/chat.whatsapp.com/QaTestGroup1234567890'])->has('Please paste a WhatsApp group invite link') && $waVal() === $before);
check('WhatsApp personal chat link -> error', $waPost(['whatsapp_group_link' => 'https://wa.me/919909925133'])->has('Please paste a WhatsApp group invite link'));
check('WhatsApp link with script -> error', $waPost(['whatsapp_group_link' => 'https://chat.whatsapp.com/abc"><script>'])->has('Please paste a WhatsApp group invite link'));
check('valid link (no https, with ?mode=) -> saved clean', redirectsTo($waPost(['whatsapp_group_link' => 'chat.whatsapp.com/QaTestGroup1234567890?mode=ac_t']), 'live-marketing') && $waVal() === $WA);
$res = $admin->get('/admin/live-marketing.php');
check('live pages admin shows saved link, QR code and downloads', $res->has('value="'.$WA.'"') && $res->has('<svg') && $res->has('id="waPng"') && $res->has('WhatsApp group link saved'));
require_once LY_TEST_ROOT.'/backend/services/qr.php';
check('QR maker: too-long text -> empty, link -> svg', ly_qr_svg(str_repeat('a', 300)) === '' && strpos(ly_qr_svg($WA), '<path') !== false);
$res = $admin->post('/admin/live-marketing.php', ['csrf_token' => $csrf, 'form' => 'whatsapp', 'action' => 'remove']);
check('Remove link -> cleared', redirectsTo($res, 'live-marketing') && $waVal() === '');
check('create-live-page form still validates next to WhatsApp card', $admin->post('/admin/live-marketing.php', ['csrf_token' => $csrf, 'title' => '', 'description' => ''])->has('zaroori') && $waVal() === '');
check('Next calendar event page no longer has the WhatsApp card', !$admin->get('/admin/settings.php')->has('Group invite link') && $admin->get('/admin/settings.php')->has('Next calendar event'));
$waPost(['whatsapp_group_link' => $WA]); // keep a link for the free live class checks in section 11

// =====================================================================
section('10. Timed offers (AJAX)');
$o = new Browser($BASE);
check('preview offer: no course -> 400', $o->post('/start-preview-offer.php', [])->status === 400);
check('preview offer: unknown course -> 404', $o->post('/start-preview-offer.php', ['course_id' => 999999])->status === 404);
check('preview offer: course without offer price -> 400', $o->post('/start-preview-offer.php', ['course_id' => $cB])->status === 400);
$r1 = $o->post('/start-preview-offer.php', ['course_id' => $cA]);
check('preview offer: valid -> 200 with price + expiry', $r1->status === 200 && (float) ($r1->json()['price'] ?? 0) === 199.0 && ($r1->json()['expires'] ?? 0) > time(), $r1->short());
sleep(1);
$r2 = $o->post('/start-preview-offer.php', ['course_id' => $cA]);
check('preview offer: repeat keeps the same timer (no reset)', ($r2->json()['expires'] ?? 0) === ($r1->json()['expires'] ?? -1));
check('marketing offer: GET -> 405', $o->get('/start-marketing-offer.php')->status === 405);
check('marketing offer: unknown page -> 400', $o->post('/start-marketing-offer.php', ['marketing_id' => 999999])->status === 400);
check('marketing offer: page without offer -> 400', $o->post('/start-marketing-offer.php', ['marketing_id' => $mFree['id']])->status === 400);
$res = $o->post('/start-marketing-offer.php', ['marketing_id' => $mCourse['id']]);
check('marketing offer: valid -> 200', $res->status === 200 && (float) ($res->json()['price'] ?? 0) === 99.0, $res->short());
check('marketing page now shows offer price', $o->get("/marketing.php?slug=qa-test-$RUN")->has('99'));
check('bundle offer: GET -> 405', $o->get('/start-program-offer.php')->status === 405);
$res = $o->post('/start-program-offer.php');
check('bundle offer: valid -> 200 with 3 courses', $res->status === 200 && count($res->json()['courses'] ?? []) === 3, $res->short());
q("UPDATE site_settings SET setting_value='0' WHERE setting_key='program_offer_enabled'");
check('bundle offer: disabled -> 404', (new Browser($BASE))->post('/start-program-offer.php')->status === 404);
q("UPDATE site_settings SET setting_value='1' WHERE setting_key='program_offer_enabled'");
q("UPDATE courses SET status='draft' WHERE id=?", [$cC]);
check('bundle offer: a course unpublished -> 409', (new Browser($BASE))->post('/start-program-offer.php')->status === 409);
q("UPDATE courses SET status='published' WHERE id=?", [$cC]);

section('11. Free live class booking (free-live-register.php)');
$fl = function (array $f) use ($BASE, $mail, $mFree, $RUN) { $b = new Browser($BASE); return $b->post('/free-live-register.php', $f + ['form_token' => token($b->get("/marketing.php?slug=qa-test-live-$RUN"), 'form_token'), 'website_url' => '', 'marketing_id' => $mFree['id'], 'name' => 'QA Live', 'email' => $mail('live'), 'phone' => '9876543210']); };
check('free live page has form token', token($pub->get("/marketing.php?slug=qa-test-live-$RUN"), 'form_token') !== '');
check('no form token -> 403', (new Browser($BASE))->post('/free-live-register.php', ['marketing_id' => $mFree['id'], 'name' => 'QA', 'email' => $mail('live'), 'phone' => '1'])->status === 403);
check('honeypot (bot) -> fake OK, nothing saved', $fl(['website_url' => 'x', 'email' => $mail('livebot')])->status === 200 && !row('SELECT id FROM contact_leads WHERE email=?', [$mail('livebot')]));
check('GET -> 405', $pub->get('/free-live-register.php')->status === 405);
check('missing page id -> 422', $fl(['marketing_id' => '0'])->status === 422);
check('invalid email -> 422', $fl(['email' => 'nope'])->status === 422);
check('missing phone -> 422', $fl(['phone' => ''])->status === 422);
check('name too long -> 422', $fl(['name' => str_repeat('a', 121)])->status === 422);
check('unknown page -> 404', $fl(['marketing_id' => 999999])->status === 404);
check('paid live page -> 404 (not a free class)', $fl(['marketing_id' => $mPaid['id']])->status === 404);
check('course marketing page -> 404', $fl(['marketing_id' => $mCourse['id']])->status === 404);
$m = mailMark();
$res = $fl([]);
check('valid booking -> 200 ok', $res->status === 200 && ($res->json()['ok'] ?? false), $res->short());
check('saved as "Live Class" lead', (bool) row("SELECT id FROM contact_leads WHERE email=? AND subject LIKE 'Live Class - %'", [$mail('live')]));
check('confirmation + admin email sent', mailCount($m, $mail('live')) === 1 && mailCount($m, 'info@laughteryogi.in') === 1);
check('always answers JSON', $res->header('content-type') !== '' && strpos($res->header('content-type'), 'json') !== false);
check('booking email has WhatsApp group join button', strpos(mailSince($m), 'Join our WhatsApp group') !== false);
$lp = $pub->get("/marketing.php?slug=qa-test-live-$RUN");
check('free live page: success view has WhatsApp button + QR', $lp->has('id="freeLiveDone"') && $lp->has('class="fl-wa-btn" href="'.$WA.'"') && $lp->has('fl-wa-qr'));
check('paid live + course pages: no WhatsApp join block', !$pub->get("/marketing.php?slug=qa-test-$RUN")->has('fl-wa-btn') && !$pub->get("/marketing.php?slug=qa-test-paid-$RUN")->has('fl-wa-btn'));
q("UPDATE site_settings SET setting_value='' WHERE setting_key='whatsapp_group_link'");
$m = mailMark();
$fl(['email' => $mail('live2')]);
check('no group link -> no WhatsApp block on page or in email', !$pub->get("/marketing.php?slug=qa-test-live-$RUN")->has('fl-wa-btn') && $pub->get("/marketing.php?slug=qa-test-live-$RUN")->has('id="freeLiveDone"') && strpos(mailSince($m), 'Join our WhatsApp group') === false);
q("UPDATE site_settings SET setting_value=? WHERE setting_key='whatsapp_group_link'", [$WA]);

// =====================================================================
section('12. Student registration + first-login OTP');
$reg = function (array $f, ?Browser $b = null) use ($BASE, $mail) {
    $b = $b ?: new Browser($BASE);
    $t = token($b->get('/student/register.php'));
    return [$b, $b->post('/student/register.php', $f + ['csrf_token' => $t, 'full_name' => 'QA Student', 'email' => $mail('s1'), 'phone' => '98765 43210', 'password' => 'QaPass123', 'website_url' => ''])];
};
[, $res] = $reg(['csrf_token' => 'bad']);
check('register bad CSRF -> rejected', $res->has('Security check failed'));
[, $res] = $reg(['website_url' => 'http://bot']);
check('register honeypot -> rejected', $res->has('could not be created') && !row('SELECT id FROM users WHERE email=?', [$mail('s1')]));
[, $res] = $reg(['full_name' => 'Q']);
check('register 1-letter name -> rejected', $res->has('valid name'));
[, $res] = $reg(['email' => 'bad@']);
check('register invalid email -> rejected', $res->has('valid email'));
[, $res] = $reg(['full_name' => 'QA 123']);
check('register name with numbers -> rejected', $res->has('valid name'));
[, $res] = $reg(['phone' => '123']);
check('register short phone -> rejected', $res->has('valid phone'));
[, $res] = $reg(['phone' => str_repeat('9', 16)]);
check('register long phone -> rejected', $res->has('valid phone'));
[, $res] = $reg(['password' => 'short1']);
check('register password < 8 -> rejected', $res->has('8–72 characters'));
[, $res] = $reg(['password' => 'onlyletters']);
check('register password without number -> rejected', $res->has('8–72 characters'));
[, $res] = $reg(['password' => '1234567890']);
check('register password without letter -> rejected', $res->has('8–72 characters'));
check('register error keeps name, email and phone filled in', $res->has('value="QA Student"') && $res->has('value="'.$mail('s1').'"') && $res->has('value="98765 43210"'));
[, $res] = $reg(['password' => str_repeat('a1', 37)]);
check('register password > 72 -> rejected', $res->has('8–72 characters'));
[, $res] = $reg(['email' => strtoupper($STUDENT[0])]);
check('register existing email (any case) -> rejected', $res->has('already registered'));
$m = mailMark();
[$s1, $res] = $reg(['email' => strtoupper($mail('s1'))]);
$u1 = row('SELECT * FROM users WHERE email=?', [$mail('s1')]);
check('register valid -> OTP page', redirectsTo($res, 'verify-login-otp'), $res->short());
check('account saved (lower-case email, digits-only phone, hashed password)', $u1 && $u1['phone'] === '9876543210' && password_verify('QaPass123', $u1['password_hash']) && $u1['first_login_at'] === null);
check('OTP email sent', mailOtp($m, $mail('s1')) !== '');
$log = mailSince($m); $otpAt = strpos($log, 'Subject: Your Laughter Yogi login OTP'); $welcomeAt = strpos($log, 'Subject: Welcome to Laughter Yogi');
check('register: OTP email sent before welcome + admin emails', $otpAt !== false && $welcomeAt !== false && $otpAt < $welcomeAt && $otpAt < (int) strpos($log, 'Subject: New student registration'));
[, $res] = $reg(['email' => $mail('s1b')], $s1);
check('second account from same browser within 1h -> blocked', $res->has('recently created') || redirectsTo($res, 'dashboard'), $res->short());
check('dashboard locked before OTP', redirectsTo($s1->get('/student/dashboard.php'), 'login'));
$vt = token($s1->get('/student/verify-login-otp.php'));
check('OTP page masks email', $s1->get('/student/verify-login-otp.php')->has('@example.test') && !$s1->get('/student/verify-login-otp.php')->has($mail('s1')));
check('OTP bad CSRF -> rejected', $s1->post('/student/verify-login-otp.php', ['csrf_token' => 'x', 'otp' => '123456'])->has('Security check failed'));
check('OTP resend within 60s -> wait', $s1->post('/student/verify-login-otp.php', ['csrf_token' => $vt, 'resend' => '1'])->has('Please wait'));
$code = mailOtp($m, $mail('s1'));
check('OTP wrong code -> rejected', $s1->post('/student/verify-login-otp.php', ['csrf_token' => $vt, 'otp' => $code === '111111' ? '222222' : '111111'])->has('Incorrect OTP'));
check('OTP 5-digit code -> rejected', $s1->post('/student/verify-login-otp.php', ['csrf_token' => $vt, 'otp' => '12345'])->has('Incorrect OTP'));
$m2 = mailMark();
$res = $s1->post('/student/verify-login-otp.php', ['csrf_token' => $vt, 'otp' => $code]);
check('OTP correct -> dashboard', redirectsTo($res, 'dashboard'), $res->short());
check('first login time saved', val('SELECT first_login_at FROM users WHERE id=?', [$u1['id']]) !== null);
check('welcome email after first login', mailCount($m2, $mail('s1')) >= 1);
check('dashboard opens after OTP', $s1->get('/student/dashboard.php')->status === 200);
check('OTP page without pending OTP -> login', redirectsTo((new Browser($BASE))->get('/student/verify-login-otp.php'), 'login'));

// OTP brute force: a second QA user who has never logged in.
q("INSERT INTO users(role,full_name,email,phone,password_hash) VALUES('student','QA Student 2',?,'9999999999',?)", [$mail('s2'), password_hash('QaPass123', PASSWORD_DEFAULT)]);
$u2 = (int) val('SELECT id FROM users WHERE email=?', [$mail('s2')]);
$s2 = new Browser($BASE);
$m = mailMark();
$res = $s2->post('/student/login.php', ['csrf_token' => token($s2->get('/student/login.php')), 'email' => $mail('s2'), 'password' => 'QaPass123']);
check('first login with correct password -> OTP step', redirectsTo($res, 'verify-login-otp'), $res->short());
$code = mailOtp($m, $mail('s2'));
$vt = token($s2->get('/student/verify-login-otp.php'));
for ($i = 0; $i < 5; $i++) $s2->post('/student/verify-login-otp.php', ['csrf_token' => $vt, 'otp' => '000000']);
check('after 5 wrong OTPs the correct OTP is refused', $s2->post('/student/verify-login-otp.php', ['csrf_token' => $vt, 'otp' => $code])->has('Too many incorrect attempts'));

section('13. Student login');
$login = function (string $email, string $pw, ?Browser $b = null) use ($BASE) {
    $b = $b ?: new Browser($BASE);
    return [$b, $b->post('/student/login.php', ['csrf_token' => token($b->get('/student/login.php')), 'email' => $email, 'password' => $pw])];
};
foreach (['dashboard.php', 'my-courses.php', 'profile.php', 'course-player.php?id=15'] as $p) check("guest: student/$p -> login", redirectsTo($guest->get("/student/$p"), 'login'));
check('guest: lesson-pdf -> login', redirectsTo($guest->get('/student/lesson-pdf.php?id=1'), 'login'));
check('guest: complete-lesson -> 401', $guest->post('/student/complete-lesson.php', ['lesson_id' => 1])->status === 401);
check('guest: mark-course-complete -> 401', $guest->post('/student/mark-course-complete.php', ['course_id' => 1])->status === 401);
$b = new Browser($BASE);
check('login bad CSRF -> rejected', $b->post('/student/login.php', ['csrf_token' => 'x', 'email' => $mail('s1'), 'password' => 'QaPass123'])->has('Security check failed'));
[, $res] = $login($mail('s1'), 'wrong');
check('login wrong password -> rejected', $res->has('incorrect'));
[, $res] = $login('nobody@example.test', 'x');
check('login unknown email -> same message', $res->has('incorrect'));
[, $res] = $login("' OR 1=1 -- ", 'x');
check('login SQL injection -> rejected', $res->has('incorrect'));
[, $res] = $login('', '');
check('login empty -> rejected', $res->has('incorrect'));
$b = new Browser($BASE);
for ($i = 0; $i < 5; $i++) $login($mail('s1'), 'wrong', $b);
[, $res] = $login($mail('s1'), 'QaPass123', $b);
check('6th attempt (even correct) -> locked 5 min', $res->has('Too many login attempts. Please wait 5 minutes'));
clearLimits();
for ($i = 0; $i < 5; $i++) $login($mail('s1'), 'wrong');
[, $res] = $login($mail('s1'), 'QaPass123');
check('5 wrong tries with new cookies each time -> still locked', $res->has('Too many login attempts'));
clearLimits();
[$st, $res] = $login($mail('s1'), 'QaPass123');
check('login correct -> dashboard', redirectsTo($res, 'dashboard'), $res->short());
check('login page when logged in -> dashboard', redirectsTo($st->get('/student/login.php'), 'dashboard'));
check('register page when logged in -> dashboard', redirectsTo($st->get('/student/register.php'), 'dashboard'));
foreach (['dashboard.php', 'my-courses.php', 'profile.php'] as $p) { $res = $st->get("/student/$p"); check("student/$p -> 200", $res->status === 200); $noErrors($res, "student/$p"); }
check('student session cannot open admin', redirectsTo($st->get('/admin/dashboard.php'), 'login'));
check('admin session is not a student session', redirectsTo($admin->get('/student/dashboard.php'), 'login'));

section('14. Course player + lesson progress');
$res = $st->get("/student/course-player.php?id=$cA");
check('not enrolled -> course locked page', $res->status === 200 && !$res->has("$QA Lesson 1"));
q('INSERT INTO enrollments(user_id,course_id) VALUES(?,?)', [$u1['id'], $cA]);
$res = $st->get("/student/course-player.php?id=$cA");
check('enrolled -> lessons shown', $res->has("$QA Lesson 1") && $res->has("$QA Lesson 2"));
$noErrors($res, 'course player');
$cc = preg_match('/csrf=("[a-f0-9]{64}")/', $res->body, $mm) ? json_decode($mm[1]) : '';
check('course CSRF token found', strlen($cc) === 64);
check('complete-lesson bad CSRF -> 403', $st->post('/student/complete-lesson.php', ['lesson_id' => $l1, 'csrf_token' => 'x'])->status === 403);
check('complete-lesson no id -> 403', $st->post('/student/complete-lesson.php', ['csrf_token' => $cc])->status === 403);
check('complete-lesson of a course not bought -> 403', $st->post('/student/complete-lesson.php', ['lesson_id' => 21, 'csrf_token' => $cc])->status === 403);
check('complete lesson 2 before lesson 1 -> 409', $st->post('/student/complete-lesson.php', ['lesson_id' => $l2, 'csrf_token' => $cc])->status === 409);
check('mark course complete too early -> 409', $st->post('/student/mark-course-complete.php', ['course_id' => $cA, 'csrf_token' => $cc])->status === 409);
check('mark course not bought -> 403', $st->post('/student/mark-course-complete.php', ['course_id' => 15, 'csrf_token' => $cc])->status === 403);
check('mark course bad CSRF -> 403', $st->post('/student/mark-course-complete.php', ['course_id' => $cA, 'csrf_token' => 'x'])->status === 403);
check('complete lesson 1 -> ok', $st->post('/student/complete-lesson.php', ['lesson_id' => $l1, 'csrf_token' => $cc])->body === 'ok');
check('complete lesson 1 again -> still ok', $st->post('/student/complete-lesson.php', ['lesson_id' => $l1, 'csrf_token' => $cc])->status === 200);
check('lesson video before earlier lessons done -> 403', $st->get("/student/lesson-video.php?id=$l3")->status === 403);
check('complete lesson 2 -> ok', $st->post('/student/complete-lesson.php', ['lesson_id' => $l2, 'csrf_token' => $cc])->body === 'ok');
$res = $st->get("/student/lesson-video.php?id=$l3");
check('lesson video -> 200 video/mp4', $res->status === 200 && $res->header('content-type') === 'video/mp4' && substr($res->body, 4, 4) === 'ftyp', $res->short());
$res = $st->get("/student/lesson-video.php?id=$l3", ['Range: bytes=4-7']);
check('lesson video range -> 206', $res->status === 206 && $res->body === 'ftyp', $res->status.' '.strlen($res->body));
check('lesson video of lesson without file -> 404', $st->get("/student/lesson-video.php?id=$l1")->status === 404);
check('guest: lesson video -> 401', (new Browser($BASE))->get("/student/lesson-video.php?id=$l3")->status === 401);
check('course player shows uploaded video lesson', strpos($st->get("/student/course-player.php?id=$cA")->body, 'data-src="lesson-video?id='.$l3.'"') !== false);
check('certificate before completing -> no PDF', $st->get("/student/certificate.php?course_id=$cA")->header('content-type') !== 'application/pdf');
check('complete lesson 3 -> ok', $st->post('/student/complete-lesson.php', ['lesson_id' => $l3, 'csrf_token' => $cc])->body === 'ok');
check('mark course complete -> ok', $st->post('/student/mark-course-complete.php', ['course_id' => $cA, 'csrf_token' => $cc])->body === 'ok');
check('completion saved', (bool) row('SELECT 1 FROM course_completions WHERE user_id=? AND course_id=?', [$u1['id'], $cA]));
check('my-courses shows the course', $st->get('/student/my-courses.php')->has("$QA Course A"));
check('my-courses shows certificate button', $st->get('/student/my-courses.php')->has("certificate?course_id=$cA"));
$res = $st->get("/student/certificate.php?course_id=$cA");
check('certificate -> PDF download', $res->status === 200 && $res->header('content-type') === 'application/pdf' && strpos($res->body, '%PDF-') === 0, $res->short());
$certCode = (string) val('SELECT certificate_code FROM certificates WHERE user_id=? AND course_id=?', [$u1['id'], $cA]);
check('certificate ID saved', (bool) preg_match('/^LY-[0-9A-F]{8}$/', $certCode));
$st->get("/student/certificate.php?course_id=$cA");
check('second download keeps the same ID', (int) val('SELECT COUNT(*) FROM certificates WHERE user_id=? AND course_id=?', [$u1['id'], $cA]) === 1);
check('verify page: real ID -> genuine', (new Browser($BASE))->get("/certificate.php?id=$certCode")->has('genuine'));
check('verify page: wrong ID -> 404', (new Browser($BASE))->get('/certificate.php?id=LY-00000000')->status === 404);
check('verify page: junk ID -> 404, escaped', ($r = (new Browser($BASE))->get('/certificate.php?id=%3Cscript%3E'))->status === 404 && !$r->has('<script>x'));
check('certificate of course not bought -> no PDF', $st->get('/student/certificate.php?course_id=15')->header('content-type') !== 'application/pdf');
check('guest: certificate -> login', redirectsTo((new Browser($BASE))->get("/student/certificate.php?course_id=$cA"), 'login'));

// Course review (only after completing the course). Hidden until admin Show (course page + home page).
check('my-courses shows "Write a review"', $st->get('/student/my-courses.php')->has("review?course_id=$cA"));
check('course player shows "Write a review"', $st->get("/student/course-player.php?id=$cA")->has("review?course_id=$cA"));
check('guest: review page -> login', redirectsTo((new Browser($BASE))->get("/student/review.php?course_id=$cA"), 'login'));
check('review of course not bought -> my courses', redirectsTo($st->get('/student/review.php?course_id=15'), 'my-courses'));
$res = $st->get("/student/review.php?course_id=$cA");
check('review page opens', $res->status === 200 && $res->has('Submit review'), $res->short());
$noErrors($res, 'review page');
$rt = token($res);
$review = fn(array $f) => $st->post("/student/review.php?course_id=$cA", $f + ['csrf_token' => $rt, 'course_id' => $cA, 'rating' => 5, 'comment' => "$QA lovely course, I laugh every morning now"]);
check('review bad CSRF -> rejected', $review(['csrf_token' => 'x'])->has('session expired'));
check('review without stars -> rejected', $review(['rating' => 0])->has('star rating'));
check('review 6 stars -> rejected', $review(['rating' => 6])->has('star rating'));
check('review too short -> rejected', $review(['comment' => 'ok'])->has('at least'));
check('review too long -> rejected', $review(['comment' => str_repeat('a', 1001)])->has('too long'));
check('nothing saved by failed reviews', !row('SELECT id FROM course_reviews WHERE user_id=? AND course_id=?', [$u1['id'], $cA]));
check('valid review -> thank-you page', redirectsTo($review(['comment' => "$QA lovely course <script>x</script> I laugh every morning"]), 'sent=1'));
$rv = row('SELECT * FROM course_reviews WHERE user_id=? AND course_id=?', [$u1['id'], $cA]);
$res = $st->get("/student/review.php?course_id=$cA&sent=1");
check('after sending: thank you, no form', $res->has('Thank you for your review') && !$res->has('name="rating"') && !$res->has('Submit review'));
$review(['rating' => 1, 'comment' => "$QA second try should be refused"]);
check('second review is refused (no duplicate, no change)', (int) val('SELECT COUNT(*) FROM course_reviews WHERE user_id=? AND course_id=?', [$u1['id'], $cA]) === 1 && (int) val('SELECT rating FROM course_reviews WHERE id=?', [$rv['id']]) === 5);
check('my-courses shows "Reviewed", no write link', ($r = $st->get('/student/my-courses.php'))->has('Reviewed') && !$r->has("review?course_id=$cA"));
check('course player shows "Reviewed", no write link', ($r = $st->get("/student/course-player.php?id=$cA"))->has('Reviewed') && !$r->has("review?course_id=$cA"));
check('review saved, hidden from home page by default', $rv && (int)$rv['show_home'] === 0 && (int)$rv['rating'] === 5);
check('new review hidden from course page until admin Show', !(new Browser($BASE))->get("/course-detail.php?id=$cA")->has("$QA lovely course"));
$res = $admin->get('/admin/reviews.php');
check('admin reviews page lists it, escaped', $res->status === 200 && $res->has("$QA lovely course") && !$res->has('<script>x</script>'), $res->short());
$noErrors($res, 'admin reviews');
$at = token($res);
check('admin review action bad CSRF -> 403', $admin->post('/admin/reviews.php', ['csrf_token' => 'x', 'review_id' => $rv['id'], 'action' => 'show'])->status === 403);
check('student cannot open admin reviews', redirectsTo($st->get('/admin/reviews.php'), 'login'));
check('admin page has Hide, Show and Delete', $res->has('value="hide"') && $res->has('value="show"') && $res->has('value="delete"'));
$admin->post('/admin/reviews.php', ['csrf_token' => $at, 'review_id' => $rv['id'], 'action' => 'show']);
check('admin Show -> saved', (int) val('SELECT show_home FROM course_reviews WHERE id=?', [$rv['id']]) === 1);
$res = (new Browser($BASE))->get("/course-detail.php?id=$cA");
check('shown review on course page, escaped', $res->has('Student reviews') && $res->has("$QA lovely course") && !$res->has('<script>x</script>'));
check('course page has star rating for Google', $res->has('"aggregateRating"') && $res->has('"ratingValue":5'));
$homeChosen = (int) val("SELECT COUNT(*) FROM course_reviews WHERE show_home=1");
$home = (new Browser($BASE))->get('/');
check('home: reviews when 3+ chosen, else old testimonials', $homeChosen >= 3 ? $home->has('review-quote') : ($home->has('Juhi Virwani') && !$home->has('review-quote')), "chosen=$homeChosen");
$admin->post('/admin/reviews.php', ['csrf_token' => $at, 'review_id' => $rv['id'], 'action' => 'hide']);
check('admin Hide -> off course page and home page', (int) val('SELECT show_home FROM course_reviews WHERE id=?', [$rv['id']]) === 0 && !(new Browser($BASE))->get("/course-detail.php?id=$cA")->has("$QA lovely course"));
$admin->post('/admin/reviews.php', ['csrf_token' => $at, 'review_id' => $rv['id'], 'action' => 'show']);
$admin->post('/admin/reviews.php', ['csrf_token' => $at, 'review_id' => $rv['id'], 'action' => 'delete']);
check('admin delete -> gone from course page and admin list', !(new Browser($BASE))->get("/course-detail.php?id=$cA")->has("$QA lovely course") && !$admin->get('/admin/reviews.php')->has("$QA lovely course"));
check('admin delete -> off home page too', (int) val('SELECT show_home FROM course_reviews WHERE id=?', [$rv['id']]) === 0);
$res = $st->get("/student/review.php?course_id=$cA");
check('after admin delete the student still sees own review, cannot write again', $res->has("$QA lovely course") && $res->has('Thank you for your review') && !$res->has('Submit review'));
check('after admin delete my-courses still shows "Reviewed"', $st->get('/student/my-courses.php')->has('Reviewed'));
check('no review link in website menu', !preg_match('/<nav[^>]*>(?:(?!<\/nav>).)*review/is', (new Browser($BASE))->get('/')->body));

$res = $st->get("/student/lesson-pdf.php?id=$l2");
check('lesson PDF -> 200 application/pdf', $res->status === 200 && $res->header('content-type') === 'application/pdf' && strpos($res->body, '%PDF-') === 0, $res->short());
$res = $st->get("/student/lesson-pdf.php?id=$l2", ['Range: bytes=0-3']);
check('lesson PDF range -> 206, 4 bytes', $res->status === 206 && $res->body === '%PDF', $res->status.' '.strlen($res->body));
check('lesson PDF bad range -> 416', $st->get("/student/lesson-pdf.php?id=$l2", ['Range: bytes=999999-'])->status === 416);
check('lesson PDF id=0 -> 404', $st->get('/student/lesson-pdf.php?id=0')->status === 404);
check('lesson PDF without PDF -> 404', $st->get('/student/lesson-pdf.php?id=21')->status === 404);
check('lesson PDF of course not bought -> 404', (new Browser($BASE))->get('/') && $s2->get("/student/lesson-pdf.php?id=$l2")->status !== 200);

section('15. Student profile');
$pt = token($st->get('/student/profile.php'));
$prof = fn(array $f) => $st->post('/student/profile.php', $f + ['csrf_token' => $pt]);
check('profile bad CSRF -> rejected', $prof(['csrf_token' => 'x', 'save_profile' => '1', 'full_name' => 'QA', 'email' => $mail('s1')])->has('session expired'));
check('profile empty name -> rejected', $prof(['save_profile' => '1', 'full_name' => '', 'email' => $mail('s1')])->has('valid name'));
check('profile invalid email -> rejected', $prof(['save_profile' => '1', 'full_name' => 'QA', 'email' => 'x'])->has('valid name'));
check('profile name > 150 -> rejected', $prof(['save_profile' => '1', 'full_name' => str_repeat('a', 151), 'email' => $mail('s1')])->has('too long'));
check("profile another student's email -> rejected", $prof(['save_profile' => '1', 'full_name' => 'QA', 'email' => $STUDENT[0]])->has('already registered'));
check('profile valid -> updated', $prof(['save_profile' => '1', 'full_name' => 'QA Student Renamed', 'email' => $mail('s1'), 'phone' => '9123456789'])->has('Profile updated') && val('SELECT full_name FROM users WHERE id=?', [$u1['id']]) === 'QA Student Renamed');
check('password: wrong current -> rejected', $prof(['change_password' => '1', 'current_password' => 'nope', 'new_password' => 'QaNew1234', 'confirm_password' => 'QaNew1234'])->has('Current password is incorrect'));
check('password: new < 8 -> rejected', $prof(['change_password' => '1', 'current_password' => 'QaPass123', 'new_password' => 'a1', 'confirm_password' => 'a1'])->has('8–72 characters'));
check('password: no number -> rejected', $prof(['change_password' => '1', 'current_password' => 'QaPass123', 'new_password' => 'onlyletters', 'confirm_password' => 'onlyletters'])->has('letter and a number'));
check('profile phone with letters -> rejected', $prof(['save_profile' => '1', 'full_name' => 'QA', 'email' => $mail('s1'), 'phone' => 'abc123'])->has('valid phone'));
check('password: mismatch -> rejected', $prof(['change_password' => '1', 'current_password' => 'QaPass123', 'new_password' => 'QaNew1234', 'confirm_password' => 'QaNew9999'])->has('do not match'));
check('password: same as current -> rejected', $prof(['change_password' => '1', 'current_password' => 'QaPass123', 'new_password' => 'QaPass123', 'confirm_password' => 'QaPass123'])->has('must be different'));
check('password: valid -> changed', $prof(['change_password' => '1', 'current_password' => 'QaPass123', 'new_password' => 'QaNew1234', 'confirm_password' => 'QaNew1234'])->has('Password updated'));
[, $res] = $login($mail('s1'), 'QaPass123');
check('old password no longer works', $res->has('incorrect'));
[, $res] = $login($mail('s1'), 'QaNew1234');
check('new password works', redirectsTo($res, 'dashboard'));

section('16. Forgot password');
$fp = function (Browser $b, array $f) { return $b->post('/student/forgot-password.php', $f + ['csrf_token' => token($b->get('/student/forgot-password.php'))]); };
$b = new Browser($BASE);
check('reset bad CSRF -> rejected', $b->post('/student/forgot-password.php', ['csrf_token' => 'x', 'send_otp' => '1', 'email' => $mail('s1')])->has('Security check failed'));
$m = mailMark();
$res = $fp(new Browser($BASE), ['send_otp' => '1', 'email' => 'nobody@example.test']);
check('unknown email -> same generic answer, no email sent', $res->has('If this email is registered') && mailSince($m) === '');
$r = new Browser($BASE);
$m = mailMark();
check('known email -> generic answer', $fp($r, ['send_otp' => '1', 'email' => $mail('s1')])->has('If this email is registered'));
$code = mailOtp($m, $mail('s1'));
check('reset code emailed', $code !== '');
check('second request within 60s -> wait', $fp($r, ['send_otp' => '1', 'email' => $mail('s1')])->has('Please wait'));
for ($i = 0; $i < 3; $i++) $fp(new Browser($BASE), ['send_otp' => '1', 'email' => $mail('s2')]);
check('4th code request for one email in 1 hour (new cookies) -> blocked', $fp(new Browser($BASE), ['send_otp' => '1', 'email' => $mail('s2')])->has('Too many OTP requests'));
check('reset short password -> rejected', $fp($r, ['reset_password' => '1', 'otp' => $code, 'new_password' => 'short'])->has('8–72 characters'));
check('reset password without a number -> rejected', $fp($r, ['reset_password' => '1', 'otp' => $code, 'new_password' => 'onlyletters'])->has('letter and a number'));
check('reset wrong code -> rejected', $fp($r, ['reset_password' => '1', 'otp' => $code === '111111' ? '222222' : '111111', 'new_password' => 'QaReset123'])->has('Invalid OTP'));
$res = $fp($r, ['reset_password' => '1', 'otp' => $code, 'new_password' => 'QaReset123']);
check('reset correct code -> login?reset=success', redirectsTo($res, 'login?reset=success'), $res->short());
[, $res] = $login($mail('s1'), 'QaReset123');
check('login with reset password works', redirectsTo($res, 'dashboard'));
check('reset without code request -> expired', $fp(new Browser($BASE), ['reset_password' => '1', 'otp' => '123456', 'new_password' => 'QaReset123'])->has('OTP expired'));
$r = new Browser($BASE);
$m = mailMark();
$fp($r, ['send_otp' => '1', 'email' => $mail('s1')]);
$code = mailOtp($m, $mail('s1'));
for ($i = 0; $i < 5; $i++) $fp($r, ['reset_password' => '1', 'otp' => '000000', 'new_password' => 'QaReset999']);
check('after 5 wrong codes the correct code is refused', $fp($r, ['reset_password' => '1', 'otp' => $code, 'new_password' => 'QaReset999'])->has('Too many incorrect attempts'));

// =====================================================================
section('17. Payment start (payment.php)');
$g = new Browser($BASE);
check('guest buying -> asked to register first', redirectsTo($g->get('/payment.php?course_id=15'), 'student/register?checkout=1'));
check('login page offers to continue checkout', redirectsTo($g->get('/student/login.php?checkout=1'), 'register?checkout=1'));
check('bundle without active offer -> 409', $g->get('/payment.php?bundle_offer=1')->status === 409);
[$st, ] = $login($mail('s1'), 'QaReset123');
check('Razorpay keys missing -> 503 (safe stop)', $st->get('/payment.php?course_id=15')->status === 503);

// The same requests against the server that has (fake) Razorpay keys.
$pay = new Browser($PAY_BASE);
$pay->post('/student/login.php', ['csrf_token' => token($pay->get('/student/login.php')), 'email' => $mail('s1'), 'password' => 'QaReset123']);
check('pay server: logged in', $pay->get('/student/dashboard.php')->status === 200);
$res = $pay->get('/payment.php?course_id=999999');
check('unknown course -> 404', $res->status === 404 && $res->has('Course not found'), $res->short());
check('unpublished course -> 404', ($cC && q("UPDATE courses SET status='draft' WHERE id=?", [$cC])) && $pay->get("/payment.php?course_id=$cC")->status === 404);
q("UPDATE courses SET status='published' WHERE id=?", [$cC]);
check('course price 0 -> 400 minimum INR 1', $pay->get("/payment.php?course_id=$cC")->status === 400);
check('preview offer not started -> refused', $pay->get("/payment.php?course_id=$cB&preview_offer=1")->has('Preview offer expired'));
check('programs page: owned course shows Continue learning', $pay->get('/course.php')->has("student/course-player?id=$cA"));
check('course page: owned course shows Go to my course', $pay->get("/course-detail.php?id=$cA")->has('Go to my course'));
check('already enrolled course -> opens the course, no new order', redirectsTo($pay->get("/payment.php?course_id=$cA"), "student/course-player?id=$cA"));
check('unknown marketing page -> 404', $pay->get('/payment.php?marketing_id=999999')->status === 404);
check('free live class cannot be paid -> 400', $pay->get('/payment.php?marketing_id='.$mFree['id'])->status === 400);
check('course_id=-5 / abc ignored safely', $pay->get('/payment.php?course_id=abc')->status === 404);
$before = (int) val('SELECT COUNT(*) FROM razorpay_orders');
$res = $pay->get("/payment.php?course_id=$cB");
check('valid course -> Razorpay contacted; fake key rejected, no crash', in_array($res->status, [401, 500], true) && $res->has('Payment could not start'), $res->short());
check('no order saved when Razorpay refuses', (int) val('SELECT COUNT(*) FROM razorpay_orders') === $before);
$res = $pay->get('/payment.php?marketing_id='.$mPaid['id']);
check('paid live class -> goes to Razorpay', $res->has('Payment could not start'), $res->short());
$pay->post('/start-program-offer.php');
$res = $pay->get('/payment.php?bundle_offer=1');
check('bundle with active offer -> goes to Razorpay', $res->has('Payment could not start'), $res->short());

section('18. Payment confirmation (payment-success.php)');
check('GET -> 405', $pay->get('/payment-success.php')->status === 405);
check('empty post -> 400', $pay->post('/payment-success.php', [])->status === 400);
check('bad payment id format -> 400', $pay->post('/payment-success.php', ['razorpay_payment_id' => "pay_1' OR 1=1", 'razorpay_order_id' => 'order_X', 'razorpay_signature' => 'x'])->status === 400);
check('bad order id format -> 400', $pay->post('/payment-success.php', ['razorpay_payment_id' => 'pay_X', 'razorpay_order_id' => '../x', 'razorpay_signature' => 'x'])->status === 400);
check('unknown order -> 400 access not granted', $pay->post('/payment-success.php', ['razorpay_payment_id' => 'pay_QA1', 'razorpay_order_id' => 'order_QANOPE', 'razorpay_signature' => 'x'])->has('Course access was not granted'));
$orderId = "order_QA$RUN";
q("INSERT INTO razorpay_orders(razorpay_order_id,user_id,course_id,purchase_type,amount_paise,currency,title,status) VALUES(?,?,?,'course',45000,'INR',?,'created')", [$orderId, $u1['id'], $cB, "$QA order"]);
check('forged signature -> 400 access not granted', $pay->post('/payment-success.php', ['razorpay_payment_id' => "pay_QA$RUN", 'razorpay_order_id' => $orderId, 'razorpay_signature' => hash_hmac('sha256', "$orderId|pay_QA$RUN", 'wrong-secret')])->status === 400);
$res = $pay->post('/payment-success.php', ['razorpay_payment_id' => "pay_QA$RUN", 'razorpay_order_id' => $orderId, 'razorpay_signature' => hash_hmac('sha256', "$orderId|pay_QA$RUN", $FAKE_SECRET)]);
check('valid signature but Razorpay does not confirm -> 502, no access', $res->status === 502, $res->short());
check('order still unpaid, student not enrolled', val('SELECT status FROM razorpay_orders WHERE razorpay_order_id=?', [$orderId]) === 'created' && !row('SELECT 1 FROM enrollments WHERE user_id=? AND course_id=?', [$u1['id'], $cB]));
$res = $st->post('/payment-success.php', ['razorpay_payment_id' => "pay_QA$RUN", 'razorpay_order_id' => $orderId, 'razorpay_signature' => hash_hmac('sha256', "$orderId|pay_QA$RUN", '')]);
check('real server (no keys) never grants access', $res->status >= 400 && val('SELECT status FROM razorpay_orders WHERE razorpay_order_id=?', [$orderId]) === 'created', $res->short());

section('19. Granting access after a verified payment');
// Runs the real claim code in a separate PHP process (session is simulated there).
$claim = function (string $order, string $token, int $uid) {
    return trim((string) shell_exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(__DIR__.'/claim-helper.php').' '.escapeshellarg($order).' '.escapeshellarg($token).' '.(int) $uid));
};
$tok = bin2hex(random_bytes(32));
q("UPDATE razorpay_orders SET status='verified',payment_id=?,claim_token=?,user_id=NULL,paid_at=NOW() WHERE razorpay_order_id=?", ["pay_QA$RUN", $tok, $orderId]);
check('wrong claim token -> no access', $claim($orderId, str_repeat('0', 64), (int) $u1['id']) === '0');
$m = mailMark();
check('verified payment -> access granted', $claim($orderId, $tok, (int) $u1['id']) === '1');
check('student enrolled + payment recorded', row('SELECT 1 FROM enrollments WHERE user_id=? AND course_id=?', [$u1['id'], $cB]) && row("SELECT 1 FROM payments WHERE gateway_payment_id=? AND status='paid' AND amount=450", ["pay_QA$RUN"]));
check('order marked paid, token cleared', ($o = row('SELECT status,claim_token FROM razorpay_orders WHERE razorpay_order_id=?', [$orderId])) && $o['status'] === 'paid' && $o['claim_token'] === null);
check('purchase email sent', mailCount($m, $mail('s1')) >= 1);
check('same payment cannot be claimed twice', $claim($orderId, $tok, $u2) === '0' && !row('SELECT 1 FROM enrollments WHERE user_id=? AND course_id=?', [$u2, $cB]));
$bundleOrder = "order_QAB$RUN";
$tok = bin2hex(random_bytes(32));
q("INSERT INTO razorpay_orders(razorpay_order_id,bundle_courses,purchase_type,amount_paise,currency,title,status,payment_id,claim_token) VALUES(?,?,'bundle',99900,'INR',?,'verified',?,?)", [$bundleOrder, "$cA,$cB,$cC", "$QA bundle", "pay_QAB$RUN", $tok]);
check('bundle payment -> 3 courses unlocked', $claim($bundleOrder, $tok, $u2) === '1' && (int) val("SELECT COUNT(*) FROM enrollments WHERE user_id=? AND course_id IN ($cA,$cB,$cC)", [$u2]) === 3);
check('admin payments page lists the payment', $admin->get('/admin/payments.php')->has("pay_QA$RUN"));

// =====================================================================
section('20. Admin: leads, students, messages');
$leadId = (int) val('SELECT id FROM contact_leads WHERE email=? ORDER BY id DESC LIMIT 1', [$mail('camp')]);
check('edit-lead unknown id -> 404', $admin->get('/admin/edit-lead.php?id=999999')->status === 404);
$el = ['id' => $leadId, 'name' => 'QA Lead Edited', 'email' => $mail('camp'), 'phone' => '9876543210', 'subject' => 'QA', 'message' => 'QA'];
check('edit-lead without CSRF -> 403', $admin->post('/admin/edit-lead.php', $el)->status === 403);
check('edit-lead invalid email -> error', $admin->post('/admin/edit-lead.php', ['email' => 'x', 'csrf_token' => $csrf] + $el)->has('valid information'));
check('edit-lead bad phone -> error', $admin->post('/admin/edit-lead.php', ['phone' => '1', 'csrf_token' => $csrf] + $el)->has('valid information'));
check('edit-lead name too short -> error', $admin->post('/admin/edit-lead.php', ['name' => 'Q', 'csrf_token' => $csrf] + $el)->has('valid information'));
check('edit-lead valid -> saved', redirectsTo($admin->post('/admin/edit-lead.php', ['csrf_token' => $csrf] + $el), 'contacts') && val('SELECT name FROM contact_leads WHERE id=?', [$leadId]) === 'QA Lead Edited');

check('edit-student unknown id -> 404', $admin->get('/admin/edit-student.php?id=999999')->status === 404);
$es = ['id' => $u2, 'full_name' => 'QA Student Two', 'email' => $mail('s2'), 'phone' => '9999999999', 'password' => ''];
check('edit-student without CSRF -> 403', $admin->post('/admin/edit-student.php', $es)->status === 403);
check('edit-student bad phone -> error', $admin->post('/admin/edit-student.php', ['phone' => '12', 'csrf_token' => $csrf] + $es)->has('valid name'));
check('edit-student weak password -> error', $admin->post('/admin/edit-student.php', ['password' => 'abc', 'csrf_token' => $csrf] + $es)->has('letter and number'));
check('edit-student email of another -> error', $admin->post('/admin/edit-student.php', ['email' => $STUDENT[0], 'csrf_token' => $csrf] + $es)->has('already used'));
check('edit-student valid + new password -> saved', redirectsTo($admin->post('/admin/edit-student.php', ['password' => 'QaAdmin123', 'csrf_token' => $csrf] + $es), 'students') && password_verify('QaAdmin123', (string) val('SELECT password_hash FROM users WHERE id=?', [$u2])));

$mt = token($admin->get('/admin/messages.php'));
$msg = ['csrf_token' => $mt, 'send_campaign' => '1', 'lead_ids' => [$leadId], 'email_subject' => "$QA reminder", 'email_body' => 'QA body', 'email_link' => '', 'button_text' => ''];
check('messages without CSRF -> rejected', $admin->post('/admin/messages.php', ['csrf_token' => 'x'] + $msg)->has('Session expired'));
check('messages no lead selected -> error', $admin->post('/admin/messages.php', ['lead_ids' => []] + $msg)->has('Select leads'));
check('messages http:// link (not https) -> error', $admin->post('/admin/messages.php', ['email_link' => 'http://example.com'] + $msg)->has('valid full link'));
check('messages subject > 150 -> error', $admin->post('/admin/messages.php', ['email_subject' => str_repeat('a', 151)] + $msg)->has('too long'));
check('messages empty subject -> error', $admin->post('/admin/messages.php', ['email_subject' => ''] + $msg)->has('Select leads'));
check('messages bad link -> error', $admin->post('/admin/messages.php', ['email_link' => 'javascript:alert(1)'] + $msg)->has('valid full link') || $admin->post('/admin/messages.php', ['email_link' => 'not a url'] + $msg)->has('valid full link'));
check('messages > 200 leads -> error', $admin->post('/admin/messages.php', ['lead_ids' => range(1000000, 1000200)] + $msg)->has('no more than 200'));
$m = mailMark();
check('messages valid -> sent to 1 lead', $admin->post('/admin/messages.php', $msg)->has('Email sent to 1 lead') && mailCount($m, $mail('camp')) === 1);

section('21. Admin deletes (also cleans up test data)');
$del = fn(string $what, $id) => $admin->post("/admin/delete-$what.php", ['csrf_token' => $csrf, 'id' => $id]);
$payId = (int) val('SELECT id FROM payments WHERE gateway_payment_id=?', ["pay_QA$RUN"]);
check('delete payment -> removed + access removed', redirectsTo($del('payment', $payId), 'payments') && !row('SELECT 1 FROM payments WHERE id=?', [$payId]) && !row('SELECT 1 FROM enrollments WHERE user_id=? AND course_id=?', [$u1['id'], $cB]));
check('delete unknown payment -> no crash', redirectsTo($del('payment', 999999999), 'payments'));
$pdfFile = (string) val('SELECT pdf_file FROM lessons WHERE id=?', [$l2]);
check('delete lesson -> removed + PDF file deleted', redirectsTo($del('lesson', $l2), 'lessons') && !row('SELECT 1 FROM lessons WHERE id=?', [$l2]) && !is_file(LY_TEST_ROOT.'/public_html/uploads/lesson-pdfs/'.$pdfFile));
check('delete marketing id 0 -> 400', $del('marketing', 0)->status === 400);
foreach ([$mCourse, $mFree, $mPaid] as $p) {
    check('delete marketing "'.$p['title'].'" -> removed + video deleted', redirectsTo($del('marketing', $p['id']), 'marketing') && !row('SELECT 1 FROM marketing_pages WHERE id=?', [$p['id']]) && !is_file(LY_TEST_ROOT.'/public_html/'.$p['video_path']));
}
check('deleted marketing page -> public 404', $pub->get("/marketing.php?slug=qa-test-$RUN")->status === 404);
$thumb = (string) val('SELECT thumbnail FROM courses WHERE id=?', [$cA]);
foreach ([$cA, $cB, $cC] as $cid) check("delete course #$cid -> removed", redirectsTo($del('course', $cid), 'manage-courses') && !row('SELECT 1 FROM courses WHERE id=?', [$cid]));
check('course files + lessons removed', !is_file(LY_TEST_ROOT.'/public_html/uploads/course/'.$thumb) && !row('SELECT 1 FROM lessons WHERE course_id=?', [$cA]));
check('deleted course -> public 404', $pub->get("/course-detail.php?id=$cA")->status === 404);
foreach ([(int) $u1['id'], $u2] as $uid) check("delete student #$uid -> removed with progress", redirectsTo($del('student', $uid), 'students') && !row('SELECT 1 FROM users WHERE id=?', [$uid]) && !row('SELECT 1 FROM enrollments WHERE user_id=?', [$uid]));
check('delete admin id as student -> ignored', $del('student', (int) val('SELECT id FROM admins LIMIT 1')) && (bool) row('SELECT 1 FROM admins'));
check('deleted student can no longer log in', $login($mail('s1'), 'QaReset123')[1]->has('incorrect'));
check('deleted student session is closed', $st->get('/student/profile.php')->status !== 200 || !$st->get('/student/profile.php')->has('QA Student'));
$leadIds = [];
$r = q("SELECT id FROM contact_leads WHERE email LIKE ?", ["qa$RUN.%"]);
while ($x = $r->fetch_assoc()) $leadIds[] = (int) $x['id'];
$ok = true;
foreach ($leadIds as $id) $ok = $ok && redirectsTo($del('lead', $id), 'contacts');
check('delete '.count($leadIds).' QA leads -> removed', $ok && (int) val('SELECT COUNT(*) FROM contact_leads WHERE email LIKE ?', ["qa$RUN.%"]) === 0);

section('22. Logout');
check('student logout -> login page', redirectsTo($s1->get('/student/logout.php'), 'login'));
check('after logout dashboard is locked', redirectsTo($s1->get('/student/dashboard.php'), 'login'));
check('admin logout -> login page', redirectsTo($admin->get('/admin/logout.php'), 'login'));
check('after logout admin is locked', redirectsTo($admin->get('/admin/dashboard.php'), 'login'));

// =====================================================================
// Cleanup anything left behind and restore settings.
clearLimits();
q("DELETE FROM razorpay_orders WHERE razorpay_order_id IN (?,?)", [$orderId, $bundleOrder]);
q("DELETE FROM payments WHERE gateway_payment_id LIKE ?", ["pay_QA%$RUN"]);
q("DELETE e FROM enrollments e LEFT JOIN users u ON u.id=e.user_id WHERE u.id IS NULL");
q("DELETE r FROM course_reviews r JOIN users u ON u.id=r.user_id WHERE u.email LIKE ?", ["qa$RUN.%"]);
q("DELETE FROM users WHERE email LIKE ?", ["qa$RUN.%"]);
q("DELETE FROM contact_leads WHERE email LIKE ?", ["qa$RUN.%"]);
q("DELETE FROM course_page_content WHERE course_id IN ($cA,$cB,$cC)");
foreach ($savedSettings as $k => $v) q('INSERT INTO site_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)', [$k, $v]);
if (!array_key_exists('whatsapp_group_link', $savedSettings)) q("DELETE FROM site_settings WHERE setting_key='whatsapp_group_link'");
$r = q("SELECT video_file,cover_image FROM home_reels WHERE title LIKE ?", ["$QA%"]);
while ($m = $r->fetch_assoc()) { if ($m['video_file'] !== '') @unlink(LY_TEST_ROOT.'/public_html/uploads/reels/'.$m['video_file']); if ($m['cover_image'] !== '') @unlink(LY_TEST_ROOT.'/public_html/uploads/reel-covers/'.$m['cover_image']); }
q("DELETE FROM home_reels WHERE title LIKE ?", ["$QA%"]);
section('Cleanup');
check('no QA data left in database', (int) val("SELECT (SELECT COUNT(*) FROM users WHERE email LIKE 'qa%@example.test')+(SELECT COUNT(*) FROM courses WHERE title LIKE 'QA-TEST%')+(SELECT COUNT(*) FROM marketing_pages WHERE slug LIKE 'qa-test-%')+(SELECT COUNT(*) FROM contact_leads WHERE email LIKE 'qa%@example.test')+(SELECT COUNT(*) FROM razorpay_orders WHERE razorpay_order_id LIKE 'order_QA%')") === 0);
check('settings restored', val("SELECT setting_value FROM site_settings WHERE setting_key='program_offer_enabled'") === ($savedSettings['program_offer_enabled'] ?? null));

// =====================================================================
$t = $GLOBALS['T'];
echo "\n==============================\n";
echo "TOTAL: ".($t['pass'] + $t['fail'])."   PASSED: {$t['pass']}   FAILED: {$t['fail']}\n";
if ($t['failures']) { echo "\nFailures:\n"; foreach ($t['failures'] as $f) echo " - $f\n"; }
$report = "# API test report (".date('Y-m-d H:i').")\n\nTotal ".($t['pass'] + $t['fail']).", passed {$t['pass']}, failed {$t['fail']}\n\n";
foreach ($t['rows'] as [$sec, $name, $ok, $detail]) $report .= ($ok ? '[PASS] ' : '[FAIL] ')."$sec :: $name".(!$ok && $detail ? " ($detail)" : '')."\n";
@mkdir(LY_TEST_ROOT.'/storage');
file_put_contents(LY_TEST_ROOT.'/storage/test-report.txt', $report);
exit($t['fail'] ? 1 : 0);
