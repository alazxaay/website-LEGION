<?php
require_once __DIR__ . '/inc/publik.php';

$pdo  = db();
$user = user_sekarang();

$nilai = ['nama' => $user['nama'] ?? '', 'kontak' => '', 'pertanyaan' => ''];
$galat = [];

if (adalah_post()) {
    wajib_csrf('tanya.php');

    foreach ($nilai as $k => $_) {
        $nilai[$k] = trim((string) ($_POST[$k] ?? ''));
    }

    // Batas sederhana: maksimal 5 pertanyaan per jam per browser, supaya form tidak dibanjiri.
    $riwayat = array_filter($_SESSION['tanya_waktu'] ?? [], static fn($t) => $t > time() - 3600);

    if (mb_strlen($nilai['nama']) < 2 || mb_strlen($nilai['nama']) > 100) {
        $galat['nama'] = 'Nama 2 sampai 100 karakter.';
    }
    if (mb_strlen($nilai['kontak']) > 120) {
        $galat['kontak'] = 'Kontak maksimal 120 karakter.';
    }
    if (mb_strlen($nilai['pertanyaan']) < 10 || mb_strlen($nilai['pertanyaan']) > 500) {
        $galat['pertanyaan'] = 'Pertanyaan 10 sampai 500 karakter, supaya kami paham maksudnya.';
    }
    if (count($riwayat) >= 5) {
        $galat['umum'] = 'Kamu sudah mengirim beberapa pertanyaan. Coba lagi sekitar satu jam lagi, atau hubungi kami lewat WhatsApp.';
    }

    if (!$galat) {
        $pdo->prepare('INSERT INTO tanya (user_id, nama, kontak, pertanyaan, tampil, dibuat) VALUES (?, ?, ?, ?, 1, ?)')
            ->execute([$user['id'] ?? null, $nilai['nama'], $nilai['kontak'] !== '' ? $nilai['kontak'] : null, $nilai['pertanyaan'], date('Y-m-d H:i:s')]);
        $riwayat[] = time();
        $_SESSION['tanya_waktu'] = array_values($riwayat);
        flash('sukses', 'Pertanyaanmu sudah terkirim. Jawabannya akan muncul di halaman ini setelah dibalas toko.');
        redirect('tanya.php');
    }
}

$faq = $pdo->query('SELECT pertanyaan, jawaban FROM tanya WHERE jawaban IS NOT NULL AND tampil = 1 ORDER BY dijawab, id')->fetchAll();

$saya = [];
if ($user) {
    $st = $pdo->prepare('SELECT pertanyaan, jawaban, dibuat FROM tanya WHERE user_id = ? ORDER BY dibuat DESC, id DESC LIMIT 5');
    $st->execute([$user['id']]);
    $saya = $st->fetchAll();
}

publik_mulai('Tanya Jawab', 'Pertanyaan yang sering diajukan seputar laptop, garansi, dan servis, serta formulir untuk bertanya langsung ke toko.');
?>
<h1 style="font-size: var(--ukuran-2xl); margin-bottom: var(--ruang-1)">Tanya Jawab</h1>
<p class="bagian-sub">Baca jawaban yang sudah ada, atau kirim pertanyaanmu ke toko.</p>

