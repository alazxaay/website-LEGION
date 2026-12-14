<?php
require_once __DIR__ . '/../../inc/data.php';
wajib_peran('admin');

[$sqlWhere, $par] = filter_penjualan($_GET);

$st = db()->prepare(
    'SELECT p.no_nota, p.tanggal, p.nama_pelanggan, p.sumber, p.metode, p.subtotal, p.diskon, p.total, p.status, ' . SQL_ITEM_PERTAMA . '
     FROM penjualan p' . $sqlWhere . ' ORDER BY p.tanggal DESC, p.id DESC'
);
$st->execute($par);

/** Mencegah rumus berbahaya saat CSV dibuka di Excel: sel yang diawali = + - @ diberi tanda petik. */
$aman = static function ($nilai): string {
    $teks = (string) $nilai;

    return ($teks !== '' && strpbrk($teks[0], "=+-@\t\r") !== false) ? "'" . $teks : $teks;
};

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="penjualan-' . date('Ymd-His') . '.csv"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8
fputcsv($out, ['No. nota', 'Tanggal', 'Pelanggan', 'Sumber', 'Metode', 'Barang', 'Subtotal', 'Diskon', 'Total', 'Status']);

while ($r = $st->fetch()) {
    fputcsv($out, [
        $aman($r['no_nota']), $r['tanggal'], $aman($r['nama_pelanggan']), $r['sumber'], $r['metode'],
        $aman(teks_item_pertama($r)), $r['subtotal'], $r['diskon'], $r['total'], label_status_jual($r['status']),
    ]);
}

fclose($out);
