<?php
require_once __DIR__ . '/../../inc/laporan_ui.php';
wajib_peran('admin');
$pdo = db();

$tanggal = ke_tanggal($_GET['tanggal'] ?? null) ?? date('Y-m-d');
$edit    = isset($_GET['edit']);
$balik   = 'admin/laporan/harian.php?tanggal=' . $tanggal;

laporan_proses_catatan('harian', $tanggal, $balik);

$lap     = laporan_harian($pdo, $tanggal);
$catatan = ambil_catatan_laporan($pdo, 'harian', $tanggal);

$peran = 'admin';
$judul = 'Laporan Harian';
$sub   = 'Rekap penjualan dan pergerakan stok untuk ' . tanggal_panjang($tanggal) . '.';
$aktif = 'harian';

$aksi = '<form method="get" class="baris tidak-dicetak">'
      . '<label class="sr-only" for="tanggal">Tanggal laporan</label>'
      . '<input class="input" style="width: auto" type="date" id="tanggal" name="tanggal" value="' . e($tanggal) . '" max="' . e(date('Y-m-d')) . '" data-otomatis>'
      . '<noscript><button class="tombol tombol-garis tombol-kecil" type="submit">Tampilkan</button></noscript></form>';
if ($edit) {
    $aksi .= '<a class="tombol tombol-garis tombol-kecil" href="' . e(url($balik)) . '">Batal</a>'
           . '<button class="tombol tombol-primer tombol-kecil" type="submit" form="form-catatan">Simpan perubahan</button>';
} else {
    $aksi .= '<a class="tombol tombol-garis tombol-kecil" href="' . e(url($balik . '&edit=1')) . '">Edit laporan</a>';
}
$aksi .= laporan_tombol_cetak();

require __DIR__ . '/../../inc/header.php';
laporan_petunjuk_pdf();
laporan_catatan_ui($catatan, $edit, 'Mode edit laporan', 'Contoh: kejadian penting hari ini, atau penyebab penjualan naik atau turun');

laporan_stat([
    ['Total penjualan', rupiah($lap['total'])],
    ['Jumlah transaksi', angka(count($lap['transaksi']))],
    ['Unit terjual', angka($lap['unit'])],
    ['Komplain masuk', angka($lap['komplain'])],
]);
?>
<section class="kartu" style="margin-top: var(--ruang-4)" aria-labelledby="h-trx">
    <h2 class="kartu-judul" id="h-trx">Transaksi hari ini</h2>
    <?php if (!$lap['transaksi']): ?>
        <p class="teks-2">Belum ada transaksi pada tanggal ini.</p>
    <?php else: ?>
        <div class="tabel-bungkus">
            <table class="tabel tabel-padat tabel-kartu">
                <thead><tr><th scope="col">Jam</th><th scope="col">No. nota</th><th scope="col">Pelanggan</th><th scope="col">Laptop</th><th scope="col">Metode bayar</th><th scope="col" class="angka">Total</th></tr></thead>
                <tbody>
                <?php foreach ($lap['transaksi'] as $t): ?>
                    <tr>
                        <td data-label="Jam"><?= e(substr($t['tanggal'], 11, 5)) ?></td>
                        <td data-label="No. nota" class="kode"><?= e($t['no_nota']) ?></td>
                        <td data-label="Pelanggan"><?= e($t['nama_pelanggan']) ?></td>
                        <td data-label="Laptop"><?= e(teks_item_pertama($t)) ?></td>
                        <td data-label="Metode bayar"><?= e(METODE_BAYAR[$t['metode']] ?? $t['metode']) ?></td>
                        <td data-label="Total" class="angka"><?= e(rupiah($t['total'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot><tr><td colspan="5" data-label="">Total hari ini</td><td class="angka" data-label="Total"><?= e(rupiah($lap['total'])) ?></td></tr></tfoot>
            </table>
        </div>
    <?php endif; ?>
</section>

<div class="grid-2" style="margin-top: var(--ruang-4)">
    <section class="kartu" aria-labelledby="h-metode"><h2 class="kartu-judul" id="h-metode">Pembayaran per metode</h2><?php laporan_tabel_metode($lap['per_metode']); ?></section>
    <section class="kartu" aria-labelledby="h-stok"><h2 class="kartu-judul" id="h-stok">Pergerakan stok</h2><?php laporan_tabel_stok($lap['stok']); ?></section>
</div>
<?php require __DIR__ . '/../../inc/footer.php'; ?>
