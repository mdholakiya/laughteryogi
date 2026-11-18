<?php
session_start();

if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit;
}

if (empty($_SESSION['admin_csrf'])) {
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['admin_csrf'];

include("../config.php");

$courses = mysqli_query($conn,"SELECT * FROM courses ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Courses</title>

<link rel="stylesheet" href="css/admin.css">

</head>

<body>

<?php include("sidebar.php"); ?>

<div class="main">

<div class="topbar">

<h2>Manage Courses</h2>

<div class="admin-name">
Laughter Yogi Admin
</div>

</div>

<div class="content">

<div class="table-box">

<h2 style="margin-bottom:20px;">All Courses</h2>

<table>

<thead>

<tr>

<th>ID</th>

<th>Thumbnail</th>

<th>Title</th>

<th>Price</th>

<th>Status</th>

<th>Created</th>

<th>Action</th>

</tr>

</thead>

<tbody>

<?php while($row=mysqli_fetch_assoc($courses)){ ?>

<tr>

<td><?= $row['id']; ?></td>

<td>

<img src="../uploads/course/<?= $row['thumbnail']; ?>" width="80">

</td>

<td><?= htmlspecialchars($row['title']); ?></td>

<td>$<?= $row['price']; ?></td>

<td><?= $row['status']; ?></td>

<td><?= $row['created_at']; ?></td>

<td>

<a href="edit-course.php?id=<?= $row['id']; ?>" class="btn btn-blue">
    ✏️ Edit
</a>

<a href="course-page.php?id=<?= $row['id']; ?>" class="btn btn-blue">
    Page content
</a>

<form method="post" action="delete-course.php" style="display:inline"
onsubmit="return confirm('Permanently delete this course, its lessons, access, payments, marketing pages and uploaded files?');">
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
