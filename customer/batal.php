<?php
require_once __DIR__ . '/../inc/data.php';
$user = wajib_peran('customer');

if (!adalah_post()) {
    redirect('customer/pesanan.php');
}

$id    = ke_int($_POST['id'] ?? null, 1);
$balik = $id ? 'customer/detail.php?id=' . $id : 'customer/pesanan.php';
wajib_csrf($balik);

if ($id === null) {
    redirect('customer/pesanan.php');
}

try {
    ubah_status_penjualan(db(), $id, 'dibatalkan', $user['id'], 'customer');
    flash('sukses', 'Pesanan dibatalkan dan stok sudah dikembalikan.');
} catch (UsahaGalat $e) {
    flash('galat', $e->getMessage());
} catch (PDOException $e) {
    error_log('Batal pesanan gagal: ' . $e->getMessage());
    flash('galat', 'Pesanan belum dibatalkan karena ada masalah di server. Coba lagi.');
}

redirect($balik);
