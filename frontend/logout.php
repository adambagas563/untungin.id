<?php
require __DIR__ . '/includes/api.php';
if (is_post() && is_logged_in()) {
    csrf_verify();
    api('POST', '/auth/logout');   // membatalkan token di server
    end_session();
    session_start();
    flash('success', 'Anda telah keluar.');
}
redirect(is_logged_in() ? 'dashboard.php' : 'login.php');
