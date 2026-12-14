<?php
require_once __DIR__ . '/../../inc/data.php';
$admin = wajib_peran('admin');
$pdo   = db();

$filter = in_array($_GET['status'] ?? '', ['baru', 'diproses', 'selesai'], true) ? $_GET['status'] : '';
$galat  = '';

if (adalah_post()) {
    $kid   = ke_int($_POST['id'] ?? null, 1);
    $balik = 'admin/komplain/' . ($kid ? '?id=' . $kid : '');
    wajib_csrf($balik);

    $statusBaru = (string) ($_POST['status'] ?? '');
    $balasan    = trim((string) ($_POST['balasan'] ?? ''));

    $st = $pdo->prepare('SELECT id, status FROM komplain WHERE id = ?');
    $st->execute([(int) $kid]);
    $k = $kid ? $st->fetch() : false;

    if (!$k) {
        flash('galat', 'Komplain tidak ditemukan.');
        redirect('admin/komplain/');
    }

    if (!in_array($statusBaru, ['baru', 'diproses', 'selesai'], true)) {
        flash('galat', 'Status tidak dikenal.');
        redirect($balik);
    }
    if (mb_strlen($balasan) > 1000) {
        flash('galat', 'Balasan maksimal 1000 karakter.');
        redirect($balik);
    }
    if ($balasan === '' && $statusBaru === $k['status']) {
        flash('galat', 'Tulis balasan atau ubah statusnya dulu.');
        redirect($balik);
    }

    try {
        dalam_transaksi($pdo, static function () use ($pdo, $kid, $statusBaru, $balasan, $admin) {
            $sekarang = date('Y-m-d H:i:s');
            $pdo->prepare('UPDATE komplain SET status = ?, diubah = ? WHERE id = ?')->execute([$statusBaru, $sekarang, $kid]);
            if ($balasan !== '') {
                $pdo->prepare('INSERT INTO komplain_balasan (komplain_id, user_id, isi, dibuat) VALUES (?, ?, ?, ?)')
                    ->execute([$kid, $admin['id'], $balasan, $sekarang]);
            }
        });
        flash('sukses', $balasan !== '' ? 'Balasan terkirim dan status diperbarui.' : 'Status komplain diperbarui.');
    } catch (PDOException $e) {
        error_log('Balas komplain gagal: ' . $e->getMessage());
        flash('galat', 'Belum tersimpan karena ada masalah di server. Coba lagi.');
    }
    redirect($balik);
}

$st = $pdo->prepare(
    'SELECT k.id, k.no_tiket, k.jenis, k.isi, k.status, k.dibuat, u.nama AS pelanggan
     FROM komplain k JOIN users u ON u.id = k.pelanggan_id' . ($filter !== '' ? ' WHERE k.status = ?' : '') . '
     ORDER BY k.dibuat DESC, k.id DESC LIMIT 50'
);
$st->execute($filter !== '' ? [$filter] : []);
$daftar = $st->fetchAll();

$dipilih = ke_int($_GET['id'] ?? null, 1);
if ($dipilih === null && $daftar) {
    $dipilih = (int) $daftar[0]['id'];
}

$detail = null;
$balasan = [];
if ($dipilih !== null) {
    $st = $pdo->prepare(
        'SELECT k.*, u.nama AS pelanggan, u.no_hp, p.no_nota, p.tanggal AS tgl_beli, ' . SQL_ITEM_PERTAMA . '
         FROM komplain k JOIN users u ON u.id = k.pelanggan_id LEFT JOIN penjualan p ON p.id = k.penjualan_id
         WHERE k.id = ?'
    );
    $st->execute([$dipilih]);
    $detail = $st->fetch() ?: null;

    if ($detail) {
        $st = $pdo->prepare('SELECT b.isi, b.dibuat, u.nama FROM komplain_balasan b LEFT JOIN users u ON u.id = b.user_id WHERE b.komplain_id = ? ORDER BY b.dibuat, b.id');
        $st->execute([$dipilih]);
        $balasan = $st->fetchAll();
    }
}

