<?php
if (!defined('LY_ADMIN_EMAIL')) define('LY_ADMIN_EMAIL', 'info@laughteryogi.in');
require_once __DIR__.'/smtp-mailer.php';

function ly_email_template(string $title, string $intro, string $content, string $buttonText = '', string $buttonUrl = ''): string {
    $button = $buttonText && $buttonUrl ? '<p style="margin:28px 0 8px"><a href="'.htmlspecialchars($buttonUrl,ENT_QUOTES,'UTF-8').'" style="display:inline-block;background:#ef7431;color:#fff;text-decoration:none;padding:13px 22px;border-radius:999px;font-weight:700">'.htmlspecialchars($buttonText,ENT_QUOTES,'UTF-8').'</a></p>' : '';
    return '<!doctype html><html><body style="margin:0;background:#f7f1e8;font-family:Arial,sans-serif;color:#2d251f"><table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:28px 12px"><tr><td align="center"><table role="presentation" width="600" cellspacing="0" cellpadding="0" style="max-width:600px;background:#fff;border:1px solid #eadbcb;border-radius:22px;overflow:hidden"><tr><td style="height:6px;background:linear-gradient(90deg,#ef7431,#f3b45d,#7fa66c)"></td></tr><tr><td style="padding:36px 34px"><p style="margin:0 0 10px;color:#ef7431;font-size:12px;font-weight:700;letter-spacing:2px;text-transform:uppercase">Laughter Yogi</p><h1 style="margin:0 0 18px;font-family:Georgia,serif;font-size:30px;line-height:1.2;color:#2c211a">'.htmlspecialchars($title,ENT_QUOTES,'UTF-8').'</h1><p style="margin:0 0 18px;font-size:16px;line-height:1.7;color:#70452d">'.htmlspecialchars($intro,ENT_QUOTES,'UTF-8').'</p><div style="font-size:15px;line-height:1.7;color:#51463e">'.$content.'</div>'.$button.'<p style="margin:30px 0 0;padding-top:20px;border-top:1px solid #eee1d2;color:#8a7869;font-size:13px">With joy,<br><strong>Laughter Yogi</strong><br>laughteryogi.in</p></td></tr></table></td></tr></table></body></html>';
}

function ly_send_email(string $to, string $subject, string $html, string $replyTo = LY_ADMIN_EMAIL): bool {
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    return ly_smtp_send($to, $subject, $html, $replyTo);
}

function ly_email_bootstrap(mysqli $db): void {
    static $done = false; if ($done) return; $done = true;
    @mysqli_query($db, "CREATE TABLE IF NOT EXISTS email_event_log(event_key VARCHAR(190) PRIMARY KEY,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
    @mysqli_query($db, "CREATE TABLE IF NOT EXISTS site_visit_daily(day DATE PRIMARY KEY,visits INT UNSIGNED DEFAULT 0,unique_visitors INT UNSIGNED DEFAULT 0,email_sent TINYINT DEFAULT 0)");
    @mysqli_query($db, "CREATE TABLE IF NOT EXISTS site_visit_unique(day DATE NOT NULL,visitor_hash CHAR(64) NOT NULL,PRIMARY KEY(day,visitor_hash))");
    $column = @mysqli_query($db, "SHOW COLUMNS FROM users LIKE 'first_login_at'");
    if (!$column || !mysqli_num_rows($column)) @mysqli_query($db, "ALTER TABLE users ADD COLUMN first_login_at DATETIME NULL AFTER created_at");
}

function ly_email_once(mysqli $db, string $key): bool {
    ly_email_bootstrap($db); $safe = mysqli_real_escape_string($db, substr($key,0,190));
    return (bool)@mysqli_query($db, "INSERT IGNORE INTO email_event_log(event_key) VALUES('$safe')") && mysqli_affected_rows($db) === 1;
}

function ly_track_public_visit(mysqli $db): void {
    ly_email_bootstrap($db);
    $path = basename(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH));
    if (strpos((string)($_SERVER['REQUEST_URI']??''), '/admin/') !== false || strpos((string)($_SERVER['REQUEST_URI']??''), '/student/') !== false) return;
    @mysqli_query($db, "INSERT INTO site_visit_daily(day,visits) VALUES(CURDATE(),1) ON DUPLICATE KEY UPDATE visits=visits+1");
    $identity = ($_SERVER['REMOTE_ADDR']??'').'|'.($_SERVER['HTTP_USER_AGENT']??'');
    $hash = hash('sha256',$identity); $hashSafe = mysqli_real_escape_string($db,$hash);
    @mysqli_query($db, "INSERT IGNORE INTO site_visit_unique(day,visitor_hash) VALUES(CURDATE(),'$hashSafe')");
    if (mysqli_affected_rows($db) === 1) @mysqli_query($db, "UPDATE site_visit_daily SET unique_visitors=unique_visitors+1 WHERE day=CURDATE()");
    $q = @mysqli_query($db, "SELECT day,visits,unique_visitors FROM site_visit_daily WHERE day=CURDATE()-INTERVAL 1 DAY AND email_sent=0 LIMIT 1");
    if ($q && ($row=mysqli_fetch_assoc($q))) {
        $html=ly_email_template('Daily website visit summary','Your Laughter Yogi website activity for '.$row['day'].'.','<p><strong>Total page visits:</strong> '.(int)$row['visits'].'<br><strong>Unique visitors:</strong> '.(int)$row['unique_visitors'].'</p>');
        if (ly_send_email(LY_ADMIN_EMAIL,'Daily website summary - '.$row['day'],$html)) @mysqli_query($db,"UPDATE site_visit_daily SET email_sent=1 WHERE day='".mysqli_real_escape_string($db,$row['day'])."'");
    }
}

