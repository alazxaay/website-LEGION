<?php
/**
 * Potongan tampilan yang dipakai laporan harian, mingguan, dan bulanan.
 */

require_once __DIR__ . '/data.php';

/** Kartu angka ringkas. $kartu: [[label, nilai], ...] */
function laporan_stat(array $kartu): void
{
    echo '<div class="grid-stat">';
    foreach ($kartu as [$label, $nilai]) {
        echo '<div class="kartu stat"><div class="stat-label">' . e($label) . '</div><div class="stat-nilai">' . e($nilai) . '</div></div>';
    }
    echo '</div>';
}

/** Tombol Cetak dan Ekspor PDF (keduanya memakai jendela cetak browser). */
function laporan_tombol_cetak(): string
{
    return '<button type="button" class="tombol tombol-garis tombol-kecil" data-cetak>Cetak</button>'
        . '<button type="button" class="tombol tombol-primer tombol-kecil" data-cetak title="Di jendela cetak, pilih Simpan sebagai PDF">Ekspor PDF</button>';
}

function laporan_petunjuk_pdf(): void
{
    echo '<p class="petunjuk tidak-dicetak" style="margin-bottom: var(--ruang-4)">Untuk menyimpan PDF: klik Ekspor PDF, lalu pilih "Simpan sebagai PDF" sebagai printer di jendela cetak.</p>';
}

/** Tabel pergerakan stok (laptop, jenis, jumlah). */
function laporan_tabel_stok(array $stok): void
{
    if (!$stok) {
        echo '<p class="teks-2">Tidak ada pergerakan stok.</p>';
        return;
    }
    echo '<div class="tabel-bungkus"><table class="tabel tabel-padat tabel-kartu"><thead><tr><th scope="col">Laptop</th><th scope="col">Jenis</th><th scope="col" class="angka">Jumlah</th></tr></thead><tbody>';
    foreach ($stok as $s) {
        echo '<tr><td data-label="Laptop">' . e($s['nama']) . '</td><td data-label="Jenis">'
            . ($s['jenis'] === 'masuk' ? badge('Masuk', 'hijau') : badge('Keluar', 'kuning'))
            . '</td><td data-label="Jumlah" class="angka">' . e(angka($s['jml'])) . '</td></tr>';
    }
    echo '</tbody></table></div>';
}

/** Tabel pembayaran per metode. */
function laporan_tabel_metode(array $perMetode): void
{
    if (!$perMetode) {
        echo '<p class="teks-2">Belum ada pembayaran.</p>';
        return;
    }
    echo '<div class="tabel-bungkus"><table class="tabel tabel-padat tabel-kartu"><thead><tr><th scope="col">Metode</th><th scope="col" class="angka">Transaksi</th><th scope="col" class="angka">Nominal</th></tr></thead><tbody>';
    foreach (METODE_BAYAR as $kode => $label) {
        if (!isset($perMetode[$kode])) {
            continue;
        }
        echo '<tr><td data-label="Metode">' . e($label) . '</td><td data-label="Transaksi" class="angka">' . e(angka($perMetode[$kode]['jumlah']))
            . '</td><td data-label="Nominal" class="angka">' . e(rupiah($perMetode[$kode]['nominal'])) . '</td></tr>';
    }
    echo '</tbody></table></div>';
}

/**
 * Catatan dan status laporan. Mode lihat menampilkan catatan; mode edit menampilkan formulir
 * (tombol simpan ada di toolbar dan terhubung lewat atribut form="form-catatan").
 */
function laporan_catatan_ui(array $catatan, bool $edit, string $judulKartu, string $placeholder): void
{
    if ($edit) {
        ?>
        <section class="kartu mode-edit" aria-labelledby="h-edit">
            <h2 class="kartu-judul" id="h-edit"><?= e($judulKartu) ?></h2>
            <p class="teks-2 teks-s" style="margin-bottom: var(--ruang-4)">Angka diambil dari nota dan stok, jadi koreksi angka dilakukan di halaman Penjualan atau Barang Masuk/Keluar.</p>
            <form method="post" id="form-catatan" data-cegah-ganda>
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="simpan_catatan">
                <div class="baris-form" style="grid-template-columns: minmax(0, 14rem) minmax(0, 1fr)">
                    <div class="medan">
                        <label class="label" for="status-laporan">Status laporan</label>
                        <select class="input" id="status-laporan" name="status_laporan">
                            <option value="draf"<?= $catatan['status'] === 'draf' ? ' selected' : '' ?>>Draf</option>
                            <option value="final"<?= $catatan['status'] === 'final' ? ' selected' : '' ?>>Final</option>
                        </select>
                    </div>
                    <div class="medan">
                        <label class="label" for="catatan-laporan">Catatan</label>
                        <textarea class="input" id="catatan-laporan" name="catatan_laporan" maxlength="1000" placeholder="<?= e($placeholder) ?>"><?= e($catatan['catatan']) ?></textarea>
                    </div>
                </div>
            </form>
        </section>
        <?php
        return;
    }

    if (($catatan['catatan'] ?? '') !== '' || $catatan['diubah'] !== null) {
        ?>
        <section class="kartu" aria-labelledby="h-cat" style="margin-bottom: var(--ruang-4)">
            <div class="kartu-judul-baris">
                <h2 class="kartu-judul" id="h-cat">Catatan laporan</h2>
                <?= $catatan['status'] === 'final' ? badge('Final', 'hijau') : badge('Draf', 'kuning') ?>
            </div>
            <p class="catatan-laporan"><?= e($catatan['catatan'] !== '' ? $catatan['catatan'] : 'Belum ada catatan.') ?></p>
        </section>
        <?php
    }
}

/** Menyimpan catatan dari formulir edit. Mengembalikan true jika disimpan. */
function laporan_proses_catatan(string $jenis, string $periode, string $kembaliKe): bool
{
    if (!adalah_post() || ($_POST['aksi'] ?? '') !== 'simpan_catatan') {
        return false;
    }

    wajib_csrf($kembaliKe);

    $status  = ($_POST['status_laporan'] ?? '') === 'final' ? 'final' : 'draf';
    $catatan = trim((string) ($_POST['catatan_laporan'] ?? ''));

    if (mb_strlen($catatan) > 1000) {
        flash('galat', 'Catatan maksimal 1000 karakter.');
        redirect($kembaliKe . (str_contains($kembaliKe, '?') ? '&' : '?') . 'edit=1');
    }

    try {
        simpan_catatan_laporan(db(), $jenis, $periode, $status, $catatan);
        flash('sukses', 'Perubahan laporan sudah disimpan.');
    } catch (PDOException $e) {
        error_log('Simpan catatan laporan gagal: ' . $e->getMessage());
        flash('galat', 'Perubahan belum tersimpan karena ada masalah di server. Coba lagi.');
    }

    redirect($kembaliKe);
}
