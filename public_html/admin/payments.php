<?php
session_start();
if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; }
require '../config.php';
mysqli_report(MYSQLI_REPORT_OFF);
if(empty($_SESSION['admin_csrf']))$_SESSION['admin_csrf']=bin2hex(random_bytes(32));
$csrf=$_SESSION['admin_csrf'];
@mysqli_query($conn, "ALTER TABLE payments ADD COLUMN marketing_page_id INT NULL AFTER course_id");
@mysqli_query($conn, "ALTER TABLE payments ADD COLUMN purchase_type VARCHAR(20) NOT NULL DEFAULT 'course' AFTER marketing_page_id");
@mysqli_query($conn, "ALTER TABLE payments ADD COLUMN snapshot_title VARCHAR(190) NULL AFTER purchase_type");
@mysqli_query($conn, "UPDATE payments p LEFT JOIN marketing_pages m ON m.id=p.marketing_page_id LEFT JOIN courses c ON c.id=p.course_id SET p.snapshot_title=COALESCE(m.title,c.title,p.snapshot_title),p.purchase_type=COALESCE(m.page_type,p.purchase_type,'course') WHERE p.snapshot_title IS NULL OR p.snapshot_title=''");
$payments = @mysqli_query($conn, "SELECT p.*,u.full_name,u.email,c.title course_title,m.title marketing_title,m.page_type,m.offer_price,m.offer_minutes FROM payments p LEFT JOIN users u ON u.id=p.user_id LEFT JOIN courses c ON c.id=p.course_id LEFT JOIN marketing_pages m ON m.id=p.marketing_page_id ORDER BY p.id DESC");
?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Payments</title><link rel="stylesheet" href="css/admin.css"><style>
.badge{display:inline-block;padding:5px 9px;border-radius:999px;background:#fff0e2;color:#b75b27;font-size:12px}.offer{color:#bd3f25;font-weight:700}.paytable{min-width:900px}.table-box{overflow:auto}
</style></head><body>
<?php include 'sidebar.php'; ?>
<main class="main"><header class="topbar"><div><span class="eyebrow">Sales</span><h1>Payment history</h1></div></header>
<section class="content"><div class="table-box"><table class="paytable"><thead><tr><th>Student</th><th>Type</th><th>Payment source</th><th>Course/Session</th><th>Amount</th><th>Offer</th><th>Status</th><th>Payment ID</th><th>Date</th><th>Action</th></tr></thead><tbody>
<?php if ($payments): while ($p=mysqli_fetch_assoc($payments)): $live=(($p['page_type']??$p['purchase_type']??'course')==='live'); $offer=!empty($p['offer_price']) && (float)$p['amount'] <= (float)$p['offer_price']; ?>
<tr><td><?=htmlspecialchars($p['full_name']??'')?> <small><?=htmlspecialchars($p['email']??'')?></small></td><td><span class="badge"><?=$live?'Live session':'Course'?></span></td><td><span class="badge"><?=!empty($p['marketing_page_id'])?'Marketing page':'Programs / course page'?></span></td><td><?=htmlspecialchars($p['marketing_title']??$p['course_title']??$p['snapshot_title']??'Program')?></td><td>&#8377;<?=number_format((float)$p['amount'],2)?></td><td><?=$offer?'<span class="offer">Offer price</span>':'Normal price'?></td><td><?=htmlspecialchars($p['status']??'')?></td><td><?=htmlspecialchars($p['gateway_payment_id']??'')?></td><td><?=htmlspecialchars($p['created_at']??'')?></td><td><form method="post" action="delete-payment.php" onsubmit="return confirm('Delete this payment record and connected course access?')"><input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf)?>"><input type="hidden" name="id" value="<?=(int)$p['id']?>"><button class="btn btn-red" type="submit">Delete</button></form></td></tr>
<?php endwhile; endif; ?></tbody></table></div></section></main></body></html>
