<?php
require_once __DIR__ . '/../../inc/laporan_ui.php';
wajib_peran('admin');
$pdo = db();

$bulan = ke_bulan($_GET['bulan'] ?? null) ?? date('Y-m');
$edit  = isset($_GET['edit']);
$balik = 'admin/laporan/bulanan.php?bulan=' . $bulan;

laporan_proses_catatan('bulanan', $bulan, $balik);

$lap     = laporan_bulanan($pdo, $bulan);
$catatan = ambil_catatan_laporan($pdo, 'bulanan', $bulan);

$peran = 'admin';
$judul = 'Laporan Bulanan';
$sub   = 'Rekap penjualan, laptop terlaris, stok, dan komplain selama ' . bulan_panjang($bulan) . '.';
$aktif = 'bulanan';

$aksi = '<form method="get" class="baris tidak-dicetak">'
      . '<label class="sr-only" for="bulan">Bulan laporan</label>'
      . '<input class="input" style="width: auto" type="month" id="bulan" name="bulan" value="' . e($bulan) . '" max="' . e(date('Y-m')) . '" data-otomatis>'
      . '<noscript><button class="tombol tombol-garis tombol-kecil" type="submit">Tampilkan</button></noscript></form>';
if ($edit) {
    $aksi .= '<a class="tombol tombol-garis tombol-kecil" href="' . e(url($balik)) . '">Batal</a>'
           . '<button class="tombol tombol-primer tombol-kecil" type="submit" form="form-catatan">Simpan perubahan</button>';
} else {
    $aksi .= '<a class="tombol tombol-garis tombol-kecil" href="' . e(url($balik . '&edit=1')) . '">Edit laporan</a>';
}
$aksi .= laporan_tombol_cetak();

// Grafik batang penjualan per hari (SVG, tanpa library)
$hari   = $lap['per_hari'];
$maks   = max(1, max($hari));
$lebar  = 720;
$tinggi = 220;
$kiri   = 8;
$bawah  = 24;
$n      = count($hari);
$slot   = ($lebar - $kiri) / $n;
$batang = max(4, $slot * 0.62);

require __DIR__ . '/../../inc/header.php';
laporan_petunjuk_pdf();
laporan_catatan_ui($catatan, $edit, 'Mode edit laporan', 'Contoh: penyebab penjualan naik atau turun, rencana bulan depan');

laporan_stat([
    ['Total penjualan', rupiah($lap['total'])],
    ['Jumlah transaksi', angka($lap['jumlah'])],
    ['Unit terjual', angka($lap['unit'])],
    ['Barang masuk', angka($lap['stok']['masuk'])],
]);
?>
<section class="kartu" style="margin-top: var(--ruang-4)" aria-labelledby="h-grafik">
    <h2 class="kartu-judul" id="h-grafik">Penjualan per hari</h2>
    <?php if ($lap['total'] === 0): ?>
        <p class="teks-2">Belum ada penjualan pada bulan ini.</p>
    <?php else: ?>
        <svg class="grafik" viewBox="0 0 <?= $lebar ?> <?= $tinggi ?>" role="img" aria-labelledby="judul-grafik">
            <title id="judul-grafik">Grafik batang penjualan per hari selama <?= e(bulan_panjang($bulan)) ?>. Tertinggi <?= e(rupiah($maks)) ?>.</title>
            <?php for ($g = 0; $g <= 4; $g++): $y = ($tinggi - $bawah) - ($tinggi - $bawah - 14) * $g / 4; ?>
                <line class="grafik-garis" x1="0" x2="<?= $lebar ?>" y1="<?= round($y, 1) ?>" y2="<?= round($y, 1) ?>"></line>
            <?php endfor; ?>
            <?php foreach ($hari as $d => $nilai):
                $t = ($tinggi - $bawah - 14) * $nilai / $maks;
                $x = $kiri + ($d - 1) * $slot + ($slot - $batang) / 2; ?>
                <?php if ($nilai > 0): ?>
                    <rect class="grafik-batang" x="<?= round($x, 1) ?>" y="<?= round($tinggi - $bawah - $t, 1) ?>" width="<?= round($batang, 1) ?>" height="<?= round($t, 1) ?>" rx="2"><title><?= (int) $d ?> <?= e(nama_bulan((int) substr($bulan, 5, 2))) ?>: <?= e(rupiah($nilai)) ?></title></rect>
                <?php endif; ?>
                <?php if ($d === 1 || $d % 5 === 0): ?>
                    <text class="grafik-teks" x="<?= round($x + $batang / 2, 1) ?>" y="<?= $tinggi - 6 ?>" text-anchor="middle"><?= (int) $d ?></text>
                <?php endif; ?>
            <?php endforeach; ?>
        </svg>
        <p class="petunjuk">Garis atas grafik setara <?= e(rupiah($maks)) ?>. Angka di bawah adalah tanggal.</p>
    <?php endif; ?>
