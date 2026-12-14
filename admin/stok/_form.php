<?php
/**
 * Formulir laptop yang dipakai tambah.php dan ubah.php.
 * Variabel dari pemanggil: $data (nilai kolom), $galat (pesan per kolom), $mode ('tambah' atau 'ubah'),
 * $laptop (baris database, hanya saat ubah).
 */

$kolom = static function (string $nama, string $label, array $opsi = []) use (&$data, &$galat): void {
    $ada  = isset($galat[$nama]);
    $id   = 'f-' . $nama;
    $tipe = $opsi['tipe'] ?? 'text';
    ?>
    <div class="medan">
        <label class="label" for="<?= e($id) ?>"><?= e($label) ?></label>
        <input class="input" type="<?= e($tipe) ?>" id="<?= e($id) ?>" name="<?= e($nama) ?>" value="<?= e($data[$nama] ?? '') ?>"
               <?= isset($opsi['hint']) ? 'placeholder="' . e($opsi['hint']) . '"' : '' ?>
               <?= isset($opsi['mode']) ? 'inputmode="' . e($opsi['mode']) . '"' : '' ?>
               <?= ($opsi['wajib'] ?? true) ? 'required' : '' ?>
               <?= $ada ? 'aria-invalid="true"' : '' ?>
               aria-describedby="<?= e($id) ?>-p<?= $ada ? ' ' . e($id) . '-g' : '' ?>">
        <p class="petunjuk" id="<?= e($id) ?>-p"><?= e($opsi['petunjuk'] ?? '') ?></p>
        <?php if ($ada): ?><p class="galat-teks" id="<?= e($id) ?>-g"><?= ikon('galat') ?><span><?= e($galat[$nama]) ?></span></p><?php endif; ?>
    </div>
    <?php
};

$pilihan = static function (string $nama, string $label, array $opsi) use (&$data, &$galat): void {
    $ada = isset($galat[$nama]);
    $id  = 'f-' . $nama;
    ?>
    <div class="medan">
        <label class="label" for="<?= e($id) ?>"><?= e($label) ?></label>
        <select class="input" id="<?= e($id) ?>" name="<?= e($nama) ?>" required <?= $ada ? 'aria-invalid="true" aria-describedby="' . e($id) . '-g"' : '' ?>>
            <option value="">Pilih</option>
            <?php foreach ($opsi as $nilai => $teks): ?>
                <option value="<?= e($nilai) ?>"<?= ($data[$nama] ?? '') === (string) $nilai ? ' selected' : '' ?>><?= e($teks) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if ($ada): ?><p class="galat-teks" id="<?= e($id) ?>-g"><?= ikon('galat') ?><span><?= e($galat[$nama]) ?></span></p><?php endif; ?>
    </div>
    <?php
};
?>
<form method="post" enctype="multipart/form-data" action="" data-cegah-ganda novalidate>
    <?= csrf_field() ?>
    <?php if (isset($galat['umum'])): ?>
        <div class="pesan pesan-galat" role="alert"><?= ikon('galat') ?><span><?= e($galat['umum']) ?></span></div>
    <?php endif; ?>

    <div class="kartu">
        <div class="baris-form">
            <?php $kolom('kode', 'Kode laptop', ['hint' => 'LP-011', 'petunjuk' => 'Huruf, angka, atau tanda hubung. Harus unik.']); ?>
            <?php $kolom('nama', 'Nama laptop', ['hint' => 'Asus Vivobook Go 14']); ?>
            <?php $kolom('merek', 'Merek', ['hint' => 'Asus']); ?>
            <?php $pilihan('kondisi', 'Kondisi', ['Baru' => 'Baru', 'Bekas' => 'Bekas']); ?>
            <?php $pilihan('kategori', 'Cocok untuk', KATEGORI_LAPTOP); ?>
            <?php $kolom('harga', 'Harga jual (Rp)', ['hint' => '5299000', 'mode' => 'numeric', 'petunjuk' => 'Angka saja, tanpa titik.']); ?>
            <?php $kolom('garansi_bulan', 'Masa garansi (bulan)', ['hint' => '12', 'mode' => 'numeric', 'petunjuk' => 'Isi 0 jika tanpa garansi. Garansi dihitung dari tanggal beli.']); ?>
            <?php $kolom('prosesor', 'Prosesor', ['hint' => 'Ryzen 3 7320U']); ?>
            <?php $kolom('ram', 'RAM', ['hint' => '8 GB']); ?>
            <?php $kolom('penyimpanan', 'Penyimpanan', ['hint' => '512 GB SSD']); ?>
            <?php $kolom('gpu', 'GPU (jika ada)', ['hint' => 'RTX 3050 4 GB', 'wajib' => false]); ?>
        </div>

        <?php if ($mode === 'tambah'): ?>
            <?php $kolom('stok', 'Stok awal (unit)', ['hint' => '0', 'mode' => 'numeric', 'petunjuk' => 'Dicatat otomatis sebagai barang masuk. Perubahan stok berikutnya lewat menu Barang Masuk/Keluar.']); ?>
        <?php else: ?>
            <div class="medan">
                <span class="label">Stok sekarang</span>
                <p><strong><?= e(angka($laptop['stok'])) ?> unit</strong> <?= badge_stok((int) $laptop['stok']) ?></p>
                <p class="petunjuk">Stok tidak diubah di sini supaya catatan tetap cocok. Pakai <a href="<?= e(url('admin/mutasi/')) ?>">Barang Masuk/Keluar</a>.</p>
            </div>
        <?php endif; ?>

        <div class="medan">
            <span class="label">Foto laptop (opsional)</span>
            <?php if ($mode === 'ubah' && !empty($laptop['foto'])): ?>
                <img class="foto-laptop foto-kecil" style="margin-bottom: var(--ruang-2)" src="<?= e(url_foto($laptop['foto'])) ?>" alt="Foto <?= e($laptop['nama']) ?> saat ini">
            <?php endif; ?>
            <div class="berkas">
                <input type="file" id="f-foto" name="foto" accept="image/jpeg,image/png,image/webp">
                <label class="berkas-tombol" for="f-foto"><?= ikon('unggah') ?>Pilih foto</label>
                <span class="berkas-nama">Belum ada file</span>
            </div>
            <p class="petunjuk">JPG, PNG, atau WebP, maksimal 2 MB.<?= $mode === 'ubah' ? ' Memilih foto baru akan mengganti yang lama.' : '' ?></p>
            <?php if (isset($galat['foto'])): ?><p class="galat-teks"><?= ikon('galat') ?><span><?= e($galat['foto']) ?></span></p><?php endif; ?>
        </div>
    </div>

    <div class="baris" style="margin-top: var(--ruang-4)">
        <button type="submit" class="tombol tombol-primer"><?= $mode === 'tambah' ? 'Simpan laptop' : 'Simpan perubahan' ?></button>
        <a class="tombol tombol-garis" href="<?= e(url('admin/stok/')) ?>">Batal</a>
    </div>
</form>
