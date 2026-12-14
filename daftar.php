<?php
require_once __DIR__ . '/inc/layout_masuk.php';

if ($u = user_sekarang()) {
    redirect(beranda_peran($u['peran']));
}

$nilai = ['nama' => '', 'email' => '', 'no_hp' => '', 'alamat' => ''];
$galat = [];

if (adalah_post()) {
    wajib_csrf('daftar.php');

    foreach ($nilai as $k => $_) {
        $nilai[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    $sandi    = (string) ($_POST['password'] ?? '');
    $konfirm  = (string) ($_POST['konfirmasi'] ?? '');

    if (mb_strlen($nilai['nama']) < 2 || mb_strlen($nilai['nama']) > 100) {
        $galat['nama'] = 'Nama 2 sampai 100 karakter.';
    }

    if (!filter_var($nilai['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($nilai['email']) > 120) {
        $galat['email'] = 'Tulis email yang benar, contoh: nama@email.com.';
    } else {
        $st = db()->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
        $st->execute([$nilai['email']]);
        if ((int) $st->fetchColumn() > 0) {
            $galat['email'] = 'Email ini sudah terdaftar. Coba masuk, atau pakai email lain.';
        }
    }

    if (!preg_match('/^[0-9+][0-9 -]{7,18}$/', $nilai['no_hp'])) {
        $galat['no_hp'] = 'Nomor HP 8 sampai 19 angka, contoh: 081234567890.';
    }

    if (mb_strlen($nilai['alamat']) < 8 || mb_strlen($nilai['alamat']) > 255) {
        $galat['alamat'] = 'Alamat lengkap 8 sampai 255 karakter, dipakai untuk pengiriman.';
    }

    if (mb_strlen($sandi) < 8) {
        $galat['password'] = 'Kata sandi minimal 8 karakter.';
    } elseif ($sandi !== $konfirm) {
        $galat['konfirmasi'] = 'Kata sandi dan konfirmasinya belum sama.';
    }

    if (!$galat) {
        try {
            db()->prepare(
                'INSERT INTO users (nama, email, password, peran, no_hp, alamat, dibuat) VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $nilai['nama'], $nilai['email'], password_hash($sandi, PASSWORD_DEFAULT), 'customer',
                $nilai['no_hp'], $nilai['alamat'], date('Y-m-d H:i:s'),
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $galat['email'] = 'Email ini sudah terdaftar. Coba masuk, atau pakai email lain.';
            } else {
                error_log('Daftar gagal: ' . $e->getMessage());
                $galat['umum'] = 'Akun belum bisa dibuat karena ada masalah di server. Coba lagi sebentar lagi.';
            }
        }

        if (!$galat) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int) db()->lastInsertId(), 'nama' => $nilai['nama'], 'email' => $nilai['email'], 'peran' => 'customer',
            ];
            flash('sukses', 'Akun berhasil dibuat. Selamat datang, ' . $nilai['nama'] . '.');
            redirect('customer/index.php');
        }
    }
}

/** Kolom dengan pesan galat di bawahnya. */
function medan_daftar(string $nama, string $label, string $tipe, array $nilai, array $galat, array $opsi = []): void
{
    $ada = isset($galat[$nama]);
    $id  = 'f-' . $nama;
    ?>
    <div class="medan">
        <label class="label" for="<?= e($id) ?>"><?= e($label) ?></label>
        <input class="input" type="<?= e($tipe) ?>" id="<?= e($id) ?>" name="<?= e($nama) ?>"
               <?php if ($tipe !== 'password'): ?>value="<?= e($nilai[$nama] ?? '') ?>"<?php endif; ?>
               <?= $ada ? 'aria-invalid="true" aria-describedby="' . e($id) . '-g"' : '' ?>
               <?= $opsi['wajib'] ?? true ? 'required' : '' ?>
               <?= isset($opsi['auto']) ? 'autocomplete="' . e($opsi['auto']) . '"' : '' ?>
               <?= isset($opsi['hint']) ? 'placeholder="' . e($opsi['hint']) . '"' : '' ?>>
        <?php if ($ada): ?><p class="galat-teks" id="<?= e($id) ?>-g"><?= ikon('galat') ?><span><?= e($galat[$nama]) ?></span></p><?php endif; ?>
    </div>
    <?php
}

masuk_mulai('Buat akun', 'Pesan laptop dan pantau pesananmu dari rumah.', 'Akun customer dipakai untuk memesan, melihat status pesanan, dan mengirim komplain ke toko.');
?>
            <h2>Buat akun</h2>
            <p class="sub">Isi data di bawah, cukup satu menit.</p>

            <?php if (isset($galat['umum'])): ?>
                <div class="pesan pesan-galat" role="alert"><?= ikon('galat') ?><span><?= e($galat['umum']) ?></span></div>
            <?php endif; ?>

            <form method="post" action="<?= e(url('daftar.php')) ?>" data-cegah-ganda novalidate>
                <?= csrf_field() ?>
                <?php
                medan_daftar('nama', 'Nama lengkap', 'text', $nilai, $galat, ['auto' => 'name']);
                medan_daftar('email', 'Email', 'email', $nilai, $galat, ['auto' => 'email', 'hint' => 'nama@email.com']);
                medan_daftar('no_hp', 'Nomor HP', 'tel', $nilai, $galat, ['auto' => 'tel', 'hint' => '081234567890']);
                medan_daftar('alamat', 'Alamat lengkap', 'text', $nilai, $galat, ['auto' => 'street-address', 'hint' => 'Jl. Melati No. 5, Kota Anda']);
                medan_daftar('password', 'Kata sandi', 'password', $nilai, $galat, ['auto' => 'new-password']);
                medan_daftar('konfirmasi', 'Ulangi kata sandi', 'password', $nilai, $galat, ['auto' => 'new-password']);
                ?>
                <p class="petunjuk" style="margin: calc(-1 * var(--ruang-2)) 0 var(--ruang-4)">Kata sandi minimal 8 karakter.</p>
                <button type="submit" class="tombol tombol-primer tombol-penuh">Buat akun</button>
            </form>

            <p class="masuk-alt">Sudah punya akun? <a href="<?= e(url('login.php')) ?>">Masuk</a></p>
<?php masuk_selesai(); ?>