<div class="grid-2 kolom-form-riwayat-k">
    <section class="kartu" aria-labelledby="h-faq">
        <h2 class="kartu-judul" id="h-faq">Pertanyaan yang sering diajukan</h2>
        <?php if (!$faq): ?>
            <p class="teks-2">Belum ada pertanyaan yang dijawab.</p>
        <?php else: ?>
            <div class="faq">
                <?php foreach ($faq as $f): ?>
                    <details>
                        <summary><?= e($f['pertanyaan']) ?></summary>
                        <p><?= nl2br(e($f['jawaban'])) ?></p>
                    </details>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <div class="tumpuk">
        <section class="kartu" aria-labelledby="h-kirim">
            <h2 class="kartu-judul" id="h-kirim">Kirim pertanyaan</h2>
            <?php if (isset($galat['umum'])): ?>
                <div class="pesan pesan-galat" role="alert"><?= ikon('galat') ?><span><?= e($galat['umum']) ?></span></div>
            <?php endif; ?>
            <form method="post" action="<?= e(url('tanya.php')) ?>" data-cegah-ganda novalidate>
                <?= csrf_field() ?>
                <div class="medan">
                    <label class="label" for="nama">Nama</label>
                    <input class="input" id="nama" name="nama" value="<?= e($nilai['nama']) ?>" required autocomplete="name"<?= isset($galat['nama']) ? ' aria-invalid="true" aria-describedby="nama-g"' : '' ?>>
                    <?php if (isset($galat['nama'])): ?><p class="galat-teks" id="nama-g"><?= ikon('galat') ?><span><?= e($galat['nama']) ?></span></p><?php endif; ?>
                </div>
                <div class="medan">
                    <label class="label" for="kontak">Email atau nomor HP (opsional)</label>
                    <input class="input" id="kontak" name="kontak" value="<?= e($nilai['kontak']) ?>"<?= isset($galat['kontak']) ? ' aria-invalid="true" aria-describedby="kontak-g"' : '' ?>>
                    <?php if (isset($galat['kontak'])): ?><p class="galat-teks" id="kontak-g"><?= ikon('galat') ?><span><?= e($galat['kontak']) ?></span></p><?php endif; ?>
                </div>
                <div class="medan">
                    <label class="label" for="pertanyaan">Pertanyaan</label>
                    <textarea class="input" id="pertanyaan" name="pertanyaan" required placeholder="Contoh: apakah ada laptop gaming di bawah 12 juta?"<?= isset($galat['pertanyaan']) ? ' aria-invalid="true" aria-describedby="pertanyaan-g"' : '' ?>><?= e($nilai['pertanyaan']) ?></textarea>
                    <?php if (isset($galat['pertanyaan'])): ?><p class="galat-teks" id="pertanyaan-g"><?= ikon('galat') ?><span><?= e($galat['pertanyaan']) ?></span></p><?php endif; ?>
                </div>
                <button class="tombol tombol-primer" type="submit">Kirim pertanyaan</button>
            </form>
        </section>

        <section class="kartu" aria-labelledby="h-hubungi">
            <h2 class="kartu-judul" id="h-hubungi">Hubungi toko langsung</h2>
            <p class="teks-2 teks-s" style="margin-bottom: var(--ruang-4)"><?= e(ALAMAT_TOKO) ?><br>Buka <?= e(JAM_BUKA) ?></p>
            <div class="baris">
                <a class="tombol tombol-primer" rel="noopener" target="_blank" href="<?= e(tautan_wa('Halo ' . NAMA_TOKO . ', saya mau bertanya.')) ?>">WhatsApp<span class="sr-only"> (tab baru)</span></a>
                <a class="tombol tombol-garis" rel="noopener" target="_blank" href="<?= e(FACEBOOK_URL) ?>">Facebook<span class="sr-only"> (tab baru)</span></a>
            </div>
        </section>

        <?php if ($saya): ?>
            <section class="kartu" aria-labelledby="h-saya">
                <h2 class="kartu-judul" id="h-saya">Pertanyaan saya</h2>
                <?php foreach ($saya as $s): ?>
                    <div class="balasan<?= $s['jawaban'] !== null ? ' balasan-admin' : '' ?>">
                        <p class="balasan-meta"><?= e(tanggal_id($s['dibuat'], true)) ?> · <?= $s['jawaban'] !== null ? 'Sudah dijawab' : 'Menunggu jawaban' ?></p>
                        <p class="tebal"><?= e($s['pertanyaan']) ?></p>
                        <?php if ($s['jawaban'] !== null): ?><p><?= nl2br(e($s['jawaban'])) ?></p><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </div>
</div>
<?php publik_selesai(); ?>
