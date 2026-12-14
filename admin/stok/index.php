<?php
require_once __DIR__ . '/../../inc/data.php';
wajib_peran('admin');

$pdo = db();
const PER_HALAMAN = 10;

$q       = trim((string) ($_GET['q'] ?? ''));
$kondisi = in_array($_GET['kondisi'] ?? '', ['Baru', 'Bekas'], true) ? $_GET['kondisi'] : '';
$level   = in_array($_GET['stok'] ?? '', ['aman', 'menipis', 'habis'], true) ? $_GET['stok'] : '';

$where = [];
$par   = [];
if ($q !== '') {
    $where[] = "(nama LIKE ? ESCAPE '|' OR kode LIKE ? ESCAPE '|' OR merek LIKE ? ESCAPE '|')";
    array_push($par, like_aman($q), like_aman($q), like_aman($q));
}
if ($kondisi !== '') {
    $where[] = 'kondisi = ?';
    $par[]   = $kondisi;
}
if ($level === 'habis') {
    $where[] = 'stok = 0';
} elseif ($level === 'menipis') {
    $where[] = 'stok >= 1 AND stok <= ' . (int) STOK_MENIPIS;
} elseif ($level === 'aman') {
    $where[] = 'stok > ' . (int) STOK_MENIPIS;
}
$sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$st = $pdo->prepare('SELECT COUNT(*) FROM laptop' . $sqlWhere);
$st->execute($par);
$p = paginasi((int) $st->fetchColumn(), PER_HALAMAN, $_GET['hal'] ?? 1);

$st = $pdo->prepare('SELECT * FROM laptop' . $sqlWhere . ' ORDER BY nama, id LIMIT ' . (int) $p['per'] . ' OFFSET ' . (int) $p['offset']);
$st->execute($par);
$daftar = $st->fetchAll();

$peran = 'admin';
$judul = 'Data Stok';
$sub   = 'Semua laptop yang ada di toko.';
$aktif = 'stok';
$aksi  = '<a class="tombol tombol-primer" href="' . e(url('admin/stok/tambah.php')) . '">Tambah laptop</a>';
require __DIR__ . '/../../inc/header.php';
?>
<section class="kartu" aria-label="Daftar laptop">
    <form class="alat-saring" method="get" role="search">
        <div>
            <label class="sr-only" for="q">Cari nama, merek, atau kode laptop</label>
            <input class="input" type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Cari nama atau kode laptop">
        </div>
        <div>
            <label class="sr-only" for="kondisi">Kondisi</label>
            <select class="input" id="kondisi" name="kondisi" data-otomatis>
                <option value="">Semua kondisi</option>
                <option value="Baru"<?= $kondisi === 'Baru' ? ' selected' : '' ?>>Baru</option>
                <option value="Bekas"<?= $kondisi === 'Bekas' ? ' selected' : '' ?>>Bekas</option>
            </select>
        </div>
        <div>
            <label class="sr-only" for="stok">Status stok</label>
            <select class="input" id="stok" name="stok" data-otomatis>
                <option value="">Semua stok</option>
                <option value="aman"<?= $level === 'aman' ? ' selected' : '' ?>>Aman</option>
                <option value="menipis"<?= $level === 'menipis' ? ' selected' : '' ?>>Menipis</option>
                <option value="habis"<?= $level === 'habis' ? ' selected' : '' ?>>Habis</option>
            </select>
        </div>
        <noscript><button class="tombol tombol-garis" type="submit">Terapkan</button></noscript>
    </form>

    <?php if (!$daftar): ?>
        <div class="kosong">
            <strong>Tidak ada laptop yang cocok</strong>
            <?= ($q !== '' || $kondisi !== '' || $level !== '') ? 'Coba ubah kata kunci atau saringan di atas.' : 'Tambahkan laptop pertama lewat tombol di kanan atas.' ?>
        </div>
    <?php else: ?>
        <div class="tabel-bungkus">
            <table class="tabel tabel-kartu">
                <thead>
                <tr>
                    <th scope="col">Kode</th><th scope="col">Nama laptop</th><th scope="col">Merek</th><th scope="col">Kondisi</th>
                    <th scope="col">Stok</th><th scope="col">Harga</th><th scope="col">Aksi</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($daftar as $l): ?>
                    <tr>
                        <td data-label="Kode" class="kode"><?= e($l['kode']) ?></td>
                        <td data-label="Nama laptop">
                            <?= e($l['nama']) ?>
                            <span class="teks-2 teks-xs" style="display:block"><?= e(spesifikasi($l)) ?></span>
                        </td>
                        <td data-label="Merek"><?= e($l['merek']) ?></td>
                        <td data-label="Kondisi"><?= e($l['kondisi']) ?></td>
                        <td data-label="Stok"><strong><?= e(angka($l['stok'])) ?></strong> <?= badge_stok((int) $l['stok']) ?></td>
                        <td data-label="Harga"><?= e(rupiah($l['harga'])) ?></td>
                        <td data-label="">
                            <div class="aksi-baris">
                                <a class="tombol tombol-garis tombol-kecil" href="<?= e(url('admin/stok/ubah.php?id=' . (int) $l['id'])) ?>">Ubah<span class="sr-only"> <?= e($l['nama']) ?></span></a>
                                <form method="post" action="<?= e(url('admin/stok/hapus.php')) ?>"
                                      data-konfirmasi="<?= e($l['nama'] . ' akan dihapus dari daftar stok. Tindakan ini tidak bisa dibatalkan.') ?>"
                                      data-judul-konfirmasi="Hapus laptop ini?" data-tombol-konfirmasi="Ya, hapus">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
                                    <button class="tombol tombol-garis tombol-kecil" type="submit">Hapus<span class="sr-only"> <?= e($l['nama']) ?></span></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= paginasi_html($p, count($daftar), 'laptop') ?>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../../inc/footer.php'; ?>
