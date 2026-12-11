<?php
global $ADMIN_TITLE, $ADMIN_ACTIVE, $ADMIN_MENU;
$badges = admin_badges();
$notifTotal = array_sum(array_map(function ($b) { return $b[0]; }, $badges));
$me = admin();
$crumbGroup = '';
foreach ($ADMIN_MENU as $grp) foreach ($grp[1] as $it) if ($it[3] === $ADMIN_ACTIVE) $crumbGroup = $grp[0];
$palette = [];
foreach ($ADMIN_MENU as $grp) foreach ($grp[1] as $it) $palette[] = ['t' => $it[1], 'u' => base_url('admin/' . $it[0]), 'i' => $it[2], 'g' => $grp[0]];
$palette[] = ['t' => 'View website', 'u' => base_url('index.php'), 'i' => 'bi-box-arrow-up-right', 'g' => 'Shortcuts'];
$palette[] = ['t' => 'Logout', 'u' => base_url('admin/logout.php'), 'i' => 'bi-box-arrow-right', 'g' => 'Shortcuts'];
$p = setting('color_primary', theme('primary', '#4f46e5'));
if (!preg_match('/^#[0-9a-fA-F]{6}$/', $p)) $p = '#4f46e5';
?><!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= e($ADMIN_TITLE) ?> · Admin · <?= e(setting('short_name', setting('name'))) ?></title>
<script>try{var t=localStorage.getItem('adm-theme');if(t)document.documentElement.setAttribute('data-bs-theme',t);if(localStorage.getItem('adm-collapsed')==='1')document.documentElement.classList.add('side-collapsed');}catch(e){}</script>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= base_url('admin/assets/admin.css') . '?v=' . @filemtime(__DIR__ . '/assets/admin.css') ?>" rel="stylesheet">
<style>:root{--p:<?= e($p) ?>}</style>
</head>
<body>
<aside class="sidebar" id="sidebar">
  <div class="side-top">
    <a class="side-brand" href="<?= base_url('admin/index.php') ?>"><span class="sb-mark"><?= e(initials(setting('short_name', setting('name')))) ?></span><span class="sb-text"><strong><?= e(setting('short_name', setting('name'))) ?></strong><small>Admin Console</small></span></a>
    <button class="side-collapse" type="button" title="Collapse sidebar" aria-label="Collapse sidebar" onclick="admToggleCollapse()"><i class="bi bi-chevron-double-left"></i></button>
  </div>
  <button class="side-search" type="button" onclick="admPalette(true)"><i class="bi bi-search"></i><span>Quick jump…</span><kbd>⌘K</kbd></button>
  <nav class="side-nav">
    <?php foreach ($ADMIN_MENU as $grp): ?>
      <div class="side-group"><span><?= e($grp[0]) ?></span></div>
      <?php foreach ($grp[1] as $it): $b = isset($badges[$it[3]]) ? $badges[$it[3]][0] : 0; ?>
        <a href="<?= base_url('admin/' . $it[0]) ?>" class="<?= $ADMIN_ACTIVE === $it[3] ? 'active' : '' ?>" data-tip="<?= e($it[1]) ?>"><span class="ni"><i class="bi <?= $it[2] ?>"></i></span><span class="nt"><?= e($it[1]) ?></span><?php if ($b): ?><b class="cnt"><?= $b ?></b><?php endif; ?></a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>
  <div class="side-user">
    <span class="su-av"><?= e(initials($me['name'])) ?></span>
    <span class="su-text"><strong><?= e($me['name']) ?></strong><small><?= e(ucfirst($me['role'])) ?></small></span>
    <a href="<?= base_url('admin/logout.php') ?>" class="su-out" title="Logout"><i class="bi bi-box-arrow-right"></i></a>
  </div>
</aside>
<div class="main">
  <header class="topbar">
    <button class="tb-btn d-lg-none" onclick="document.body.classList.toggle('side-open')" aria-label="Menu"><i class="bi bi-list"></i></button>
    <div class="tb-title">
      <div class="crumbs"><a href="<?= base_url('admin/index.php') ?>">Admin</a><?php if ($crumbGroup && $crumbGroup !== 'Overview'): ?><i class="bi bi-chevron-right"></i><span><?= e($crumbGroup) ?></span><?php endif; ?></div>
      <h1><?= e($ADMIN_TITLE) ?></h1>
    </div>
    <div class="tb-actions">
      <button class="tb-btn d-none d-md-inline-flex" onclick="admPalette(true)" title="Quick jump (Ctrl/⌘ K)"><i class="bi bi-command"></i></button>
      <button class="tb-btn" onclick="admToggleTheme()" title="Toggle dark mode"><i class="bi bi-moon-stars theme-dark-ic"></i><i class="bi bi-sun theme-light-ic"></i></button>
      <div class="dropdown">
        <button class="tb-btn position-relative" data-bs-toggle="dropdown" aria-label="Notifications"><i class="bi bi-bell"></i><?php if ($notifTotal): ?><span class="tb-dot"><?= $notifTotal > 99 ? '99+' : $notifTotal ?></span><?php endif; ?></button>
        <div class="dropdown-menu dropdown-menu-end notif-menu">
          <div class="nm-head">Notifications</div>
          <?php $anyN = false; foreach ($badges as $k => $b): if (!$b[0]) continue; $anyN = true; ?>
          <a class="nm-item" href="<?= base_url('admin/' . $b[2]) ?>"><span class="nm-ic"><i class="bi bi-bell-fill"></i></span><span><b><?= $b[0] ?></b> <?= e($b[1]) ?></span></a>
          <?php endforeach; ?>
          <?php if (!$anyN): ?><div class="nm-empty"><i class="bi bi-check2-circle"></i> You're all caught up!</div><?php endif; ?>
        </div>
      </div>
      <a class="tb-site d-none d-sm-inline-flex" href="<?= base_url('index.php') ?>" target="_blank"><i class="bi bi-box-arrow-up-right"></i><span>View site</span></a>
      <div class="dropdown">
        <button class="tb-user" data-bs-toggle="dropdown"><span class="su-av sm"><?= e(initials($me['name'])) ?></span><i class="bi bi-chevron-down small d-none d-md-inline"></i></button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><span class="dropdown-item-text"><strong class="d-block"><?= e($me['name']) ?></strong><small class="text-muted"><?= e($me['email'] ?: ucfirst($me['role'])) ?></small></span></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item" href="<?= base_url('admin/profile.php') ?>"><i class="bi bi-person"></i> My profile</a></li>
          <li><a class="dropdown-item" href="<?= base_url('admin/profile.php') ?>"><i class="bi bi-key"></i> Change password</a></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item text-danger" href="<?= base_url('admin/logout.php') ?>"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
        </ul>
      </div>
    </div>
  </header>
  <div class="content page-in">
    <?php render_flash(); ?>
<script type="application/json" id="admPaletteData"><?= json_encode($palette, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
