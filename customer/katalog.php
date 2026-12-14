<?php
require_once __DIR__ . '/../inc/katalog.php';
require_once __DIR__ . '/../inc/keranjang.php';
wajib_peran('customer');

$peran = 'customer';
$judul = 'Katalog';
$sub   = 'Pilih laptop sesuai kebutuhan dan anggaranmu.';
$aktif = 'katalog';
require __DIR__ . '/../inc/header.php';

tampil_katalog($_GET, static function (array $l): string {
    if ((int) $l['stok'] <= 0) {
        return '<span class="tombol tombol-lembut tombol-kecil" aria-disabled="true">Habis</span>';
    }

    $keranjang = '<form method="post" action="' . e(url('customer/keranjang.php')) . '">'
        . csrf_field()
        . '<input type="hidden" name="aksi" value="tambah">'
        . '<input type="hidden" name="laptop_id" value="' . (int) $l['id'] . '">'
        . '<input type="hidden" name="kembali" value="' . e($_SERVER['QUERY_STRING'] ?? '') . '">'
        . '<button class="tombol-bulat" type="submit" title="Masukkan ke keranjang" aria-label="Masukkan ' . e($l['nama']) . ' ke keranjang">' . ikon_keranjang() . '</button>'
        . '</form>';

    $pesan = '<a class="tombol tombol-primer tombol-kecil" href="' . e(url('customer/pesan.php?id=' . (int) $l['id'])) . '">Pesan<span class="sr-only"> ' . e($l['nama']) . '</span></a>';

    return $keranjang . $pesan;
});

require __DIR__ . '/../inc/footer.php';
