<?php
declare(strict_types=1);
/**
 * Bootstrap frontend: sesi aman, helper tampilan, CSRF, dan klien REST API.
 * Token JWT disimpan di sesi PHP (sisi server) dan tidak pernah dikirim ke JavaScript browser.
 */
define('UNTUNGIN_APP', true);
$GLOBALS['CONFIG'] = require __DIR__ . '/../config/app.php';
ini_set('display_errors', '0');          // jangan bocorkan detail error ke pengunjung
ini_set('log_errors', '1');

$__https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' && !empty($GLOBALS['CONFIG']['trust_proxy_header']));
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.gc_maxlifetime', (string) $GLOBALS['CONFIG']['absolute_timeout']);
    // Awalan __Host- mengikat cookie ke host ini saja (wajib HTTPS, path "/").
    // Beberapa shared hosting tidak mendukung __Host- prefix, gunakan nama biasa.
    $__sname = $GLOBALS['CONFIG']['session_name'];
    session_name($__sname);
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $__https, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('Cross-Origin-Opener-Policy: same-origin');
header('Cache-Control: no-store');       // halaman berisi data keuangan tidak boleh tersimpan di cache/tombol kembali
if ($__https) header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; script-src 'self' https://cdn.jsdelivr.net; connect-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");

/* ---------- Helper umum ---------- */
function e($v): string { return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function redirect(string $to): never { header('Location: ' . $to); exit; }

function rupiah($n, bool $sign = false): string {
    $n = (float) $n;
    $s = 'Rp' . number_format(abs($n), 0, ',', '.');
    if ($sign) return ($n < 0 ? '−' : '+') . $s;
    return ($n < 0 ? '−' : '') . $s;
}
function rupiah_short($n): string {
    $n = (float) $n; $a = abs($n); $sg = $n < 0 ? '−' : '';
    if ($a >= 1e9) return $sg . 'Rp' . rtrim(rtrim(number_format($a / 1e9, 1, ',', '.'), '0'), ',') . ' M';
    if ($a >= 1e6) return $sg . 'Rp' . rtrim(rtrim(number_format($a / 1e6, 1, ',', '.'), '0'), ',') . ' jt';
    return $sg . 'Rp' . number_format($a, 0, ',', '.');
}
function qty($n): string {
    $s = rtrim(rtrim(number_format((float) $n, 3, ',', '.'), '0'), ',');
    return $s === '' ? '0' : $s;
}
function pct($n, int $d = 1): string { return $n === null ? '–' : number_format((float) $n, $d, ',', '.') . '%'; }

const BULAN = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
const BULAN_PENDEK = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
function tgl(string $iso): string { $t = strtotime($iso); return date('j', $t) . ' ' . BULAN_PENDEK[(int) date('n', $t) - 1] . ' ' . date('Y', $t); }
function bulan_label(string $ym): string { [$y, $m] = array_map('intval', explode('-', $ym)); return BULAN[$m - 1] . ' ' . $y; }
function month_options(int $n = 12): array {
    $out = []; $d = new DateTimeImmutable('first day of this month');
    for ($i = 0; $i < $n; $i++) { $x = $d->modify("-$i month"); $out[] = $x->format('Y-m'); }
    return $out;
}
function change_text($v, string $label): string {
    if ($v === null) return '';
    return ($v >= 0 ? '↗ ' : '↘ ') . number_format(abs((float) $v), 1, ',', '.') . '% vs ' . $label;
}

/** Ubah input pengguna ("Rp1.250.000", "12.000,50") menjadi string angka ("1250000", "12000.50"). */
function parse_money(?string $s): ?string {
    $s = trim((string) $s);
    if ($s === '') return null;
    $s = preg_replace('/[^0-9,.\-]/', '', $s);
    if ($s === '' || $s === '-') return null;
    if (str_contains($s, ',')) { $s = str_replace('.', '', $s); $s = str_replace(',', '.', $s); }
    elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) { $s = str_replace('.', '', $s); }
    return is_numeric($s) ? $s : null;
}
function post(string $k, string $d = ''): string { return trim((string) ($_POST[$k] ?? $d)); }
function get(string $k, string $d = ''): string { return trim((string) ($_GET[$k] ?? $d)); }

