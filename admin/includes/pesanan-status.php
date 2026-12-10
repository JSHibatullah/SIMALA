<?php

function tahapanPesanan(string $jenisPesanan): array
{
    return $jenisPesanan === 'Antar-Jemput'
        ? ['Menunggu', 'Dijemput', 'Diproses', 'Selesai', 'Diantar']
        : ['Menunggu', 'Diproses', 'Selesai', 'Diambil'];
}

function statusPesananBerikutnya(string $jenisPesanan, ?string $status): ?string
{
    $status = ucfirst(strtolower(trim($status ?? '')));
    if (in_array($status, ['Diantar', 'Diambil'], true)) {
        return null;
    }
    $tahapan = tahapanPesanan($jenisPesanan);
    $posisi = array_search($status, $tahapan, true);
    return $posisi !== false ? ($tahapan[$posisi + 1] ?? null) : null;
}

function pesanNotifikasiPesanan(array $pesanan, bool $sudahLunas): string
{
    $nama = trim((string) ($pesanan['nama_user'] ?? '')) ?: 'Pelanggan';
    $status = strtolower(trim((string) ($pesanan['status_pesanan'] ?? '')));
    $keterangan = [
        'menunggu' => 'telah diterima dan sedang menunggu proses',
        'dijemput' => 'sedang dijemput oleh petugas',
        'diproses' => 'sedang diproses',
        'selesai' => 'telah selesai diproses',
        'diantar' => 'telah diantar ke alamat tujuan',
        'diambil' => 'sudah diambil',
    ][$status] ?? 'sedang ditangani oleh petugas';

    $pesan = "Halo Kak {$nama},\nKami dari Klin-Klin Laundry ingin menginformasikan bahwa pesanan laundry Kakak {$keterangan}.";
    if (!$sudahLunas) {
        $pesan .= "\n\nPembayaran pesanan belum lunas. Kakak ingin menggunakan metode pembayaran apa?\n1. Cash\n2. Transfer Bank\nSilakan informasikan metode pembayaran yang diinginkan.";
    }
    return $pesan . "\nTerima kasih!";
}
