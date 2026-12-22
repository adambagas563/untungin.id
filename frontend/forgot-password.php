<?php
require __DIR__ . '/includes/api.php';
guest_only();
if (get('reset') === '1') { unset($_SESSION['reset_email'], $_SESSION['dev_reset_url']); redirect('forgot-password.php'); }
$errors = []; $email = '';
if (is_post()) {
    csrf_verify();
    $email = post('email', (string)($_SESSION['reset_email'] ?? ''));
    $r = api('POST', '/auth/forgot-password', [], ['email' => $email], false);
    if ($r['ok']) {
        session_regenerate_id(true);
        $_SESSION['reset_email'] = $email;
        $_SESSION['dev_reset_url'] = $r['data']['dev_reset_url'] ?? null;
        redirect('forgot-password.php?langkah=2');
    }
    $errors = field_errors($r);
    flash('error', err_message($r));
}
$step2 = get('langkah') === '2' && !empty($_SESSION['reset_email']);
$page_title = $step2 ? 'Periksa email Anda' : 'Lupa kata sandi';
$layout = 'auth';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/auth.php';
auth_open();
?>
    <a class="back" href="login.php"><?= icon('left', 'icon icon-sm') ?> Kembali masuk</a>

<?php if (!$step2): ?>

    <span class="auth-step"><?= icon('sparkle', 'icon icon-sm') ?> Langkah 1 dari 3</span>
    <h1>Lupa kata sandi?</h1>
    <p class="sub">Masukkan email terdaftar dan kami kirimkan tautan untuk membuat kata sandi baru.</p>

    <?php render_flashes(); ?>

    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="field">
        <label for="email">Alamat email</label>
        <input class="input<?= inv($errors, 'email') ?>" type="email" id="email" name="email"
          value="<?= e($email) ?>" placeholder="nama@usaha.id"
          autocomplete="email" required autofocus>
        <?= fe($errors, 'email') ?>
      </div>
      <button class="btn btn-primary" type="submit">Kirim tautan pemulihan</button>
    </form>
    <p class="foot"><a href="login.php">Ingat kata sandi? Masuk</a></p>

<?php else: ?>

    <span class="auth-step"><?= icon('check', 'icon icon-sm') ?> Langkah 2 dari 3</span>
    <h1>Periksa email Anda</h1>
    <p class="sub">Kami mengirim tautan pemulihan ke alamat email terdaftar. Tautan berlaku <strong>60 menit</strong>.</p>

    <?php render_flashes(); ?>

    <!-- Success info box -->
    <div class="auth-success-box">
      <?= icon('check', 'icon') ?>
      <div>
        <strong>Email dikirim ke <?= e($_SESSION['reset_email']) ?></strong>
        <span>Periksa kotak masuk dan folder Spam / Junk.</span>
      </div>
    </div>

    <?php if (safe_http_url($_SESSION['dev_reset_url'] ?? null)): ?>
    <!-- Hanya tampil saat SMTP belum dikonfigurasi (mode dev) -->
    <div class="auth-info-box">
      <strong>🛠 Mode pengembangan — SMTP belum aktif</strong>
      <a href="<?= e($_SESSION['dev_reset_url']) ?>">Klik di sini untuk membuka tautan pemulihan →</a>
    </div>
    <?php endif; ?>

    <form method="post" style="margin-bottom:12px">
      <?= csrf_field() ?>
      <input type="hidden" name="resend" value="1">
      <input type="hidden" name="email" value="<?= e($_SESSION['reset_email']) ?>">
      <button class="btn-secondary" type="submit">Kirim ulang tautan</button>
    </form>
    <p class="foot"><a href="forgot-password.php?reset=1">Gunakan alamat email lain</a></p>

<?php endif; ?>

<?php auth_close(); include __DIR__ . '/includes/footer.php';
