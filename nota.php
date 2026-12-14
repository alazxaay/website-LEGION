<?php
/**
 * Nota A4 dan struk 80 mm. Dipakai admin (semua nota) dan customer (hanya pesanannya sendiri).
 * ?id=...  &format=struk untuk struk, tanpa format untuk nota A4.
 */
require_once __DIR__ . '/inc/data.php';

$user = user_sekarang();
if ($user === null) {
    redirect('login.php');
}

$id = ke_int($_GET['id'] ?? null, 1);
if ($id === null) {
    redirect(beranda_peran($user['peran']));
}

$pdo = db();
$st  = $pdo->prepare('SELECT p.*, k.nama AS nama_kasir FROM penjualan p LEFT JOIN users k ON k.id = p.kasir_id WHERE p.id = ?');
$st->execute([$id]);
$p = $st->fetch();

// Customer hanya boleh melihat nota miliknya. Respons yang sama untuk "tidak ada" dan "bukan milikmu".
if (!$p || ($user['peran'] === 'customer' && (int) $p['pelanggan_id'] !== (int) $user['id'])) {
    flash('galat', 'Nota tidak ditemukan.');
    redirect(beranda_peran($user['peran']));
}

$st = $pdo->prepare('SELECT * FROM penjualan_item WHERE penjualan_id = ? ORDER BY id');
$st->execute([$id]);
$items = $st->fetchAll();

$struk = ($_GET['format'] ?? '') === 'struk';
$baru  = isset($_GET['baru']);
$kasir = $p['nama_kasir'] ?: 'Admin';

$lunas = in_array($p['status'], ['dibayar', 'diproses', 'dikirim', 'selesai'], true);
if ($p['status'] === 'dibatalkan') {
    [$stempel, $kelasStempel] = ['Dibatalkan', 'batal'];
} elseif ($lunas) {
    [$stempel, $kelasStempel] = ['Lunas', ''];
} else {
    [$stempel, $kelasStempel] = ['Belum bayar', 'belum'];
}

$kembali = $user['peran'] === 'admin' ? 'admin/penjualan/detail.php?id=' . $id : 'customer/detail.php?id=' . $id;
$judulHalaman = ($struk ? 'Struk ' : 'Nota ') . $p['no_nota'];

