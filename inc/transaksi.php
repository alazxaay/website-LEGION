<?php
/**
 * Semua perubahan stok dan penjualan lewat file ini.
 * Setiap fungsi berjalan di dalam satu transaksi database: kalau satu langkah gagal,
 * semua langkah dibatalkan (rollback), jadi stok dan nota tidak pernah setengah tersimpan.
 */

require_once __DIR__ . '/fungsi.php';

/** Status yang dihitung sebagai penjualan sah (uang sudah masuk). */
const STATUS_SAH = "'dibayar','diproses','dikirim','selesai'";

/** Perpindahan status yang boleh dilakukan admin. */
const ALUR_STATUS = [
    'menunggu_bayar' => ['dibayar', 'dibatalkan'],
    'dibayar'        => ['diproses', 'dibatalkan'],
    'diproses'       => ['dikirim', 'selesai', 'dibatalkan'],
    'dikirim'        => ['selesai'],
    'selesai'        => [],
    'dibatalkan'     => [],
];

/**
 * Menjalankan $fungsi di dalam transaksi. Commit jika sukses, rollback jika ada galat apa pun.
 */
function dalam_transaksi(PDO $pdo, callable $fungsi)
{
    $pdo->beginTransaction();

    try {
        $hasil = $fungsi();
        $pdo->commit();

        return $hasil;
    } catch (Throwable $t) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $t;
    }
}

/**
 * Mencatat satu pergerakan stok dan mengubah stok laptop.
 * Harus dipanggil di dalam transaksi. Baris laptop dikunci (FOR UPDATE) supaya dua
 * permintaan bersamaan tidak bisa membuat stok minus.
 */
