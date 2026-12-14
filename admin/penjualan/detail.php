<?php
require_once __DIR__ . '/../../inc/data.php';
wajib_peran('admin');
$pdo = db();

$id = ke_int($_GET['id'] ?? null, 1);
if ($id === null) {
    redirect('admin/penjualan/');
}

$st = $pdo->prepare('SELECT p.*, k.nama AS nama_kasir FROM penjualan p LEFT JOIN users k ON k.id = p.kasir_id WHERE p.id = ?');
$st->execute([$id]);
$p = $st->fetch();

if (!$p) {
    flash('galat', 'Nota tidak ditemukan.');
    redirect('admin/penjualan/');
}

$st = $pdo->prepare('SELECT * FROM penjualan_item WHERE penjualan_id = ? ORDER BY id');
$st->execute([$id]);
$items = $st->fetchAll();

$langkahBerikut = [
    'dibayar'    => ['Konfirmasi pembayaran', 'tombol-primer'],
    'diproses'   => ['Proses pesanan', 'tombol-primer'],
    'dikirim'    => ['Tandai dikirim', 'tombol-primer'],
    'selesai'    => ['Tandai selesai', 'tombol-primer'],
    'dibatalkan' => ['Batalkan pesanan', 'tombol-garis'],
];
$pilihan = ALUR_STATUS[$p['status']] ?? [];

$peran = 'admin';
$judul = 'Nota ' . $p['no_nota'];
$sub   = tanggal_id($p['tanggal'], true) . ' · ' . ($p['sumber'] === 'online' ? 'Pesanan online' : 'Penjualan di toko');
$aktif = 'penjualan';
$aksi  = '<a class="tombol tombol-garis" href="' . e(url('nota.php?id=' . $id)) . '" target="_blank" rel="noopener">Cetak nota</a>'
       . '<a class="tombol tombol-garis" href="' . e(url('nota.php?id=' . $id . '&format=struk')) . '" target="_blank" rel="noopener">Cetak struk</a>';
require __DIR__ . '/../../inc/header.php';
?>
<div class="grid-2 kolom-daftar-detail" style="align-items: start">
    <section class="kartu" aria-labelledby="h-info">
        <div class="kartu-judul-baris">
            <h2 class="kartu-judul" id="h-info">Informasi</h2>
            <?= badge_status_jual($p['status']) ?>
        </div>
        <dl class="detail-info">
            <div><dt>Pelanggan</dt><dd><?= e($p['nama_pelanggan']) ?></dd></div>
            <div><dt>No. HP</dt><dd><?= e($p['no_hp'] ?: '-') ?></dd></div>
            <div><dt>Alamat</dt><dd><?= e($p['alamat'] ?: '-') ?></dd></div>
            <div><dt>Metode bayar</dt><dd><?= e(METODE_BAYAR[$p['metode']] ?? $p['metode']) ?></dd></div>
            <div><dt>Kasir</dt><dd><?= e($p['nama_kasir'] ?: '-') ?></dd></div>
            <?php if ($p['catatan']): ?><div><dt>Catatan</dt><dd><?= e($p['catatan']) ?></dd></div><?php endif; ?>
        </dl>

        <?php if ($pilihan): ?>
            <h3 class="label" style="margin-top: var(--ruang-5)">Ubah status</h3>
            <div class="baris">
                <?php foreach ($pilihan as $baru): [$teks, $kelas] = $langkahBerikut[$baru]; ?>
                    <form method="post" action="<?= e(url('admin/penjualan/status.php')) ?>" data-cegah-ganda
                        <?= $baru === 'dibatalkan' ? 'data-konfirmasi="Pesanan dibatalkan dan stok laptop dikembalikan. Tindakan ini tidak bisa diulang." data-judul-konfirmasi="Batalkan pesanan ini?" data-tombol-konfirmasi="Ya, batalkan"' : '' ?>>
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $id ?>">
                        <input type="hidden" name="status" value="<?= e($baru) ?>">
                        <button type="submit" class="tombol <?= e($kelas) ?>"><?= e($teks) ?></button>
                    </form>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="teks-2 teks-s" style="margin-top: var(--ruang-4)">Status ini sudah final dan tidak bisa diubah lagi.</p>
        <?php endif; ?>
    </section>

    <section class="kartu" aria-labelledby="h-item">
        <h2 class="kartu-judul" id="h-item">Barang dan layanan</h2>
        <div class="tabel-bungkus">
            <table class="tabel tabel-kartu">
                <thead><tr><th scope="col">Barang</th><th scope="col" class="angka">Jumlah</th><th scope="col" class="angka">Harga</th><th scope="col" class="angka">Subtotal</th></tr></thead>
                <tbody>
                <?php foreach ($items as $it): ?>
                    <tr>
                        <td data-label="Barang">
                            <?= e($it['nama']) ?>
                            <?php if ($it['keterangan']): ?><span class="teks-2 teks-xs" style="display:block"><?= e($it['keterangan']) ?></span><?php endif; ?>
                            <?php if ($it['no_seri']): ?><span class="teks-2 teks-xs" style="display:block">S/N <?= e($it['no_seri']) ?></span><?php endif; ?>
                            <?php if ($it['laptop_id']): ?><span class="teks-2 teks-xs" style="display:block"><?= e(teks_garansi(garansi_info($p['tanggal'], (int) $it['garansi_bulan']))) ?></span><?php endif; ?>
                        </td>
                        <td data-label="Jumlah" class="angka"><?= (int) $it['qty'] ?></td>
                        <td data-label="Harga" class="angka"><?= e(rupiah($it['harga'])) ?></td>
                        <td data-label="Subtotal" class="angka"><?= e(rupiah($it['subtotal'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="ringkasan">
            <div class="ringkasan-baris"><span>Subtotal</span><span><?= e(rupiah($p['subtotal'])) ?></span></div>
            <?php if ((int) $p['diskon'] > 0): ?><div class="ringkasan-baris"><span>Diskon</span><span><?= e(rupiah(-$p['diskon'])) ?></span></div><?php endif; ?>
            <div class="ringkasan-baris ringkasan-total"><span>Total</span><span><?= e(rupiah($p['total'])) ?></span></div>
            <div class="ringkasan-baris teks-2"><span>Dibayar</span><span><?= e(rupiah($p['dibayar'])) ?></span></div>
            <?php if ((int) $p['kembalian'] > 0): ?><div class="ringkasan-baris teks-2"><span>Kembalian</span><span><?= e(rupiah($p['kembalian'])) ?></span></div><?php endif; ?>
        </div>
    </section>
</div>
<p style="margin-top: var(--ruang-4)"><a href="<?= e(url('admin/penjualan/')) ?>">Kembali ke daftar penjualan</a></p>
<?php require __DIR__ . '/../../inc/footer.php'; ?>