$peran = 'admin';
$judul = 'Komplain';
$sub   = 'Tanggapi keluhan pelanggan dan ubah statusnya.';
$aktif = 'komplain';
require __DIR__ . '/../../inc/header.php';
?>
<div class="grid-2 kolom-daftar-detail">
    <section class="kartu" aria-labelledby="h-daftar">
        <h2 class="kartu-judul" id="h-daftar">Daftar komplain</h2>
        <form method="get" style="margin-bottom: var(--ruang-3)">
            <label class="sr-only" for="status">Saring status</label>
            <select class="input" id="status" name="status" data-otomatis>
                <option value="">Semua status</option>
                <option value="baru"<?= $filter === 'baru' ? ' selected' : '' ?>>Baru</option>
                <option value="diproses"<?= $filter === 'diproses' ? ' selected' : '' ?>>Diproses</option>
                <option value="selesai"<?= $filter === 'selesai' ? ' selected' : '' ?>>Selesai</option>
            </select>
            <noscript><button class="tombol tombol-garis" type="submit" style="margin-top: var(--ruang-2)">Terapkan</button></noscript>
        </form>
        <?php if (!$daftar): ?>
            <div class="kosong"><strong>Tidak ada komplain</strong>Komplain dari pelanggan akan muncul di sini.</div>
        <?php else: ?>
            <div class="daftar-tiket">
                <?php foreach ($daftar as $k): ?>
                    <a class="tiket" href="<?= e(url('admin/komplain/') . url_query(['id' => (int) $k['id']])) ?>"<?= (int) $k['id'] === $dipilih ? ' aria-current="true"' : '' ?>>
                        <div class="tiket-baris"><span class="tiket-judul"><?= e($k['no_tiket']) ?></span><?= badge_komplain($k['status']) ?></div>
                        <div><?= e($k['pelanggan']) ?></div>
                        <div class="tiket-ringkas"><?= e(ringkas($k['isi'], 60)) ?></div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="kartu" aria-labelledby="h-detail">
        <?php if (!$detail): ?>
            <div class="kosong"><strong>Pilih komplain</strong>Pilih salah satu komplain di daftar untuk melihat detailnya.</div>
        <?php else:
            $garansi = null;
            if ($detail['tgl_beli']) {
                $st = $pdo->prepare('SELECT MAX(garansi_bulan) FROM penjualan_item WHERE penjualan_id = ? AND laptop_id IS NOT NULL');
                $st->execute([$detail['penjualan_id']]);
                $garansi = garansi_info($detail['tgl_beli'], (int) $st->fetchColumn());
            } ?>
            <div class="kartu-judul-baris">
                <h2 class="kartu-judul" id="h-detail"><?= e($detail['no_tiket']) ?>: <?= e($detail['jenis']) ?></h2>
                <?= badge_komplain($detail['status']) ?>
            </div>
            <dl class="detail-info">
                <div><dt>Pelanggan</dt><dd><?= e($detail['pelanggan']) ?></dd></div>
                <div><dt>Laptop</dt><dd><?= e(teks_item_pertama($detail) ?: '-') ?></dd></div>
                <div><dt>No. pesanan</dt><dd><?= e($detail['no_nota'] ?: '-') ?></dd></div>
                <div><dt>Tanggal</dt><dd><?= e(tanggal_id($detail['dibuat'], true)) ?></dd></div>
                <?php if ($garansi): ?><div><dt>Garansi</dt><dd><?= e(teks_garansi($garansi)) ?></dd></div><?php endif; ?>
                <?php if ($detail['no_hp']): ?><div><dt>No. HP</dt><dd><?= e($detail['no_hp']) ?></dd></div><?php endif; ?>
            </dl>

            <h3 class="label">Keluhan</h3>
            <p style="margin-bottom: var(--ruang-4)"><?= nl2br(e($detail['isi'])) ?></p>
            <?php if ($detail['foto']): ?>
                <a href="<?= e(url_foto($detail['foto'])) ?>" target="_blank" rel="noopener"><img class="lampiran" src="<?= e(url_foto($detail['foto'])) ?>" alt="Foto lampiran dari pelanggan" loading="lazy"></a>
            <?php endif; ?>

            <?php if ($balasan): ?>
                <h3 class="label">Balasan sebelumnya</h3>
                <?php foreach ($balasan as $b): ?>
                    <div class="balasan balasan-admin">
                        <p class="balasan-meta"><?= e($b['nama'] ?: 'Toko') ?> · <?= e(tanggal_id($b['dibuat'], true)) ?></p>
                        <p><?= nl2br(e($b['isi'])) ?></p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <form method="post" action="<?= e(url('admin/komplain/') . ($filter !== '' ? '?status=' . e($filter) : '')) ?>" data-cegah-ganda style="margin-top: var(--ruang-4)">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>">
                <div class="medan">
                    <label class="label" for="status-baru">Ubah status</label>
                    <select class="input" id="status-baru" name="status">
                        <option value="baru"<?= $detail['status'] === 'baru' ? ' selected' : '' ?>>Baru</option>
                        <option value="diproses"<?= $detail['status'] === 'diproses' ? ' selected' : '' ?>>Diproses</option>
                        <option value="selesai"<?= $detail['status'] === 'selesai' ? ' selected' : '' ?>>Selesai</option>
                    </select>
                </div>
                <div class="medan">
                    <label class="label" for="balasan">Balasan untuk pelanggan</label>
                    <textarea class="input" id="balasan" name="balasan" maxlength="1000" placeholder="Tulis balasan"></textarea>
                </div>
                <button class="tombol tombol-primer" type="submit">Kirim balasan</button>
            </form>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../../inc/footer.php'; ?>
