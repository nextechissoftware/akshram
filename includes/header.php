<?php
$__t = (isset($PAGE['title']) && $PAGE['key'] !== 'home' ? $PAGE['title'] . ' | ' : '') . setting('name') . ($PAGE['key'] === 'home' ? ' — ' . setting('tagline') : '');
$__d = isset($PAGE['desc']) ? $PAGE['desc'] : setting('about_short');
?><!DOCTYPE html>
<html lang="en" data-theme="light" data-bs-theme="light">
<head><script>try{var t=localStorage.getItem("hef-theme")||"light";document.documentElement.setAttribute("data-theme",t);document.documentElement.setAttribute("data-bs-theme",t);}catch(e){}</script>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($__t) ?></title>
<meta name="description" content="<?= e(excerpt($__d, 160)) ?>">
<meta name="theme-color" content="#fbfaf7">
<meta property="og:title" content="<?= e($__t) ?>"><meta property="og:description" content="<?= e(excerpt($__d, 160)) ?>"><meta property="og:type" content="website"><meta property="og:site_name" content="<?= e(setting('name')) ?>">
<link rel="icon" type="image/png" href="<?= asset('img/favicon.png') ?>"><link rel="apple-touch-icon" href="<?= asset('img/logo-badge.png') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Instrument+Serif:ital@0;1&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/swiper@11.1.4/swiper-bundle.min.css" rel="stylesheet">
<?php $cp = setting('color_primary'); $ca = setting('color_accent'); ?>
<link href="<?= asset('css/site.css') . '?v=' . filemtime(ROOT . '/assets/css/site.css') ?>" rel="stylesheet">
<script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@type' => 'ProfessionalService', 'name' => setting('name'), 'founder' => ['@type' => 'Person', 'name' => setting('founder_name')], 'description' => setting('about_short'), 'telephone' => setting('phone'), 'email' => setting('email'), 'address' => ['@type' => 'PostalAddress', 'streetAddress' => setting('address'), 'addressLocality' => setting('city'), 'addressRegion' => setting('state'), 'postalCode' => setting('pincode'), 'addressCountry' => 'IN']], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
<?php if (preg_match('/^#[0-9a-f]{6}$/i', $cp) || preg_match('/^#[0-9a-f]{6}$/i', $ca)): ?><style>:root{<?= preg_match('/^#[0-9a-f]{6}$/i', $cp) ? '--green:' . $cp . ';--green-2:' . $cp . ';' : '' ?><?= preg_match('/^#[0-9a-f]{6}$/i', $ca) ? '--gold:' . $ca . ';--gold-2:' . $ca . ';' : '' ?>}</style><?php endif; ?>
</head>
<body class="page-<?= e($PAGE['key']) ?>">
<header class="site-header" id="top">
  <div class="container">
    <nav class="nav-shell">
      <a class="brand" href="<?= base_url('index.php') ?>">
        <?php if (setting('logo')): ?><img src="<?= e(img_url(setting('logo'))) ?>" alt="<?= e(setting('name')) ?>" class="brand-logo"><?php else: ?><img class="brand-mark brand-img" src="<?= asset('img/logo-badge.png') ?>" alt="" width="42" height="42"><?php endif; ?>
        <span class="brand-text"><strong><?= e(setting('short_name')) ?></strong><small><?= e(setting('tagline')) ?></small></span>
      </a>
      <ul class="nav-links" id="navLinks">
        <?php foreach (nav_links() as $n): ?><li><a class="<?= cur($n[2]) ?>" href="<?= e(base_url($n[0])) ?>"><?= e($n[1]) ?></a></li><?php endforeach; ?>
      </ul>
      <div class="nav-cta">
        <a href="<?= e(phone_link(setting('phone'))) ?>" class="nav-phone"><i class="bi bi-telephone"></i><span><?= e(setting('phone')) ?></span></a>
        <a href="<?= base_url('contact.php#consult') ?>" class="btn-x btn-gold magnetic"><span>Free Consultation</span><i class="bi bi-arrow-up-right"></i></a>
        <button class="theme-toggle" type="button" aria-label="Switch light / dark mode" title="Light / dark mode"><i class="bi bi-moon-stars"></i><i class="bi bi-sun"></i></button>
        <button class="burger" aria-label="Menu" onclick="document.body.classList.toggle('menu-open')"><i></i><i></i></button>
      </div>
    </nav>
  </div>
</header>
<div class="mobile-menu">
  <?php foreach (nav_links() as $i => $n): ?><a href="<?= e(base_url($n[0])) ?>" style="--i:<?= $i ?>" onclick="document.body.classList.remove('menu-open')"><?= e($n[1]) ?></a><?php endforeach; ?>
  <a href="<?= base_url('contact.php#consult') ?>" class="btn-x btn-gold mt-3" style="--i:7">Free Consultation</a>
</div>
<main id="main">
