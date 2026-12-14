<?php
require_once __DIR__ . '/../../inc/data.php';
$admin = wajib_peran('admin');
$pdo   = db();

$daftarLaptop = $pdo->query('SELECT id, nama, stok FROM laptop ORDER BY nama, id')->fetchAll();
$nilai = ['jenis' => 'masuk', 'laptop_id' => '', 'jumlah' => '', 'tanggal' => date('Y-m-d'), 'keterangan' => ''];
$galat = [];

if (adalah_post()) {
    wajib_csrf('admin/mutasi/');

    foreach ($nilai as $k => $_) {
        $nilai[$k] = trim((string) ($_POST[$k] ?? ''));
    }

    $jenis    = in_array($nilai['jenis'], ['masuk', 'keluar'], true) ? $nilai['jenis'] : null;
    $laptopId = ke_int($nilai['laptop_id'], 1);
    $jumlah   = ke_int($nilai['jumlah'], 1, 9999);
    $tanggal  = ke_tanggal($nilai['tanggal']);

    if ($jenis === null) {
        $galat['jenis'] = 'Pilih barang masuk atau barang keluar.';
    }
    if ($laptopId === null || !in_array($laptopId, array_map('intval', array_column($daftarLaptop, 'id')), true)) {
        $galat['laptop_id'] = 'Pilih laptopnya dulu.';
    }
    if ($jumlah === null) {
        $galat['jumlah'] = 'Jumlah berupa angka 1 sampai 9999.';
    }
    if ($tanggal === null) {
        $galat['tanggal'] = 'Isi tanggal yang benar.';
    } elseif ($tanggal > date('Y-m-d')) {
        $galat['tanggal'] = 'Tanggal tidak boleh di masa depan.';
    }
    if (mb_strlen($nilai['keterangan']) < 2 || mb_strlen($nilai['keterangan']) > 150) {
        $galat['keterangan'] = ($nilai['jenis'] === 'keluar' ? 'Pelanggan' : 'Keterangan') . ' 2 sampai 150 karakter.';
    }

    if (!$galat) {
        try {
            catat_mutasi_manual($pdo, $laptopId, $jenis, $jumlah, $tanggal, $nilai['keterangan'], $admin['id']);
            flash('sukses', ($jenis === 'masuk' ? 'Barang masuk' : 'Barang keluar') . ' sebanyak ' . $jumlah . ' unit sudah dicatat dan stok diperbarui.');
            redirect('admin/mutasi/');
        } catch (UsahaGalat $e) {
            $galat['umum'] = $e->getMessage();
        } catch (PDOException $e) {
            error_log('Catat mutasi gagal: ' . $e->getMessage());
            $galat['umum'] = 'Catatan belum tersimpan karena ada masalah di server. Coba lagi.';
        }
    }
}

$total = (int) $pdo->query('SELECT COUNT(*) FROM stok_mutasi')->fetchColumn();
$p = paginasi($total, 10, $_GET['hal'] ?? 1);
$riwayat = $pdo->query(
    'SELECT m.tanggal, m.jenis, m.jumlah, m.keterangan, l.nama
     FROM stok_mutasi m JOIN laptop l ON l.id = m.laptop_id
     ORDER BY m.tanggal DESC, m.id DESC LIMIT ' . (int) $p['per'] . ' OFFSET ' . (int) $p['offset']
)->fetchAll();

$peran = 'admin';
$judul = 'Barang Masuk/Keluar';
$sub   = 'Catat setiap perubahan stok supaya data tetap cocok.';
$aktif = 'mutasi';
require __DIR__ . '/../../inc/header.php';

