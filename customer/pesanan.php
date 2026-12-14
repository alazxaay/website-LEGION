<?php
require_once __DIR__ . '/../inc/data.php';
$user = wajib_peran('customer');
$pdo  = db();

$chip = [
    ''               => ['Semua', []],
    'menunggu_bayar' => ['Menunggu bayar', ['menunggu_bayar']],
    'diproses'       => ['Diproses', ['dibayar', 'diproses']],
    'dikirim'        => ['Dikirim', ['dikirim']],
    'selesai'        => ['Selesai', ['selesai']],
    'dibatalkan'     => ['Dibatalkan', ['dibatalkan']],
];
$filter = (string) ($_GET['status'] ?? '');
if (!isset($chip[$filter])) {
    $filter = '';
}

$par = [$user['id']];
$sql = 'SELECT * FROM penjualan WHERE pelanggan_id = ?';
if ($filter !== '') {
    $statusSql = $chip[$filter][1];
    $sql .= ' AND status IN (' . implode(',', array_fill(0, count($statusSql), '?')) . ')';
    $par   = array_merge($par, $statusSql);
}
$st = $pdo->prepare($sql . ' ORDER BY tanggal DESC, id DESC LIMIT 50');
$st->execute($par);
$daftar = $st->fetchAll();
$items  = items_pesanan($pdo, array_map('intval', array_column($daftar, 'id')));

$peran = 'customer';
$judul = 'Pesanan';
$sub   = 'Riwayat dan status pesananmu.';
$aktif = 'pesanan';
require __DIR__ . '/../inc/header.php';
?>
<nav class="chips" aria-label="Saring pesanan">
    <?php foreach ($chip as $kunci => [$label]): ?>
        <a class="chip" href="<?= e($kunci === '' ? '?' : '?status=' . $kunci) ?>"<?= $filter === (string) $kunci ? ' aria-current="true"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>

<?php if (!$daftar): ?>
    <div class="kartu kosong">
        <strong>Belum ada pesanan<?= $filter !== '' ? ' dengan status ini' : '' ?></strong>
        Pesanan yang kamu buat akan tampil di sini. <a href="<?= e(url('customer/katalog.php')) ?>">Buka katalog</a>
    </div>
<?php endif; ?>

<?php foreach ($daftar as $p):
    $its   = $items[(int) $p['id']] ?? [];
    $utama = $its[0] ?? ['nama' => '-', 'keterangan' => '', 'foto' => null];
    $g     = garansi_pesanan($its, $p['tanggal']);
    $dapatKomplain = $g['aktif'] && in_array($p['status'], ['dibayar', 'diproses', 'dikirim', 'selesai'], true); ?>
    <article class="kartu kartu-pesanan" aria-label="Pesanan <?= e($p['no_nota']) ?>">
        <div class="pesanan-atas">
            <span><?= e($p['no_nota']) ?> · <?= e(tanggal_id($p['tanggal'])) ?></span>
            <?= badge_status_jual($p['status'], false) ?>
        </div>
        <div class="pesanan-badan">
            <?= foto_laptop(['nama' => $utama['nama'], 'foto' => $utama['foto']], 'foto-laptop foto-kecil') ?>
            <div>
                <div class="pesanan-nama"><?= e($utama['nama']) ?><?= count($its) > 1 ? ' +' . (count($its) - 1) . ' lainnya' : '' ?></div>
                <div class="pesanan-spek"><?= e($utama['keterangan'] ?? '') ?></div>
                <?php if ($g['akhir'] !== null && $p['status'] !== 'dibatalkan'): ?><div class="pesanan-spek"><?= e(teks_garansi($g)) ?></div><?php endif; ?>
            </div>
            <div class="pesanan-kanan">
                <span class="pesanan-total"><?= e(rupiah($p['total'])) ?></span>
                <a class="tombol tombol-garis tombol-kecil" href="<?= e(url('customer/detail.php?id=' . (int) $p['id'])) ?>">Detail<span class="sr-only"> <?= e($p['no_nota']) ?></span></a>
                <?php if ($dapatKomplain): ?>
                    <a class="tombol tombol-garis tombol-kecil" href="<?= e(url('customer/komplain.php?pesanan=' . (int) $p['id'])) ?>">Ajukan komplain<span class="sr-only"> untuk <?= e($p['no_nota']) ?></span></a>
                <?php endif; ?>
            </div>
        </div>
        <?= in_array($p['status'], ['selesai', 'dibatalkan'], true) && $p['status'] === 'dibatalkan' ? '' : progres_pesanan($p['status']) ?>
    </article>
<?php endforeach; ?>
<?php require __DIR__ . '/../inc/footer.php'; ?>
