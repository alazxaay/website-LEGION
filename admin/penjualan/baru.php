<?php
require_once __DIR__ . '/../../inc/data.php';
$admin = wajib_peran('admin');
$pdo   = db();

$laptop = $pdo->query('SELECT id, nama, harga, stok FROM laptop WHERE stok > 0 ORDER BY nama, id')->fetchAll();

$nilai = ['nama_pelanggan' => '', 'no_hp' => '', 'alamat' => '', 'diskon' => '', 'metode' => 'tunai', 'status' => 'selesai', 'dibayar' => '', 'catatan' => ''];
$baris = [['tipe' => 'laptop', 'laptop_id' => '', 'qty' => '1', 'no_seri' => '', 'nama' => '', 'harga' => '']];
$galat = [];

if (adalah_post()) {
    wajib_csrf('admin/penjualan/baru.php');

    foreach ($nilai as $k => $_) {
        $nilai[$k] = trim((string) ($_POST[$k] ?? ''));
    }

    $baris = [];
    $items = [];
    foreach ((array) ($_POST['item'] ?? []) as $row) {
        if (!is_array($row)) {
            continue;
        }
        $r = [
            'tipe'      => ($row['tipe'] ?? '') === 'layanan' ? 'layanan' : 'laptop',
            'laptop_id' => trim((string) ($row['laptop_id'] ?? '')),
            'qty'       => trim((string) ($row['qty'] ?? '1')),
            'no_seri'   => trim((string) ($row['no_seri'] ?? '')),
            'nama'      => trim((string) ($row['nama'] ?? '')),
            'harga'     => trim((string) ($row['harga'] ?? '')),
        ];
        $baris[] = $r;
        $no = count($baris);

        $qty = ke_int($r['qty'], 1, 99);
        if ($qty === null) {
            $galat['item'][] = 'Baris ' . $no . ': jumlah berupa angka 1 sampai 99.';
            continue;
        }

        if ($r['tipe'] === 'laptop') {
            $lid = ke_int($r['laptop_id'], 1);
            if ($lid === null) {
                $galat['item'][] = 'Baris ' . $no . ': pilih laptopnya.';
                continue;
            }
            if (mb_strlen($r['no_seri']) > 60) {
                $galat['item'][] = 'Baris ' . $no . ': nomor seri maksimal 60 karakter.';
                continue;
            }
            $items[] = ['laptop_id' => $lid, 'qty' => $qty, 'no_seri' => $r['no_seri']];
        } else {
            $harga = ke_rupiah($r['harga'], 500000000);
            if (mb_strlen($r['nama']) < 2 || mb_strlen($r['nama']) > 150) {
                $galat['item'][] = 'Baris ' . $no . ': nama layanan 2 sampai 150 karakter.';
                continue;
            }
            if ($harga === null) {
                $galat['item'][] = 'Baris ' . $no . ': harga layanan berupa angka, contoh: 150000.';
                continue;
            }
            $items[] = ['nama' => $r['nama'], 'harga' => $harga, 'qty' => $qty];
        }
    }

    if (!$baris) {
        $baris[] = ['tipe' => 'laptop', 'laptop_id' => '', 'qty' => '1', 'no_seri' => '', 'nama' => '', 'harga' => ''];
        $galat['item'][] = 'Tambahkan minimal satu laptop atau layanan.';
    }

    if (mb_strlen($nilai['nama_pelanggan']) < 2 || mb_strlen($nilai['nama_pelanggan']) > 100) {
        $galat['nama_pelanggan'] = 'Nama pelanggan 2 sampai 100 karakter.';
    }
    if ($nilai['no_hp'] !== '' && !preg_match('/^[0-9+][0-9 -]{7,18}$/', $nilai['no_hp'])) {
        $galat['no_hp'] = 'Nomor HP 8 sampai 19 angka.';
    }
    if (mb_strlen($nilai['alamat']) > 255) {
        $galat['alamat'] = 'Alamat maksimal 255 karakter.';
    }
    if (!isset(METODE_BAYAR[$nilai['metode']])) {
        $galat['metode'] = 'Pilih metode pembayaran.';
    }
    if (!in_array($nilai['status'], ['selesai', 'menunggu_bayar'], true)) {
        $galat['status'] = 'Pilih status pembayaran.';
    }

    $diskon = $nilai['diskon'] === '' ? 0 : ke_rupiah($nilai['diskon'], 500000000);
    if ($diskon === null) {
        $galat['diskon'] = 'Diskon berupa angka, contoh: 100000.';
    }

    $dibayar = 0;
    if ($nilai['metode'] === 'tunai' && $nilai['status'] === 'selesai') {
        $dibayar = ke_rupiah($nilai['dibayar'], 999999999);
        if ($dibayar === null) {
            $galat['dibayar'] = 'Isi uang yang diterima, berupa angka.';
        }
    }

    if (!$galat) {
        try {
            $id = buat_penjualan($pdo, [
                'pelanggan_id' => null, 'nama_pelanggan' => $nilai['nama_pelanggan'],
                'no_hp' => $nilai['no_hp'] ?: null, 'alamat' => $nilai['alamat'] ?: null,
                'kasir_id' => $admin['id'], 'sumber' => 'toko', 'diskon' => $diskon,
                'metode' => $nilai['metode'], 'dibayar' => $dibayar, 'status' => $nilai['status'],
                'catatan' => $nilai['catatan'] ?: null,
            ], $items);

            flash('sukses', 'Nota berhasil dibuat dan stok sudah dikurangi.');
            redirect('admin/penjualan/detail.php?id=' . $id);
        } catch (UsahaGalat $e) {
            $galat['umum'] = $e->getMessage();
        } catch (PDOException $e) {
            error_log('Buat nota gagal: ' . $e->getMessage());
            $galat['umum'] = 'Nota belum tersimpan karena ada masalah di server. Stok tidak berubah. Coba lagi.';
        }
    }
}