</section>

<div class="grid-2" style="margin-top: var(--ruang-4)">
    <section class="kartu" aria-labelledby="h-minggu">
        <h2 class="kartu-judul" id="h-minggu">Rekap per minggu</h2>
        <div class="tabel-bungkus">
            <table class="tabel tabel-padat tabel-kartu">
                <thead><tr><th scope="col">Minggu</th><th scope="col" class="angka">Transaksi</th><th scope="col" class="angka">Unit</th><th scope="col" class="angka">Penjualan</th></tr></thead>
                <tbody>
                <?php foreach ($lap['per_minggu'] as $no => $m): ?>
                    <tr>
                        <td data-label="Minggu">Minggu <?= (int) $no ?></td>
                        <td data-label="Transaksi" class="angka"><?= e(angka($m['transaksi'])) ?></td>
                        <td data-label="Unit" class="angka"><?= e(angka($m['unit'])) ?></td>
                        <td data-label="Penjualan" class="angka"><?= e(rupiah($m['nominal'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot><tr><td data-label="">Total</td><td class="angka" data-label="Transaksi"><?= e(angka($lap['jumlah'])) ?></td><td class="angka" data-label="Unit"><?= e(angka($lap['unit'])) ?></td><td class="angka" data-label="Penjualan"><?= e(rupiah($lap['total'])) ?></td></tr></tfoot>
            </table>
        </div>
        <p class="petunjuk">Minggu 1 tanggal 1 sampai 7, minggu 2 tanggal 8 sampai 14, minggu 3 tanggal 15 sampai 21, minggu 4 tanggal 22 sampai akhir bulan.</p>
    </section>

    <section class="kartu" aria-labelledby="h-laris">
        <h2 class="kartu-judul" id="h-laris">Laptop terlaris</h2>
        <?php if (!$lap['terlaris']): ?>
            <p class="teks-2">Belum ada laptop terjual.</p>
        <?php else: ?>
            <div class="tabel-bungkus">
                <table class="tabel tabel-padat tabel-kartu">
                    <thead><tr><th scope="col">#</th><th scope="col">Laptop</th><th scope="col" class="angka">Unit</th><th scope="col" class="angka">Pendapatan</th></tr></thead>
                    <tbody>
                    <?php foreach ($lap['terlaris'] as $i => $t): ?>
                        <tr>
                            <td data-label="#"><?= $i + 1 ?></td>
                            <td data-label="Laptop"><?= e($t['nama']) ?></td>
                            <td data-label="Unit" class="angka"><?= e(angka($t['unit'])) ?></td>
                            <td data-label="Pendapatan" class="angka"><?= e(rupiah($t['pendapatan'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<div class="grid-2" style="margin-top: var(--ruang-4)">
    <section class="kartu" aria-labelledby="h-kompl">
        <h2 class="kartu-judul" id="h-kompl">Ringkasan komplain</h2>
        <div class="tabel-bungkus">
            <table class="tabel tabel-padat">
                <tbody>
                <tr><td><?= badge_komplain('baru') ?></td><td class="angka"><?= e(angka($lap['komplain']['baru'])) ?></td></tr>
                <tr><td><?= badge_komplain('diproses') ?></td><td class="angka"><?= e(angka($lap['komplain']['diproses'])) ?></td></tr>
                <tr><td><?= badge_komplain('selesai') ?></td><td class="angka"><?= e(angka($lap['komplain']['selesai'])) ?></td></tr>
                </tbody>
            </table>
        </div>
    </section>
    <section class="kartu" aria-labelledby="h-stokb">
        <h2 class="kartu-judul" id="h-stokb">Ringkasan stok akhir bulan</h2>
        <div class="tabel-bungkus">
            <table class="tabel tabel-padat">
                <tbody>
                <tr><td>Stok awal</td><td class="angka"><?= e(angka($lap['stok']['awal'])) ?></td></tr>
                <tr><td>Barang masuk</td><td class="angka"><?= e(angka($lap['stok']['masuk'])) ?></td></tr>
                <tr><td>Barang keluar</td><td class="angka"><?= e(angka($lap['stok']['keluar'])) ?></td></tr>
                </tbody>
                <tfoot><tr><td>Stok akhir</td><td class="angka"><?= e(angka($lap['stok']['akhir'])) ?></td></tr></tfoot>
            </table>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../../inc/footer.php'; ?>
