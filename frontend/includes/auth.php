<?php defined('UNTUNGIN_APP') || exit; ?>
<?php
function auth_open(): void { ?>
<div class="auth">
  <aside class="auth-side">
    <div class="logo">
      <a href="index.php"><img src="assets/images/logo-light.svg" alt="Untungin.id"></a>
    </div>
    <div class="mid">
      <div class="eyebrow">Untuk UMKM Indonesia</div>
      <h1>Kelola usaha, ketahui untung.</h1>
      <p>Dari transaksi pertama hingga laporan bulanan — semua dalam satu tempat.</p>
      <ul class="auth-features">
        <li>Catat pemasukan dan pengeluaran</li>
        <li>Hitung laba dan pantau stok</li>
        <li>Saran cerdas dari data usaha</li>
      </ul>
      <div class="auth-stats">
        <div class="auth-stat"><b>100%</b><span>Gratis selamanya</span></div>
        <div class="auth-stat"><b>5 mnt</b><span>Waktu setup awal</span></div>
      </div>
    </div>
    <small>© <?= date('Y') ?> Untungin.id · Untuk UMKM Indonesia</small>
  </aside>
  <main class="auth-main" id="konten">
    <div class="auth-card">
      <div class="mini-logo"><a href="index.php"><img src="assets/images/logo.svg" alt="Untungin.id"></a></div>
<?php }

function auth_close(): void { echo '</div></main></div>'; }

function pass_field(string $id, string $name, string $label, string $placeholder, array $errors = [], string $auto = 'current-password'): void { ?>
    <div class="field">
      <label for="<?= e($id) ?>"><?= e($label) ?></label>
      <div class="pass-wrap">
        <input class="input<?= inv($errors, $name) ?>" type="password" id="<?= e($id) ?>" name="<?= e($name) ?>"
          placeholder="<?= e($placeholder) ?>" autocomplete="<?= e($auto) ?>" required>
        <button type="button" class="toggle" data-toggle-pass="<?= e($id) ?>" aria-pressed="false">Tampilkan</button>
      </div>
      <?= fe($errors, $name) ?>
    </div>
<?php }

function simple_open(string $label): void { ?>
<header class="simple-top">
  <a href="dashboard.php"><img src="assets/images/logo.svg" alt="Untungin.id"></a>
  <span><?= e($label) ?></span>
</header>
<main class="simple-main" id="konten"><div class="card form-card">
<?php }

function simple_close(): void { echo '</div></main>'; }
