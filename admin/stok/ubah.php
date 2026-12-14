<?php
require_once __DIR__ . '/../../inc/data.php';
require_once __DIR__ . '/../../inc/validasi.php';
wajib_peran('admin');

$id = ke_int($_GET['id'] ?? null, 1);
if ($id === null) {
    redirect('admin/stok/');
}

$st = db()->prepare('SELECT * FROM laptop WHERE id = ?');
$st->execute([$id]);
$laptop = $st->fetch();

if (!$laptop) {
    flash('galat', 'Laptop tidak ditemukan. Mungkin sudah dihapus.');
    redirect('admin/stok/');
}

$mode  = 'ubah';
$data  = array_map(static fn($v) => (string) $v, $laptop);
$galat = [];

if (adalah_post()) {
    wajib_csrf('admin/stok/ubah.php?id=' . $id);

    [$bersih, $galat] = validasi_laptop($_POST, $id, false);
    $data = array_merge($data, array_map('strval', $bersih));

    $fotoBaru = null;
    if (!$galat) {
        try {
            $fotoBaru = unggah_gambar('foto', 'laptop');
        } catch (UsahaGalat $e) {
            $galat['foto'] = $e->getMessage();
        }
    }

    if (!$galat) {
        try {
            db()->prepare(
                'UPDATE laptop SET kode = ?, nama = ?, merek = ?, kondisi = ?, kategori = ?, prosesor = ?, ram = ?,
                        penyimpanan = ?, gpu = ?, harga = ?, garansi_bulan = ?, foto = ? WHERE id = ?'
            )->execute([
                $bersih['kode'], $bersih['nama'], $bersih['merek'], $bersih['kondisi'], $bersih['kategori'],
                $bersih['prosesor'], $bersih['ram'], $bersih['penyimpanan'], $bersih['gpu'], $bersih['harga'], $bersih['garansi_bulan'],
                $fotoBaru ?? $laptop['foto'], $id,
            ]);

            if ($fotoBaru !== null) {
                hapus_unggahan($laptop['foto']);
            }

            flash('sukses', 'Perubahan ' . $bersih['nama'] . ' sudah disimpan.');
            redirect('admin/stok/');
        } catch (PDOException $e) {
            hapus_unggahan($fotoBaru);
            if ($e->getCode() === '23000') {
                $galat['kode'] = 'Kode ini sudah dipakai laptop lain.';
            } else {
                error_log('Ubah laptop gagal: ' . $e->getMessage());
                $galat['umum'] = 'Perubahan belum tersimpan karena ada masalah di server. Coba lagi.';
            }
        }
    }
}

$peran = 'admin';
$judul = 'Ubah laptop';
$sub   = $laptop['nama'];
$aktif = 'stok';
require __DIR__ . '/../../inc/header.php';
require __DIR__ . '/_form.php';
require __DIR__ . '/../../inc/footer.php';
