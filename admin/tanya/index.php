<?php
require_once __DIR__ . '/../../inc/data.php';
wajib_peran('admin');
$pdo = db();

$filter = in_array($_GET['tampil'] ?? '', ['belum', 'sudah'], true) ? $_GET['tampil'] : 'belum';

if (adalah_post()) {
    $balik = 'admin/tanya/?tampil=' . $filter;
    wajib_csrf($balik);

    $id   = ke_int($_POST['id'] ?? null, 1);
    $aksi = (string) ($_POST['aksi'] ?? '');

    if ($id === null) {
        flash('galat', 'Permintaan tidak valid.');
        redirect($balik);
    }

    try {
        if ($aksi === 'hapus') {
            $pdo->prepare('DELETE FROM tanya WHERE id = ?')->execute([$id]);
            flash('sukses', 'Pertanyaan sudah dihapus.');
        } elseif ($aksi === 'jawab') {
            $jawaban = trim((string) ($_POST['jawaban'] ?? ''));
            if (mb_strlen($jawaban) < 2 || mb_strlen($jawaban) > 1000) {
                flash('galat', 'Jawaban 2 sampai 1000 karakter.');
            } else {
                $pdo->prepare('UPDATE tanya SET jawaban = ?, tampil = ?, dijawab = ? WHERE id = ?')
                    ->execute([$jawaban, isset($_POST['tampil']) ? 1 : 0, date('Y-m-d H:i:s'), $id]);
                flash('sukses', 'Jawaban tersimpan' . (isset($_POST['tampil']) ? ' dan tampil di halaman Tanya Jawab.' : ' (tidak ditampilkan ke publik).'));
            }
        }
    } catch (PDOException $e) {
        error_log('Tanya jawab gagal: ' . $e->getMessage());
        flash('galat', 'Belum tersimpan karena ada masalah di server. Coba lagi.');
    }
    redirect($balik);
}

$where = $filter === 'belum' ? 'jawaban IS NULL' : 'jawaban IS NOT NULL';
$daftar = $pdo->query('SELECT * FROM tanya WHERE ' . $where . ' ORDER BY dibuat DESC, id DESC LIMIT 50')->fetchAll();
$jmlBelum = (int) $pdo->query('SELECT COUNT(*) FROM tanya WHERE jawaban IS NULL')->fetchColumn();

$peran = 'admin';
$judul = 'Tanya Jawab';
$sub   = 'Jawab pertanyaan pengunjung. Jawaban yang ditampilkan jadi FAQ di halaman publik.';
$aktif = 'tanya';
require __DIR__ . '/../../inc/header.php';
?>
<nav class="chips" aria-label="Saring pertanyaan">
    <a class="chip" href="?tampil=belum"<?= $filter === 'belum' ? ' aria-current="true"' : '' ?>>Belum dijawab (<?= $jmlBelum ?>)</a>
    <a class="chip" href="?tampil=sudah"<?= $filter === 'sudah' ? ' aria-current="true"' : '' ?>>Sudah dijawab</a>
</nav>

<?php if (!$daftar): ?>
    <div class="kartu kosong"><strong><?= $filter === 'belum' ? 'Semua pertanyaan sudah dijawab' : 'Belum ada pertanyaan yang dijawab' ?></strong>Pertanyaan baru dari pengunjung akan muncul di sini.</div>
<?php endif; ?>

<?php foreach ($daftar as $t): ?>
    <section class="kartu" style="margin-bottom: var(--ruang-4)" aria-label="Pertanyaan dari <?= e($t['nama']) ?>">
        <div class="kartu-judul-baris">
            <p class="tebal"><?= e($t['pertanyaan']) ?></p>
            <?= $t['jawaban'] === null ? badge('Baru', 'merah') : ((int) $t['tampil'] === 1 ? badge('Tampil di publik', 'hijau') : badge('Disembunyikan', 'abu')) ?>
        </div>
        <p class="teks-2 teks-s" style="margin-bottom: var(--ruang-4)">Dari <?= e($t['nama']) ?><?= $t['kontak'] ? ' (' . e($t['kontak']) . ')' : '' ?> · <?= e(tanggal_id($t['dibuat'], true)) ?></p>

        <form method="post" data-cegah-ganda>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
            <input type="hidden" name="aksi" value="jawab">
            <div class="medan">
                <label class="label" for="jawaban-<?= (int) $t['id'] ?>">Jawaban</label>
                <textarea class="input" id="jawaban-<?= (int) $t['id'] ?>" name="jawaban" maxlength="1000" required><?= e($t['jawaban'] ?? '') ?></textarea>
            </div>
            <label style="display:flex; gap: var(--ruang-2); align-items:center; margin-bottom: var(--ruang-4)">
                <input type="checkbox" name="tampil" value="1"<?= $t['jawaban'] === null || (int) $t['tampil'] === 1 ? ' checked' : '' ?>>
                <span class="teks-s">Tampilkan di halaman Tanya Jawab</span>
            </label>
            <button class="tombol tombol-primer" type="submit"><?= $t['jawaban'] === null ? 'Kirim jawaban' : 'Simpan perubahan' ?></button>
        </form>

        <form method="post" style="margin-top: var(--ruang-3)"
              data-konfirmasi="Pertanyaan ini akan dihapus. Tindakan ini tidak bisa dibatalkan." data-judul-konfirmasi="Hapus pertanyaan?" data-tombol-konfirmasi="Ya, hapus">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
            <input type="hidden" name="aksi" value="hapus">
            <button class="tombol tombol-garis tombol-kecil" type="submit">Hapus pertanyaan</button>
        </form>
    </section>
<?php endforeach; ?>
<?php require __DIR__ . '/../../inc/footer.php'; ?>