/* ---------- Ikon (Lucide) ---------- */
function icon(string $name, string $class = 'icon'): string {
    static $p = [
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>',
        'swap' => '<path d="M8 3 4 7l4 4"/><path d="M4 7h16"/><path d="m16 21 4-4-4-4"/><path d="M20 17H4"/>',
        'calc' => '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M8 6h8M8 10h.01M12 10h.01M16 10h.01M8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h.01M16 18h.01"/>',
        'box' => '<path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/>',
        'chart' => '<path d="M3 3v18h18M18 17V9M13 17V5M8 17v-3"/>',
        'sparkle' => '<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/><path d="M19 3v4M21 5h-4"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'wallet' => '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'x' => '<path d="M18 6 6 18M6 6l12 12"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'up-right' => '<path d="M7 7h10v10M7 17 17 7"/>',
        'down' => '<path d="M12 5v14M19 12l-7 7-7-7"/>',
        'left' => '<path d="m12 19-7-7 7-7M19 12H5"/>',
        'right' => '<path d="m12 5 7 7-7 7M5 12h14"/>',
        'tag' => '<path d="M12 2H2v10l9.29 9.29a1 1 0 0 0 1.41 0l7.3-7.3a1 1 0 0 0 0-1.41L12 2Z"/><circle cx="7" cy="7" r="1.5"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
        'building' => '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M12 6h.01M12 10h.01M12 14h.01M16 10h.01M16 14h.01M8 10h.01M8 14h.01"/>',
        'money'    => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/>',
        'clock'    => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'alert'    => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
    ];
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" aria-hidden="true">' . ($p[$name] ?? '') . '</svg>';
}

