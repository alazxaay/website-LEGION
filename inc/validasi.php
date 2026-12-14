<?php
/**
 * Validasi form laptop (tambah dan ubah).
 */

require_once __DIR__ . '/fungsi.php';

/**
 * @param array    $input     biasanya $_POST
 * @param int|null $idSendiri id laptop yang sedang diubah (null saat tambah), supaya kode sendiri tidak dianggap bentrok
 * @param bool     $baru      true saat tambah: stok awal ikut divalidasi
 * @return array{0: array, 1: array} [data bersih, daftar galat per kolom]
 */
function validasi_laptop(array $input, ?int $idSendiri, bool $baru): array
{
    $teks = static fn(string $k): string => trim((string) ($input[$k] ?? ''));

    $data = [
        'kode'        => strtoupper($teks('kode')),
        'nama'        => $teks('nama'),
        'merek'       => $teks('merek'),
        'kondisi'     => $teks('kondisi'),
        'kategori'    => $teks('kategori'),
        'prosesor'    => $teks('prosesor'),
        'ram'         => $teks('ram'),
        'penyimpanan' => $teks('penyimpanan'),
        'gpu'         => $teks('gpu'),
        'harga'       => $teks('harga'),
        'garansi_bulan' => $teks('garansi_bulan'),
        'stok'        => $teks('stok'),
    ];
    $galat = [];

    if ($data['kode'] === '' || !preg_match('/^[A-Z0-9-]{2,20}$/', $data['kode'])) {
        $galat['kode'] = 'Kode 2 sampai 20 karakter: huruf, angka, atau tanda hubung.';
    } else {
        $sql    = 'SELECT COUNT(*) FROM laptop WHERE kode = ?' . ($idSendiri ? ' AND id <> ?' : '');
        $st     = db()->prepare($sql);
        $st->execute($idSendiri ? [$data['kode'], $idSendiri] : [$data['kode']]);
        if ((int) $st->fetchColumn() > 0) {
            $galat['kode'] = 'Kode ini sudah dipakai laptop lain.';
        }
    }

    if (mb_strlen($data['nama']) < 2 || mb_strlen($data['nama']) > 120) {
        $galat['nama'] = 'Nama laptop 2 sampai 120 karakter.';
    }

    if ($data['merek'] === '' || mb_strlen($data['merek']) > 50) {
        $galat['merek'] = 'Merek wajib diisi, maksimal 50 karakter.';
    }

    if (!in_array($data['kondisi'], ['Baru', 'Bekas'], true)) {
        $galat['kondisi'] = 'Pilih kondisi laptop.';
    }

    if (!isset(KATEGORI_LAPTOP[$data['kategori']])) {
        $galat['kategori'] = 'Pilih kategori laptop.';
    }

    if ($data['prosesor'] === '' || mb_strlen($data['prosesor']) > 60) {
        $galat['prosesor'] = 'Prosesor wajib diisi, maksimal 60 karakter.';
    }

    if ($data['ram'] === '' || mb_strlen($data['ram']) > 20) {
        $galat['ram'] = 'RAM wajib diisi, contoh: 8 GB.';
    }

    if ($data['penyimpanan'] === '' || mb_strlen($data['penyimpanan']) > 30) {
        $galat['penyimpanan'] = 'Penyimpanan wajib diisi, contoh: 512 GB SSD.';
    }

    if (mb_strlen($data['gpu']) > 60) {
        $galat['gpu'] = 'GPU maksimal 60 karakter.';
    }

    $harga = ke_rupiah($data['harga'], 500000000);
    if ($harga === null || $harga < 1) {
        $galat['harga'] = 'Harga berupa angka lebih dari 0, contoh: 5299000.';
    } else {
        $data['harga'] = $harga;
    }

    $gar = ke_int($data['garansi_bulan'], 0, 60);
    if ($gar === null) {
        $galat['garansi_bulan'] = 'Masa garansi berupa angka bulan, 0 sampai 60.';
    } else {
        $data['garansi_bulan'] = $gar;
    }

    if ($baru) {
        $stok = ke_int($data['stok'], 0, 9999);
        if ($stok === null) {
            $galat['stok'] = 'Stok awal berupa angka 0 sampai 9999.';
        } else {
            $data['stok'] = $stok;
        }
    }

    return [$data, $galat];
}
