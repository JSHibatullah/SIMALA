<?php
ini_set('session.gc_maxlifetime', (string) (60 * 60 * 24 * 30));

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Menghapus seluruh data session
$_SESSION = [];

// Menghapus cookie session
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();

    setcookie(session_name(), '', time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Menghancurkan session
session_destroy();

// Kembali ke halaman login
header('Location: login.php');
exit;