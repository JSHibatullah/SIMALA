<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../admin/includes/pesanan-status.php';
require_once __DIR__ . '/../admin/includes/laporan-export.php';

$checks = 0;
function cek(bool $valid, string $label): void
{
    global $checks;
    if (!$valid) throw new RuntimeException($label);
    $checks++;
    echo "PASS: {$label}\n";
}
set_error_handler(static function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) return false;
    throw new ErrorException($message, 0, $severity, $file, $line);
});

foreach (['Walk-in', 'Antar-Jemput'] as $jenis) {
    foreach (['Diantar', 'Diambil', ' diantar ', 'DIAMBIL'] as $status) {
        cek(statusPesananBerikutnya($jenis, $status) === null, "{$jenis}: {$status} tidak bisa dilanjutkan");
    }
}
cek(statusPesananBerikutnya('Walk-in', 'Menunggu') === 'Diproses', 'Walk-in mengikuti alur cuci');
cek(statusPesananBerikutnya('Antar-Jemput', 'Menunggu') === 'Dijemput', 'Antar-jemput mengikuti alur penjemputan');
cek(statusPesananBerikutnya('Walk-in', null) === null, 'Status kosong tidak bisa dilanjutkan');
cek(statusPesananBerikutnya('Walk-in', 'Dibatalkan') === null, 'Status di luar alur tidak bisa dilanjutkan');

$proses = pesanNotifikasiPesanan(['nama_user' => 'Pelanggan Uji', 'status_pesanan' => 'Diproses'], false);
cek(str_contains($proses, 'sedang diproses'), 'Notifikasi proses menyebut status yang sedang berjalan');
cek(!str_contains($proses, 'telah selesai'), 'Notifikasi proses tidak mengklaim pesanan selesai');
$awal = pesanNotifikasiPesanan(['status_pesanan' => 'Menunggu'], true);
cek(str_contains($awal, 'menunggu proses'), 'Notifikasi tersedia sejak awal');
cek(!str_contains($awal, 'belum lunas'), 'Notifikasi lunas tidak meminta pembayaran ulang');

$row = ['id_pesanan' => 123, 'nama_user' => 'Nama <uji> & rekan', 'tanggal_waktu' => null,
    'jenis_pesanan' => null, 'layanan' => null, 'total_harga' => null,
    'status_pesanan' => null, 'status_pembayaran' => null];
$csv = buatEksporLaporan([$row], 'csv');
cek(str_starts_with($csv['content'], "\xEF\xBB\xBF"), 'CSV mempunyai BOM untuk Excel');
cek(str_contains($csv['content'], 'Rp0'), 'Nilai uang kosong diekspor sebagai nol');
cek(str_contains($csv['content'], 'Nama <uji> & rekan'), 'CSV mempertahankan nama pelanggan');
$pdf = buatEksporLaporan([$row], 'pdf');
cek(str_starts_with($pdf['content'], '%PDF-'), 'PDF dengan data null tetap valid tanpa peringatan PHP');
foreach (['csv', 'pdf'] as $format) {
    try {
        buatEksporLaporan([], $format);
        cek(false, "Ekspor kosong {$format} harus ditolak");
    } catch (DomainException $e) {
        cek(true, "Data kosong {$format} bisa ditangani sebagai notifikasi");
    }
}
restore_error_handler();
echo "{$checks} pemeriksaan lulus.\n";
