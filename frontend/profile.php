<?php
require __DIR__ . '/includes/api.php';
require_login();
$errors = []; $which = '';
if (is_post()) {
    csrf_verify(); $which = post('action');
    if ($which === 'profile') {
        $r = api_auth('PUT', '/profile', [], ['full_name' => post('full_name'), 'business_name' => post('business_name'), 'business_type' => post('business_type'), 'phone' => post('phone')]);
        if ($r['ok']) { $_SESSION['user'] = $r['data']['user']; $_SESSION['business'] = $r['data']['business']; flash('success', 'Profil diperbarui.'); redirect('profile.php'); }
        $errors = field_errors($r); flash('error', err_message($r));
    } elseif ($which === 'password') {
        if ((string) ($_POST['new_password'] ?? '') !== (string) ($_POST['new_password_confirm'] ?? '')) { $errors['new_password_confirm'] = 'Konfirmasi kata sandi tidak sama.'; flash('error', 'Kata sandi baru belum sama dengan konfirmasinya.'); }
        else {
            $r = api_auth('POST', '/profile/password', [], ['current_password' => (string) ($_POST['current_password'] ?? ''), 'new_password' => (string) ($_POST['new_password'] ?? '')]);
            if ($r['ok']) {
                $_SESSION['token']    = $r['data']['access_token'];
                $_SESSION['user']     = $r['data']['user']     ?? $_SESSION['user'];
                $_SESSION['business'] = $r['data']['business'] ?? $_SESSION['business'];
                flash('success', 'Kata sandi diperbarui.');
                redirect('profile.php');
            }
            $errors = field_errors($r); flash('error', err_message($r));
        }
    }
}
$u = current_user(); $b = current_business();
$r = api_auth('GET', '/profile');
if ($r['ok']) { $u = $r['data']['user']; $b = $r['data']['business']; }
$types = ['Kuliner', 'Toko ritel', 'Penjual online', 'Usaha rumahan', 'Jasa', 'Lainnya'];
$page_title = 'Profil'; $active = 'profil';
include __DIR__ . '/includes/header.php';
page_top('Profil');
include_once __DIR__ . '/includes/auth.php';
?>
<div class="page-head"><div><h1>Profil</h1><p>Kelola data akun dan usaha Anda.</p></div></div>
<?php render_flashes(); ?>
<div class="calc-grid">
  <form method="post" class="card" novalidate><h2 style="margin-bottom:14px">Data akun dan usaha</h2><?= csrf_field() ?><input type="hidden" name="action" value="profile">
    <div class="field"><label for="full_name">Nama lengkap</label><input class="input<?= inv($errors, 'full_name') ?>" id="full_name" name="full_name" value="<?= e($which === 'profile' ? post('full_name') : $u['full_name']) ?>" required><?= fe($errors, 'full_name') ?></div>
    <div class="field"><label>Email</label><input class="input" value="<?= e($u['email']) ?>" disabled></div>
    <div class="field"><label for="business_name">Nama usaha</label><input class="input<?= inv($errors, 'business_name') ?>" id="business_name" name="business_name" value="<?= e($which === 'profile' ? post('business_name') : $b['name']) ?>" required><?= fe($errors, 'business_name') ?></div>
    <div class="field-row"><div class="field"><label for="business_type">Jenis usaha</label><select class="select" id="business_type" name="business_type"><option value="">Pilih jenis</option><?php foreach ($types as $t): ?><option <?= ($b['business_type'] ?? '') === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="phone">Telepon (opsional)</label><input class="input" id="phone" name="phone" value="<?= e($b['phone'] ?? '') ?>" maxlength="30"></div></div>
    <button class="btn btn-primary" type="submit">Simpan profil</button></form>
  <form method="post" class="card" novalidate><h2 style="margin-bottom:14px">Ubah kata sandi</h2><?= csrf_field() ?><input type="hidden" name="action" value="password">
    <?php pass_field('current_password', 'current_password', 'Kata sandi saat ini', 'Kata sandi saat ini', $which === 'password' ? $errors : []); ?>
    <?php pass_field('new_password', 'new_password', 'Kata sandi baru', 'Minimal 8 karakter, huruf dan angka', $which === 'password' ? $errors : [], 'new-password'); ?>
    <?php pass_field('new_password_confirm', 'new_password_confirm', 'Konfirmasi kata sandi baru', 'Ulangi kata sandi baru', $which === 'password' ? $errors : [], 'new-password'); ?>
    <button class="btn btn-primary" type="submit">Ubah kata sandi</button></form>
</div>
<?php include __DIR__ . '/includes/footer.php';