function mutasi_stok(PDO $pdo, int $laptopId, string $jenis, int $jumlah, string $tanggal, string $keterangan, ?int $userId, ?int $penjualanId = null): void
{
    if (!in_array($jenis, ['masuk', 'keluar'], true)) {
        throw new InvalidArgumentException('Jenis mutasi tidak dikenal.');
    }

    if ($jumlah < 1) {
        throw new UsahaGalat('Jumlah harus minimal 1.');
    }

    $st = $pdo->prepare('SELECT nama, stok FROM laptop WHERE id = ? FOR UPDATE');
    $st->execute([$laptopId]);
    $laptop = $st->fetch();

    if (!$laptop) {
        throw new UsahaGalat('Laptop tidak ditemukan.');
    }

    if ($jenis === 'keluar') {
        // Syarat "stok >= ?" ikut di dalam UPDATE: lapis pengaman kedua selain pemeriksaan di atas.
        $ubah = $pdo->prepare('UPDATE laptop SET stok = stok - ? WHERE id = ? AND stok >= ?');
        $ubah->execute([$jumlah, $laptopId, $jumlah]);

        if ($ubah->rowCount() !== 1) {
            throw new UsahaGalat('Stok ' . $laptop['nama'] . ' tinggal ' . (int) $laptop['stok'] . ' unit, tidak cukup untuk ' . $jumlah . ' unit.');
        }
    } else {
        $pdo->prepare('UPDATE laptop SET stok = stok + ? WHERE id = ?')->execute([$jumlah, $laptopId]);
    }

    $pdo->prepare(
        'INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([$laptopId, $jenis, $jumlah, $tanggal, $keterangan, $userId, $penjualanId, date('Y-m-d H:i:s')]);
}

/** Barang masuk atau keluar yang dicatat manual oleh admin. */
function catat_mutasi_manual(PDO $pdo, int $laptopId, string $jenis, int $jumlah, string $tanggal, string $keterangan, int $userId): void
{
    dalam_transaksi($pdo, static function () use ($pdo, $laptopId, $jenis, $jumlah, $tanggal, $keterangan, $userId) {
        mutasi_stok($pdo, $laptopId, $jenis, $jumlah, $tanggal, $keterangan, $userId);
    });
}

/**
 * Membuat nota penjualan lengkap: header, item, dan pengurangan stok.
 *
 * $h     : pelanggan_id, nama_pelanggan, no_hp, alamat, kasir_id, sumber (toko|online),
 *          diskon, metode, dibayar, status (selesai|menunggu_bayar), catatan
 * $items : tiap item berisi qty dan salah satu dari
 *            laptop_id (harga diambil dari database, bukan dari kiriman pengguna), atau
 *            nama + harga (layanan seperti servis), keterangan dan no_seri opsional.
 *
 * @return int id penjualan baru
 */
function buat_penjualan(PDO $pdo, array $h, array $items): int
{
    if (!$items) {
        throw new UsahaGalat('Pilih minimal satu laptop atau layanan.');
    }

    return dalam_transaksi($pdo, static function () use ($pdo, $h, $items) {
        // 1. Jumlah per laptop, lalu kunci baris laptop berurutan dari id terkecil
        //    (urutan yang sama di semua permintaan mencegah deadlock).
        $perLaptop = [];
        foreach ($items as $it) {
            if (!empty($it['laptop_id'])) {
                $id = (int) $it['laptop_id'];
                $perLaptop[$id] = ($perLaptop[$id] ?? 0) + (int) $it['qty'];
            }
        }

        $dbLaptop = [];
        if ($perLaptop) {
            $ids = array_keys($perLaptop);
            sort($ids);
            $in = implode(',', array_fill(0, count($ids), '?'));
            $st = $pdo->prepare(
                "SELECT id, nama, prosesor, ram, penyimpanan, gpu, harga, stok, garansi_bulan
                 FROM laptop WHERE id IN ($in) ORDER BY id FOR UPDATE"
            );
            $st->execute($ids);
            foreach ($st->fetchAll() as $r) {
                $dbLaptop[(int) $r['id']] = $r;
            }
        }

        // 2. Susun baris nota. Harga laptop selalu dari database.
        $baris    = [];
        $subtotal = 0;

        foreach ($items as $it) {
            $qty = (int) $it['qty'];
            if ($qty < 1 || $qty > 999) {
                throw new UsahaGalat('Jumlah barang tidak valid.');
            }

            if (!empty($it['laptop_id'])) {
                $l = $dbLaptop[(int) $it['laptop_id']] ?? null;
                if ($l === null) {
                    throw new UsahaGalat('Ada laptop yang sudah tidak tersedia.');
                }
                if ($perLaptop[(int) $l['id']] > (int) $l['stok']) {
                    throw new UsahaGalat('Stok ' . $l['nama'] . ' tinggal ' . (int) $l['stok'] . ' unit.');
                }
                $nama  = $l['nama'];
                $harga = (int) $l['harga'];
                $ket   = spesifikasi($l);
                $lid   = (int) $l['id'];
                $gar   = (int) $l['garansi_bulan'];
            } else {
                $nama  = trim((string) ($it['nama'] ?? ''));
                $harga = (int) ($it['harga'] ?? -1);
                if ($nama === '' || $harga < 0) {
                    throw new UsahaGalat('Nama dan harga layanan wajib diisi.');
                }
                $ket = trim((string) ($it['keterangan'] ?? ''));
                $lid = null;
                $gar = 0;
            }

            $baris[] = [
                'laptop_id'  => $lid,
                'nama'       => $nama,
                'keterangan' => $ket !== '' ? $ket : null,
                'no_seri'    => ($it['no_seri'] ?? '') !== '' ? $it['no_seri'] : null,
                'garansi'    => $gar,
                'qty'        => $qty,
                'harga'      => $harga,
                'subtotal'   => $harga * $qty,
            ];
            $subtotal += $harga * $qty;
        }

        // 3. Hitung total dan pembayaran di server, jangan percaya angka dari browser.
        $diskon = max(0, min((int) ($h['diskon'] ?? 0), $subtotal));
        $total  = $subtotal - $diskon;
        $metode = $h['metode'];
        $status = $h['status'];

        if ($status === 'selesai') {
            if ($metode === 'tunai') {
                $dibayar = (int) ($h['dibayar'] ?? 0);
                if ($dibayar < $total) {
                    throw new UsahaGalat('Uang yang dibayar (' . rupiah($dibayar) . ') kurang dari total ' . rupiah($total) . '.');
                }
                $kembalian = $dibayar - $total;
            } else {
                $dibayar   = $total;
                $kembalian = 0;
            }
        } else {
            $dibayar   = 0;
            $kembalian = 0;
        }

        // 4. Simpan header nota. No. nota sementara dulu, lalu diganti memakai id agar unik dan berurutan.
        $sekarang = date('Y-m-d H:i:s');
        $pdo->prepare(
            'INSERT INTO penjualan
               (no_nota, tanggal, pelanggan_id, nama_pelanggan, no_hp, alamat, kasir_id, sumber,
                subtotal, diskon, total, metode, dibayar, kembalian, status, catatan, dibuat, diubah)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            'TMP' . bin2hex(random_bytes(8)), $sekarang, $h['pelanggan_id'] ?? null, $h['nama_pelanggan'],
            $h['no_hp'] ?? null, $h['alamat'] ?? null, $h['kasir_id'] ?? null, $h['sumber'],
            $subtotal, $diskon, $total, $metode, $dibayar, $kembalian, $status, $h['catatan'] ?? null,
            $sekarang, $sekarang,
        ]);
        $id     = (int) $pdo->lastInsertId();
        $noNota = 'IC' . date('ymd') . '-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
        $pdo->prepare('UPDATE penjualan SET no_nota = ? WHERE id = ?')->execute([$noNota, $id]);

        // 5. Simpan item dan kurangi stok.
        $item = $pdo->prepare(
            'INSERT INTO penjualan_item (penjualan_id, laptop_id, nama, keterangan, no_seri, garansi_bulan, qty, harga, subtotal)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($baris as $b) {
            $item->execute([$id, $b['laptop_id'], $b['nama'], $b['keterangan'], $b['no_seri'], $b['garansi'], $b['qty'], $b['harga'], $b['subtotal']]);
        }

        $ids = array_keys($perLaptop);
        sort($ids);
        foreach ($ids as $lid) {
            mutasi_stok($pdo, $lid, 'keluar', $perLaptop[$lid], date('Y-m-d'), 'Penjualan ' . $noNota, $h['kasir_id'] ?? null, $id);
        }

        return $id;
    });
}

