<?php

// Mengatur masa berlaku session selama 30 hari
ini_set('session.gc_maxlifetime', (string) (60 * 60 * 24 * 30));

// Memulai session jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Menghapus seluruh data session
$_SESSION = [];

// Menghapus cookie session
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();

    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $params['path'],
        'domain' => $params['domain'],
        'secure' => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => $params['samesite'] ?? 'Lax'
    ]);
}

// Menghancurkan session
session_destroy();

// Kembali ke halaman login
header('Location: login.php');
exit;