<?php
/**
 * Kerangka halaman publik (katalog, tanya jawab): navigasi atas dan kaki halaman.
 */

require_once __DIR__ . '/fungsi.php';

function publik_mulai(string $judul, string $deskripsi = ''): void
{
    $user = user_sekarang();
    ?>
<!doctype html>
<html lang="id">
<head>
    <title><?= e($judul) ?> | <?= e(NAMA_TOKO) ?></title>
    <?php if ($deskripsi !== ''): ?><meta name="description" content="<?= e($deskripsi) ?>"><?php endif; ?>
    <?php require __DIR__ . '/kepala_dasar.php'; ?>
</head>
<body class="publik">
<a class="lompat" href="#isi">Lewati ke konten</a>
<header class="nav-publik">
    <div class="nav-isi">
        <a class="merek" href="<?= e(url()) ?>"><?= logo() ?><span><?= e(NAMA_TOKO) ?></span></a>
        <nav class="nav-link-grup" aria-label="Menu utama">
            <a href="<?= e(url('katalog.php')) ?>">Katalog</a>
            <a href="<?= e(url('index.php#layanan')) ?>">Layanan</a>
            <a href="<?= e(url('tanya.php')) ?>">Tanya Jawab</a>
        </nav>
        <div class="nav-aksi">
            <?php if ($user): ?>
                <a class="nav-masuk" href="<?= e(url(beranda_peran($user['peran']))) ?>">Dashboard</a>
            <?php else: ?>
                <a class="nav-masuk" href="<?= e(url('login.php')) ?>">Masuk</a>
                <a class="tombol tombol-primer tombol-kecil" href="<?= e(url('daftar.php')) ?>">Daftar</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main id="isi">
    <div class="bagian">
    <?php
    foreach (ambil_flash() as $f) {
        echo '<div class="pesan pesan-' . e($f['tipe']) . '" role="' . ($f['tipe'] === 'galat' ? 'alert' : 'status') . '">'
            . ikon($f['tipe'] === 'galat' ? 'galat' : ($f['tipe'] === 'sukses' ? 'sukses' : 'info'))
            . '<span>' . e($f['pesan']) . '</span></div>';
    }
}

function publik_selesai(): void
{
    ?>
    </div>
</main>
<footer class="footer-publik">
    <div class="footer-isi">
        <span>&copy; <?= date('Y') ?> <?= e(NAMA_TOKO) ?></span>
        <span><?= e(TAGLINE_TOKO) ?></span>
    </div>
</footer>
</body>
</html>
    <?php
}
