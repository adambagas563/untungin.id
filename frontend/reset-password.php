<?php
require __DIR__ . '/includes/api.php';
guest_only();
$token = get('token', post('token'));
$valid = false; $errors = [];
if ($token !== '') {
    $c = api('GET', '/auth/reset-password/check', ['token' => $token], null, false);
    $valid = $c['ok'] && !empty($c['data']['valid']);
}
if ($valid && is_post()) {
    csrf_verify();
    $pw  = (string)($_POST['password'] ?? '');
    $pw2 = (string)($_POST['password_confirm'] ?? '');
    if ($pw !== $pw2) {
        $errors['password_confirm'] = 'Konfirmasi kata sandi tidak sama.';
    } else {
        $r = api('POST', '/auth/reset-password', [], ['token' => $token, 'password' => $pw], false);
        if ($r['ok']) {
            unset($_SESSION['reset_email'], $_SESSION['dev_reset_url']);
            $_SESSION['pw_updated'] = true;
            session_regenerate_id(true);
            redirect('password-updated.php');
        }
        $errors = field_errors($r);
        flash('error', err_message($r));
    }
}
$page_title = 'Buat kata sandi baru'; $layout = 'auth';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/auth.php';
auth_open();
?>
    <a class="back" href="login.php"><?= icon('left', 'icon icon-sm') ?> Kembali masuk</a>

<?php if (!$valid): ?>

    <div style="text-align:center;padding:16px 0 8px">
      <div style="width:56px;height:56px;background:#fff5f5;border-radius:50%;display:grid;place-items:center;margin:0 auto 16px;font-size:26px;">⛔</div>
    </div>
    <h1>Tautan tidak berlaku</h1>
    <p class="sub">Tautan pemulihan ini sudah kedaluwarsa atau tidak valid. Silakan minta tautan baru.</p>
    <a class="btn btn-primary" href="forgot-password.php?reset=1" style="display:block;text-align:center;text-decoration:none;">Minta tautan baru</a>

<?php else: ?>

    <span class="auth-step"><?= icon('sparkle', 'icon icon-sm') ?> Langkah 3 dari 3</span>
    <h1>Buat kata sandi baru</h1>
    <p class="sub">Gunakan minimal 8 karakter dengan kombinasi huruf dan angka.</p>

    <?php render_flashes(); ?>

    <form method="post" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="token" value="<?= e($token) ?>">
      <?php pass_field('password', 'password', 'Kata sandi baru', 'Min. 8 karakter', $errors, 'new-password'); ?>
      <?php pass_field('password_confirm', 'password_confirm', 'Konfirmasi kata sandi', 'Ulangi kata sandi baru', $errors, 'new-password'); ?>
      <button class="btn btn-primary" type="submit">Simpan kata sandi baru</button>
    </form>

<?php endif; ?>

<?php auth_close(); include __DIR__ . '/includes/footer.php';
