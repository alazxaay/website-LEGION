<?php
require_once __DIR__ . '/inc/layout_masuk.php';

if ($u = user_sekarang()) {
    redirect(beranda_peran($u['peran']));
}

const BATAS_GAGAL = 5;      // percobaan gagal yang diizinkan
const JEDA_DETIK  = 300;    // lama tunggu setelah batas tercapai (5 menit)

$galat = '';
$email = '';
$peran = 'admin';

if (adalah_post()) {
    wajib_csrf('login.php');

    $email = trim((string) ($_POST['email'] ?? ''));
    $sandi = (string) ($_POST['password'] ?? '');
    $peran = ($_POST['peran'] ?? '') === 'customer' ? 'customer' : 'admin';

    $gagal = $_SESSION['gagal_login'] ?? ['jumlah' => 0, 'sejak' => time()];
    if (time() - $gagal['sejak'] > JEDA_DETIK) {
        $gagal = ['jumlah' => 0, 'sejak' => time()];
    }

    if ($gagal['jumlah'] >= BATAS_GAGAL) {
        $sisa = max(1, (int) ceil((JEDA_DETIK - (time() - $gagal['sejak'])) / 60));
        $galat = 'Terlalu banyak percobaan. Coba lagi sekitar ' . $sisa . ' menit lagi.';
    } elseif ($email === '' || $sandi === '') {
        $galat = 'Isi email dan kata sandi dulu.';
    } else {
        $st = db()->prepare('SELECT id, nama, email, password, peran FROM users WHERE email = ? AND peran = ?');
        $st->execute([$email, $peran]);
        $akun = $st->fetch();

        // Selalu memanggil password_verify agar waktu respons tidak membocorkan apakah email ada.
        $hash = $akun['password'] ?? '$2y$10$usesomesillystringforsalt.0000000000000000000000000000';
        $cocok = password_verify($sandi, $hash) && $akun;

        if ($cocok) {
            session_regenerate_id(true);
            unset($_SESSION['gagal_login']);
            $_SESSION['user'] = [
                'id' => (int) $akun['id'], 'nama' => $akun['nama'], 'email' => $akun['email'], 'peran' => $akun['peran'],
            ];
            redirect(beranda_peran($akun['peran']));
        }

        $gagal['jumlah']++;
        $_SESSION['gagal_login'] = $gagal;
        $galat = 'Email atau kata sandi tidak cocok. Pastikan tab ' . ($peran === 'admin' ? 'Admin' : 'Customer') . ' memang peranmu.';
    }
}

masuk_mulai('Masuk', 'Kelola stok dan pesanan laptop dalam satu tempat.', 'Admin mengatur stok dan penjualan. Pelanggan memilih laptop, memantau pesanan, dan mengirim komplain.');
?>
            <h2>Masuk</h2>
            <p class="sub">Pilih peran lalu isi akun kamu.</p>

            <?php tampil_flash_masuk(); ?>
            <?php if ($galat !== ''): ?>
                <div class="pesan pesan-galat" role="alert"><?= ikon('galat') ?><span><?= e($galat) ?></span></div>
            <?php endif; ?>

            <form method="post" action="<?= e(url('login.php')) ?>" data-form-masuk data-cegah-ganda novalidate>
                <?= csrf_field() ?>
                <div class="segmen" role="radiogroup" aria-label="Peran">
                    <input type="radio" name="peran" id="peran-admin" value="admin"<?= $peran === 'admin' ? ' checked' : '' ?>>
                    <label for="peran-admin">Admin</label>
                    <input type="radio" name="peran" id="peran-customer" value="customer"<?= $peran === 'customer' ? ' checked' : '' ?>>
                    <label for="peran-customer">Customer</label>
                </div>

                <div class="medan">
                    <label class="label" for="email">Email</label>
                    <input class="input" type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="username" placeholder="nama@email.com" required>
                </div>
                <div class="medan">
                    <label class="label" for="password">Kata sandi</label>
                    <div class="sandi-bungkus">
                        <input class="input" type="password" id="password" name="password" autocomplete="current-password" placeholder="Kata sandi" required>
                        <button type="button" class="sandi-tombol" data-lihat-sandi aria-label="Tampilkan kata sandi" aria-pressed="false"><?= ikon('lihat') ?></button>
                    </div>
                </div>
                <button type="submit" class="tombol tombol-primer tombol-penuh"><span data-teks-masuk>Masuk</span></button>
            </form>

            <p class="masuk-alt">Customer baru? <a href="<?= e(url('daftar.php')) ?>">Buat akun</a></p>

            <?php if (TAMPIL_AKUN_DEMO): ?>
                <div class="masuk-demo">
                    <p data-hanya="admin"><strong>Akun contoh admin:</strong> admin@idzhaar.test, kata sandi admin123</p>
                    <p data-hanya="customer"><strong>Akun contoh customer:</strong> budi@idzhaar.test, kata sandi customer123</p>
                </div>
            <?php endif; ?>
<?php masuk_selesai(); ?>
