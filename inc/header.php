<?php
/**
 * Kerangka halaman admin dan customer (bagian atas).
 *
 * Isi dulu variabel ini sebelum require file ini:
 *   $peran  'admin' atau 'customer'
 *   $judul  judul halaman (juga dipakai di tab browser)
 *   $sub    kalimat kecil di bawah judul (opsional)
 *   $aktif  kunci menu yang menyala, lihat menu_untuk() di fungsi.php
 *   $aksi   HTML tombol di kanan judul (opsional)
 */

require_once __DIR__ . '/fungsi.php';

$user  = user_sekarang();
$menu  = menu_untuk($peran);
$sub   = $sub ?? '';
$aksi  = $aksi ?? '';
$versi = @filemtime(__DIR__ . '/../assets/css/style.css') ?: 1;
$nama_peran = $peran === 'admin' ? 'Admin' : 'Customer';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> | <?= e(NAMA_TOKO) ?></title>
    <meta name="robots" content="noindex">
    <link rel="icon" href="data:,">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;700&display=swap">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=<?= (int) $versi ?>">
    <?php if ($peran === 'customer'): ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/keranjang.css')) ?>?v=<?= (int) (@filemtime(__DIR__ . '/../assets/css/keranjang.css') ?: 1) ?>">
    <?php endif; ?>
    <script>document.documentElement.classList.add('js');</script>
    <script src="<?= e(url('assets/js/app.js')) ?>?v=<?= (int) $versi ?>" defer></script>
</head>
<body>
<a class="lompat" href="#isi">Lewati ke konten</a>

<?php if ($peran === 'customer' && ($aktif ?? '') !== 'keranjang'):
    require_once __DIR__ . '/keranjang.php';
    $nKeranjang = array_sum(array_map('intval', (array) ($_SESSION['keranjang'] ?? [])));
    ?>
<a class="keranjang-bulat" href="<?= e(url('customer/keranjang.php')) ?>" aria-label="Buka keranjang, <?= (int) $nKeranjang ?> unit">
    <?= ikon_keranjang() ?>
    <?php if ($nKeranjang > 0): ?><span class="keranjang-bulat-jumlah" aria-hidden="true"><?= (int) $nKeranjang ?></span><?php endif; ?>
</a>
<?php endif; ?>

<div class="shell">
    <header class="topbar">
        <a class="merek" href="<?= e(url(beranda_peran($peran))) ?>"><?= logo() ?><span><?= e(NAMA_TOKO) ?></span></a>
        <button type="button" class="menu-tombol" id="menu-tombol" aria-expanded="false" aria-controls="menu-samping">
            <?= ikon('menu') ?><span>Menu</span>
        </button>
    </header>

    <aside class="sisi" id="menu-samping" aria-label="Menu <?= e($nama_peran) ?>">
        <a class="merek sisi-merek" href="<?= e(url(beranda_peran($peran))) ?>"><?= logo() ?><span><?= e(NAMA_TOKO) ?></span></a>
        <p class="sisi-peran"><?= e($nama_peran) ?></p>
        <nav>
            <ul class="sisi-menu">
                <?php foreach ($menu as [$kunci, $label, $alamat]): ?>
                    <li>
                        <a class="sisi-link" href="<?= e(url($alamat)) ?>"<?= $kunci === ($aktif ?? '') ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
        <div class="sisi-keluar">
            <p class="sisi-user"><?= e($user['nama'] ?? '') ?></p>
            <form method="post" action="<?= e(url('logout.php')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="sisi-link">Keluar</button>
            </form>
        </div>
    </aside>

    <main class="utama" id="isi">
        <div class="utama-isi">
            <div class="kepala-halaman">
                <div>
                    <h1><?= e($judul) ?></h1>
                    <?php if ($sub !== ''): ?><p class="sub"><?= e($sub) ?></p><?php endif; ?>
                </div>
                <?php if ($aksi !== ''): ?><div class="kepala-aksi"><?= $aksi ?></div><?php endif; ?>
            </div>

            <?php foreach (ambil_flash() as $f): ?>
                <div class="pesan pesan-<?= e($f['tipe']) ?>" role="<?= $f['tipe'] === 'galat' ? 'alert' : 'status' ?>">
                    <?= ikon($f['tipe'] === 'galat' ? 'galat' : ($f['tipe'] === 'sukses' ? 'sukses' : 'info')) ?>
                    <span><?= e($f['pesan']) ?></span>
                </div>
            <?php endforeach; ?>