/**
 * Mengubah status penjualan. Kalau dibatalkan, stok dikembalikan.
 *
 * $peran 'admin' boleh mengikuti ALUR_STATUS. $peran 'customer' hanya boleh membatalkan
 * pesanannya sendiri yang masih menunggu pembayaran.
 */
function ubah_status_penjualan(PDO $pdo, int $id, string $baru, int $userId, string $peran): void
{
    dalam_transaksi($pdo, static function () use ($pdo, $id, $baru, $userId, $peran) {
        $st = $pdo->prepare('SELECT * FROM penjualan WHERE id = ? FOR UPDATE');
        $st->execute([$id]);
        $p = $st->fetch();

        if (!$p) {
            throw new UsahaGalat('Nota tidak ditemukan.');
        }

        if ($peran === 'customer') {
            if ((int) $p['pelanggan_id'] !== $userId) {
                throw new UsahaGalat('Pesanan tidak ditemukan.');
            }
            if ($p['status'] !== 'menunggu_bayar' || $baru !== 'dibatalkan') {
                throw new UsahaGalat('Pesanan ini sudah diproses toko, jadi tidak bisa dibatalkan sendiri. Hubungi toko lewat WhatsApp.');
            }
        } elseif (!in_array($baru, ALUR_STATUS[$p['status']] ?? [], true)) {
            throw new UsahaGalat('Status tidak bisa diubah dari "' . label_status_jual($p['status']) . '" ke "' . label_status_jual($baru) . '".');
        }

        if ($baru === 'dibatalkan') {
            $it = $pdo->prepare('SELECT laptop_id, SUM(qty) AS jml FROM penjualan_item WHERE penjualan_id = ? AND laptop_id IS NOT NULL GROUP BY laptop_id ORDER BY laptop_id');
            $it->execute([$id]);
            foreach ($it->fetchAll() as $r) {
                mutasi_stok($pdo, (int) $r['laptop_id'], 'masuk', (int) $r['jml'], date('Y-m-d'), 'Pembatalan ' . $p['no_nota'], $userId, $id);
            }
        }

        if ($baru === 'dibayar') {
            $pdo->prepare('UPDATE penjualan SET status = ?, dibayar = total, kembalian = 0, diubah = ? WHERE id = ?')
                ->execute([$baru, date('Y-m-d H:i:s'), $id]);
        } else {
            $pdo->prepare('UPDATE penjualan SET status = ?, diubah = ? WHERE id = ?')
                ->execute([$baru, date('Y-m-d H:i:s'), $id]);
        }
    });
}
