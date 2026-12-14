<?php
require_once __DIR__ . '/../../inc/data.php';
$admin = wajib_peran('admin');

if (!adalah_post()) {
    redirect('admin/penjualan/');
}

$id     = ke_int($_POST['id'] ?? null, 1);
$status = (string) ($_POST['status'] ?? '');
$balik  = $id ? 'admin/penjualan/detail.php?id=' . $id : 'admin/penjualan/';

wajib_csrf($balik);

if ($id === null || !isset(ALUR_STATUS[$status])) {
    flash('galat', 'Permintaan tidak valid.');
    redirect('admin/penjualan/');
}

try {
    ubah_status_penjualan(db(), $id, $status, $admin['id'], 'admin');
    flash('sukses', 'Status sekarang: ' . label_status_jual($status) . '.' . ($status === 'dibatalkan' ? ' Stok laptop sudah dikembalikan.' : ''));
} catch (UsahaGalat $e) {
    flash('galat', $e->getMessage());
} catch (PDOException $e) {
    error_log('Ubah status gagal: ' . $e->getMessage());
    flash('galat', 'Status belum berubah karena ada masalah di server. Coba lagi.');
}

redirect($balik);