function ly_send_registration_emails(mysqli $db, int $uid, string $name, string $email, string $phone = ''): void {
    if (!ly_email_once($db,'registration:'.$uid)) return;
    $welcome=ly_email_template('Welcome to your joyful learning space','Hello '.$name.', your Laughter Yogi account is ready.','<p>You can now open your programs, continue lessons and track your progress from the student dashboard.</p>','Open student dashboard','https://laughteryogi.in/student/dashboard.php');
    ly_send_email($email,'Welcome to Laughter Yogi',$welcome);
    $admin=ly_email_template('A new student has joined',$name.' created a student account.','<p><strong>Email:</strong> '.htmlspecialchars($email).'<br><strong>Phone:</strong> '.htmlspecialchars($phone?:'Not provided').'<br><strong>Student ID:</strong> '.$uid.'</p>','View students','https://laughteryogi.in/admin/students.php');
    ly_send_email(LY_ADMIN_EMAIL,'New student registration - '.$name,$admin,$email);
}

function ly_send_first_login_email(mysqli $db, int $uid, string $name, string $email): void {
    if (!ly_email_once($db,'first-login:'.$uid)) return;
    $student=ly_email_template('Welcome to your student dashboard','Hello '.$name.', your learning space is ready.','<p>You can now open your courses, continue lessons and see your progress whenever you sign in.</p>','View my programs','https://laughteryogi.in/student/my-courses.php');
    ly_send_email($email,'Welcome to your Laughter Yogi dashboard',$student);
    $admin=ly_email_template('Student logged in for the first time',$name.' has opened the student dashboard for the first time.','<p><strong>Email:</strong> '.htmlspecialchars($email).'<br><strong>Time:</strong> '.date('d M Y, h:i A').'</p>','Open admin dashboard','https://laughteryogi.in/admin/dashboard.php');
    ly_send_email(LY_ADMIN_EMAIL,'First student login - '.$name,$admin,$email);
}

function ly_send_purchase_emails(mysqli $db, int $uid, int $courseId, string $paymentId, float $amount): void {
    if (!ly_email_once($db,'purchase:'.$paymentId.':'.$courseId)) return;
    $uq=@mysqli_query($db,"SELECT full_name,email FROM users WHERE id=$uid LIMIT 1"); $cq=@mysqli_query($db,"SELECT title FROM courses WHERE id=$courseId LIMIT 1");
    $user=$uq?mysqli_fetch_assoc($uq):null; $course=$cq?mysqli_fetch_assoc($cq):null; if(!$user)return;
    $title=$course['title']??'Laughter Yogi course'; $price='₹'.number_format($amount,2);
    $student=ly_email_template('Your course access is ready','Thank you, '.$user['full_name'].'. Your payment was successful.','<p><strong>Course:</strong> '.htmlspecialchars($title).'<br><strong>Amount:</strong> '.$price.'<br><strong>Payment ID:</strong> '.htmlspecialchars($paymentId).'</p>','Start learning','https://laughteryogi.in/student/my-courses.php');
    ly_send_email($user['email'],'Course access confirmed - Laughter Yogi',$student);
    $admin=ly_email_template('New course purchase',$user['full_name'].' completed a payment.','<p><strong>Course:</strong> '.htmlspecialchars($title).'<br><strong>Amount:</strong> '.$price.'<br><strong>Email:</strong> '.htmlspecialchars($user['email']).'<br><strong>Payment ID:</strong> '.htmlspecialchars($paymentId).'</p>','View payments','https://laughteryogi.in/admin/payments.php');
    ly_send_email(LY_ADMIN_EMAIL,'New payment - '.$title,$admin,$user['email']);
}

