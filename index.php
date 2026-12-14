<?php
require_once __DIR__ . '/inc/fungsi.php';

// Satu laptop tersedia untuk tiap kategori, yang terbaru dulu.
$pilihan = [];
foreach (KATEGORI_LAPTOP as $kode => $label) {
    $st = db()->prepare('SELECT * FROM laptop WHERE kategori = ? AND stok > 0 ORDER BY dibuat DESC, id DESC LIMIT 1');
    $st->execute([$kode]);
    if ($baris = $st->fetch()) {
        $baris['label_kategori'] = $label;
        $pilihan[] = $baris;
    }
}

$user = user_sekarang();
?>
<!doctype html>
<html lang="id">
<head>
    <title><?= e(NAMA_TOKO) ?> | Laptop untuk kuliah dan kerja</title>
    <meta name="description" content="<?= e(NAMA_TOKO) ?> menyediakan laptop pilihan, servis, dan upgrade. Konsultasi dulu, pilih sesuai kebutuhan dan anggaranmu.">
    <?php require __DIR__ . '/inc/kepala_dasar.php'; ?>
</head>
<body class="publik">
<a class="lompat" href="#produk">Lewati ke produk</a>

<header class="nav-publik">
    <div class="nav-isi">
        <a class="merek" href="<?= e(url()) ?>"><?= logo() ?><span><?= e(NAMA_TOKO) ?></span></a>
        <nav class="nav-link-grup" aria-label="Menu utama">
            <a href="#produk">Produk</a>
            <a href="#layanan">Layanan</a>
            <a href="#kenapa">Kenapa Kami</a>
            <a href="<?= e(url('tanya.php')) ?>">Tanya Jawab</a>
        </nav>
        <div class="nav-aksi">
            <?php if ($user): ?>
                <a class="nav-masuk" href="<?= e(url(beranda_peran($user['peran']))) ?>">Dashboard</a>
            <?php else: ?>
                <a class="nav-masuk" href="<?= e(url('login.php')) ?>">Masuk</a>
            <?php endif; ?>
            <a class="tombol tombol-primer tombol-kecil" href="#kontak">Hubungi Kami</a>
        </div>
    </div>
</header>

<main>
    <section class="hero" aria-labelledby="judul-hero">
        <div>
            <span class="label-kecil">Toko laptop terpercaya</span>
            <h1 id="judul-hero">Laptop yang pas untuk kuliah dan kerja, tanpa bikin kantong bolong.</h1>
            <p><?= e(NAMA_TOKO) ?> menyediakan laptop pilihan, servis, dan upgrade. Konsultasi dulu, pilih sesuai kebutuhan dan anggaranmu.</p>
            <div class="hero-aksi">
                <a class="tombol tombol-primer" href="<?= e(tautan_wa('Halo ' . NAMA_TOKO . ', saya mau konsultasi memilih laptop.')) ?>" rel="noopener">Tanya via WhatsApp</a>
                <a class="tombol tombol-garis" href="#produk">Lihat laptop</a>
            </div>
        </div>
        <div class="hero-gambar"><?= ilustrasi_laptop() ?></div>
    </section>

    <section class="bagian" id="produk" aria-labelledby="judul-produk">
        <h2 id="judul-produk">Laptop pilihan</h2>
        <p class="bagian-sub">Stok dan harga mengikuti data toko hari ini. <a href="<?= e(url('katalog.php')) ?>">Lihat semua laptop dan cari berdasarkan merek atau spesifikasi</a>.</p>

        <?php if (!$pilihan): ?>
            <div class="kartu kosong"><strong>Belum ada laptop yang tersedia</strong>Hubungi kami lewat WhatsApp untuk menanyakan stok terbaru.</div>
        <?php else: ?>
            <div class="grid-katalog grid-katalog-pas">
                <?php foreach ($pilihan as $l): ?>
                    <article class="kartu kartu-laptop">
                        <?= foto_laptop($l) ?>
                        <div class="kartu-laptop-badan">
                            <span class="kartu-laptop-label"><?= e($l['label_kategori']) ?></span>
                            <h3><?= e($l['nama']) ?></h3>
                            <p class="kartu-laptop-spek"><?= e(spesifikasi($l)) ?></p>
                            <div class="kartu-laptop-kaki">
                                <span class="kartu-laptop-harga"><?= e(rupiah($l['harga'])) ?></span>
                                <a class="tombol tombol-lembut tombol-kecil" rel="noopener"
                                   href="<?= e(tautan_wa('Halo ' . NAMA_TOKO . ', saya mau tanya stok ' . $l['nama'] . '.')) ?>">Tanya stok<span class="sr-only"> <?= e($l['nama']) ?></span></a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="bagian" id="layanan" aria-labelledby="judul-layanan">
        <h2 id="judul-layanan">Layanan</h2>
        <div class="grid-layanan" style="margin-top: var(--ruang-4)">
            <div class="kartu layanan">
                <?= ikon('laptop') ?>
                <h3>Jual laptop</h3>
                <p>Laptop baru dan bekas berkualitas, dicek sebelum sampai ke tanganmu.</p>
            </div>
            <div class="kartu layanan">
                <?= ikon('servis') ?>
                <h3>Servis</h3>
                <p>Layar, baterai, keyboard, sampai laptop yang lambat atau mati total.</p>
            </div>
            <div class="kartu layanan">
                <?= ikon('cpu') ?>
                <h3>Upgrade RAM dan SSD</h3>
                <p>Bikin laptop lama terasa cepat lagi tanpa harus beli baru.</p>
            </div>
        </div>
    </section>

    <section class="bagian" id="kenapa" aria-labelledby="judul-kenapa">
        <div class="kartu alasan">
            <h2 id="judul-kenapa">Kenapa beli di <?= e(NAMA_TOKO) ?></h2>
            <div class="alasan-daftar">
                <div>
                    <h3>Konsultasi jujur</h3>
                    <p>Kami arahkan ke laptop yang benar-benar kamu butuhkan, bukan yang paling mahal.</p>
                </div>
                <div>
                    <h3>Garansi toko</h3>
                    <p><?= e(SYARAT_GARANSI) ?></p>
                </div>
                <div>
                    <h3>Servis di tempat</h3>
                    <p>Beli, servis, dan upgrade di satu toko, jadi tidak perlu bolak-balik.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="bagian" id="kontak" aria-labelledby="judul-kontak">
        <div class="cta">
            <div>
                <h2 id="judul-kontak">Bingung pilih laptop? Tanya dulu, gratis.</h2>
                <p><?= e(ALAMAT_TOKO) ?><br>Buka <?= e(JAM_BUKA) ?></p>
            </div>
            <div class="baris">
                <a class="tombol tombol-putih" rel="noopener" href="<?= e(tautan_wa('Halo ' . NAMA_TOKO . ', saya mau tanya-tanya dulu.')) ?>">WhatsApp <?= e(TAMPIL_WA) ?></a>
                <a class="tombol tombol-putih" rel="noopener" target="_blank" href="<?= e(FACEBOOK_URL) ?>">Facebook<span class="sr-only"> (tab baru)</span></a>
            </div>
        </div>
    </section>
</main>

<footer class="footer-publik">
    <div class="footer-isi">
        <span>&copy; <?= date('Y') ?> <?= e(NAMA_TOKO) ?></span>
        <span><?= e(TAGLINE_TOKO) ?></span>
    </div>
</footer>
</body>
</html>
