<?php
require_once __DIR__ . '/../inc/data.php';
$user = wajib_peran('customer');
$pdo  = db();

$id = ke_int($_GET['id'] ?? null, 1);
$p  = $id ? pesanan_milik($pdo, $id, $user['id']) : false;

if (!$p) {
    flash('galat', 'Pesanan tidak ditemukan.');
    redirect('customer/pesanan.php');
}

$its = items_pesanan($pdo, [$id])[$id] ?? [];
$g   = garansi_pesanan($its, $p['tanggal']);
$dapatKomplain = $g['aktif'] && in_array($p['status'], ['dibayar', 'diproses', 'dikirim', 'selesai'], true);

$peran = 'customer';
$judul = 'Pesanan ' . $p['no_nota'];
$sub   = 'Dibuat ' . tanggal_id($p['tanggal'], true);
$aktif = 'pesanan';
$aksi  = '<a class="tombol tombol-garis" href="' . e(url('nota.php?id=' . $id . '&format=struk')) . '" target="_blank" rel="noopener">Struk pesanan</a>'
       . '<a class="tombol tombol-garis" href="' . e(url('nota.php?id=' . $id)) . '" target="_blank" rel="noopener">Nota A4</a>';
require __DIR__ . '/../inc/header.php';
?>
<div class="grid-2 kolom-daftar-detail">
    <section class="kartu" aria-labelledby="h-status">
        <div class="kartu-judul-baris">
            <h2 class="kartu-judul" id="h-status">Status pesanan</h2>
            <?= badge_status_jual($p['status'], false) ?>
        </div>
        <?= progres_pesanan($p['status']) ?>

        <?php if ($p['status'] === 'menunggu_bayar'): ?>
            <div class="pesan pesan-info" style="margin-top: var(--ruang-4)">
                <?= ikon('info') ?>
                <span>
                    <?php if ($p['metode'] === 'tunai'): ?>
                        Bayar <strong><?= e(rupiah($p['total'])) ?></strong> tunai di toko: <?= e(ALAMAT_TOKO) ?>.
                    <?php elseif ($p['metode'] === 'transfer'): ?>
                        Transfer <strong><?= e(rupiah($p['total'])) ?></strong> ke <?= e(REKENING_TOKO) ?>, lalu kabari toko lewat WhatsApp. Status berubah setelah toko mengonfirmasi.
                    <?php else: ?>
    Bayar <strong><?= e(rupiah($p['total'])) ?></strong> dengan scan QRIS di bawah, lalu kabari toko lewat WhatsApp <?= e(TAMPIL_WA) ?> setelah membayar.
    <br>
    <img src="<?= e(url('assets/qris.png')) ?>" alt="Kode QRIS idzhaar-computer"
         style="max-width: 260px; width: 100%; margin-top: 12px; border-radius: 8px;">
<?php endif; ?>
                </span>
            </div>
        <?php endif; ?>

        <dl class="detail-info" style="margin-top: var(--ruang-4)">
            <div><dt>Alamat pengiriman</dt><dd><?= e($p['alamat'] ?: '-') ?></dd></div>
            <div><dt>Cara bayar</dt><dd><?= e(METODE_BAYAR[$p['metode']] ?? $p['metode']) ?></dd></div>
            <div><dt>Garansi</dt><dd><?= e($p['status'] === 'dibatalkan' ? '-' : teks_garansi($g)) ?></dd></div>
        </dl>

        <div class="baris">
            <?php if ($dapatKomplain): ?>
                <a class="tombol tombol-primer" href="<?= e(url('customer/komplain.php?pesanan=' . $id)) ?>">Ajukan komplain</a>
            <?php endif; ?>
            <?php if ($p['status'] === 'menunggu_bayar'): ?>
                <form method="post" action="<?= e(url('customer/batal.php')) ?>" data-cegah-ganda
                      data-konfirmasi="Pesanan dibatalkan dan stok laptop dikembalikan ke toko. Tindakan ini tidak bisa diulang." data-judul-konfirmasi="Batalkan pesanan ini?" data-tombol-konfirmasi="Ya, batalkan">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $id ?>">
                    <button class="tombol tombol-garis" type="submit">Batalkan pesanan</button>
                </form>
            <?php endif; ?>
        </div>
    </section>

    <section class="kartu" aria-labelledby="h-item">
        <h2 class="kartu-judul" id="h-item">Isi pesanan</h2>
        <div class="tabel-bungkus">
            <table class="tabel tabel-kartu">
                <thead><tr><th scope="col">Barang</th><th scope="col" class="angka">Jumlah</th><th scope="col" class="angka">Subtotal</th></tr></thead>
                <tbody>
                <?php foreach ($its as $it): ?>
                    <tr>
                        <td data-label="Barang"><?= e($it['nama']) ?><?php if ($it['keterangan']): ?><span class="teks-2 teks-xs" style="display:block"><?= e($it['keterangan']) ?></span><?php endif; ?></td>
                        <td data-label="Jumlah" class="angka"><?= (int) $it['qty'] ?></td>
                        <td data-label="Subtotal" class="angka"><?= e(rupiah($it['subtotal'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="ringkasan">
            <?php if ((int) $p['diskon'] > 0): ?><div class="ringkasan-baris"><span>Diskon</span><span><?= e(rupiah(-$p['diskon'])) ?></span></div><?php endif; ?>
            <div class="ringkasan-baris ringkasan-total"><span>Total</span><span><?= e(rupiah($p['total'])) ?></span></div>
        </div>
    </section>
</div>
<p style="margin-top: var(--ruang-4)"><a href="<?= e(url('customer/pesanan.php')) ?>">Kembali ke daftar pesanan</a></p>
<?php require __DIR__ . '/../inc/footer.php'; ?>
