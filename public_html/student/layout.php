<?php
function student_top($title, $active = 'dashboard') {
    if (function_exists('session_status') && session_status() === PHP_SESSION_NONE) {
        session_start();
    } elseif (!function_exists('session_status')) {
        @session_start();
    }
    if (empty($_SESSION['student'])) {
        header('Location: login.php');
        exit;
    }
    ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> | Laughter Yogi</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/style.css"><link rel="stylesheet" href="css/student.css"></head><body class="portal">
<aside class="portal-side"><a class="brand" href="dashboard.php"><img src="../images/Logo.png" alt="Laughter Yogi"><span>Laughter<br>Yogi</span></a>
<p class="portal-label">My learning</p><a class="<?= $active === 'dashboard' ? 'selected' : '' ?>" href="dashboard.php">Overview</a>
<a class="<?= $active === 'courses' ? 'selected' : '' ?>" href="my-courses.php">My programs</a><a class="<?= $active === 'profile' ? 'selected' : '' ?>" href="profile.php">Profile &amp; settings</a>
<a href="https://wa.me/919909925133" target="_blank" rel="noopener">Join WhatsApp community</a><a href="../index.php">View website</a><a href="logout.php">Sign out</a></aside>
<div class="portal-main"><header class="portal-head"><div><p class="eyebrow">Welcome back</p><h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1></div></header>
<?php
}
function student_bottom() { echo '</div></body></html>'; }
?>
