<?php
// New public layout ("Joyful Indian Warmth"). Expects optional $pageTitle, $pageDescription, $noindex.
$publicFormToken = ly_public_form_token();
$currentFile = basename((string)($_SERVER['PHP_SELF'] ?? 'index.php'));
$pageDescription = $pageDescription ?? 'Laughter Yogi offers joyful laughter yoga, breathwork, live workshops and guided wellness programs.';
$fullTitle = (isset($pageTitle) ? $pageTitle.' | ' : '').'Laughter Yogi';
$whatsapp = 'https://wa.me/919909925133';
$nav = ['index.php' => 'Home', 'about.php' => 'Our Story', 'course.php' => 'Programs', 'blog.php' => 'Journal', 'contact.php' => 'Contact'];
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= ly_e($fullTitle) ?></title>
<meta name="description" content="<?= ly_e($pageDescription) ?>">
<?php if (!empty($noindex)): ?><meta name="robots" content="noindex,nofollow"><?php endif; ?>
<meta name="theme-color" content="#fff8ec">
<link rel="icon" type="image/png" href="images/Logo.png">
<meta property="og:title" content="<?= ly_e($fullTitle) ?>">
<meta property="og:description" content="<?= ly_e($pageDescription) ?>">
<meta property="og:image" content="https://laughteryogi.in/images/Logo.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Mukta:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/joy.css">
</head>
<body>
<a class="visually-hidden" href="#main">Skip to content</a>

<div class="topbar">
  <span>✨ <strong>Free</strong> live laughter class every <strong>Sunday, 8 AM IST</strong></span>
  <button type="button" data-open-camp>Reserve your seat</button>
</div>

<header class="site-header" id="siteHeader">
  <div class="shell nav">
    <a class="brand" href="index.php"><img src="images/Logo.png" alt="" width="50" height="50"><span>Laughter Yogi<small>Laugh · Breathe · Belong</small></span></a>
    <nav class="nav-links" id="navLinks" aria-label="Main">
      <?php foreach ($nav as $file => $label): ?><a class="<?= $currentFile === $file ? 'active' : '' ?>" href="<?= $file ?>"><?= $label ?></a><?php endforeach; ?>
      <a href="student/login.php">Student login</a>
    </nav>
    <div class="nav-actions">
      <a class="nav-login" href="student/login.php">Student login</a>
      <button class="btn btn-primary" type="button" data-open-camp>Join free class</button>
      <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="navLinks" aria-label="Open menu"><span></span><span></span><span></span></button>
    </div>
  </div>
</header>

<main id="main">
