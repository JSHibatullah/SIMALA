<?php

// Mengambil konfigurasi database dari Vercel
$host = getenv('DB_HOST');
$port = getenv('DB_PORT') ?: '6543';
$dbname = getenv('DB_NAME') ?: 'postgres';
$user = getenv('DB_USER');
$password = getenv('DB_PASSWORD');

// Memastikan konfigurasi tersedia
if (!$host || !$user || !$password) {
    error_log("Konfigurasi database belum lengkap.");
    die("Konfigurasi database belum diatur.");
}

try {
    // Membuat koneksi ke Supabase
    $pdo = new PDO(
        "pgsql:host=$host;port=$port;dbname=$dbname;sslmode=require",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => true,
            PDO::ATTR_PERSISTENT => false,
            PDO::ATTR_TIMEOUT => 5,
        ]
    );

} catch (PDOException $e) {
    error_log("Database connection error: " . $e->getMessage());
    die("Koneksi database gagal. Silakan coba beberapa saat lagi.");
}