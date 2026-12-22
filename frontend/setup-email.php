<?php
/**
 * Halaman setup SMTP — hanya bisa diakses dari localhost
 * Buka: http://127.0.0.1:8080/setup-email.php
 */
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1', '0.0.0.0'])) {
    http_response_code(403); exit('Akses ditolak.');
}

$ENV_PATH = __DIR__ . '/../backend/.env';

function read_env(string $path): array {
    $env = [];
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        [$k, $v] = explode('=', $line, 2) + ['', ''];
        $env[trim($k)] = trim($v);
    }
    return $env;
}

function write_env(string $path, array $pairs): void {
    $lines = file($path);
    $out = []; $replaced = [];
    foreach ($lines as $line) {
        $key = explode('=', trim($line), 2)[0] ?? '';
        if (isset($pairs[$key])) {
            $out[] = "$key={$pairs[$key]}\n";
            $replaced[] = $key;
        } else {
            $out[] = $line;
        }
    }
    foreach ($pairs as $k => $v) {
        if (!in_array($k, $replaced)) $out[] = "$k=$v\n";
    }
    file_put_contents($path, implode('', $out));
}

$env     = read_env($ENV_PATH);
$message = '';
$msgType = '';

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host     = trim($_POST['smtp_host'] ?? '');
    $port     = (int)($_POST['smtp_port'] ?? 587);
    $user     = trim($_POST['smtp_user'] ?? '');
    $password = trim($_POST['smtp_password'] ?? '');
    $to_test  = trim($_POST['to_test'] ?? $user);

    // Test kirim
    try {
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $smtp = fsockopen("tcp://$host", $port, $errno, $errstr, 10);
        if (!$smtp) throw new Exception("Tidak bisa konek ke $host:$port — $errstr");
        fgets($smtp);
        fputs($smtp, "EHLO untungin.id\r\n");
        while ($line = fgets($smtp)) { if ($line[3] === ' ') break; }
        fputs($smtp, "STARTTLS\r\n"); fgets($smtp);
        stream_socket_enable_crypto($smtp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        fputs($smtp, "EHLO untungin.id\r\n");
        while ($line = fgets($smtp)) { if ($line[3] === ' ') break; }
        fputs($smtp, "AUTH LOGIN\r\n"); fgets($smtp);
        fputs($smtp, base64_encode($user) . "\r\n"); fgets($smtp);
        fputs($smtp, base64_encode($password) . "\r\n");
        $authResp = fgets($smtp);
        if (!str_starts_with(trim($authResp), '235')) throw new Exception("Autentikasi gagal: $authResp");
        // Kirim email test
        fputs($smtp, "MAIL FROM:<$user>\r\n"); fgets($smtp);
        fputs($smtp, "RCPT TO:<$to_test>\r\n"); fgets($smtp);
        fputs($smtp, "DATA\r\n"); fgets($smtp);
        $year = date('Y');
        $body = "From: Untungin.id <$user>\r\nTo: $to_test\r\nSubject: Test Email Untungin.id Berhasil!\r\nMIME-Version: 1.0\r\nContent-Type: text/html; charset=utf-8\r\n\r\n"
            . "<!DOCTYPE html><html><body style='font-family:Arial;max-width:480px;margin:40px auto'>"
            . "<div style='background:#f0fdf4;border:2px solid #bbf7d0;border-radius:14px;padding:32px;text-align:center'>"
            . "<div style='font-size:48px;margin-bottom:16px'>&#9989;</div>"
            . "<h2 style='color:#14532d;margin:0 0 8px'>Email Berhasil!</h2>"
            . "<p style='color:#166534;margin:0;font-size:15px'>Konfigurasi SMTP Untungin.id berjalan.<br>Fitur lupa kata sandi sudah aktif.</p>"
            . "</div><p style='text-align:center;color:#9db0a0;font-size:12px;margin-top:20px'>&copy; $year Untungin.id</p>"
            . "</body></html>";
        fputs($smtp, $body . "\r\n.\r\n"); fgets($smtp);
        fputs($smtp, "QUIT\r\n");
        fclose($smtp);

        // Simpan ke .env
        write_env($ENV_PATH, [
            'SMTP_HOST'     => $host,
            'SMTP_PORT'     => (string)$port,
            'SMTP_USER'     => $user,
            'SMTP_PASSWORD' => $password,
            'SMTP_FROM'     => "Untungin.id <$user>",
            'SMTP_STARTTLS' => 'true',
        ]);
        $message = "Email test berhasil dikirim ke <strong>$to_test</strong>! Konfigurasi disimpan. Restart backend untuk mengaktifkan.";
        $msgType = 'success';
        $env = read_env($ENV_PATH);
    } catch (Exception $e) {
        $message = "Gagal: " . htmlspecialchars($e->getMessage());
        $msgType = 'error';
    }
}