$gl = static function (string $k) use ($galat): string {
    return isset($galat[$k]) ? '<p class="galat-teks" id="g-' . e($k) . '">' . ikon('galat') . '<span>' . e($galat[$k]) . '</span></p>' : '';
};
$inv = static fn(string $k): string => isset($galat[$k]) ? ' aria-invalid="true" aria-describedby="g-' . e($k) . '"' : '';
?>
<div class="grid-2 kolom-form-riwayat">
    <section class="kartu" aria-labelledby="h-catat">
        <h2 class="kartu-judul" id="h-catat">Catat transaksi</h2>
        <?php if (isset($galat['umum'])): ?>
            <div class="pesan pesan-galat" role="alert"><?= ikon('galat') ?><span><?= e($galat['umum']) ?></span></div>
        <?php endif; ?>
        <form method="post" action="<?= e(url('admin/mutasi/')) ?>" data-form-mutasi data-cegah-ganda novalidate>
            <?= csrf_field() ?>
            <div class="segmen" role="radiogroup" aria-label="Jenis transaksi" style="margin-bottom: var(--ruang-4)">
                <input type="radio" name="jenis" id="jenis-masuk" value="masuk"<?= $nilai['jenis'] !== 'keluar' ? ' checked' : '' ?>>
                <label for="jenis-masuk">Barang masuk</label>
                <input type="radio" name="jenis" id="jenis-keluar" value="keluar"<?= $nilai['jenis'] === 'keluar' ? ' checked' : '' ?>>
                <label for="jenis-keluar">Barang keluar</label>
            </div>

            <div class="medan">
                <label class="label" for="laptop_id">Laptop</label>
                <select class="input" id="laptop_id" name="laptop_id" required<?= $inv('laptop_id') ?>>
                    <option value="">Pilih laptop</option>
                    <?php foreach ($daftarLaptop as $l): ?>
                        <option value="<?= (int) $l['id'] ?>"<?= (string) $l['id'] === $nilai['laptop_id'] ? ' selected' : '' ?>><?= e($l['nama']) ?> (stok <?= (int) $l['stok'] ?>)</option>
                    <?php endforeach; ?>
                </select>
                <?= $gl('laptop_id') ?>
            </div>
            <div class="medan">
                <label class="label" for="jumlah">Jumlah</label>
                <input class="input" type="number" id="jumlah" name="jumlah" min="1" max="9999" inputmode="numeric" value="<?= e($nilai['jumlah']) ?>" placeholder="Jumlah unit" required<?= $inv('jumlah') ?>>
                <?= $gl('jumlah') ?>
            </div>
            <div class="medan">
                <label class="label" for="tanggal">Tanggal</label>
                <input class="input" type="date" id="tanggal" name="tanggal" max="<?= e(date('Y-m-d')) ?>" value="<?= e($nilai['tanggal']) ?>" required<?= $inv('tanggal') ?>>
                <?= $gl('tanggal') ?>
            </div>
            <div class="medan">
                <label class="label" for="keterangan" data-label-ket>Keterangan</label>
                <input class="input" id="keterangan" name="keterangan" maxlength="150" value="<?= e($nilai['keterangan']) ?>" data-input-ket required<?= $inv('keterangan') ?>>
                <?= $gl('keterangan') ?>
            </div>
            <button type="submit" class="tombol tombol-primer tombol-penuh"><span data-teks-simpan>Simpan barang masuk</span></button>
        </form>
    </section>

    <section class="kartu" aria-labelledby="h-riwayat">
        <h2 class="kartu-judul" id="h-riwayat">Riwayat</h2>
        <?php if (!$riwayat): ?>
            <div class="kosong"><strong>Belum ada catatan</strong>Catatan barang masuk dan keluar akan tampil di sini.</div>
        <?php else: ?>
            <div class="tabel-bungkus">
                <table class="tabel tabel-kartu">
                    <thead><tr><th scope="col">Tanggal</th><th scope="col">Laptop</th><th scope="col">Jenis</th><th scope="col" class="angka">Jumlah</th><th scope="col">Keterangan</th></tr></thead>
                    <tbody>
                    <?php foreach ($riwayat as $r): ?>
                        <tr>
                            <td data-label="Tanggal"><?= e(tanggal_id($r['tanggal'])) ?></td>
                            <td data-label="Laptop"><?= e($r['nama']) ?></td>
                            <td data-label="Jenis"><?= $r['jenis'] === 'masuk' ? badge('Masuk', 'hijau') : badge('Keluar', 'kuning') ?></td>
                            <td data-label="Jumlah" class="angka"><?= e(angka($r['jumlah'])) ?></td>
                            <td data-label="Keterangan"><?= e($r['keterangan']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?= paginasi_html($p, count($riwayat), 'catatan') ?>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../../inc/footer.php'; ?>
