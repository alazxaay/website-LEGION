<?php
require_once __DIR__ . '/../../inc/data.php';
require_once __DIR__ . '/../../inc/validasi.php';
$admin = wajib_peran('admin');

$mode  = 'tambah';
$data  = ['kode' => '', 'nama' => '', 'merek' => '', 'kondisi' => '', 'kategori' => '', 'prosesor' => '', 'ram' => '',
          'penyimpanan' => '', 'gpu' => '', 'harga' => '', 'garansi_bulan' => '12', 'stok' => '0'];
$galat = [];

if (adalah_post()) {
    wajib_csrf('admin/stok/tambah.php');

    [$bersih, $galat] = validasi_laptop($_POST, null, true);
    $data = array_merge($data, array_map('strval', $bersih));

    $foto = null;
    if (!$galat) {
        try {
            $foto = unggah_gambar('foto', 'laptop');
        } catch (UsahaGalat $e) {
            $galat['foto'] = $e->getMessage();
        }
    }

    if (!$galat) {
        $pdo = db();
        try {
            dalam_transaksi($pdo, static function () use ($pdo, $bersih, $foto, $admin) {
                // Laptop dibuat dengan stok 0; stok awal masuk lewat mutasi supaya riwayat selalu lengkap.
                $pdo->prepare(
                    'INSERT INTO laptop (kode, nama, merek, kondisi, kategori, prosesor, ram, penyimpanan, gpu, harga, garansi_bulan, stok, foto, dibuat)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)'
                )->execute([
                    $bersih['kode'], $bersih['nama'], $bersih['merek'], $bersih['kondisi'], $bersih['kategori'],
                    $bersih['prosesor'], $bersih['ram'], $bersih['penyimpanan'], $bersih['gpu'], $bersih['harga'],
                    $bersih['garansi_bulan'], $foto, date('Y-m-d H:i:s'),
                ]);
                $id = (int) $pdo->lastInsertId();

                if ($bersih['stok'] > 0) {
                    mutasi_stok($pdo, $id, 'masuk', $bersih['stok'], date('Y-m-d'), 'Stok awal', $admin['id']);
                }
            });

            flash('sukses', $bersih['nama'] . ' sudah ditambahkan.');
            redirect('admin/stok/');
        } catch (PDOException $e) {
            hapus_unggahan($foto);
            if ($e->getCode() === '23000') {
                $galat['kode'] = 'Kode ini sudah dipakai laptop lain.';
            } else {
                error_log('Tambah laptop gagal: ' . $e->getMessage());
                $galat['umum'] = 'Laptop belum tersimpan karena ada masalah di server. Coba lagi.';
            }
        }
    }
}

$peran = 'admin';
$judul = 'Tambah laptop';
$sub   = 'Isi data laptop yang baru masuk ke toko.';
$aktif = 'stok';
require __DIR__ . '/../../inc/header.php';
require __DIR__ . '/_form.php';
require __DIR__ . '/../../inc/footer.php';
