<?php
require_once __DIR__ . '/../inc/data.php';
$user = wajib_peran('customer');
$pdo  = db();

const JENIS_MASALAH = [
    'Laptop rusak atau bermasalah',
    'Barang tidak sesuai pesanan',
    'Pesanan terlambat',
    'Pembayaran',
    'Lainnya',
];

// Pesanan yang bisa dikomplain: sudah dibayar dan masih dalam masa garansi.
$st = $pdo->prepare("SELECT * FROM penjualan WHERE pelanggan_id = ? AND status IN ('dibayar','diproses','dikirim','selesai') ORDER BY tanggal DESC, id DESC");
$st->execute([$user['id']]);
$pesanan = $st->fetchAll();
$itemMap = items_pesanan($pdo, array_map('intval', array_column($pesanan, 'id')));

$layak = [];
foreach ($pesanan as $p) {
    $its = $itemMap[(int) $p['id']] ?? [];
    $p['garansi'] = garansi_pesanan($its, $p['tanggal']);
    $p['nama_item'] = $its[0]['nama'] ?? '';
    if ($p['garansi']['akhir'] !== null) {
        $layak[(int) $p['id']] = $p;
    }
}

$nilai = ['pesanan' => (string) ($_GET['pesanan'] ?? ''), 'jenis' => JENIS_MASALAH[0], 'isi' => ''];
$galat = [];

