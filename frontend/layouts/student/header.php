<?php // Student portal layout. Expects $title and $active ('dashboard', 'courses' or 'profile'). ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> | Laughter Yogi</title>
<meta name="robots" content="noindex">
<meta name="theme-color" content="#f3faf1">
<link rel="icon" type="image/png" href="../images/Logo.png">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Nunito:wght@700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= ly_asset('../assets/css/joy.css') ?>"><link rel="stylesheet" href="<?= ly_asset('css/student.css') ?>"></head><body class="portal">
<aside class="portal-side"><a class="brand" href="dashboard"><img src="../images/Logo.png" alt="Laughter Yogi"><span>Laughter <br>Yogi</span></a>
<p class="portal-label">My learning</p><a class="<?= $active === 'dashboard' ? 'selected' : '' ?>" href="dashboard">🏠 Dashboard</a>
<a class="<?= $active === 'courses' ? 'selected' : '' ?>" href="my-courses">🎬 My courses</a><a class="<?= $active === 'profile' ? 'selected' : '' ?>" href="profile">👤 My profile</a>
<p class="portal-label">Community</p><a href="<?= ly_e(ly_whatsapp_group_link() ?: 'https://wa.me/919909925133') ?>" target="_blank" rel="noopener">💬 WhatsApp group</a><a href="../">🌐 Back to website</a><a href="logout" data-confirm="You will need your email and password to log in again." data-confirm-title="Log out?" data-confirm-ok="Yes, log out" data-confirm-danger="0">↩ Log out</a></aside>
<div class="portal-main"><?php $me = ly_find_student_profile(ly_student_id()); $firstName = trim(explode(' ', trim((string)($me['full_name'] ?? '')))[0]); ?><header class="portal-head"><div><p class="portal-hello">Welcome back<?= $firstName !== '' ? ', '.htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8') : '' ?> 👋</p><h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1></div></header>