function ly_send_bundle_purchase_emails(mysqli $db, int $uid, array $courseIds, string $paymentId, float $amount): void {
    if (!ly_email_once($db,'bundle-purchase:'.$paymentId)) return;
    $uq=@mysqli_query($db,"SELECT full_name,email FROM users WHERE id=".(int)$uid." LIMIT 1");$user=$uq?mysqli_fetch_assoc($uq):null;if(!$user)return;
    $ids=array_values(array_unique(array_filter(array_map('intval',$courseIds))));$titles=array();if($ids){$cq=@mysqli_query($db,'SELECT title FROM courses WHERE id IN ('.implode(',',$ids).') ORDER BY title');if($cq)while($course=mysqli_fetch_assoc($cq))$titles[]=$course['title'];}
    $courseList='<ul>';foreach($titles as $courseTitle)$courseList.='<li>'.htmlspecialchars($courseTitle).'</li>';$courseList.='</ul>';$price='₹'.number_format($amount,2);
    $student=ly_email_template('Your 3-course bundle is unlocked','Thank you, '.$user['full_name'].'. Your payment was successful.','<p>All three courses are now available in your student dashboard.</p>'.$courseList.'<p><strong>Bundle amount:</strong> '.$price.'<br><strong>Payment ID:</strong> '.htmlspecialchars($paymentId).'</p>','Open my programs','https://laughteryogi.in/student/my-courses.php');
    ly_send_email($user['email'],'3-course bundle access confirmed - Laughter Yogi',$student);
    $admin=ly_email_template('New 3-course bundle purchase',$user['full_name'].' completed the program-video bundle payment.',$courseList.'<p><strong>Amount:</strong> '.$price.'<br><strong>Email:</strong> '.htmlspecialchars($user['email']).'<br><strong>Payment ID:</strong> '.htmlspecialchars($paymentId).'</p>','View payments','https://laughteryogi.in/admin/payments.php');
    ly_send_email(LY_ADMIN_EMAIL,'New 3-course bundle payment',$admin,$user['email']);
}

function ly_send_marketing_purchase_emails(mysqli $db, int $uid, int $marketingId, string $paymentId, float $amount): void {
    if (!ly_email_once($db,'marketing-purchase:'.$paymentId)) return;
    $uq=@mysqli_query($db,"SELECT full_name,email FROM users WHERE id=".(int)$uid." LIMIT 1");
    @mysqli_query($db,"ALTER TABLE marketing_pages ADD COLUMN session_starts_at DATETIME NULL");
    @mysqli_query($db,"ALTER TABLE marketing_pages ADD COLUMN join_url VARCHAR(500) NULL");
    $mq=@mysqli_query($db,"SELECT title,page_type,session_starts_at,join_url FROM marketing_pages WHERE id=".(int)$marketingId." LIMIT 1");
    $user=$uq?mysqli_fetch_assoc($uq):null; $page=$mq?mysqli_fetch_assoc($mq):null;
    if(!$user)return;
    $title=$page['title']??'Laughter Yogi session'; $price='₹'.number_format($amount,2);
    $when=!empty($page['session_starts_at'])?date('d M Y, h:i A',strtotime($page['session_starts_at'])).' IST':'To be announced';
    $join=(!empty($page['join_url'])&&filter_var($page['join_url'],FILTER_VALIDATE_URL))?$page['join_url']:'';
    $details='<p><strong>Program:</strong> '.htmlspecialchars($title).'<br><strong>Session:</strong> '.htmlspecialchars($when).'<br><strong>Amount:</strong> '.$price.'<br><strong>Payment ID:</strong> '.htmlspecialchars($paymentId).'</p>'.($join?'<p>Please keep this private joining link safe. It is only for confirmed participants.</p>':'<p>Our team will share the joining details with you.</p>');
    $student=ly_email_template('Your booking is confirmed','Thank you, '.$user['full_name'].'. Your payment was successful.',$details,$join?'Join live session':'Visit Laughter Yogi',$join?:'https://laughteryogi.in');
    ly_send_email($user['email'],'Booking confirmed - Laughter Yogi',$student);
    $admin=ly_email_template('New live-session payment',$user['full_name'].' completed a payment.','<p><strong>Program:</strong> '.htmlspecialchars($title).'<br><strong>Session:</strong> '.htmlspecialchars($when).'<br><strong>Amount:</strong> '.$price.'<br><strong>Email:</strong> '.htmlspecialchars($user['email']).'<br><strong>Payment ID:</strong> '.htmlspecialchars($paymentId).'</p>','View payments','https://laughteryogi.in/admin/payments');
    ly_send_email(LY_ADMIN_EMAIL,'New booking payment - '.$title,$admin,$user['email']);
}
