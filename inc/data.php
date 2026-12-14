<?php
/**
 * Query bersama untuk daftar penjualan dan laporan.
 * Semua rentang tanggal memakai ">= awal AND < akhir" supaya indeks tanggal terpakai.
 */

require_once __DIR__ . '/transaksi.php';

/** Menyiapkan teks untuk LIKE: tanda % dan _ yang diketik pengguna diperlakukan sebagai huruf biasa. */
function like_aman(string $teks): string
{
    return '%' . str_replace(['|', '%', '_'], ['||', '|%', '|_'], $teks) . '%';
}

/**
 * Filter daftar penjualan dari query string: q, status, bulan.
 * @return array{0: string, 1: array} [potongan WHERE, parameter]
 */
function filter_penjualan(array $get): array
{
    $where = [];
    $par   = [];

    $q = trim((string) ($get['q'] ?? ''));
    if ($q !== '') {
        $where[] = "(p.no_nota LIKE ? ESCAPE '|' OR p.nama_pelanggan LIKE ? ESCAPE '|')";
        $par[]   = like_aman($q);
        $par[]   = like_aman($q);
    }

    $status = (string) ($get['status'] ?? '');
    if (isset(ALUR_STATUS[$status])) {
        $where[] = 'p.status = ?';
        $par[]   = $status;
    }

    $bulan = ke_bulan($get['bulan'] ?? null);
    if ($bulan !== null) {
        [$a, $b] = rentang_bulan($bulan);
        $where[] = 'p.tanggal >= ? AND p.tanggal < ?';
        $par[]   = $a;
        $par[]   = $b;
    }

    return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $par];
}

/** Potongan SELECT: nama item pertama dan jumlah item, untuk kolom "Laptop" di daftar. */
const SQL_ITEM_PERTAMA =
    '(SELECT i.nama FROM penjualan_item i WHERE i.penjualan_id = p.id ORDER BY i.id LIMIT 1) AS item_pertama,
     (SELECT COUNT(*) FROM penjualan_item i2 WHERE i2.penjualan_id = p.id) AS jml_item';

function teks_item_pertama(array $baris): string
{
    $teks = (string) ($baris['item_pertama'] ?? '');
    $lain = (int) ($baris['jml_item'] ?? 0) - 1;

    return $lain > 0 ? $teks . ' +' . $lain . ' lainnya' : $teks;
}

// ---------------------------------------------------------------------------
// Catatan dan status laporan (harian dan bulanan)
// ---------------------------------------------------------------------------

function ambil_catatan_laporan(PDO $pdo, string $jenis, string $periode): array
{
    $st = $pdo->prepare('SELECT status, catatan, diubah FROM laporan_catatan WHERE jenis = ? AND periode = ?');
    $st->execute([$jenis, $periode]);

    return $st->fetch() ?: ['status' => 'draf', 'catatan' => '', 'diubah' => null];
}

function simpan_catatan_laporan(PDO $pdo, string $jenis, string $periode, string $status, string $catatan): void
{
    $sekarang = date('Y-m-d H:i:s');
    $st = $pdo->prepare('SELECT id FROM laporan_catatan WHERE jenis = ? AND periode = ?');
    $st->execute([$jenis, $periode]);

    if ($id = $st->fetchColumn()) {
        $pdo->prepare('UPDATE laporan_catatan SET status = ?, catatan = ?, diubah = ? WHERE id = ?')
            ->execute([$status, $catatan, $sekarang, $id]);
    } else {
        $pdo->prepare('INSERT INTO laporan_catatan (jenis, periode, status, catatan, diubah) VALUES (?, ?, ?, ?, ?)')
            ->execute([$jenis, $periode, $status, $catatan, $sekarang]);
    }
}

// ---------------------------------------------------------------------------
// Laporan harian
// ---------------------------------------------------------------------------

/** Laporan satu hari. */
function laporan_harian(PDO $pdo, string $ymd): array
{
    return laporan_rentang($pdo, $ymd, $ymd);
}

/**
 * Laporan penjualan dan pergerakan stok untuk rentang tanggal (keduanya termasuk).
 * Dipakai laporan harian (satu hari) dan mingguan (tujuh hari).
 */
