<?php // Student portal layout. Expects $title and $active ('dashboard', 'courses' or 'profile'). ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> | Laughter Yogi</title>
<meta name="robots" content="noindex">
<meta name="theme-color" content="#1d2a1e">
<link rel="icon" type="image/png" href="../images/Logo.png">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= ly_asset('../assets/css/joy.css') ?>"><link rel="stylesheet" href="<?= ly_asset('css/student.css') ?>"></head><body class="portal">
<aside class="portal-side"><a class="brand" href="dashboard"><img src="../images/Logo.png" alt="Laughter Yogi"><span>Laughter<br>Yogi</span></a>
<p class="portal-label">My learning</p><a class="<?= $active === 'dashboard' ? 'selected' : '' ?>" href="dashboard">🏠 Overview</a>
<a class="<?= $active === 'courses' ? 'selected' : '' ?>" href="my-courses">🎬 My programs</a><a class="<?= $active === 'profile' ? 'selected' : '' ?>" href="profile">👤 Profile &amp; settings</a>
<p class="portal-label">Community</p><a href="https://wa.me/919909925133" target="_blank" rel="noopener">💬 Join WhatsApp community</a><a href="../">🌐 View website</a><a href="logout">↩ Sign out</a></aside>
<div class="portal-main"><header class="portal-head"><div><p class="eyebrow">Welcome back</p><h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1></div></header>