if (adalah_post()) {
    wajib_csrf('customer/komplain.php');

    $nilai['pesanan'] = trim((string) ($_POST['pesanan'] ?? ''));
    $nilai['jenis']   = trim((string) ($_POST['jenis'] ?? ''));
    $nilai['isi']     = trim((string) ($_POST['isi'] ?? ''));

    $pid = ke_int($nilai['pesanan'], 1);
    if ($pid === null || !isset($layak[$pid])) {
        $galat['pesanan'] = 'Pilih pesanan yang ingin dikomplain.';
    } elseif (!$layak[$pid]['garansi']['aktif']) {
        // Aturan bisnis: komplain hanya diterima selama garansi aktif. Dicek ulang di server.
        $galat['pesanan'] = 'Masa garansi pesanan ini sudah berakhir pada ' . tanggal_id($layak[$pid]['garansi']['akhir']) . ', jadi komplain tidak bisa diajukan.';
    }
    if (!in_array($nilai['jenis'], JENIS_MASALAH, true)) {
        $galat['jenis'] = 'Pilih jenis masalah.';
    }
    if (mb_strlen($nilai['isi']) < 10 || mb_strlen($nilai['isi']) > 1000) {
        $galat['isi'] = 'Ceritakan masalahnya 10 sampai 1000 karakter, supaya tim kami paham.';
    }

    $foto = null;
    if (!$galat) {
        try {
            $foto = unggah_gambar('foto', 'komplain');
        } catch (UsahaGalat $e) {
            $galat['foto'] = $e->getMessage();
        }
    }

    if (!$galat) {
        try {
            $tiket = dalam_transaksi($pdo, static function () use ($pdo, $user, $pid, $nilai, $foto) {
                $sekarang = date('Y-m-d H:i:s');
                $pdo->prepare(
                    'INSERT INTO komplain (no_tiket, pelanggan_id, penjualan_id, jenis, isi, foto, status, dibuat, diubah)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute(['TMP' . bin2hex(random_bytes(8)), $user['id'], $pid, $nilai['jenis'], $nilai['isi'], $foto, 'baru', $sekarang, $sekarang]);
                $kid   = (int) $pdo->lastInsertId();
                $tiket = 'KP' . date('ymd') . '-' . str_pad((string) $kid, 3, '0', STR_PAD_LEFT);
                $pdo->prepare('UPDATE komplain SET no_tiket = ? WHERE id = ?')->execute([$tiket, $kid]);

                return $tiket;
            });
            flash('sukses', 'Komplain terkirim dengan nomor ' . $tiket . '. Tim kami akan membalas di halaman ini.');
            redirect('customer/komplain.php');
        } catch (PDOException $e) {
            hapus_unggahan($foto);
            error_log('Kirim komplain gagal: ' . $e->getMessage());
            $galat['umum'] = 'Komplain belum terkirim karena ada masalah di server. Coba lagi.';
        }
    }
}

// Riwayat komplain beserta balasan
$st = $pdo->prepare('SELECT k.*, p.no_nota FROM komplain k LEFT JOIN penjualan p ON p.id = k.penjualan_id WHERE k.pelanggan_id = ? ORDER BY k.dibuat DESC, k.id DESC LIMIT 30');
$st->execute([$user['id']]);
$riwayat = $st->fetchAll();

$balasanMap = [];
if ($riwayat) {
    $ids = array_map('intval', array_column($riwayat, 'id'));
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $st  = $pdo->prepare("SELECT komplain_id, isi, dibuat FROM komplain_balasan WHERE komplain_id IN ($in) ORDER BY dibuat, id");
    $st->execute($ids);
    foreach ($st->fetchAll() as $b) {
        $balasanMap[(int) $b['komplain_id']][] = $b;
    }
}

$peran = 'customer';
$judul = 'Komplain';
$sub   = 'Ceritakan masalahnya, tim kami akan membalas.';
$aktif = 'komplain';
require __DIR__ . '/../inc/header.php';

$inv = static fn(string $k): string => isset($galat[$k]) ? ' aria-invalid="true" aria-describedby="g-' . e($k) . '"' : '';
$gl  = static fn(string $k): string => isset($galat[$k]) ? '<p class="galat-teks" id="g-' . e($k) . '">' . ikon('galat') . '<span>' . e($galat[$k]) . '</span></p>' : '';
?>
<div class="grid-2 kolom-form-riwayat-k">
    <section class="kartu" aria-labelledby="h-form">
        <h2 class="kartu-judul" id="h-form">Ajukan komplain</h2>

        <?php if (!$layak): ?>
            <div class="pesan pesan-info"><?= ikon('info') ?><span>Komplain hanya bisa diajukan untuk pesanan yang sudah dibayar dan masih dalam masa garansi. Kamu belum punya pesanan seperti itu.</span></div>
        <?php else: ?>
            <?php if (isset($galat['umum'])): ?><div class="pesan pesan-galat" role="alert"><?= ikon('galat') ?><span><?= e($galat['umum']) ?></span></div><?php endif; ?>
            <p class="petunjuk" style="margin-bottom: var(--ruang-4)">Komplain hanya diterima selama masa garansi masih aktif.</p>
            <form method="post" enctype="multipart/form-data" action="<?= e(url('customer/komplain.php')) ?>" data-cegah-ganda novalidate>
                <?= csrf_field() ?>
                <div class="medan">
                    <label class="label" for="pesanan">Pesanan</label>
                    <select class="input" id="pesanan" name="pesanan" required<?= $inv('pesanan') ?>>
                        <option value="">Pilih pesanan</option>
                        <?php foreach ($layak as $pid => $p): ?>
                            <option value="<?= $pid ?>"<?= (string) $pid === $nilai['pesanan'] ? ' selected' : '' ?>>
                                <?= e($p['no_nota'] . ' · ' . $p['nama_item'] . ' · ' . ($p['garansi']['aktif'] ? 'garansi sampai ' . tanggal_id($p['garansi']['akhir']) : 'garansi berakhir')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= $gl('pesanan') ?>
                </div>
                <div class="medan">
                    <label class="label" for="jenis">Jenis masalah</label>
                    <select class="input" id="jenis" name="jenis"<?= $inv('jenis') ?>>
                        <?php foreach (JENIS_MASALAH as $j): ?><option<?= $nilai['jenis'] === $j ? ' selected' : '' ?>><?= e($j) ?></option><?php endforeach; ?>
                    </select>
                    <?= $gl('jenis') ?>
                </div>
                <div class="medan">
                    <label class="label" for="isi">Ceritakan masalahnya</label>
                    <textarea class="input" id="isi" name="isi" maxlength="1000" placeholder="Jelaskan apa yang terjadi" required<?= $inv('isi') ?>><?= e($nilai['isi']) ?></textarea>
                    <?= $gl('isi') ?>
                </div>
                <div class="medan">
                    <span class="label">Lampirkan foto (opsional)</span>
                    <div class="berkas">
                        <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
                        <label class="berkas-tombol" for="foto"><?= ikon('unggah') ?>Lampirkan foto</label>
                        <span class="berkas-nama">Belum ada file</span>
                    </div>
                    <p class="petunjuk">JPG, PNG, atau WebP, maksimal 2 MB.</p>
                    <?= $gl('foto') ?>
                </div>
                <button class="tombol tombol-primer" type="submit">Kirim komplain</button>
            </form>
        <?php endif; ?>
    </section>

    <section class="kartu" aria-labelledby="h-riwayat">
        <h2 class="kartu-judul" id="h-riwayat">Riwayat komplain</h2>
        <?php if (!$riwayat): ?>
            <div class="kosong"><strong>Belum ada komplain</strong>Komplain yang kamu kirim akan tampil di sini beserta balasannya.</div>
        <?php else: ?>
            <div class="daftar-tiket">
                <?php foreach ($riwayat as $k):
                    $bal = $balasanMap[(int) $k['id']] ?? [];
                    $akhir = $bal ? end($bal) : null; ?>
                    <div class="tiket tiket-statis">
                        <div class="tiket-baris"><span class="tiket-judul"><?= e($k['no_tiket']) ?></span><?= badge_komplain($k['status']) ?></div>
                        <div><?= e($k['jenis']) ?></div>
                        <div class="tiket-ringkas"><?= e(tanggal_id($k['dibuat'])) ?><?= $k['no_nota'] ? ' · ' . e($k['no_nota']) : '' ?> · <?= $akhir ? 'Balasan terakhir: ' . e(ringkas($akhir['isi'], 60)) : 'Belum ada balasan' ?></div>
                        <?php if ($bal || $k['foto']): ?>
                            <details style="margin-top: var(--ruang-2)">
                                <summary class="teks-s tebal" style="cursor: pointer; min-height: var(--tinggi-sentuh); display: flex; align-items: center">Lihat detail</summary>
                                <p class="teks-s" style="margin-bottom: var(--ruang-3)"><?= nl2br(e($k['isi'])) ?></p>
                                <?php if ($k['foto']): ?><img class="lampiran" src="<?= e(url_foto($k['foto'])) ?>" alt="Foto lampiran komplain <?= e($k['no_tiket']) ?>" loading="lazy"><?php endif; ?>
                                <?php foreach ($bal as $b): ?>
                                    <div class="balasan balasan-admin"><p class="balasan-meta">Toko · <?= e(tanggal_id($b['dibuat'], true)) ?></p><p><?= nl2br(e($b['isi'])) ?></p></div>
                                <?php endforeach; ?>
                            </details>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../inc/footer.php'; ?>