function laporan_rentang(PDO $pdo, string $dari, string $sampai): array
{
    $a   = $dari . ' 00:00:00';
    $b   = (new DateTime($sampai))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
    $tgB = substr($b, 0, 10);

    $st = $pdo->prepare(
        'SELECT p.id, p.tanggal, p.no_nota, p.nama_pelanggan, p.metode, p.total, ' . SQL_ITEM_PERTAMA . '
         FROM penjualan p
         WHERE p.tanggal >= ? AND p.tanggal < ? AND p.status IN (' . STATUS_SAH . ')
         ORDER BY p.tanggal, p.id'
    );
    $st->execute([$a, $b]);
    $transaksi = $st->fetchAll();

    $total    = 0;
    $perMetode = [];
    $perHari   = [];
    foreach ($transaksi as $t) {
        $total += (int) $t['total'];
        $tg = substr($t['tanggal'], 0, 10);
        $perHari[$tg] = $perHari[$tg] ?? ['transaksi' => 0, 'nominal' => 0];
        $perHari[$tg]['transaksi']++;
        $perHari[$tg]['nominal'] += (int) $t['total'];
        $m = $t['metode'];
        $perMetode[$m] = $perMetode[$m] ?? ['jumlah' => 0, 'nominal' => 0];
        $perMetode[$m]['jumlah']++;
        $perMetode[$m]['nominal'] += (int) $t['total'];
    }

    $st = $pdo->prepare(
        'SELECT COALESCE(SUM(i.qty), 0) FROM penjualan_item i
         JOIN penjualan p ON p.id = i.penjualan_id
         WHERE i.laptop_id IS NOT NULL AND p.tanggal >= ? AND p.tanggal < ? AND p.status IN (' . STATUS_SAH . ')'
    );
    $st->execute([$a, $b]);
    $unit = (int) $st->fetchColumn();

    $st = $pdo->prepare('SELECT COUNT(*) FROM komplain WHERE dibuat >= ? AND dibuat < ?');
    $st->execute([$a, $b]);
    $komplain = (int) $st->fetchColumn();

    $st = $pdo->prepare(
        'SELECT l.nama, m.jenis, SUM(m.jumlah) AS jml
         FROM stok_mutasi m JOIN laptop l ON l.id = m.laptop_id
         WHERE m.tanggal >= ? AND m.tanggal < ?
         GROUP BY l.id, l.nama, m.jenis
         ORDER BY l.nama, m.jenis'
    );
    $st->execute([$dari, $tgB]);
    $stok = $st->fetchAll();

    return [
        'transaksi'  => $transaksi,
        'total'      => $total,
        'per_metode' => $perMetode,
        'per_hari'   => $perHari,
        'unit'       => $unit,
        'komplain'   => $komplain,
        'stok'       => $stok,
    ];
}

// ---------------------------------------------------------------------------
// Laporan bulanan
// ---------------------------------------------------------------------------

function laporan_bulanan(PDO $pdo, string $ym): array
{
    [$a, $b] = rentang_bulan($ym);
    $tgA = substr($a, 0, 10);
    $tgB = substr($b, 0, 10);
    $hariDalamBulan = (int) (new DateTime($ym . '-01'))->format('t');

    $st = $pdo->prepare(
        'SELECT p.tanggal, p.total,
                COALESCE((SELECT SUM(i.qty) FROM penjualan_item i WHERE i.penjualan_id = p.id AND i.laptop_id IS NOT NULL), 0) AS unit
         FROM penjualan p
         WHERE p.tanggal >= ? AND p.tanggal < ? AND p.status IN (' . STATUS_SAH . ')'
    );
    $st->execute([$a, $b]);

    $perHari  = array_fill(1, $hariDalamBulan, 0);
    $perMinggu = [1 => ['transaksi' => 0, 'unit' => 0, 'nominal' => 0], 2 => ['transaksi' => 0, 'unit' => 0, 'nominal' => 0],
                  3 => ['transaksi' => 0, 'unit' => 0, 'nominal' => 0], 4 => ['transaksi' => 0, 'unit' => 0, 'nominal' => 0]];
    $total = 0;
    $jumlah = 0;
    $unit = 0;

    foreach ($st->fetchAll() as $r) {
        $hari   = (int) substr($r['tanggal'], 8, 2);
        $minggu = min(4, (int) ceil($hari / 7));
        $perHari[$hari] += (int) $r['total'];
        $perMinggu[$minggu]['transaksi']++;
        $perMinggu[$minggu]['unit']    += (int) $r['unit'];
        $perMinggu[$minggu]['nominal'] += (int) $r['total'];
        $total += (int) $r['total'];
        $jumlah++;
        $unit += (int) $r['unit'];
    }

    $st = $pdo->prepare(
        'SELECT i.nama, SUM(i.qty) AS unit, SUM(i.subtotal) AS pendapatan
         FROM penjualan_item i JOIN penjualan p ON p.id = i.penjualan_id
         WHERE i.laptop_id IS NOT NULL AND p.tanggal >= ? AND p.tanggal < ? AND p.status IN (' . STATUS_SAH . ')
         GROUP BY i.laptop_id, i.nama
         ORDER BY unit DESC, pendapatan DESC, i.nama
         LIMIT 5'
    );
    $st->execute([$a, $b]);
    $terlaris = $st->fetchAll();

    $st = $pdo->prepare('SELECT status, COUNT(*) AS jml FROM komplain WHERE dibuat >= ? AND dibuat < ? GROUP BY status');
    $st->execute([$a, $b]);
    $komplain = ['baru' => 0, 'diproses' => 0, 'selesai' => 0];
    foreach ($st->fetchAll() as $r) {
        $komplain[$r['status']] = (int) $r['jml'];
    }

    // Stok: awal = masuk dikurangi keluar sebelum tanggal 1, lalu pergerakan selama bulan itu.
    $st = $pdo->prepare('SELECT jenis, COALESCE(SUM(jumlah), 0) AS jml FROM stok_mutasi WHERE tanggal < ? GROUP BY jenis');
    $st->execute([$tgA]);
    $sebelum = ['masuk' => 0, 'keluar' => 0];
    foreach ($st->fetchAll() as $r) {
        $sebelum[$r['jenis']] = (int) $r['jml'];
    }

    $st = $pdo->prepare('SELECT jenis, COALESCE(SUM(jumlah), 0) AS jml FROM stok_mutasi WHERE tanggal >= ? AND tanggal < ? GROUP BY jenis');
    $st->execute([$tgA, $tgB]);
    $selama = ['masuk' => 0, 'keluar' => 0];
    foreach ($st->fetchAll() as $r) {
        $selama[$r['jenis']] = (int) $r['jml'];
    }

    $stokAwal  = $sebelum['masuk'] - $sebelum['keluar'];
    $stokAkhir = $stokAwal + $selama['masuk'] - $selama['keluar'];

    return [
        'per_hari'   => $perHari,
        'per_minggu' => $perMinggu,
        'total'      => $total,
        'jumlah'     => $jumlah,
        'unit'       => $unit,
        'terlaris'   => $terlaris,
        'komplain'   => $komplain,
        'stok'       => ['awal' => $stokAwal, 'masuk' => $selama['masuk'], 'keluar' => $selama['keluar'], 'akhir' => $stokAkhir],
    ];
}


