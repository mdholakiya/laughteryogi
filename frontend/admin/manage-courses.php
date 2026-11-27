
<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Courses</title>

<link rel="stylesheet" href="<?= ly_asset('css/admin.css') ?>">

</head>

<body>

<?php ly_partial('layouts/admin/sidebar'); ?>

<div class="main">

<header class="topbar"><div><span class="eyebrow">Courses</span><h1>All courses</h1></div><a class="btn btn-primary" href="add-course">+ Add new course</a></header>

<div class="content">

<div class="table-box scroll-box">


<table>

<thead>

<tr>

<th>#</th>

<th>Thumbnail</th>

<th>Title</th>

<th>Price</th>

<th>Status</th>

<th>Created</th>

<th>Action</th>

</tr>

</thead>

<tbody>

<?php $serial = 0; foreach($courses as $row){ $serial++; ?>

<tr>

<td class="num"><?= $serial; ?></td>

<td>

<img src="../course-image?file=<?= urlencode((string)($row['thumbnail'] ?? '')) ?>" onerror="this.onerror=null;this.src='../images/dip.jpeg'" width="80">

</td>

<td><?= htmlspecialchars($row['title']); ?></td>

<td>₹<?= number_format((float)($row['price_inr'] ?? 0), 2) ?></td>

<td><?= $row['status']; ?></td>

<td><?= $row['created_at']; ?></td>

<td>

<a href="edit-course?id=<?= $row['id']; ?>" class="btn btn-blue">
    ✏️ Edit
</a>

<a href="course-page?id=<?= $row['id']; ?>" class="btn btn-blue">
    Page content
</a>

<form method="post" action="delete-course" style="display:inline"
data-confirm="This course, its lessons, student access, payments, marketing pages and uploaded files will be deleted permanently." data-confirm-title="Delete course?" data-confirm-ok="Yes, delete">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>">
<input type="hidden" name="id" value="<?= (int) $row['id']; ?>">
<button type="submit" class="btn btn-red">🗑 Delete</button>
</form>

</td>

</tr>

<?php } ?>

</tbody>

</table>

</div>

</div>

</div>

</body>

</html>
