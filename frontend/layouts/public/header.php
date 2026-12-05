<?php
// Public site layout ("Joyful Indian Warmth").
// Optional: $pageTitle, $pageDescription, $noindex, $pageCss (file in assets/css/pages without .css),
// $ogImage (full URL for social previews), $seoExtra (extra schema.org items for this page).
$publicFormToken = ly_public_form_token();
$currentFile = basename((string)($_SERVER['PHP_SELF'] ?? 'index.php'));
$whatsapp = 'https://wa.me/919909925133';
$nav = ['index.php' => 'Home', 'about.php' => 'Our Story', 'course.php' => 'Programs', 'blog.php' => 'Journal', 'contact.php' => 'Contact'];

// SEO: per-page description, canonical URL and organisation schema.
$seoDescriptions = [
    'index.php' => 'Laughter Yogi by Dip Tarsariya: online laughter yoga (hasya yoga) courses, free Sunday live classes, breathwork and workshops for a happier life.',
    'about.php' => 'Meet Laughter Yogi and discover a joyful, accessible approach to laughter yoga, mindful breathing and everyday wellbeing.',
    'course.php' => 'Explore Laughter Yogi online courses, guided practices and live programs designed to reduce stress and bring more joy into everyday life.',
    'blog.php' => 'Read practical ideas about laughter yoga, breathing, mindfulness, stress relief and building a happier daily routine.',
    'contact.php' => 'Contact Laughter Yogi, join a free live laughter class or enquire about online courses, workshops and corporate wellness sessions.',
    'course-detail.php' => 'Explore this Laughter Yogi premium course, preview the program and get secure access to guided lessons.',
];
$pageDescription = $pageDescription ?? ($seoDescriptions[$currentFile] ?? 'Laughter Yogi offers joyful laughter yoga, breathwork, live workshops and guided wellness programs.');
$canonicalPath = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$canonicalPath = preg_replace('#\.php$#', '', preg_replace('#/index(?:\.php)?$#', '/', $canonicalPath));
$canonicalQuery = '';
if (in_array($currentFile, ['course-detail.php', 'blog-details.php'], true) && !empty($_GET['id'])) $canonicalQuery = '?id='.(int)$_GET['id'];
elseif ($currentFile === 'marketing.php' && !empty($_GET['slug'])) $canonicalQuery = '?slug='.rawurlencode((string)$_GET['slug']);
$canonicalUrl = 'https://laughteryogi.in'.($canonicalPath ?: '/').$canonicalQuery;
$fullTitle = (isset($pageTitle) ? $pageTitle.' | ' : '').'Laughter Yogi';
$seoGraph = [
    '@context' => 'https://schema.org',
    '@graph' => [
        ['@type' => 'WebSite', '@id' => 'https://laughteryogi.in/#website', 'url' => 'https://laughteryogi.in/', 'name' => 'Laughter Yogi', 'alternateName' => 'LaughterYogi'],
        ['@type' => 'Organization', '@id' => 'https://laughteryogi.in/#organization', 'name' => 'Laughter Yogi', 'alternateName' => ['LaughterYogi', 'Laughter Yogi India'], 'description' => 'Online laughter yoga (hasya yoga) courses, live classes and workshops by Dip Tarsariya.', 'url' => 'https://laughteryogi.in/', 'logo' => ['@type' => 'ImageObject', 'url' => 'https://laughteryogi.in/images/Logo.png', 'width' => 1254, 'height' => 1254], 'founder' => ['@id' => 'https://laughteryogi.in/#founder'], 'areaServed' => 'IN', 'contactPoint' => ['@type' => 'ContactPoint', 'telephone' => '+91-99099-25133', 'contactType' => 'customer support'], 'sameAs' => ['https://www.instagram.com/laughter_yogi', 'https://youtube.com/@laughter_yogi', 'https://www.linkedin.com/in/laughter-yogi-045346280']],
        ['@type' => 'Person', '@id' => 'https://laughteryogi.in/#founder', 'name' => 'Dip Tarsariya', 'jobTitle' => 'Founder, Laughter Yogi', 'image' => 'https://laughteryogi.in/images/dip.jpeg', 'url' => 'https://laughteryogi.in/about', 'worksFor' => ['@id' => 'https://laughteryogi.in/#organization']],
    ],
];
foreach ($seoExtra ?? [] as $item) $seoGraph['@graph'][] = $item;
$ogImage = $ogImage ?? 'https://laughteryogi.in/images/Logo.png';
// Logged-in students see "My dashboard" instead of "Student login" (session only read if the visitor already has one).
if (isset($_COOKIE[session_name()])) ly_session_start();
$portalLink = ly_student_id() ? ['student/dashboard', 'My dashboard'] : ['student/login', 'Student login'];
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="google-site-verification" content="ysQ1cXtboiYaOrD9YOGHIkEwIBETgknCQt-ih4YBfJk">
<title><?= ly_e($fullTitle) ?></title>
<meta name="description" content="<?= ly_e($pageDescription) ?>">
<?php if (!empty($noindex)): ?><meta name="robots" content="noindex,nofollow">
<?php endif; ?>
<link rel="canonical" href="<?= ly_e($canonicalUrl) ?>">
<meta name="theme-color" content="#fbf9ef">
<link rel="icon" type="image/png" href="https://laughteryogi.in/images/Logo.png">
<link rel="apple-touch-icon" href="https://laughteryogi.in/images/Logo.png">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Laughter Yogi">
<meta property="og:title" content="<?= ly_e($fullTitle) ?>">
<meta property="og:description" content="<?= ly_e($pageDescription) ?>">
<meta property="og:url" content="<?= ly_e($canonicalUrl) ?>">
<meta property="og:image" content="<?= ly_e($ogImage) ?>">
<meta name="twitter:card" content="summary_large_image">
<script type="application/ld+json"><?= json_encode($seoGraph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= ly_asset('assets/css/joy.css') ?>">
<?php if (!empty($pageCss)): ?><link rel="stylesheet" href="<?= ly_asset('assets/css/pages/'.$pageCss.'.css') ?>">
<?php endif; ?>
</head>
<body class="page-<?= ly_e(basename($currentFile, '.php')) ?>">
<a class="visually-hidden" href="#main">Skip to content</a>

<div class="topbar">
  <span>✨ <strong>Free</strong> live laughter class every <strong>Sunday, 8 AM IST</strong></span>
  <button type="button" data-open-camp>Reserve your seat</button>
</div>

<header class="site-header" id="siteHeader">
  <div class="shell nav">
    <a class="brand" href="./"><img src="images/Logo.png" alt="" width="50" height="50"><span>Laughter Yogi<small>Laugh · Breathe · Belong</small></span></a>
    <nav class="nav-links" id="navLinks" aria-label="Main">
      <?php foreach ($nav as $file => $label): ?><a class="<?= $currentFile === $file ? 'active' : '' ?>" href="<?= $file === 'index.php' ? './' : basename($file, '.php') ?>"><?= $label ?></a><?php endforeach; ?>
      <a class="only-mobile" href="<?= $portalLink[0] ?>"><?= $portalLink[1] ?></a>
    </nav>
    <div class="nav-actions">
      <a class="nav-login" href="<?= $portalLink[0] ?>"><?= $portalLink[1] ?></a>
      <button class="btn btn-primary" type="button" data-open-camp>Join free class</button>
      <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="navLinks" aria-label="Open menu"><span></span><span></span><span></span></button>
    </div>
  </div>
</header>

<main id="main">
