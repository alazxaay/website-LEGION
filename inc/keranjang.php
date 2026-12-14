<?php
/**
 * Keranjang belanja pelanggan. Isinya disimpan di sesi: [id laptop => jumlah].
 * Harga dan stok tidak pernah disimpan di sesi, selalu dibaca ulang dari database.
 */

const KERANJANG_MAKS_QTY = 5;

/** @return array<int,int> id laptop => jumlah */
function keranjang_ambil(): array
{
    $hasil = [];
    foreach ((array) ($_SESSION['keranjang'] ?? []) as $id => $qty) {
        $id  = (int) $id;
        $qty = (int) $qty;
        if ($id > 0 && $qty > 0) {
            $hasil[$id] = min($qty, KERANJANG_MAKS_QTY);
        }
    }

    return $hasil;
}

function keranjang_simpan(array $isi): void
{
    $_SESSION['keranjang'] = $isi;
}

function keranjang_jumlah(): int
{
    return array_sum(keranjang_ambil());
}

/**
 * Mengambil data laptop untuk isi keranjang. Laptop yang sudah tidak ada atau habis dikeluarkan,
 * jumlah yang melebihi stok dikurangi. Setiap perubahan dilaporkan lewat flash.
 *
 * @return array<int,array> id laptop => baris laptop ditambah kunci 'qty'
 */
function keranjang_baris(PDO $pdo): array
{
    $isi = keranjang_ambil();
    if (!$isi) {
        return [];
    }

    $ids = array_keys($isi);
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $st  = $pdo->prepare("SELECT * FROM laptop WHERE id IN ($in)");
    $st->execute($ids);

    $ada = [];
    foreach ($st->fetchAll() as $r) {
        $ada[(int) $r['id']] = $r;
    }

    $baris = [];
    $baru  = [];
    foreach ($isi as $id => $qty) {
        $l = $ada[$id] ?? null;
        if ($l === null) {
            continue;
        }
        if ((int) $l['stok'] <= 0) {
            flash('galat', $l['nama'] . ' sudah habis, jadi dikeluarkan dari keranjang.');
            continue;
        }
        $maks = min(KERANJANG_MAKS_QTY, (int) $l['stok']);
        if ($qty > $maks) {
            $qty = $maks;
            flash('info', 'Jumlah ' . $l['nama'] . ' disesuaikan dengan stok yang tersisa (' . $maks . ' unit).');
        }
        $l['qty']  = $qty;
        $baris[$id] = $l;
        $baru[$id]  = $qty;
    }

    if ($baru !== $isi) {
        keranjang_simpan($baru);
    }

    return $baris;
}

/** Ikon troli (SVG) untuk tombol bulat. */
function ikon_keranjang(): string
{
    return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        . '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/>'
        . '<path d="M2 3h3l2.6 12.4a1 1 0 0 0 1 .8h9.2a1 1 0 0 0 1-.8L20.5 7H6"/></svg>';
}
