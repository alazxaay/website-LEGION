<?php
require_once __DIR__ . '/../inc/data.php';
require_once __DIR__ . '/../inc/keranjang.php';
$user = wajib_peran('customer');
$pdo  = db();

$st = $pdo->prepare('SELECT no_hp, alamat FROM users WHERE id = ?');
$st->execute([$user['id']]);
$profil = $st->fetch() ?: ['no_hp' => '', 'alamat' => ''];

$nilai = ['alamat' => (string) $profil['alamat'], 'no_hp' => (string) $profil['no_hp'], 'metode' => 'transfer', 'catatan' => ''];
$galat = [];

if (adalah_post()) {
    wajib_csrf('customer/keranjang.php');
    $aksi = (string) ($_POST['aksi'] ?? '');

    // ---- Tambah dari katalog ----
    if ($aksi === 'tambah') {
        $id     = ke_int($_POST['laptop_id'] ?? null, 1);
        $kembali = (string) ($_POST['kembali'] ?? '');
        $tujuan = 'customer/katalog.php' . (preg_match('/^[A-Za-z0-9_=&%+.\-]{1,200}$/', $kembali) ? '?' . $kembali : '');

        $laptop = null;
        if ($id !== null) {
            $q = $pdo->prepare('SELECT id, nama, stok FROM laptop WHERE id = ?');
            $q->execute([$id]);
            $laptop = $q->fetch();
        }

        if (!$laptop) {
            flash('galat', 'Laptop tidak ditemukan.');
        } elseif ((int) $laptop['stok'] <= 0) {
            flash('galat', $laptop['nama'] . ' sedang habis.');
        } else {
            $isi  = keranjang_ambil();
            $maks = min(KERANJANG_MAKS_QTY, (int) $laptop['stok']);
            if (($isi[$id] ?? 0) >= $maks) {
                flash('galat', 'Jumlah ' . $laptop['nama'] . ' di keranjang sudah maksimal (' . $maks . ' unit).');
            } else {
                $isi[$id] = ($isi[$id] ?? 0) + 1;
                keranjang_simpan($isi);
                flash('sukses', $laptop['nama'] . ' masuk keranjang. Buka menu Keranjang untuk memesan.');
            }
        }
        redirect($tujuan);
    }

    // ---- Hapus satu item ----
    if (isset($_POST['hapus'])) {
        $id = ke_int($_POST['hapus'], 1);
        $isi = keranjang_ambil();
        if ($id !== null && isset($isi[$id])) {
            unset($isi[$id]);
            keranjang_simpan($isi);
            flash('sukses', 'Laptop dikeluarkan dari keranjang.');
        }
        redirect('customer/keranjang.php');
    }

    // ---- Ubah jumlah dan/atau buat pesanan ----
    $baris = keranjang_baris($pdo);
    $baruQty = [];
    foreach ($baris as $id => $l) {
        $maks = min(KERANJANG_MAKS_QTY, (int) $l['stok']);
        $qty  = ke_int(is_array($_POST['qty'] ?? null) ? ($_POST['qty'][$id] ?? null) : null, 1, $maks);
        if ($qty === null) {
            $galat['qty'] = 'Jumlah tiap laptop berupa angka 1 sampai ' . $maks . ' (sesuai stok, maksimal ' . KERANJANG_MAKS_QTY . ').';
            $qty = (int) $l['qty'];
        }
        $baruQty[$id] = $qty;
    }

    if (!$galat) {
        keranjang_simpan($baruQty);
        foreach ($baris as $id => $_) {
            $baris[$id]['qty'] = $baruQty[$id];
        }
    }

    if ($aksi === 'ubah' && !$galat) {
        flash('sukses', 'Jumlah di keranjang diperbarui.');
        redirect('customer/keranjang.php');
    }

    if ($aksi === 'checkout') {
        foreach ($nilai as $k => $_) {
            $nilai[$k] = trim((string) ($_POST[$k] ?? ''));
        }
        if (!$baris) {
            $galat['umum'] = 'Keranjang masih kosong.';
        }
        if (mb_strlen($nilai['alamat']) < 8 || mb_strlen($nilai['alamat']) > 255) {
            $galat['alamat'] = 'Alamat lengkap 8 sampai 255 karakter.';
        }
        if (!preg_match('/^[0-9+][0-9 -]{7,18}$/', $nilai['no_hp'])) {
            $galat['no_hp'] = 'Nomor HP 8 sampai 19 angka.';
        }
        if (!isset(METODE_BAYAR[$nilai['metode']])) {
            $galat['metode'] = 'Pilih metode pembayaran.';
        }
        if (mb_strlen($nilai['catatan']) > 255) {
            $galat['catatan'] = 'Catatan maksimal 255 karakter.';
        }

        if (!$galat) {
            $items = [];
            foreach ($baris as $id => $l) {
                $items[] = ['laptop_id' => $id, 'qty' => (int) $l['qty']];
            }
            try {
                $idNota = buat_penjualan($pdo, [
                    'pelanggan_id' => $user['id'], 'nama_pelanggan' => $user['nama'], 'no_hp' => $nilai['no_hp'],
                    'alamat' => $nilai['alamat'], 'kasir_id' => null, 'sumber' => 'online', 'diskon' => 0,
                    'metode' => $nilai['metode'], 'dibayar' => 0, 'status' => 'menunggu_bayar',
                    'catatan' => $nilai['catatan'] ?: null,
                ], $items);

                keranjang_simpan([]);
                redirect('nota.php?id=' . $idNota . '&format=struk&baru=1');
            } catch (UsahaGalat $e) {
                $galat['umum'] = $e->getMessage();
            } catch (PDOException $e) {
                error_log('Checkout keranjang gagal: ' . $e->getMessage());
                $galat['umum'] = 'Pesanan belum tersimpan karena ada masalah di server. Stok tidak berubah. Coba lagi.';
            }
        }
    }
}

