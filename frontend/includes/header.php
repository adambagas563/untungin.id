<?php defined('UNTUNGIN_APP') || exit; ?>
<?php
/** Variabel: $page_title, $active, $layout ('app'|'auth'|'simple'|'public'), $use_charts (bool), $body_class */
$layout = $layout ?? 'app';
$use_charts = $use_charts ?? false;
$biz = current_business();
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e(($page_title ?? 'Untungin.id') . ($layout === 'public' && ($page_title ?? '') === 'Untungin.id' ? '' : ' · Untungin.id')) ?></title>
<meta name="description" content="Untungin.id membantu UMKM mencatat transaksi, menghitung laba, memantau stok, dan meninjau saran usaha.">
<link rel="icon" type="image/png" href="assets/images/favicon.png">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/app.css">
<!-- Cegah flash tema: apply sebelum render -->
<script>try{var t=localStorage.getItem('theme');if(t)document.documentElement.setAttribute('data-theme',t);else if(window.matchMedia('(prefers-color-scheme:dark)').matches)document.documentElement.setAttribute('data-theme','dark');}catch(e){}</script>
</head>
<body class="<?= e($body_class ?? '') ?>" data-layout="<?= e($layout) ?>">
<?php if ($layout === 'public' || $layout === 'auth'): ?>
<script>
/* Halaman publik dan auth selalu light */
document.documentElement.removeAttribute('data-theme');
</script>
<?php endif; ?>
<?php if ($layout === 'app'): ?>
<div class="app">
  <?php include __DIR__ . '/sidebar.php'; ?>
  <div class="drawer-backdrop" data-drawer-close></div>
  <div>
    <?php include __DIR__ . '/navbar.php'; ?>
    <main class="main" id="konten">
<?php endif; ?>
