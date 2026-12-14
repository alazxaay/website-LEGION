<?php
require_once __DIR__ . '/../../inc/data.php';
wajib_peran('admin');
$pdo = db();

[$sqlWhere, $par] = filter_penjualan($_GET);

$q      = trim((string) ($_GET['q'] ?? ''));
$status = isset(ALUR_STATUS[$_GET['status'] ?? '']) ? $_GET['status'] : '';
$bulan  = ke_bulan($_GET['bulan'] ?? null) ?? '';

// Ringkasan bulan berjalan (tidak ikut saringan di bawah)
[$a, $b] = rentang_bulan(date('Y-m'));
$st = $pdo->prepare('SELECT COALESCE(SUM(total), 0) AS nominal, COUNT(*) AS jml FROM penjualan WHERE tanggal >= ? AND tanggal < ? AND status IN (' . STATUS_SAH . ')');
$st->execute([$a, $b]);
$ringkas = $st->fetch();
$menunggu = (int) $pdo->query("SELECT COUNT(*) FROM penjualan WHERE status = 'menunggu_bayar'")->fetchColumn();

$st = $pdo->prepare('SELECT COUNT(*) FROM penjualan p' . $sqlWhere);
$st->execute($par);
$p = paginasi((int) $st->fetchColumn(), 10, $_GET['hal'] ?? 1);

$st = $pdo->prepare(
    'SELECT p.id, p.no_nota, p.tanggal, p.nama_pelanggan, p.total, p.status, ' . SQL_ITEM_PERTAMA . '
     FROM penjualan p' . $sqlWhere . ' ORDER BY p.tanggal DESC, p.id DESC LIMIT ' . (int) $p['per'] . ' OFFSET ' . (int) $p['offset']
);
$st->execute($par);
$daftar = $st->fetchAll();

$peran = 'admin';
$judul = 'Penjualan';
$sub   = 'Daftar nota dan pesanan dari pelanggan.';
$aktif = 'penjualan';
$aksi  = '<a class="tombol tombol-garis" href="' . e(url('admin/penjualan/export.php') . url_query(['hal' => null])) . '">Ekspor</a>'
       . '<a class="tombol tombol-primer" href="' . e(url('admin/penjualan/baru.php')) . '">Buat nota baru</a>';
require __DIR__ . '/../../inc/header.php';
?>
<div class="grid-stat" style="grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr))">
    <div class="kartu stat"><div class="stat-label">Penjualan bulan ini</div><div class="stat-nilai"><?= e(rupiah($ringkas['nominal'])) ?></div></div>
    <div class="kartu stat"><div class="stat-label">Jumlah transaksi</div><div class="stat-nilai"><?= e(angka($ringkas['jml'])) ?></div></div>
    <div class="kartu stat"><div class="stat-label">Menunggu pembayaran</div><div class="stat-nilai"><?= e(angka($menunggu)) ?></div></div>
</div>

<section class="kartu" style="margin-top: var(--ruang-4)" aria-label="Daftar nota">
    <form class="saring-form" method="get" role="search">
        <div class="medan">
            <label class="sr-only" for="q">Cari nomor nota atau nama pelanggan</label>
            <input class="input" type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Cari no. nota atau nama pelanggan">
        </div>
        <div class="baris">
            <div>
                <label class="sr-only" for="status">Status</label>
                <select class="input" id="status" name="status" data-otomatis>
                    <option value="">Semua status</option>
                    <?php foreach (array_keys(ALUR_STATUS) as $s): ?>
                        <option value="<?= e($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= e(label_status_jual($s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="sr-only" for="bulan">Bulan</label>
                <input class="input" type="month" id="bulan" name="bulan" value="<?= e($bulan) ?>" data-otomatis>
            </div>
            <button class="tombol tombol-garis" type="submit">Terapkan</button>
            <?php if ($q !== '' || $status !== '' || $bulan !== ''): ?><a class="tombol tombol-garis" href="<?= e(url('admin/penjualan/')) ?>">Hapus saringan</a><?php endif; ?>
        </div>
    </form>

    <?php if (!$daftar): ?>
        <div class="kosong"><strong>Tidak ada nota yang cocok</strong>Coba ubah kata kunci, status, atau bulan.</div>
    <?php else: ?>
        <div class="tabel-bungkus">
            <table class="tabel tabel-kartu">
                <thead><tr><th scope="col">No. nota</th><th scope="col">Tanggal</th><th scope="col">Pelanggan</th><th scope="col">Laptop</th><th scope="col" class="angka">Total</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($daftar as $r): ?>
                    <tr>
                        <td data-label="No. nota" class="kode"><?= e($r['no_nota']) ?></td>
                        <td data-label="Tanggal"><?= e(tanggal_id($r['tanggal'])) ?></td>
                        <td data-label="Pelanggan"><?= e($r['nama_pelanggan']) ?></td>
                        <td data-label="Laptop"><?= e(teks_item_pertama($r)) ?></td>
                        <td data-label="Total" class="angka"><?= e(rupiah($r['total'])) ?></td>
                        <td data-label="Status"><?= badge_status_jual($r['status']) ?></td>
                        <td data-label=""><a class="tombol tombol-garis tombol-kecil" href="<?= e(url('admin/penjualan/detail.php?id=' . (int) $r['id'])) ?>">Detail<span class="sr-only"> <?= e($r['no_nota']) ?></span></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= paginasi_html($p, count($daftar), 'nota') ?>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../../inc/footer.php'; ?>
