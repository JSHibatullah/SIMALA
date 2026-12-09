<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['wajib_ganti_password']) && $_SESSION['wajib_ganti_password'] === true) {
    header('Location: ubah-password.php');
    exit;
}
?>