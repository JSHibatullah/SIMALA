<?php
function tambahPelanggan(PDO $pdo, array $data): array
{
    $nama = trim($data['nama'] ?? '');
    $no_hp = trim($data['no_hp'] ?? '');
    $alamat = trim($data['alamat'] ?? '');
    $email = trim($data['email'] ?? '');

    if ($nama === '' || $no_hp === '' || $email === '') {
        throw new InvalidArgumentException(
            'Nama, nomor WhatsApp, dan email wajib diisi.'
        );
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Format email tidak valid.');
    }

    $nomorWA = preg_replace('/[^0-9]/', '', $no_hp);

    if (substr($nomorWA, 0, 1) === '0') {
        $nomorWA = '62' . substr($nomorWA, 1);
    }

    if (strlen($nomorWA) < 10 || strlen($nomorWA) > 15) {
        throw new InvalidArgumentException('Nomor WhatsApp tidak valid.');
    }

    // Cek email
    $cekEmail = $pdo->prepare(
        "SELECT id_user FROM users WHERE LOWER(email) = LOWER(:email)"
    );

    $cekEmail->execute([':email' => $email]);

    if ($cekEmail->fetch()) {
        throw new InvalidArgumentException(
            'Email sudah terdaftar. Gunakan email lain.'
        );
    }

    // Password sementara
    $passwordSementara = 'Mala' . random_int(1000, 9999);

    $passwordHash = password_hash(
        $passwordSementara,
        PASSWORD_DEFAULT
    );

    // Simpan pelanggan
    $sql = "INSERT INTO users
                (nama_user, email, password, role, no_hp, alamat)
            VALUES
                (:nama, :email, :password, 'Pelanggan', :no_hp, :alamat)
            RETURNING id_user";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':nama' => $nama,
        ':email' => $email,
        ':password' => $passwordHash,
        ':no_hp' => $no_hp,
        ':alamat' => $alamat
    ]);

    $idPelanggan = $stmt->fetchColumn();

    // Pesan WhatsApp
    $pesan = "Halo {$nama},\n\n"
        . "Akun SI-MALA Laundry kamu berhasil dibuat.\n\n"
        . "Email: {$email}\n"
        . "Password sementara: {$passwordSementara}\n\n"
        . "Silakan login ke SI-MALA dan segera ganti password sementara kamu.\n\n"
        . "Terima kasih telah menggunakan layanan SI-MALA Laundry.";

    $linkWhatsApp = 'https://wa.me/'
        . $nomorWA
        . '?text='
        . urlencode($pesan);

    return [
        'id_user' => (string) $idPelanggan,
        'nama_user' => $nama,
        'no_hp' => $no_hp,
        'alamat' => $alamat,
        'email' => $email,
        'linkWhatsApp' => $linkWhatsApp
    ];
}