/* ---------- Flash & CSRF ---------- */
function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg]; }
function flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }
function render_flashes(): void {
    foreach (flashes() as $f) {
        echo '<div class="alert alert-' . e($f['type']) . '" role="' . ($f['type'] === 'error' ? 'alert' : 'status') . '">' . e($f['msg']) . '</div>';
    }
}
function csrf_token(): string {
    // HMAC stateless — tidak butuh session, aman meski container restart.
    // Binding ke nilai cookie session (dikirim oleh browser), bukan ke session_id() PHP.
    // Format: ts.hmac  (ts = unix timestamp, hmac = sha256(secret + cookie_val + ts))
    $ts      = (string) time();
    $sname   = session_name();
    $cookval = $_COOKIE[$sname] ?? session_id() ?: bin2hex(random_bytes(8));
    $secret  = $GLOBALS['CONFIG']['csrf_secret'] ?? 'untungin-csrf-fallback';
    $mac     = hash_hmac('sha256', $cookval . '|' . $ts, $secret);
    return $ts . '.' . $mac;
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_verify(): void {
    $token  = (string) ($_POST['csrf'] ?? '');
    $parts  = explode('.', $token, 2);
    if (count($parts) !== 2) { http_response_code(419); exit('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.'); }
    [$ts, $mac] = $parts;
    // Token berlaku 4 jam
    if (!ctype_digit($ts) || abs(time() - (int)$ts) > 14400) {
        http_response_code(419); exit('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
    $sname   = session_name();
    $cookval = $_COOKIE[$sname] ?? '';
    if ($cookval === '') { http_response_code(419); exit('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.'); }
    $secret  = $GLOBALS['CONFIG']['csrf_secret'] ?? 'untungin-csrf-fallback';
    $expect  = hash_hmac('sha256', $cookval . '|' . $ts, $secret);
    if (!hash_equals($expect, $mac)) { http_response_code(419); exit('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.'); }
}
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }

/** IP pengunjung yang dikirim ke API (untuk pembatas percobaan). Hanya percaya X-Forwarded-For bila 'trust_proxy_header' aktif. */
function client_ip(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!empty($GLOBALS['CONFIG']['trust_proxy_header']) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $first = trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        if (filter_var($first, FILTER_VALIDATE_IP)) $ip = $first;
    }
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}
/** Hanya izinkan tautan ke halaman internal seperti "inventaris.php" (cegah javascript:/URL luar dari data). */
function safe_page(?string $u): ?string { return ($u !== null && preg_match('/^[a-z0-9-]+\.php$/', $u)) ? $u : null; }
function safe_http_url(?string $u): ?string { return ($u !== null && preg_match('#^https?://#i', $u) && filter_var($u, FILTER_VALIDATE_URL)) ? $u : null; }

/* ---------- Sesi pengguna ---------- */
function auth_token(): ?string { return $_SESSION['token'] ?? null; }
function is_logged_in(): bool { return auth_token() !== null; }
function current_user(): array { return $_SESSION['user'] ?? []; }
function current_business(): array { return $_SESSION['business'] ?? []; }
function require_login(): void { if (!is_logged_in()) redirect('login.php'); }
function guest_only(): void { if (is_logged_in()) redirect('dashboard.php'); }
function start_session_from(array $d): void {
    session_regenerate_id(true);
    $_SESSION['token'] = $d['access_token'];
    $_SESSION['user'] = $d['user'];
    $_SESSION['business'] = $d['business'];
    $_SESSION['login_at'] = $_SESSION['last_active'] = time();
}
function end_session(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/* ---------- Klien REST API ---------- */
/**
 * @return array{ok:bool,status:int,data:mixed,meta:array,message:?string,error:?array,body:string,content_type:string}
 */
function api(string $method, string $path, array $query = [], ?array $json = null, bool $auth = true): array {
    $c = $GLOBALS['CONFIG'];
    $url = rtrim($c['api_base'], '/') . '/' . ltrim($path, '/');
    $query = array_filter($query, fn($v) => $v !== null && $v !== '');
    if ($query) $url .= '?' . http_build_query($query);
    $headers = ['Accept: application/json', 'X-Forwarded-For: ' . client_ip()];
    if ($auth && auth_token()) $headers[] = 'Authorization: Bearer ' . auth_token();
    $ch = curl_init($url);
    $opts = [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $c['api_timeout'], CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_HEADER => false, CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS];
    if ($json !== null) { $headers[] = 'Content-Type: application/json'; $opts[CURLOPT_POSTFIELDS] = json_encode($json, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION); }
    $opts[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $opts);
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $ctype = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);
    $res = ['ok' => false, 'status' => $status, 'data' => null, 'meta' => [], 'message' => null, 'error' => null, 'body' => (string) $body, 'content_type' => $ctype];
    if ($body === false || $status === 0) {
        $res['error'] = ['code' => 'unreachable', 'message' => 'Tidak dapat terhubung ke server aplikasi. Pastikan backend berjalan, lalu coba lagi.', 'details' => []];
        return $res;
    }
    if (str_contains($ctype, 'application/json')) {
        $j = json_decode((string) $body, true);
        if (is_array($j)) {
            $res['data'] = $j['data'] ?? null; $res['meta'] = $j['meta'] ?? []; $res['message'] = $j['message'] ?? null;
            $res['error'] = $j['error'] ?? null;
            $res['ok'] = ($j['success'] ?? false) === true && $status < 400;
        }
    } else {
        $res['ok'] = $status < 400;
    }
    if ($status >= 500 && !$res['error']) $res['error'] = ['code' => 'server_error', 'message' => 'Terjadi kesalahan pada server. Coba lagi nanti.', 'details' => []];
    return $res;
}

/** Panggilan API untuk halaman yang memerlukan login: sesi kedaluwarsa -> kembali ke halaman masuk. */
function api_auth(string $method, string $path, array $query = [], ?array $json = null): array {
    $r = api($method, $path, $query, $json, true);
    if ($r['status'] === 401) {
        end_session();
        session_start();
        flash('warn', 'Sesi Anda berakhir. Silakan masuk kembali.');
        redirect('login.php');
    }
    return $r;
}
function err_message(array $r, string $fallback = 'Terjadi kesalahan. Coba lagi.'): string { return $r['error']['message'] ?? $fallback; }
/** Peta field => pesan dari respons validasi API. */
function field_errors(array $r): array {
    $out = [];
    foreach (($r['error']['details'] ?? []) as $d) {
        if (!empty($d['field']) && !isset($out[$d['field']])) $out[$d['field']] = $d['message'];
    }
    return $out;
}
function fe(array $errors, string $field): string { return isset($errors[$field]) ? '<span class="err" role="alert">' . e($errors[$field]) . '</span>' : ''; }
function inv(array $errors, string $field): string { return isset($errors[$field]) ? ' invalid" aria-invalid="true' : ''; }

/* ---------- Batas waktu sesi: tidak aktif (idle) dan masa berlaku maksimum ---------- */
if (isset($_SESSION['token'])) {
    $__now = time(); $__c = $GLOBALS['CONFIG'];
    if ($__now - ($_SESSION['last_active'] ?? $__now) > $__c['idle_timeout'] || $__now - ($_SESSION['login_at'] ?? $__now) > $__c['absolute_timeout']) {
        end_session();
        session_start();
        flash('warn', 'Sesi berakhir karena tidak aktif. Silakan masuk kembali.');
    } else {
        $_SESSION['last_active'] = $__now;
    }
}
