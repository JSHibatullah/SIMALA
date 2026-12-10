<?php

require_once __DIR__ . '/../../vendor/autoload.php';

/** Build the full download before sending any HTTP headers. */
function buatEksporLaporan(array $rows, string $format): array
{
    if (!$rows) {
        throw new DomainException('Tidak ada data laporan untuk diekspor.');
    }
    if (!in_array($format, ['csv', 'pdf'], true)) {
        throw new InvalidArgumentException('Format ekspor tidak didukung.');
    }

    $kolom = ['id_pesanan', 'tanggal_waktu', 'nama_user', 'jenis_pesanan', 'layanan', 'total_harga', 'status_pesanan', 'status_pembayaran'];
    $judul = ['ID Pesanan', 'Tanggal Masuk', 'Nama Pelanggan', 'Jenis Pesanan', 'Jenis Layanan', 'Total Harga', 'Status Pesanan', 'Status Pembayaran'];
    $data = [];
    foreach ($rows as $row) {
        $baris = [];
        foreach ($kolom as $key) {
            $baris[] = $key === 'total_harga'
                ? 'Rp' . number_format((float) ($row[$key] ?? 0), 0, ',', '.')
                : (string) ($row[$key] ?? '-');
        }
        $data[] = $baris;
    }

    if ($format === 'csv') {
        $stream = fopen('php://temp', 'w+');
        if ($stream === false) {
            throw new RuntimeException('Tidak dapat membuat file CSV.');
        }
        try {
            fwrite($stream, "\xEF\xBB\xBF");
            foreach (array_merge([$judul], $data) as $baris) {
                if (fputcsv($stream, $baris, ';', '"', '') === false) {
                    throw new RuntimeException('Tidak dapat menulis file CSV.');
                }
            }
            rewind($stream);
            $content = stream_get_contents($stream);
            if ($content === false) {
                throw new RuntimeException('Tidak dapat membaca file CSV.');
            }
        } finally {
            fclose($stream);
        }
        $type = 'text/csv; charset=UTF-8';
    } else {
        $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = '<html><head><meta charset="UTF-8"><style>
            body { font-family: DejaVu Sans, sans-serif; font-size: 10px; }
            h2 { text-align: center; margin-bottom: 20px; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #999; padding: 7px; text-align: left; }
            th { background-color: #5687B5; color: white; }
            </style></head><body><h2>LAPORAN PESANAN SI-MALA</h2><table><thead><tr>';
        foreach ($judul as $label) {
            $html .= '<th>' . $escape($label) . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($data as $baris) {
            $html .= '<tr>';
            foreach ($baris as $value) {
                $html .= '<td>' . $escape($value) . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table></body></html>';
        $cache = sys_get_temp_dir() . '/simala-pdf-fonts';
        if (!is_dir($cache) && !mkdir($cache, 0700, true) && !is_dir($cache)) {
            throw new RuntimeException('Tidak dapat menyiapkan file PDF.');
        }
        $options = new \Dompdf\Options();
        $options->set('fontCache', $cache);
        $options->set('tempDir', sys_get_temp_dir());
        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        $content = $dompdf->output();
        $type = 'application/pdf';
    }

    return ['content' => $content, 'type' => $type, 'filename' => 'laporan-pesanan-' . date('Y-m-d') . '.' . $format];
}
