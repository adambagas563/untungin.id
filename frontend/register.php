<?php
require __DIR__ . '/includes/api.php';
guest_only();
$errors = []; $v = ['full_name' => '', 'business_name' => '', 'email' => ''];
if (is_post()) {
    csrf_verify();
    foreach ($v as $k => $_) $v[$k] = post($k);
    $pw = (string)($_POST['password'] ?? '');
    $r = api('POST', '/auth/register', [], $v + ['password' => $pw, 'accept_terms' => isset($_POST['accept_terms'])], false);
    if ($r['ok']) {
        start_session_from($r['data']);
        flash('success', 'Akun berhasil dibuat. Mulai dengan mencatat transaksi pertama Anda.');
        redirect('dashboard.php');
    }
    $errors = field_errors($r);
    flash('error', err_message($r, 'Pendaftaran belum berhasil.'));
}
$page_title = 'Daftar'; $layout = 'auth';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/auth.php';
auth_open();
?>
    <a class="back" href="index.php"><?= icon('left', 'icon icon-sm') ?> Beranda</a>
    <h1>Buat akun gratis</h1>
    <p class="sub">Isi data berikut untuk mulai mencatat keuangan usaha Anda.</p>

    <?php render_flashes(); ?>

    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="field">
        <label for="full_name">Nama lengkap</label>
        <input class="input<?= inv($errors, 'full_name') ?>" id="full_name" name="full_name"
          value="<?= e($v['full_name']) ?>" placeholder="Contoh: Rani Pratama"
          autocomplete="name" required autofocus>
        <?= fe($errors, 'full_name') ?>
      </div>
      <div class="field">
        <label for="business_name">Nama usaha</label>
        <input class="input<?= inv($errors, 'business_name') ?>" id="business_name" name="business_name"
          value="<?= e($v['business_name']) ?>" placeholder="Contoh: Kedai Rasa Nusantara"
          autocomplete="organization" required>
        <?= fe($errors, 'business_name') ?>
      </div>
      <div class="field">
        <label for="email">Email</label>
        <input class="input<?= inv($errors, 'email') ?>" type="email" id="email" name="email"
          value="<?= e($v['email']) ?>" placeholder="nama@usaha.id"
          autocomplete="email" required>
        <?= fe($errors, 'email') ?>
      </div>
      <?php pass_field('password', 'password', 'Kata sandi', 'Min. 8 karakter, huruf + angka', $errors, 'new-password'); ?>
      <label class="auth-check">
        <input type="checkbox" name="accept_terms" value="1" <?= isset($_POST['accept_terms']) ? 'checked' : '' ?>>
        <span>Saya setuju dengan <a href="legal.php?page=syarat" target="_blank" rel="noopener">Syarat Penggunaan</a> dan <a href="legal.php?page=privasi" target="_blank" rel="noopener">Kebijakan Privasi</a>.</span>
      </label>
      <?= fe($errors, 'accept_terms') ?>
      <button class="btn btn-primary" type="submit">Buat akun gratis</button>
    </form>

    <div class="auth-divider">atau</div>
    <p class="foot">Sudah punya akun? <a href="login.php">Masuk</a></p>

<?php auth_close(); include __DIR__ . '/includes/footer.php';
