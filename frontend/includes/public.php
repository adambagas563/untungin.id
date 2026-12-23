<?php defined('UNTUNGIN_APP') || exit; ?>
<?php
function public_nav(string $active = ''): void { $in = is_logged_in(); ?>
<header class="pub-nav"><div class="container">
  <a href="index.php" aria-label="Untungin.id">
    <img class="logo-dark-hide" src="assets/images/logo.svg" alt="Untungin.id">
    <img class="logo-dark-show" src="assets/images/logo-light.svg" alt="Untungin.id">
  </a>
  <nav class="pub-links" aria-label="Navigasi situs">
    <a href="index.php" class="<?= $active === 'beranda' ? 'active' : '' ?>">Beranda</a><a href="index.php#fitur">Fitur</a><a href="index.php#harga">Harga</a><a href="index.php#artikel">Artikel</a><a href="index.php#tentang">Tentang</a>
  </nav>
  <div class="pub-cta"><?php if ($in): ?><a class="btn btn-primary" href="dashboard.php">Buka dasbor</a><?php else: ?><a class="btn" href="login.php">Login</a><a class="btn btn-primary" href="register.php">Mulai Gratis <?= icon('up-right', 'icon icon-sm') ?></a><?php endif; ?></div>
</div></header>
<?php }
function public_footer(): void { ?>
<footer class="pub-foot"><div class="container">
  <img class="logo-dark-hide" src="assets/images/logo.svg" alt="Untungin.id">
  <img class="logo-dark-show" src="assets/images/logo-light.svg" alt="Untungin.id">
  <nav aria-label="Tautan kaki"><a href="index.php#fitur">Fitur</a><a href="index.php#harga">Harga</a><a href="index.php#artikel">Artikel</a><a href="index.php#tentang">Tentang</a><a href="index.php#bantuan">Bantuan</a></nav>
  <span>© <?= date('Y') ?> Untungin.id</span>
</div></footer>
<?php }