/** Satu baris barang di form nota. */
$tampilBaris = static function (int $i, array $r) use ($laptop): void {
    $nama = static fn(string $k): string => 'name="item[' . $i . '][' . $k . ']" data-nama="' . $k . '"';
    $laptopTipe = $r['tipe'] === 'laptop';
    ?>
    <div class="nota-baris" data-baris>
        <div class="medan">
            <label class="label">Jenis</label>
            <select class="input" data-tipe <?= $nama('tipe') ?>>
                <option value="laptop"<?= $laptopTipe ? ' selected' : '' ?>>Laptop</option>
                <option value="layanan"<?= !$laptopTipe ? ' selected' : '' ?>>Layanan</option>
            </select>
        </div>
        <div class="medan" data-untuk-laptop<?= $laptopTipe ? '' : ' hidden' ?>>
            <label class="label">Laptop</label>
            <select class="input" data-laptop <?= $nama('laptop_id') ?>>
                <option value="" data-harga="0">Pilih laptop</option>
                <?php foreach ($laptop as $l): ?>
                    <option value="<?= (int) $l['id'] ?>" data-harga="<?= (int) $l['harga'] ?>"<?= (string) $l['id'] === $r['laptop_id'] ? ' selected' : '' ?>><?= e($l['nama']) ?> (<?= e(rupiah($l['harga'])) ?>, stok <?= (int) $l['stok'] ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="medan" data-untuk-layanan<?= $laptopTipe ? ' hidden' : '' ?>>
            <label class="label">Nama layanan</label>
            <input class="input" maxlength="150" value="<?= e($r['nama']) ?>" placeholder="Servis layar" <?= $nama('nama') ?>>
        </div>
        <div class="medan">
            <label class="label">Jumlah</label>
            <input class="input" type="number" min="1" max="99" value="<?= e($r['qty']) ?>" data-qty <?= $nama('qty') ?>>
        </div>
        <div class="medan" data-untuk-laptop<?= $laptopTipe ? '' : ' hidden' ?>>
            <label class="label">No. seri (opsional)</label>
            <input class="input" maxlength="60" value="<?= e($r['no_seri']) ?>" <?= $nama('no_seri') ?>>
        </div>
        <div class="medan" data-untuk-layanan<?= $laptopTipe ? ' hidden' : '' ?>>
            <label class="label">Harga (Rp)</label>
            <input class="input" inputmode="numeric" value="<?= e($r['harga']) ?>" placeholder="150000" data-harga <?= $nama('harga') ?>>
        </div>
        <div class="nota-baris-total">
            <strong data-subtotal>Rp 0</strong>
            <button type="button" class="tombol tombol-garis tombol-kecil" data-hapus-baris>Hapus<span class="sr-only"> baris</span></button>
        </div>
    </div>
    <?php
};

$peran = 'admin';
$judul = 'Buat nota baru';
$sub   = 'Catat penjualan langsung di toko. Stok berkurang otomatis.';
$aktif = 'penjualan';
require __DIR__ . '/../../inc/header.php';

$inv = static fn(string $k): string => isset($galat[$k]) ? ' aria-invalid="true" aria-describedby="g-' . e($k) . '"' : '';
$gl  = static fn(string $k): string => isset($galat[$k]) ? '<p class="galat-teks" id="g-' . e($k) . '">' . ikon('galat') . '<span>' . e($galat[$k]) . '</span></p>' : '';
?>
<form method="post" action="<?= e(url('admin/penjualan/baru.php')) ?>" data-nota data-cegah-ganda novalidate>
    <?= csrf_field() ?>

    <?php if (isset($galat['umum'])): ?>
        <div class="pesan pesan-galat" role="alert"><?= ikon('galat') ?><span><?= e($galat['umum']) ?></span></div>
    <?php endif; ?>
    <?php if (!empty($galat['item'])): ?>
        <div class="pesan pesan-galat" role="alert"><?= ikon('galat') ?><span><?= e(implode(' ', $galat['item'])) ?></span></div>
    <?php endif; ?>

    <section class="kartu" aria-labelledby="h-pel">
        <h2 class="kartu-judul" id="h-pel">Pelanggan</h2>
        <div class="baris-form">
            <div class="medan">
                <label class="label" for="nama_pelanggan">Nama pelanggan</label>
                <input class="input" id="nama_pelanggan" name="nama_pelanggan" value="<?= e($nilai['nama_pelanggan']) ?>" required<?= $inv('nama_pelanggan') ?>>
                <?= $gl('nama_pelanggan') ?>
            </div>
            <div class="medan">
                <label class="label" for="no_hp">No. HP (opsional)</label>
                <input class="input" id="no_hp" name="no_hp" inputmode="tel" value="<?= e($nilai['no_hp']) ?>"<?= $inv('no_hp') ?>>
                <?= $gl('no_hp') ?>
            </div>
        </div>
        <div class="medan" style="margin-bottom: 0">
            <label class="label" for="alamat">Alamat (opsional)</label>
            <input class="input" id="alamat" name="alamat" value="<?= e($nilai['alamat']) ?>"<?= $inv('alamat') ?>>
            <?= $gl('alamat') ?>
        </div>
    </section>

    <section class="kartu" style="margin-top: var(--ruang-4)" aria-labelledby="h-brg">
        <h2 class="kartu-judul" id="h-brg">Barang dan layanan</h2>
        <div data-baris-nota>
            <?php foreach ($baris as $i => $r) { $tampilBaris($i, $r); } ?>
        </div>
        <template><?php $tampilBaris(0, ['tipe' => 'laptop', 'laptop_id' => '', 'qty' => '1', 'no_seri' => '', 'nama' => '', 'harga' => '']); ?></template>
        <button type="button" class="tombol tombol-garis" data-tambah-baris><?= ikon('tambah') ?>Tambah baris</button>
    </section>

    <section class="kartu" style="margin-top: var(--ruang-4)" aria-labelledby="h-bayar">
        <h2 class="kartu-judul" id="h-bayar">Pembayaran</h2>
        <div class="baris-form">
            <div class="medan">
                <label class="label" for="metode">Metode bayar</label>
                <select class="input" id="metode" name="metode"<?= $inv('metode') ?>>
                    <?php foreach (METODE_BAYAR as $k => $v): ?><option value="<?= e($k) ?>"<?= $nilai['metode'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
                </select>
                <?= $gl('metode') ?>
            </div>
            <div class="medan">
                <label class="label" for="status">Status</label>
                <select class="input" id="status" name="status"<?= $inv('status') ?>>
                    <option value="selesai"<?= $nilai['status'] === 'selesai' ? ' selected' : '' ?>>Lunas</option>
                    <option value="menunggu_bayar"<?= $nilai['status'] === 'menunggu_bayar' ? ' selected' : '' ?>>Menunggu bayar</option>
                </select>
                <?= $gl('status') ?>
            </div>
            <div class="medan">
                <label class="label" for="diskon">Diskon (Rp, opsional)</label>
                <input class="input" id="diskon" name="diskon" inputmode="numeric" value="<?= e($nilai['diskon']) ?>" placeholder="0"<?= $inv('diskon') ?>>
                <?= $gl('diskon') ?>
            </div>
            <div class="medan" data-blok-bayar>
                <label class="label" for="dibayar">Uang diterima (Rp)</label>
                <input class="input" id="dibayar" name="dibayar" inputmode="numeric" value="<?= e($nilai['dibayar']) ?>"<?= $inv('dibayar') ?>>
                <?= $gl('dibayar') ?>
                <p class="petunjuk" data-kembali aria-live="polite"></p>
            </div>
        </div>
        <div class="medan">
            <label class="label" for="catatan">Catatan (opsional)</label>
            <input class="input" id="catatan" name="catatan" maxlength="255" value="<?= e($nilai['catatan']) ?>">
        </div>

        <div class="ringkasan" aria-live="polite">
            <div class="ringkasan-baris"><span>Subtotal</span><strong data-sub>Rp 0</strong></div>
            <div class="ringkasan-baris ringkasan-total"><span>Total</span><span data-tot>Rp 0</span></div>
        </div>
    </section>

    <div class="baris" style="margin-top: var(--ruang-4)">
        <button type="submit" class="tombol tombol-primer">Simpan nota</button>
        <a class="tombol tombol-garis" href="<?= e(url('admin/penjualan/')) ?>">Batal</a>
    </div>
</form>
<?php require __DIR__ . '/../../inc/footer.php'; ?>
