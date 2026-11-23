<?php // Login / register / OTP / reset layout. Expects $pageTitle. ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= ly_e($pageTitle) ?> | Laughter Yogi</title>
<meta name="robots" content="noindex">
<meta name="theme-color" content="#fbf9ef">
<link rel="icon" type="image/png" href="../images/Logo.png">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= ly_asset('../assets/css/joy.css') ?>"><link rel="stylesheet" href="<?= ly_asset('css/student.css') ?>"></head>
<body class="auth">
<div class="auth-side" aria-hidden="true"><img src="../images/dip.jpeg" alt=""><p>“Happiness is a practice.”</p></div>
<main class="auth-main"><a class="brand auth-brand" href="../"><img src="../images/Logo.png" alt="" width="46" height="46"><span>Laughter Yogi</span></a>