// ---------------------------------------------------------------------------
// Katalog laptop (dipakai halaman publik dan halaman customer)
// ---------------------------------------------------------------------------

/**
 * Mencari laptop. Parameter GET: q (nama, merek, atau spesifikasi), saring (baru, bekas, atau kategori), urut.
 * @return array{0: array, 1: array} [daftar laptop, nilai saringan yang dipakai]
 */
function cari_katalog(PDO $pdo, array $get): array
{
    $q      = trim((string) ($get['q'] ?? ''));
    $saring = (string) ($get['saring'] ?? '');
    $urut   = (string) ($get['urut'] ?? 'terbaru');

    $where = [];
    $par   = [];

    if ($q !== '') {
        $kolom = ['nama', 'merek', 'prosesor', 'ram', 'penyimpanan', 'gpu'];
        $potong = [];
        foreach ($kolom as $k) {
            $potong[] = "$k LIKE ? ESCAPE '|'";
            $par[]    = like_aman($q);
        }
        $where[] = '(' . implode(' OR ', $potong) . ')';
    }

    if ($saring === 'Baru' || $saring === 'Bekas') {
        $where[] = 'kondisi = ?';
        $par[]   = $saring;
    } elseif (isset(KATEGORI_LAPTOP[$saring])) {
        $where[] = 'kategori = ?';
        $par[]   = $saring;
    } else {
        $saring = '';
    }

    $urutan = [
        'terbaru'  => 'dibuat DESC, id DESC',
        'termurah' => 'harga ASC, id',
        'termahal' => 'harga DESC, id',
    ];
    if (!isset($urutan[$urut])) {
        $urut = 'terbaru';
    }

    $st = $pdo->prepare('SELECT * FROM laptop' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY ' . $urutan[$urut]);
    $st->execute($par);

    return [$st->fetchAll(), ['q' => $q, 'saring' => $saring, 'urut' => $urut]];
}

// ---------------------------------------------------------------------------
// Pesanan customer dan garansi
// ---------------------------------------------------------------------------

/** Item semua pesanan sekaligus (satu query), dikelompokkan per id penjualan. Termasuk foto laptop. */
function items_pesanan(PDO $pdo, array $ids): array
{
    if (!$ids) {
        return [];
    }

    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare(
        "SELECT i.*, l.foto FROM penjualan_item i LEFT JOIN laptop l ON l.id = i.laptop_id
         WHERE i.penjualan_id IN ($in) ORDER BY i.id"
    );
    $st->execute(array_values($ids));

    $peta = [];
    foreach ($st->fetchAll() as $r) {
        $peta[(int) $r['penjualan_id']][] = $r;
    }

    return $peta;
}

/** Garansi terpanjang di antara laptop pada satu pesanan. */
function garansi_pesanan(array $items, string $tanggalBeli): array
{
    $terbaik = ['akhir' => null, 'sisa_hari' => 0, 'aktif' => false];

    foreach ($items as $it) {
        if (empty($it['laptop_id']) || (int) $it['garansi_bulan'] <= 0) {
            continue;
        }
        $g = garansi_info($tanggalBeli, (int) $it['garansi_bulan']);
        if ($terbaik['akhir'] === null || $g['akhir'] > $terbaik['akhir']) {
            $terbaik = $g;
        }
    }

    return $terbaik;
}

/** Pesanan milik customer. Mengembalikan false jika bukan miliknya, supaya id orang lain tidak bisa diintip. */
function pesanan_milik(PDO $pdo, int $id, int $userId)
{
    $st = $pdo->prepare('SELECT * FROM penjualan WHERE id = ? AND pelanggan_id = ?');
    $st->execute([$id, $userId]);

    return $st->fetch();
}
