<?php
require_once __DIR__ . '/../inc/data.php';
$user = wajib_peran('customer');
$pdo  = db();

$id = ke_int($_GET['id'] ?? $_POST['laptop_id'] ?? null, 1);
if ($id === null) {
    redirect('customer/katalog.php');
}

$st = $pdo->prepare('SELECT * FROM laptop WHERE id = ?');
$st->execute([$id]);
$laptop = $st->fetch();

if (!$laptop) {
    flash('galat', 'Laptop tidak ditemukan.');
    redirect('customer/katalog.php');
}
if ((int) $laptop['stok'] <= 0 && !adalah_post()) {
    flash('galat', $laptop['nama'] . ' sedang habis. Pilih laptop lain atau tanya toko lewat WhatsApp.');
    redirect('customer/katalog.php');
}

$st = $pdo->prepare('SELECT no_hp, alamat FROM users WHERE id = ?');
$st->execute([$user['id']]);
$profil = $st->fetch() ?: ['no_hp' => '', 'alamat' => ''];

$nilai = ['qty' => '1', 'alamat' => (string) $profil['alamat'], 'no_hp' => (string) $profil['no_hp'], 'metode' => 'transfer', 'catatan' => ''];
$galat = [];
$maksQty = max(1, min(5, (int) $laptop['stok']));

if (adalah_post()) {
    wajib_csrf('customer/pesan.php?id=' . $id);

    foreach ($nilai as $k => $_) {
        $nilai[$k] = trim((string) ($_POST[$k] ?? ''));
    }

    $qty = ke_int($nilai['qty'], 1, $maksQty);
    if ($qty === null) {
        $galat['qty'] = 'Jumlah berupa angka 1 sampai ' . $maksQty . '.';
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
        try {
            $idNota = buat_penjualan($pdo, [
                'pelanggan_id' => $user['id'], 'nama_pelanggan' => $user['nama'], 'no_hp' => $nilai['no_hp'],
                'alamat' => $nilai['alamat'], 'kasir_id' => null, 'sumber' => 'online', 'diskon' => 0,
                'metode' => $nilai['metode'], 'dibayar' => 0, 'status' => 'menunggu_bayar',
                'catatan' => $nilai['catatan'] ?: null,
            ], [['laptop_id' => $id, 'qty' => $qty]]);

            redirect('nota.php?id=' . $idNota . '&format=struk&baru=1');
        } catch (UsahaGalat $e) {
            $galat['umum'] = $e->getMessage();
        } catch (PDOException $e) {
            error_log('Pesan gagal: ' . $e->getMessage());
            $galat['umum'] = 'Pesanan belum tersimpan karena ada masalah di server. Stok tidak berubah. Coba lagi.';
        }
    }
}

$peran = 'customer';
$judul = 'Pesan laptop';
$sub   = 'Periksa pesananmu, lalu pilih cara bayar.';
$aktif = 'katalog';
require __DIR__ . '/../inc/header.php';

$inv = static fn(string $k): string => isset($galat[$k]) ? ' aria-invalid="true" aria-describedby="g-' . e($k) . '"' : '';
$gl  = static fn(string $k): string => isset($galat[$k]) ? '<p class="galat-teks" id="g-' . e($k) . '">' . ikon('galat') . '<span>' . e($galat[$k]) . '</span></p>' : '';
?>
<div class="grid-2 kolom-form-riwayat-k">
    <section class="kartu" aria-labelledby="h-laptop">
        <h2 class="kartu-judul" id="h-laptop">Laptop pilihanmu</h2>
        <?= foto_laptop($laptop) ?>
        <h3 style="margin-top: var(--ruang-3)"><?= e($laptop['nama']) ?></h3>
        <p class="teks-2 teks-s"><?= e(spesifikasi($laptop)) ?></p>
        <p class="teks-2 teks-s"><?= e($laptop['kondisi']) ?> · <?= (int) $laptop['garansi_bulan'] > 0 ? 'Garansi ' . (int) $laptop['garansi_bulan'] . ' bulan' : 'Tanpa garansi' ?> · Stok <?= (int) $laptop['stok'] ?></p>
        <p class="kartu-laptop-harga" style="margin-top: var(--ruang-3)"><?= e(rupiah($laptop['harga'])) ?></p>
    </section>

    <section class="kartu" aria-labelledby="h-form">
        <h2 class="kartu-judul" id="h-form">Data pesanan</h2>
        <?php if (isset($galat['umum'])): ?>
            <div class="pesan pesan-galat" role="alert"><?= ikon('galat') ?><span><?= e($galat['umum']) ?></span></div>
        <?php endif; ?>
        <form method="post" action="<?= e(url('customer/pesan.php?id=' . $id)) ?>" data-form-pesan data-harga="<?= (int) $laptop['harga'] ?>" data-cegah-ganda novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="laptop_id" value="<?= (int) $id ?>">
            <div class="medan">
                <label class="label" for="qty">Jumlah</label>
                <input class="input" type="number" id="qty" name="qty" min="1" max="<?= $maksQty ?>" value="<?= e($nilai['qty']) ?>" required<?= $inv('qty') ?>>
                <?= $gl('qty') ?>
            </div>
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
            <div class="ringkasan" aria-live="polite">
                <div class="ringkasan-baris ringkasan-total"><span>Total</span><span data-total-pesan><?= e(rupiah($laptop['harga'])) ?></span></div>
            </div>
            <p class="petunjuk" style="margin: var(--ruang-3) 0 var(--ruang-4)">Stok langsung dikurangi saat pesanan dibuat. Pesanan yang belum dibayar bisa kamu batalkan sendiri dan stok kembali.</p>
            <button class="tombol tombol-primer tombol-penuh" type="submit">Buat pesanan</button>
        </form>
    </section>
</div>
<?php require __DIR__ . '/../inc/footer.php'; ?>