$baris = keranjang_baris($pdo);

$peran = 'customer';
$judul = 'Keranjang';
$sub   = 'Kumpulkan beberapa laptop, lalu pesan sekaligus.';
$aktif = 'keranjang';
require __DIR__ . '/../inc/header.php';

$inv = static fn(string $k): string => isset($galat[$k]) ? ' aria-invalid="true" aria-describedby="g-' . e($k) . '"' : '';
$gl  = static fn(string $k): string => isset($galat[$k]) ? '<p class="galat-teks" id="g-' . e($k) . '">' . ikon('galat') . '<span>' . e($galat[$k]) . '</span></p>' : '';

if (!$baris): ?>
    <div class="kartu kosong">
        <strong>Keranjangmu masih kosong</strong>
        Pilih laptop di katalog, lalu tekan tombol Keranjang.
        <p style="margin-top: var(--ruang-4)"><a class="tombol tombol-primer" href="<?= e(url('customer/katalog.php')) ?>">Lihat katalog</a></p>
    </div>
<?php else:
    $total = 0;
    foreach ($baris as $l) {
        $total += (int) $l['harga'] * (int) $l['qty'];
    }
    ?>
    <form method="post" action="<?= e(url('customer/keranjang.php')) ?>" data-cegah-ganda novalidate>
        <?= csrf_field() ?>
        <?php if (isset($galat['umum'])): ?>
            <div class="pesan pesan-galat" role="alert"><?= ikon('galat') ?><span><?= e($galat['umum']) ?></span></div>
        <?php endif; ?>

        <div class="grid-2 kolom-form-riwayat-k">
            <section class="kartu" aria-labelledby="h-isi-keranjang">
                <h2 class="kartu-judul" id="h-isi-keranjang">Isi keranjang</h2>
                <?= $gl('qty') ?>
                <div class="tabel-bungkus">
                    <table class="tabel tabel-kartu">
                        <thead><tr><th scope="col">Laptop</th><th scope="col" class="angka">Jumlah</th><th scope="col" class="angka">Subtotal</th><th scope="col"><span class="sr-only">Hapus</span></th></tr></thead>
                        <tbody>
                        <?php foreach ($baris as $id => $l):
                            $maks = min(KERANJANG_MAKS_QTY, (int) $l['stok']); ?>
                            <tr>
                                <td data-label="Laptop">
                                    <?= e($l['nama']) ?>
                                    <span class="teks-2 teks-xs" style="display:block"><?= e(spesifikasi($l)) ?></span>
                                    <span class="teks-2 teks-xs" style="display:block"><?= e(rupiah($l['harga'])) ?> per unit · stok <?= (int) $l['stok'] ?></span>
                                </td>
                                <td data-label="Jumlah" class="angka">
                                    <label class="sr-only" for="qty-<?= (int) $id ?>">Jumlah <?= e($l['nama']) ?></label>
                                    <input class="input" style="width: 5rem" type="number" id="qty-<?= (int) $id ?>" name="qty[<?= (int) $id ?>]" min="1" max="<?= $maks ?>" value="<?= (int) $l['qty'] ?>" inputmode="numeric">
                                </td>
                                <td data-label="Subtotal" class="angka"><?= e(rupiah((int) $l['harga'] * (int) $l['qty'])) ?></td>
                                <td data-label="Hapus"><button class="tombol tombol-garis tombol-kecil" type="submit" name="hapus" value="<?= (int) $id ?>">Hapus<span class="sr-only"> <?= e($l['nama']) ?></span></button></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="ringkasan" aria-live="polite">
                    <div class="ringkasan-baris ringkasan-total"><span>Total</span><span><?= e(rupiah($total)) ?></span></div>
                </div>
                <p style="margin-top: var(--ruang-4)">
                    <button class="tombol tombol-garis" type="submit" name="aksi" value="ubah">Perbarui jumlah</button>
                    <a class="tombol tombol-lembut" href="<?= e(url('customer/katalog.php')) ?>">Tambah laptop lain</a>
                </p>
            </section>

            <section class="kartu" aria-labelledby="h-data-keranjang">
                <h2 class="kartu-judul" id="h-data-keranjang">Data pesanan</h2>
                <div class="medan">
                    <label class="label" for="alamat">Alamat pengiriman</label>
                    <input class="input" id="alamat" name="alamat" value="<?= e($nilai['alamat']) ?>" required autocomplete="street-address"<?= $inv('alamat') ?>>
                    <?= $gl('alamat') ?>
                </div>
                <div class="medan">
                    <label class="label" for="no_hp">Nomor HP</label>
                    <input class="input" id="no_hp" name="no_hp" inputmode="tel" value="<?= e($nilai['no_hp']) ?>" required autocomplete="tel"<?= $inv('no_hp') ?>>
                    <?= $gl('no_hp') ?>
                </div>
                <div class="medan">
                    <label class="label" for="metode">Cara bayar</label>
                    <select class="input" id="metode" name="metode"<?= $inv('metode') ?>>
                        <option value="transfer"<?= $nilai['metode'] === 'transfer' ? ' selected' : '' ?>>Transfer bank</option>
                        <option value="qris"<?= $nilai['metode'] === 'qris' ? ' selected' : '' ?>>QRIS</option>
                        <option value="tunai"<?= $nilai['metode'] === 'tunai' ? ' selected' : '' ?>>Tunai di toko</option>
                    </select>
                    <?= $gl('metode') ?>
                </div>
                <div class="medan">
                    <label class="label" for="catatan">Catatan (opsional)</label>
                    <input class="input" id="catatan" name="catatan" maxlength="255" value="<?= e($nilai['catatan']) ?>"<?= $inv('catatan') ?>>
                    <?= $gl('catatan') ?>
                </div>
                <p class="petunjuk" style="margin: var(--ruang-3) 0 var(--ruang-4)">Semua laptop di keranjang jadi satu pesanan. Stok langsung dikurangi saat pesanan dibuat, dan pesanan yang belum dibayar bisa kamu batalkan sendiri.</p>
                <button class="tombol tombol-primer tombol-penuh" type="submit" name="aksi" value="checkout">Buat pesanan (<?= e(rupiah($total)) ?>)</button>
            </section>
        </div>
    </form>
<?php endif;
require __DIR__ . '/../inc/footer.php';
