<?php
session_start();

if (!isset($_SESSION['id_user']) || ($_SESSION['role'] ?? '') !== 'Admin') {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

$fileStatus = __DIR__ . '/../includes/status_buka.json';

$status = isset($_POST['status']) ? 'buka' : 'tutup';

$dataStatus = [
    'status' => $status
];

$hasil = file_put_contents(
    $fileStatus,
    json_encode($dataStatus, JSON_PRETTY_PRINT),
    LOCK_EX
);

if ($hasil === false) {
    die('Gagal memperbarui status laundry.');
}

header('Location: dashboard.php');
exit;