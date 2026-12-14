<?php
/**
 * Kerangka halaman masuk dan daftar: panel biru di kiri, formulir di kanan.
 */

require_once __DIR__ . '/fungsi.php';

function masuk_mulai(string $judul, string $kepala, string $paragraf): void
{
    ?>
<!doctype html>
<html lang="id">
<head>
    <title><?= e($judul) ?> | <?= e(NAMA_TOKO) ?></title>
    <meta name="robots" content="noindex">
    <?php require __DIR__ . '/kepala_dasar.php'; ?>
</head>
<body>
<div class="masuk">
    <section class="masuk-sisi" aria-label="Tentang <?= e(NAMA_TOKO) ?>">
        <a class="merek" href="<?= e(url()) ?>"><?= logo() ?><span><?= e(NAMA_TOKO) ?></span></a>
        <div>
            <h1><?= e($kepala) ?></h1>
            <p><?= e($paragraf) ?></p>
        </div>
        <div class="masuk-gambar"><?= ilustrasi_laptop() ?></div>
    </section>
    <main class="masuk-form-bungkus" id="isi">
        <div class="masuk-form">
    <?php
}

function masuk_selesai(): void
{
    ?>
        </div>
    </main>
</div>
</body>
</html>
    <?php
}

function tampil_flash_masuk(): void
{
    foreach (ambil_flash() as $f) {
        echo '<div class="pesan pesan-' . e($f['tipe']) . '" role="' . ($f['tipe'] === 'galat' ? 'alert' : 'status') . '">'
            . ikon($f['tipe'] === 'galat' ? 'galat' : ($f['tipe'] === 'sukses' ? 'sukses' : 'info'))
            . '<span>' . e($f['pesan']) . '</span></div>';
    }
}
