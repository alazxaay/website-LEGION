<?php
require_once __DIR__ . '/../inc/data.php';
wajib_peran('admin');

$pdo = db();
[$hariA, $hariB] = rentang_hari(date('Y-m-d'));

$totalUnit = (int) $pdo->query('SELECT COALESCE(SUM(stok), 0) FROM laptop')->fetchColumn();

$st = $pdo->prepare('SELECT COALESCE(SUM(total), 0) FROM penjualan WHERE tanggal >= ? AND tanggal < ? AND status IN (' . STATUS_SAH . ')');
$st->execute([$hariA, $hariB]);
$penjualanHariIni = (int) $st->fetchColumn();

$st = $pdo->prepare('SELECT COUNT(*) FROM laptop WHERE stok <= ?');
$st->execute([STOK_MENIPIS]);
$jumlahMenipis = (int) $st->fetchColumn();

$komplainTerbuka = (int) $pdo->query("SELECT COUNT(*) FROM komplain WHERE status IN ('baru', 'diproses')")->fetchColumn();

$st = $pdo->prepare('SELECT nama, kondisi, stok FROM laptop WHERE stok <= ? ORDER BY stok, nama LIMIT 5');
$st->execute([STOK_MENIPIS]);
$menipis = $st->fetchAll();

$komplainBaru = $pdo->query(
    'SELECT k.id, k.no_tiket, k.isi, k.status, u.nama AS pelanggan
     FROM komplain k JOIN users u ON u.id = k.pelanggan_id
     ORDER BY k.dibuat DESC, k.id DESC LIMIT 5'
)->fetchAll();

$terakhir = $pdo->query(
    'SELECT p.id, p.no_nota, p.nama_pelanggan, p.total, p.status, ' . SQL_ITEM_PERTAMA . '
     FROM penjualan p ORDER BY p.tanggal DESC, p.id DESC LIMIT 5'
)->fetchAll();

$peran = 'admin';
$judul = 'Dashboard';
$sub   = 'Ringkasan toko hari ini.';
$aktif = 'dashboard';
$aksi  = '<a class="tombol tombol-primer" href="' . e(url('admin/mutasi/')) . '">Catat barang masuk</a>';
require __DIR__ . '/../inc/header.php';
?>
<div class="grid-stat">
    <div class="kartu stat"><div class="stat-label">Total unit di stok</div><div class="stat-nilai"><?= e(angka($totalUnit)) ?></div></div>
    <div class="kartu stat"><div class="stat-label">Penjualan hari ini</div><div class="stat-nilai"><?= e(rupiah($penjualanHariIni)) ?></div></div>
    <div class="kartu stat"><div class="stat-label">Stok menipis</div><div class="stat-nilai"><?= e(angka($jumlahMenipis)) ?></div></div>
    <div class="kartu stat"><div class="stat-label">Komplain terbuka</div><div class="stat-nilai"><?= e(angka($komplainTerbuka)) ?></div></div>
</div>

<div class="grid-2" style="margin-top: var(--ruang-4)">
    <section class="kartu" aria-labelledby="h-menipis">
        <h2 class="kartu-judul" id="h-menipis">Stok menipis</h2>
        <?php if (!$menipis): ?>
            <p class="teks-2">Semua laptop stoknya masih aman.</p>
        <?php else: ?>
            <div class="tabel-bungkus">
                <table class="tabel tabel-kartu">
                    <thead><tr><th scope="col">Laptop</th><th scope="col">Kondisi</th><th scope="col">Sisa</th></tr></thead>
                    <tbody>
                    <?php foreach ($menipis as $l): ?>
                        <tr>
                            <td data-label="Laptop"><?= e($l['nama']) ?></td>
                            <td data-label="Kondisi"><?= e($l['kondisi']) ?></td>
                            <td data-label="Sisa"><?= badge((int) $l['stok'] === 0 ? 'Habis' : (int) $l['stok'] . ' unit', (int) $l['stok'] === 0 ? 'merah' : 'kuning') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <a class="tautan-lain" href="<?= e(url('admin/stok/')) ?>">Lihat semua stok</a>
    </section>

    <section class="kartu" aria-labelledby="h-komplain">
        <h2 class="kartu-judul" id="h-komplain">Komplain terbaru</h2>
        <?php if (!$komplainBaru): ?>
            <p class="teks-2">Belum ada komplain.</p>
        <?php else: ?>
            <div class="tabel-bungkus">
                <table class="tabel tabel-kartu">
                    <thead><tr><th scope="col">Pelanggan</th><th scope="col">Masalah</th><th scope="col">Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($komplainBaru as $k): ?>
                        <tr>
                            <td data-label="Pelanggan"><?= e($k['pelanggan']) ?></td>
                            <td data-label="Masalah"><a href="<?= e(url('admin/komplain/?id=' . (int) $k['id'])) ?>"><?= e(ringkas($k['isi'], 34)) ?></a></td>
                            <td data-label="Status"><?= badge_komplain($k['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <a class="tautan-lain" href="<?= e(url('admin/komplain/')) ?>">Lihat semua komplain</a>
    </section>
</div>

<section class="kartu" style="margin-top: var(--ruang-4)" aria-labelledby="h-terakhir">
    <h2 class="kartu-judul" id="h-terakhir">Penjualan terakhir</h2>
    <?php if (!$terakhir): ?>
        <p class="teks-2">Belum ada penjualan.</p>
    <?php else: ?>
        <div class="tabel-bungkus">
            <table class="tabel tabel-kartu">
                <thead><tr><th scope="col">No. nota</th><th scope="col">Pelanggan</th><th scope="col">Laptop</th><th scope="col">Total</th><th scope="col">Status</th></tr></thead>
                <tbody>
                <?php foreach ($terakhir as $p): ?>
                    <tr>
                        <td data-label="No. nota"><a class="kode" href="<?= e(url('admin/penjualan/detail.php?id=' . (int) $p['id'])) ?>"><?= e($p['no_nota']) ?></a></td>
                        <td data-label="Pelanggan"><?= e($p['nama_pelanggan']) ?></td>
                        <td data-label="Laptop"><?= e(teks_item_pertama($p)) ?></td>
                        <td data-label="Total"><?= e(rupiah($p['total'])) ?></td>
                        <td data-label="Status"><?= badge_status_jual($p['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../inc/footer.php'; ?>
