<?php
declare(strict_types=1);
/**
 * Session handler berbasis MySQL.
 * Dipakai agar sesi PHP tetap ada meski container Railway restart.
 * Koneksi diambil dari env DATABASE_URL (Railway inject otomatis),
 * atau dari env MYSQL_* individual, atau dilewati (fallback ke file session).
 */
defined('UNTUNGIN_APP') || exit;

function _session_pdo(): ?PDO {
    // Baca DATABASE_URL — hapus spasi kalau ada (Railway kadang inject dengan spasi)
    $url = trim((string)(getenv('DATABASE_URL') ?: ''));
    $url = preg_replace('/\s+/', '', $url);  // strip semua whitespace

    if ($url && str_contains($url, 'mysql')) {
        // Format: mysql+pymysql://user:pass@host:port/dbname?...
        // atau:   mysql://user:pass@host:port/dbname
        $url = preg_replace('#^mysql\+pymysql://#', 'mysql://', $url);
        $parsed = parse_url($url);
        if (!$parsed) return null;
        $host   = $parsed['host'] ?? '127.0.0.1';
        $port   = $parsed['port'] ?? 3306;
        $user   = rawurldecode($parsed['user'] ?? '');
        $pass   = rawurldecode($parsed['pass'] ?? '');
        $db     = ltrim($parsed['path'] ?? '/untungin_db', '/');
        $db     = strtok($db, '?');  // buang query string
    } else {
        // Railway individual variables
        $host = trim((string)(getenv('MYSQLHOST') ?: ''));
        $port = (int)(getenv('MYSQLPORT') ?: 3306);
        $user = trim((string)(getenv('MYSQLUSER') ?: ''));
        $pass = trim((string)(getenv('MYSQLPASSWORD') ?: ''));
        $db   = trim((string)(getenv('MYSQLDATABASE') ?: ''));
        if (!$host || !$user || !$db) return null;
    }

    try {
        $pdo = new PDO(
            "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4",
            $user, $pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]
        );
        // Buat tabel jika belum ada
        $pdo->exec("CREATE TABLE IF NOT EXISTS php_sessions (
            id         VARCHAR(128) NOT NULL PRIMARY KEY,
            data       MEDIUMBLOB NOT NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            expires_at DATETIME NOT NULL,
            KEY idx_expires (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        return $pdo;
    } catch (Throwable) {
        return null;
    }
}

class DbSessionHandler implements SessionHandlerInterface {
    private PDO $pdo;
    private int $lifetime;

    public function __construct(PDO $pdo, int $lifetime) {
        $this->pdo = $pdo;
        $this->lifetime = $lifetime;
    }

    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }

    public function read(string $id): string|false {
        $stmt = $this->pdo->prepare(
            'SELECT data FROM php_sessions WHERE id = ? AND expires_at > NOW() LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? (string)$row['data'] : '';
    }

    public function write(string $id, string $data): bool {
        $expires = date('Y-m-d H:i:s', time() + $this->lifetime);
        $stmt = $this->pdo->prepare(
            'INSERT INTO php_sessions (id, data, expires_at)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE data = VALUES(data), expires_at = VALUES(expires_at)'
        );
        return $stmt->execute([$id, $data, $expires]);
    }

    public function destroy(string $id): bool {
        $stmt = $this->pdo->prepare('DELETE FROM php_sessions WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public function gc(int $max_lifetime): int|false {
        $stmt = $this->pdo->prepare('DELETE FROM php_sessions WHERE expires_at < NOW()');
        $stmt->execute();
        return $stmt->rowCount();
    }
}

// Daftarkan handler hanya jika koneksi DB berhasil
$__session_pdo = _session_pdo();
if ($__session_pdo !== null) {
    $__lifetime = (int)($GLOBALS['CONFIG']['absolute_timeout'] ?? 28800);
    session_set_save_handler(new DbSessionHandler($__session_pdo, $__lifetime), true);
}
unset($__session_pdo);
