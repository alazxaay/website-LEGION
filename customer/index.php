<?php
require_once __DIR__ . '/../inc/data.php';
$user = wajib_peran('customer');
$pdo  = db();

$st = $pdo->prepare("SELECT COUNT(*) FROM penjualan WHERE pelanggan_id = ? AND status IN ('menunggu_bayar','dibayar','diproses','dikirim')");
$st->execute([$user['id']]);
$aktifJml = (int) $st->fetchColumn();

$st = $pdo->prepare("SELECT COUNT(*) FROM penjualan WHERE pelanggan_id = ? AND status = 'selesai'");
$st->execute([$user['id']]);
$selesaiJml = (int) $st->fetchColumn();

$st = $pdo->prepare("SELECT COUNT(*) FROM komplain WHERE pelanggan_id = ? AND status IN ('baru','diproses')");
$st->execute([$user['id']]);
$komplainJml = (int) $st->fetchColumn();

$st = $pdo->prepare('SELECT * FROM penjualan WHERE pelanggan_id = ? ORDER BY tanggal DESC, id DESC LIMIT 1');
$st->execute([$user['id']]);
$terakhir = $st->fetch();
$itemTerakhir = $terakhir ? (items_pesanan($pdo, [(int) $terakhir['id']])[(int) $terakhir['id']] ?? []) : [];

$peran = 'customer';
$judul = 'Halo, ' . $user['nama'];
$sub   = 'Pantau pesanan dan komplainmu di sini.';
$aktif = 'dashboard';
$aksi  = '<a class="tombol tombol-primer" href="' . e(url('customer/katalog.php')) . '">Lihat katalog</a>';
require __DIR__ . '/../inc/header.php';
?>
<div class="grid-stat" style="grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr))">
    <div class="kartu stat"><div class="stat-label">Pesanan aktif</div><div class="stat-nilai"><?= e(angka($aktifJml)) ?></div></div>
    <div class="kartu stat"><div class="stat-label">Pesanan selesai</div><div class="stat-nilai"><?= e(angka($selesaiJml)) ?></div></div>
    <div class="kartu stat"><div class="stat-label">Komplain terbuka</div><div class="stat-nilai"><?= e(angka($komplainJml)) ?></div></div>
</div>

<section class="kartu" style="margin-top: var(--ruang-4)" aria-labelledby="h-terakhir">
    <?php if (!$terakhir): ?>
        <h2 class="kartu-judul" id="h-terakhir">Belum ada pesanan</h2>
        <p class="teks-2">Pilih laptop di katalog, lalu tekan Pesan. Status pesanan dan masa garansinya akan tampil di sini.</p>
        <a class="tombol tombol-primer" style="margin-top: var(--ruang-4)" href="<?= e(url('customer/katalog.php')) ?>">Buka katalog</a>
    <?php else:
        $g = garansi_pesanan($itemTerakhir, $terakhir['tanggal']); ?>
        <div class="kartu-judul-baris">
            <h2 class="kartu-judul" id="h-terakhir">Pesanan terakhir: <span class="kode"><?= e($terakhir['no_nota']) ?></span></h2>
            <?= badge_status_jual($terakhir['status'], false) ?>
        </div>
        <p class="teks-2"><?= e(($itemTerakhir[0]['nama'] ?? '') . (count($itemTerakhir) > 1 ? ' +' . (count($itemTerakhir) - 1) . ' lainnya' : '')) ?> · <?= e(rupiah($terakhir['total'])) ?></p>
        <?php if ($g['akhir'] !== null && $terakhir['status'] !== 'dibatalkan'): ?><p class="teks-2 teks-s"><?= e(teks_garansi($g)) ?></p><?php endif; ?>
        <?= progres_pesanan($terakhir['status']) ?>
        <a class="tautan-lain" href="<?= e(url('customer/pesanan.php')) ?>">Lihat semua pesanan</a>
    <?php endif; ?>
</section>

<div class="grid-2" style="margin-top: var(--ruang-4)">
    <section class="kartu" aria-labelledby="h-bantuan">
        <h2 class="kartu-judul" id="h-bantuan">Butuh bantuan?</h2>
        <p class="teks-2" style="margin-bottom: var(--ruang-4)">Laptop bermasalah selama masa garansi? Kirim komplain, tim kami akan membalas.</p>
        <a class="tombol tombol-primer" href="<?= e(url('customer/komplain.php')) ?>">Ajukan komplain</a>
    </section>
    <section class="kartu" aria-labelledby="h-cari">
        <h2 class="kartu-judul" id="h-cari">Cari laptop baru?</h2>
        <p class="teks-2" style="margin-bottom: var(--ruang-4)">Lihat laptop baru dan bekas yang tersedia di toko.</p>
        <a class="tombol tombol-primer" href="<?= e(url('customer/katalog.php')) ?>">Buka katalog</a>
    </section>
</div>
<?php require __DIR__ . '/../inc/footer.php'; ?>
