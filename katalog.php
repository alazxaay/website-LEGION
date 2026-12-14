<?php
require_once __DIR__ . '/inc/publik.php';
require_once __DIR__ . '/inc/katalog.php';

$user = user_sekarang();

publik_mulai('Katalog laptop', 'Daftar laptop baru dan bekas lengkap dengan spesifikasi, harga, stok, dan masa garansi.');
?>
<h1 style="font-size: var(--ukuran-2xl); margin-bottom: var(--ruang-1)">Katalog laptop</h1>
<p class="bagian-sub">Cari berdasarkan nama, merek, atau spesifikasi. Untuk memesan, kamu perlu masuk sebagai customer.</p>
<?php
tampil_katalog($_GET, static function (array $l) use ($user): string {
    if ((int) $l['stok'] <= 0) {
        return '<span class="tombol tombol-lembut tombol-kecil" aria-disabled="true">Habis</span>';
    }
    if ($user && $user['peran'] === 'customer') {
        return '<a class="tombol tombol-primer tombol-kecil" href="' . e(url('customer/pesan.php?id=' . (int) $l['id'])) . '">Pesan<span class="sr-only"> ' . e($l['nama']) . '</span></a>';
    }
    if ($user) {
        return '<a class="tombol tombol-lembut tombol-kecil" rel="noopener" href="' . e(tautan_wa('Halo ' . NAMA_TOKO . ', saya mau tanya stok ' . $l['nama'] . '.')) . '">Tanya stok<span class="sr-only"> ' . e($l['nama']) . '</span></a>';
    }
    return '<a class="tombol tombol-primer tombol-kecil" href="' . e(url('login.php')) . '">Masuk untuk pesan<span class="sr-only"> ' . e($l['nama']) . '</span></a>';
});
publik_selesai();