$curHost = $env['SMTP_HOST'] ?? '';
$curUser = $env['SMTP_USER'] ?? '';
$curPass = $env['SMTP_PASSWORD'] ?? '';
$isSet   = $curHost && !str_contains($curUser, 'GANTI');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Setup Email SMTP — Untungin.id</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    *{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'Inter',Arial,sans-serif;background:#f0f4f0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}
    .card{background:#fff;border-radius:20px;padding:40px;width:100%;max-width:520px;box-shadow:0 4px 32px rgba(0,0,0,.08)}
    .logo{text-align:center;margin-bottom:28px}
    .logo span{font-size:28px;font-weight:900;color:#0d1f10}
    .logo span.dot{color:#16a34a}
    h1{font-size:22px;font-weight:800;color:#0d1f10;margin-bottom:6px;text-align:center}
    .sub{font-size:14px;color:#5b7b65;text-align:center;margin-bottom:28px;line-height:1.5}
    .provider-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-bottom:24px}
    .provider-btn{border:2px solid #e2e8e2;border-radius:10px;padding:10px 8px;cursor:pointer;background:#fff;font-family:inherit;transition:all .15s;text-align:center}
    .provider-btn:hover{border-color:#16a34a;background:#f0fdf4}
    .provider-btn.active{border-color:#16a34a;background:#f0fdf4}
    .provider-btn b{display:block;font-size:13px;font-weight:700;color:#0d1f10;margin-bottom:2px}
    .provider-btn span{font-size:11px;color:#5b7b65}
    .field{margin-bottom:16px}
    .field label{display:block;font-size:13px;font-weight:600;color:#374637;margin-bottom:6px}
    .field input{width:100%;border:1.5px solid #d1dbd3;border-radius:10px;padding:11px 14px;font:15px 'Inter',Arial;color:#0d1f10;background:#fafcfa;outline:none;transition:border-color .15s,box-shadow .15s}
    .field input:focus{border-color:#16a34a;box-shadow:0 0 0 3px rgba(22,163,74,.1);background:#fff}
    .field input::placeholder{color:#9db0a0}
    .row{display:grid;grid-template-columns:1fr 100px;gap:10px}
    .btn{width:100%;background:#16a34a;color:#fff;border:none;border-radius:12px;padding:14px;font:700 15px 'Inter',Arial;cursor:pointer;transition:background .15s,transform .1s,box-shadow .15s;margin-top:4px}
    .btn:hover{background:#15803d;box-shadow:0 4px 16px rgba(22,163,74,.3);transform:translateY(-1px)}
    .btn:active{transform:translateY(0)}
    .alert{border-radius:12px;padding:14px 16px;margin-bottom:20px;font-size:14px;line-height:1.5}
    .alert-success{background:#f0fdf4;border:1.5px solid #bbf7d0;color:#14532d}
    .alert-error{background:#fff5f5;border:1.5px solid #fecaca;color:#991b1b}
    .status-badge{display:inline-flex;align-items:center;gap:6px;background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;font-size:12px;font-weight:600;padding:4px 10px;border-radius:99px;margin-bottom:20px}
    .status-badge.inactive{background:#fff5f5;border-color:#fecaca;color:#991b1b}
    .guide{background:#eff6ff;border:1.5px solid #bfdbfe;border-radius:10px;padding:12px 14px;margin-bottom:16px;font-size:13px;color:#1e40af;line-height:1.6}
    .guide a{color:#2563eb;font-weight:600}
    .divider{border:none;border-top:1px solid #e8ede8;margin:20px 0}
    .restart-note{background:#fffbeb;border:1.5px solid #fde68a;border-radius:10px;padding:12px 14px;font-size:13px;color:#92400e;margin-top:16px}
    .restart-note code{background:#fef3c7;border-radius:4px;padding:1px 5px;font-size:12px}
  </style>
</head>
<body>
<div class="card">
  <div class="logo">
    <span>Untungin</span><span class="dot">.id</span>
  </div>
  <h1>Setup Email SMTP</h1>
  <p class="sub">Konfigurasi pengiriman email untuk fitur lupa kata sandi.</p>

  <?php if ($message): ?>
  <div class="alert alert-<?= $msgType ?>"><?= $message ?></div>
  <?php endif; ?>

  <div style="text-align:center;margin-bottom:20px">
    <?php if ($isSet): ?>
    <span class="status-badge">&#10003; Email aktif: <?= htmlspecialchars($curUser) ?></span>
    <?php else: ?>
    <span class="status-badge inactive">&#10005; Email belum dikonfigurasi</span>
    <?php endif; ?>
  </div>

  <!-- Provider Pilihan -->
  <div class="provider-grid">
    <button class="provider-btn active" onclick="setProvider('mailtrap')" id="btn-mailtrap">
      <b>Mailtrap</b><span>Testing</span>
    </button>
    <button class="provider-btn" onclick="setProvider('gmail')" id="btn-gmail">
      <b>Gmail</b><span>App Password</span>
    </button>
    <button class="provider-btn" onclick="setProvider('custom')" id="btn-custom">
      <b>Custom</b><span>SMTP lain</span>
    </button>
  </div>

  <div class="guide" id="guide-text">
    <strong>Mailtrap (Recommended untuk testing):</strong><br>
    1. Daftar gratis di <a href="https://mailtrap.io" target="_blank">mailtrap.io</a><br>
    2. Masuk &rarr; <strong>Email Testing</strong> &rarr; <strong>My Inbox</strong><br>
    3. Klik tab <strong>SMTP Settings</strong> &rarr; pilih <strong>PHP</strong><br>
    4. Copy Username &amp; Password ke form di bawah
  </div>

  <form method="post">
    <div class="row">
      <div class="field">
        <label>SMTP Host</label>
        <input type="text" name="smtp_host" id="smtp_host" value="sandbox.smtp.mailtrap.io" placeholder="smtp.gmail.com" required>
      </div>
      <div class="field">
        <label>Port</label>
        <input type="number" name="smtp_port" id="smtp_port" value="2525" placeholder="587" required>
      </div>
    </div>
    <div class="field">
      <label>Username / Email</label>
      <input type="text" name="smtp_user" id="smtp_user" value="<?= htmlspecialchars($isSet ? $curUser : '') ?>" placeholder="user@gmail.com atau username mailtrap" required>
    </div>
    <div class="field">
      <label>Password / App Password</label>
      <input type="text" name="smtp_password" id="smtp_password" value="<?= htmlspecialchars($isSet && !str_contains($curPass,'GANTI') ? $curPass : '') ?>" placeholder="password atau app password" required>
    </div>
    <div class="field">
      <label>Kirim test ke email</label>
      <input type="email" name="to_test" placeholder="email tujuan test (kosong = username di atas)">
    </div>
    <button class="btn" type="submit">Test &amp; Simpan Konfigurasi</button>
  </form>

  <?php if ($isSet): ?>
  <div class="restart-note">
    <strong>Penting:</strong> Setelah mengubah konfigurasi, restart backend:<br>
    <code>Stop-Process -Name python -Force</code> lalu jalankan ulang backend.
  </div>
  <?php endif; ?>
</div>

<script>
const providers = {
  mailtrap: {
    host: 'sandbox.smtp.mailtrap.io', port: '2525',
    guide: '<strong>Mailtrap (Recommended untuk testing):</strong><br>1. Daftar gratis di <a href="https://mailtrap.io" target="_blank">mailtrap.io</a><br>2. Masuk &rarr; <strong>Email Testing</strong> &rarr; <strong>My Inbox</strong><br>3. Klik tab <strong>SMTP Settings</strong> &rarr; pilih <strong>PHP</strong><br>4. Copy Username &amp; Password ke form di bawah'
  },
  gmail: {
    host: 'smtp.gmail.com', port: '587',
    guide: '<strong>Gmail (butuh App Password):</strong><br>1. Aktifkan 2-Step Verification: <a href="https://myaccount.google.com/security" target="_blank">myaccount.google.com/security</a><br>2. Buat App Password: <a href="https://myaccount.google.com/apppasswords" target="_blank">myaccount.google.com/apppasswords</a><br>3. Pilih Mail &rarr; Windows Computer &rarr; Generate<br>4. Copy 16 karakter ke kolom Password (tanpa spasi)<br><em>Catatan: Gmail port 587 mungkin diblokir ISP lokal.</em>'
  },
  custom: {
    host: '', port: '587',
    guide: '<strong>SMTP Custom:</strong><br>Isi host, port, username, dan password sesuai provider email Anda.'
  }
};

function setProvider(id) {
  const p = providers[id];
  document.getElementById('smtp_host').value = p.host;
  document.getElementById('smtp_port').value = p.port;
  document.getElementById('guide-text').innerHTML = p.guide;
  ['mailtrap','gmail','custom'].forEach(k => {
    document.getElementById('btn-'+k).classList.toggle('active', k === id);
  });
}
</script>
</body>
</html>
