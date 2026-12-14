<?php
require_once __DIR__ . '/../../inc/laporan_ui.php';
wajib_peran('admin');
$pdo = db();

// Minggu dihitung Senin sampai Minggu, mengikuti tanggal yang dipilih.
$dipilih = ke_tanggal($_GET['tanggal'] ?? null) ?? date('Y-m-d');
$dt      = new DateTime($dipilih);
$selisih = (int) $dt->format('N') - 1;
$senin   = (clone $dt)->modify('-' . $selisih . ' days')->format('Y-m-d');
$minggu  = (new DateTime($senin))->modify('+6 days')->format('Y-m-d');

$lap = laporan_rentang($pdo, $senin, $minggu);

$namaHari = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

$peran = 'admin';
$judul = 'Laporan Mingguan';
$sub   = 'Rekap ' . tanggal_panjang($senin) . ' sampai ' . tanggal_panjang($minggu) . '.';
$aktif = 'mingguan';
$aksi  = '<form method="get" class="baris tidak-dicetak">'
       . '<label class="sr-only" for="tanggal">Pilih tanggal di minggu yang diinginkan</label>'
       . '<input class="input" style="width: auto" type="date" id="tanggal" name="tanggal" value="' . e($dipilih) . '" max="' . e(date('Y-m-d')) . '" data-otomatis>'
       . '<noscript><button class="tombol tombol-garis tombol-kecil" type="submit">Tampilkan</button></noscript></form>'
       . laporan_tombol_cetak();

require __DIR__ . '/../../inc/header.php';
laporan_petunjuk_pdf();

laporan_stat([
    ['Total penjualan', rupiah($lap['total'])],
    ['Jumlah transaksi', angka(count($lap['transaksi']))],
    ['Unit terjual', angka($lap['unit'])],
    ['Komplain masuk', angka($lap['komplain'])],
]);
?>
<section class="kartu" style="margin-top: var(--ruang-4)" aria-labelledby="h-hari">
    <h2 class="kartu-judul" id="h-hari">Penjualan per hari</h2>
    <div class="tabel-bungkus">
        <table class="tabel tabel-padat tabel-kartu">
            <thead><tr><th scope="col">Hari</th><th scope="col">Tanggal</th><th scope="col" class="angka">Transaksi</th><th scope="col" class="angka">Nominal</th></tr></thead>
            <tbody>
            <?php for ($i = 0; $i < 7; $i++):
                $tg = (new DateTime($senin))->modify('+' . $i . ' days')->format('Y-m-d');
                $d  = $lap['per_hari'][$tg] ?? ['transaksi' => 0, 'nominal' => 0]; ?>
                <tr>
                    <td data-label="Hari"><?= e($namaHari[$i + 1]) ?></td>
                    <td data-label="Tanggal"><?= e(tanggal_id($tg)) ?></td>
                    <td data-label="Transaksi" class="angka"><?= e(angka($d['transaksi'])) ?></td>
                    <td data-label="Nominal" class="angka"><?= e(rupiah($d['nominal'])) ?></td>
                </tr>
            <?php endfor; ?>
            </tbody>
            <tfoot><tr><td colspan="2" data-label="">Total minggu ini</td><td class="angka" data-label="Transaksi"><?= e(angka(count($lap['transaksi']))) ?></td><td class="angka" data-label="Nominal"><?= e(rupiah($lap['total'])) ?></td></tr></tfoot>
        </table>
    </div>
</section>

<div class="grid-2" style="margin-top: var(--ruang-4)">
    <section class="kartu" aria-labelledby="h-metode"><h2 class="kartu-judul" id="h-metode">Pembayaran per metode</h2><?php laporan_tabel_metode($lap['per_metode']); ?></section>
    <section class="kartu" aria-labelledby="h-stok"><h2 class="kartu-judul" id="h-stok">Pergerakan stok</h2><?php laporan_tabel_stok($lap['stok']); ?></section>
</div>
<?php require __DIR__ . '/../../inc/footer.php'; ?>
