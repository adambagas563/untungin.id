<?php
require __DIR__ . '/includes/api.php';
// Hanya boleh diakses setelah reset password berhasil (tandanya $_SESSION['pw_updated'] diset di reset-password.php)
if (empty($_SESSION['pw_updated'])) {
    redirect('login.php');
}
unset($_SESSION['pw_updated']);
$page_title = 'Kata sandi diperbarui'; $layout = 'auth';
include __DIR__ . '/includes/header.php'; include __DIR__ . '/includes/auth.php';
auth_open(); ?>
    <span class="step">✓ Pemulihan selesai</span>
    <h1>Kata sandi berhasil diperbarui</h1>
    <p class="sub">Gunakan kata sandi baru untuk masuk kembali ke akun Untungin.id.</p>
    <a class="btn btn-primary btn-block" href="login.php">Masuk ke akun</a>
<?php auth_close(); include __DIR__ . '/includes/footer.php';
