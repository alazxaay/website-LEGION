<?php
/**
 * Tampilan katalog laptop yang dipakai halaman publik (katalog.php) dan halaman customer (customer/katalog.php).
 * Pemanggil mengisi $aksi_pesan: fungsi yang menerima baris laptop dan mengembalikan HTML tombol.
 */

require_once __DIR__ . '/data.php';

function tampil_katalog(array $get, callable $tombol): void
{
    [$daftar, $f] = cari_katalog(db(), $get);

    $chip = ['' => 'Semua', 'Baru' => 'Baru', 'Bekas' => 'Bekas'] + KATEGORI_CHIP;
    ?>
    <form class="alat-saring dua" method="get" role="search">
        <?php if ($f['saring'] !== ''): ?><input type="hidden" name="saring" value="<?= e($f['saring']) ?>"><?php endif; ?>
        <div>
            <label class="sr-only" for="q">Cari laptop berdasarkan nama, merek, atau spesifikasi</label>
            <input class="input" type="search" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Cari laptop, merek, atau spesifikasi">
        </div>
        <div>
            <label class="sr-only" for="urut">Urutkan</label>
            <select class="input" id="urut" name="urut" data-otomatis>
                <option value="terbaru"<?= $f['urut'] === 'terbaru' ? ' selected' : '' ?>>Urutkan: terbaru</option>
                <option value="termurah"<?= $f['urut'] === 'termurah' ? ' selected' : '' ?>>Harga termurah</option>
                <option value="termahal"<?= $f['urut'] === 'termahal' ? ' selected' : '' ?>>Harga termahal</option>
            </select>
        </div>
    </form>

    <nav class="chips" aria-label="Saring laptop">
        <?php foreach ($chip as $nilai => $label): ?>
            <a class="chip" href="<?= e(url_query(['saring' => $nilai, 'hal' => null])) ?>"<?= $f['saring'] === (string) $nilai ? ' aria-current="true"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$daftar): ?>
        <div class="kartu kosong"><strong>Laptop tidak ditemukan</strong>Coba kata kunci lain, atau pilih saringan "Semua".</div>
    <?php else: ?>
        <p class="sr-only" role="status"><?= count($daftar) ?> laptop ditemukan</p>
        <div class="grid-katalog">
            <?php foreach ($daftar as $l): ?>
                <article class="kartu kartu-laptop">
                    <?= foto_laptop($l) ?>
                    <div class="kartu-laptop-badan">
                        <div class="kartu-laptop-baris"><?= badge_ketersediaan((int) $l['stok']) ?><span><?= e($l['kondisi']) ?></span></div>
                        <h3><?= e($l['nama']) ?></h3>
                        <p class="kartu-laptop-spek"><?= e(spesifikasi($l)) ?></p>
                        <p class="kartu-laptop-spek"><?= (int) $l['garansi_bulan'] > 0 ? 'Garansi ' . (int) $l['garansi_bulan'] . ' bulan' : 'Tanpa garansi' ?></p>
                        <div class="kartu-laptop-kaki">
                            <span class="kartu-laptop-harga"><?= e(rupiah($l['harga'])) ?></span>
                            <?= $tombol($l) ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif;
}
