<?php
require __DIR__ . '/includes/api.php';
guest_only();
$errors = []; $email = '';
if (is_post()) {
    csrf_verify();
    $email = post('email');
    $r = api('POST', '/auth/login', [], ['email' => $email, 'password' => (string)($_POST['password'] ?? '')], false);
    if ($r['ok']) { start_session_from($r['data']); redirect('dashboard.php'); }
    $errors = field_errors($r);
    flash('error', err_message($r, 'Email atau kata sandi salah.'));
}
$page_title = 'Masuk'; $layout = 'auth';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/auth.php';
auth_open();
?>
    <a class="back" href="index.php"><?= icon('left', 'icon icon-sm') ?> Beranda</a>
    <h1>Selamat datang</h1>
    <p class="sub">Masuk untuk membuka dasbor usaha Anda.</p>

    <?php render_flashes(); ?>

    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="field">
        <label for="email">Email</label>
        <input class="input<?= inv($errors, 'email') ?>" type="email" id="email" name="email"
          value="<?= e($email) ?>" placeholder="nama@usaha.id" autocomplete="email" required autofocus>
        <?= fe($errors, 'email') ?>
      </div>
      <?php pass_field('password', 'password', 'Kata sandi', 'Masukkan kata sandi', $errors); ?>
      <div class="auth-forgot"><a href="forgot-password.php">Lupa kata sandi?</a></div>
      <button class="btn btn-primary" type="submit">Masuk ke akun</button>
    </form>

    <div class="auth-divider">atau</div>
    <p class="foot">Belum punya akun? <a href="register.php">Daftar gratis</a></p>

<?php auth_close(); include __DIR__ . '/includes/footer.php';