// Garansi: laptop dengan garansi terpanjang di nota ini
$garansiBaris = [];
foreach ($items as $it) {
    if ($it['laptop_id'] && (int) $it['garansi_bulan'] > 0) {
        $garansiBaris[] = $it['nama'] . ': ' . teks_garansi(garansi_info($p['tanggal'], (int) $it['garansi_bulan']));
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <title><?= e($judulHalaman) ?> | <?= e(NAMA_TOKO) ?></title>
    <meta name="robots" content="noindex">
    <?php require __DIR__ . '/inc/kepala_dasar.php'; ?>
    <?php if ($struk): ?><style>@media print { @page { size: 80mm auto; margin: 4mm; } }</style><?php endif; ?>
</head>
<body>
<div class="kertas-latar">
    <?php if ($baru): ?>
        <div class="pesan pesan-sukses" role="status" style="max-width: 52rem; margin: 0 auto var(--ruang-4)">
            <?= ikon('sukses') ?><span>Pesanan berhasil dibuat. Ini struk pemesananmu. Simpan sebagai bukti pembelian dan garansi.</span>
        </div>
    <?php endif; ?>

    <div class="bar-cetak">
        <button type="button" class="tombol tombol-primer" data-cetak><?= ikon('cetak') ?>Cetak</button>
        <a class="tombol tombol-garis" href="<?= e(url('nota.php?id=' . $id . ($struk ? '' : '&format=struk'))) ?>"><?= $struk ? 'Lihat nota A4' : 'Lihat struk' ?></a>
        <a class="tombol tombol-garis" href="<?= e(url($kembali)) ?>"><?= $user['peran'] === 'admin' ? 'Kembali ke nota' : 'Lihat pesananku' ?></a>
    </div>

<?php if ($struk): ?>
    <article class="struk" aria-label="Struk <?= e($p['no_nota']) ?>">
        <h1><?= e(NAMA_TOKO) ?></h1>
        <p class="struk-tengah"><?= e(ALAMAT_TOKO) ?><br>WA <?= e(TAMPIL_WA) ?></p>
        <hr class="struk-garis">
        <div class="struk-baris"><span>No.</span><span><?= e($p['no_nota']) ?></span></div>
        <div class="struk-baris"><span>Tanggal</span><span><?= e(tanggal_id($p['tanggal'], true)) ?></span></div>
        <div class="struk-baris"><span>Kasir</span><span><?= e($kasir) ?></span></div>
        <div class="struk-baris"><span>Pelanggan</span><span><?= e($p['nama_pelanggan']) ?></span></div>
        <hr class="struk-garis">
        <?php foreach ($items as $it): ?>
            <div class="struk-item">
                <div class="nama"><?= e($it['nama']) ?></div>
                <div class="struk-baris"><span><?= (int) $it['qty'] ?> x <?= e(angka($it['harga'])) ?></span><span><?= e(angka($it['subtotal'])) ?></span></div>
                <?php if ($it['no_seri']): ?><div>S/N <?= e($it['no_seri']) ?></div><?php endif; ?>
            </div>
        <?php endforeach; ?>
        <hr class="struk-garis">
        <div class="struk-baris"><span>Subtotal</span><span><?= e(angka($p['subtotal'])) ?></span></div>
        <?php if ((int) $p['diskon'] > 0): ?><div class="struk-baris"><span>Diskon</span><span><?= e(angka($p['diskon'])) ?></span></div><?php endif; ?>
        <div class="struk-baris struk-total"><span>TOTAL</span><span><?= e(angka($p['total'])) ?></span></div>
        <div class="struk-baris"><span>Bayar (<?= e(METODE_BAYAR[$p['metode']] ?? '') ?>)</span><span><?= e(angka($p['dibayar'])) ?></span></div>
        <?php if ((int) $p['kembalian'] > 0): ?><div class="struk-baris"><span>Kembali</span><span><?= e(angka($p['kembalian'])) ?></span></div><?php endif; ?>
        <div class="struk-baris"><span>Status</span><span><?= e($stempel) ?></span></div>
        <hr class="struk-garis">
        <?php foreach ($garansiBaris as $g): ?><p class="struk-tengah"><?= e($g) ?></p><?php endforeach; ?>
        <p class="struk-tengah">Simpan struk ini sebagai bukti garansi.</p>
        <p class="struk-tengah tebal" style="margin-top: var(--ruang-2)">TERIMA KASIH</p>
    </article>

<?php else: ?>
    <article class="kertas" aria-label="Nota <?= e($p['no_nota']) ?>">
        <div class="nota-kepala">
            <div class="nota-toko">
                <?= logo() ?>
                <div><strong><?= e(NAMA_TOKO) ?></strong><span><?= e(TAGLINE_TOKO) ?></span></div>
            </div>
            <div class="nota-alamat"><?= e(ALAMAT_TOKO) ?><br>WhatsApp <?= e(TAMPIL_WA) ?></div>
        </div>

        <div class="nota-judul">
            <h1>Nota penjualan</h1>
            <span class="nota-stempel <?= e($kelasStempel) ?>"><?= e($stempel) ?></span>
        </div>

        <dl class="nota-meta">
            <div><dt>No. nota</dt><dd><?= e($p['no_nota']) ?></dd></div>
            <div><dt>Pelanggan</dt><dd><?= e($p['nama_pelanggan']) ?></dd></div>
            <div><dt>Tanggal</dt><dd><?= e(tanggal_id($p['tanggal'], true)) ?></dd></div>
            <div><dt>No. HP</dt><dd><?= e($p['no_hp'] ?: '-') ?></dd></div>
            <div><dt>Kasir</dt><dd><?= e($kasir) ?></dd></div>
            <div><dt>Alamat</dt><dd><?= e($p['alamat'] ?: '-') ?></dd></div>
        </dl>

        <div class="tabel-bungkus">
            <table class="tabel nota-tabel">
                <thead><tr><th scope="col">No</th><th scope="col">Barang</th><th scope="col" class="angka">Qty</th><th scope="col" class="angka">Harga</th><th scope="col" class="angka">Subtotal</th></tr></thead>
                <tbody>
                <?php foreach ($items as $i => $it): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td>
                            <strong><?= e($it['nama']) ?></strong>
                            <?php if ($it['no_seri'] || $it['keterangan']): ?>
                                <small><?= e(trim(($it['no_seri'] ? 'S/N ' . $it['no_seri'] . ' · ' : '') . ($it['keterangan'] ?? ''), ' ·')) ?></small>
                            <?php endif; ?>
                        </td>
                        <td class="angka"><?= (int) $it['qty'] ?></td>
                        <td class="angka"><?= e(rupiah($it['harga'])) ?></td>
                        <td class="angka"><?= e(rupiah($it['subtotal'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="nota-bawah">
            <div class="nota-garansi">
                <strong>Garansi</strong>
                <?php if ($garansiBaris): ?>
                    <?php foreach ($garansiBaris as $g): ?><p><?= e($g) ?></p><?php endforeach; ?>
                <?php else: ?>
                    <p>Nota ini tidak memuat laptop bergaransi.</p>
                <?php endif; ?>
                <p><?= e(SYARAT_GARANSI) ?></p>
            </div>
            <div class="nota-jumlah">
                <div><span>Subtotal</span><span><?= e(rupiah($p['subtotal'])) ?></span></div>
                <div><span>Diskon</span><span><?= e(rupiah($p['diskon'])) ?></span></div>
                <div class="total"><span>Total</span><span><?= e(rupiah($p['total'])) ?></span></div>
                <div><span>Dibayar (<?= e(METODE_BAYAR[$p['metode']] ?? '') ?>)</span><span><?= e(rupiah($p['dibayar'])) ?></span></div>
                <div><span>Kembalian</span><span><?= e(rupiah($p['kembalian'])) ?></span></div>
            </div>
        </div>

        <div class="nota-ttd">
            <div><p>Pembeli</p><p class="garis"><?= e($p['nama_pelanggan']) ?></p></div>
            <div><p>Hormat kami</p><p class="garis"><?= e($kasir) ?></p></div>
        </div>

        <div class="nota-kaki">
            <p>Terima kasih sudah berbelanja di <?= e(NAMA_TOKO) ?>.</p>
            <p><?= e(KEBIJAKAN_RETUR) ?></p>
        </div>
    </article>
<?php endif; ?>
</div>
</body>
</html>
