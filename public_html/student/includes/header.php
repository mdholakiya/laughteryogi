<?php
if(session_status()==PHP_SESSION_NONE){
    session_start();
}

include("../config.php");

if(!isset($_SESSION['student'])){
    header("Location: login.php");
    exit;
}

$id = $_SESSION['student'];

$result = mysqli_query($conn,"SELECT * FROM students WHERE id='$id'");
$student = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Student Dashboard</title>

<link rel="stylesheet" href="css/student.css">

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

</head>

<body>

<header class="header">

<div class="container">

<div class="navbar">

<a href="dashboard.php" class="logo">
<img src="../images/Logo.png" alt="Laughter Yogi">
</a>

<nav class="menu">

<a href="../index.php">Home</a>

<a href="../course.php">Courses</a>

<a href="dashboard.php">My Learning</a>

<a href="profile.php">
👤 <?php echo htmlspecialchars($student['full_name']); ?>
</a>

<a href="logout.php" class="logout">
Logout
</a>

</nav>

</div>

</div>

</header>