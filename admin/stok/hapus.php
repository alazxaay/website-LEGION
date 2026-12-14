<?php
require_once __DIR__ . '/../../inc/data.php';
wajib_peran('admin');

$pdo = db();
$id  = ke_int($_POST['id'] ?? $_GET['id'] ?? null, 1);

if ($id === null) {
    redirect('admin/stok/');
}

$st = $pdo->prepare('SELECT * FROM laptop WHERE id = ?');
$st->execute([$id]);
$laptop = $st->fetch();

if (!$laptop) {
    flash('galat', 'Laptop tidak ditemukan. Mungkin sudah dihapus.');
    redirect('admin/stok/');
}

if (adalah_post()) {
    wajib_csrf('admin/stok/');

    try {
        dalam_transaksi($pdo, static function () use ($pdo, $id) {
            $st = $pdo->prepare('SELECT COUNT(*) FROM penjualan_item WHERE laptop_id = ?');
            $st->execute([$id]);
            if ((int) $st->fetchColumn() > 0) {
                throw new UsahaGalat('Laptop ini sudah pernah terjual dan tercatat di nota, jadi tidak bisa dihapus. Kosongkan stoknya lewat Barang Masuk/Keluar.');
            }
            // Riwayat mutasi ikut terhapus otomatis (ON DELETE CASCADE).
            $pdo->prepare('DELETE FROM laptop WHERE id = ?')->execute([$id]);
        });

        hapus_unggahan($laptop['foto']);
        flash('sukses', $laptop['nama'] . ' sudah dihapus.');
    } catch (UsahaGalat $e) {
        flash('galat', $e->getMessage());
    } catch (PDOException $e) {
        error_log('Hapus laptop gagal: ' . $e->getMessage());
        flash('galat', $e->getCode() === '23000'
            ? 'Laptop ini masih dipakai data lain, jadi tidak bisa dihapus.'
            : 'Laptop belum terhapus karena ada masalah di server. Coba lagi.');
    }

    redirect('admin/stok/');
}

// Cadangan tanpa JavaScript: halaman konfirmasi.
$peran = 'admin';
$judul = 'Hapus laptop';
$sub   = 'Periksa dulu sebelum menghapus.';
$aktif = 'stok';
require __DIR__ . '/../../inc/header.php';
?>
<div class="kartu" style="max-width: 32rem">
    <p>Hapus <strong><?= e($laptop['nama']) ?></strong> (<?= e($laptop['kode']) ?>) dari daftar stok? Tindakan ini tidak bisa dibatalkan.</p>
    <form method="post" class="baris" style="margin-top: var(--ruang-4)" data-cegah-ganda>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <button type="submit" class="tombol tombol-bahaya">Ya, hapus</button>
        <a class="tombol tombol-garis" href="<?= e(url('admin/stok/')) ?>">Batal</a>
    </form>
</div>
<?php require __DIR__ . '/../../inc/footer.php'; ?>
