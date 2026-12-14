<?php
/**
 * Fungsi bantu yang dipakai semua halaman.
 * Wajib di-require paling atas, sebelum ada output apa pun.
 */

require_once __DIR__ . '/../config/koneksi.php';

/** Galat yang pesannya aman ditampilkan ke pengguna (stok kurang, data tidak valid, dan sebagainya). */
class UsahaGalat extends RuntimeException
{
}

// ---------------------------------------------------------------------------
// Header keamanan dan sesi
// ---------------------------------------------------------------------------

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

if (session_status() === PHP_SESSION_NONE) {
    session_name('idzhaar_sid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ---------------------------------------------------------------------------
// Alamat dasar aplikasi, dihitung otomatis dari lokasi folder terhadap document root
// ---------------------------------------------------------------------------

(function () {
    if (BASE_URL_MANUAL !== '') {
        define('BASE_URL', rtrim(BASE_URL_MANUAL, '/'));
        return;
    }

    $root = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $app  = realpath(__DIR__ . '/..');
    $base = '';

    if ($root !== false && $app !== false) {
        $root = str_replace('\\', '/', $root);
        $app  = str_replace('\\', '/', $app);
        if (strpos($app, $root) === 0) {
            $base = substr($app, strlen($root));
        }
    }

    define('BASE_URL', rtrim($base, '/'));
})();

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

// ---------------------------------------------------------------------------
// Format tampilan
// ---------------------------------------------------------------------------

/** Mengamankan teks sebelum dicetak ke HTML (mencegah XSS). */
function e($teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rupiah($angka): string
{
    $n = (int) $angka;

    return ($n < 0 ? '-' : '') . 'Rp ' . number_format(abs($n), 0, ',', '.');
}

function angka($angka): string
{
    return number_format((int) $angka, 0, ',', '.');
}

function nama_bulan(int $bulan, bool $panjang = false): string
{
    static $pendek = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    static $penuh  = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    return $panjang ? ($penuh[$bulan] ?? '') : ($pendek[$bulan] ?? '');
}

function tanggal_id(?string $waktu, bool $denganJam = false): string
{
    if ($waktu === null || $waktu === '') {
        return '';
    }

    try {
        $dt = new DateTime($waktu);
    } catch (Exception $e) {
        return '';
    }

    $hasil = $dt->format('j') . ' ' . nama_bulan((int) $dt->format('n')) . ' ' . $dt->format('Y');

    return $denganJam ? $hasil . ', ' . $dt->format('H.i') : $hasil;
}

function tanggal_panjang(string $ymd): string
{
    $dt = DateTime::createFromFormat('Y-m-d', $ymd);
    if (!$dt) {
        return '';
    }

    return $dt->format('j') . ' ' . nama_bulan((int) $dt->format('n'), true) . ' ' . $dt->format('Y');
}

function bulan_panjang(string $ym): string
{
    $dt = DateTime::createFromFormat('Y-m-d', $ym . '-01');
    if (!$dt) {
        return '';
    }

    return nama_bulan((int) $dt->format('n'), true) . ' ' . $dt->format('Y');
}

/** Memeriksa teks tanggal Y-m-d. Mengembalikan null jika tidak valid. */
function ke_tanggal($teks): ?string
{
    if (!is_string($teks)) {
        return null;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $teks);

    return ($dt && $dt->format('Y-m-d') === $teks) ? $teks : null;
}

/** Memeriksa teks bulan Y-m. Mengembalikan null jika tidak valid. */
function ke_bulan($teks): ?string
{
    if (!is_string($teks)) {
        return null;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $teks . '-01');

    return ($dt && $dt->format('Y-m') === $teks) ? $teks : null;
}

/** Awal dan akhir (tidak termasuk) satu hari, untuk dipakai di WHERE tanggal >= ? AND tanggal < ?. */
function rentang_hari(string $ymd): array
{
    $dt = new DateTime($ymd);

    return [$dt->format('Y-m-d') . ' 00:00:00', $dt->modify('+1 day')->format('Y-m-d') . ' 00:00:00'];
}

function rentang_bulan(string $ym): array
{
    $dt = new DateTime($ym . '-01');

    return [$dt->format('Y-m-d') . ' 00:00:00', $dt->modify('+1 month')->format('Y-m-d') . ' 00:00:00'];
}

/** Mengubah "5.299.000" atau "Rp 5299000" menjadi bilangan bulat. Mengembalikan null jika bukan angka. */
function ke_rupiah($teks, int $maks = 999999999): ?int
{
    if (is_int($teks)) {
        $bersih = (string) $teks;
    } else {
        $bersih = preg_replace('/[\s.]|^Rp/i', '', (string) $teks);
    }

    if (!preg_match('/^\d{1,12}$/', $bersih)) {
        return null;
    }

    $n = (int) $bersih;

    return $n <= $maks ? $n : null;
}

/**
 * Mengubah teks menjadi bilangan bulat. Mengembalikan null jika bukan bilangan bulat
 * atau berada di luar rentang.
 */
function ke_int($nilai, int $min = 0, int $maks = PHP_INT_MAX): ?int
{
    if (is_int($nilai)) {
        $hasil = $nilai;
    } elseif (is_string($nilai) && preg_match('/^\d{1,12}$/', trim($nilai))) {
        $hasil = (int) trim($nilai);
    } else {
        return null;
    }

    return ($hasil >= $min && $hasil <= $maks) ? $hasil : null;
}

/** Memotong teks panjang menjadi ringkasan satu baris. */
function ringkas(string $teks, int $panjang = 70): string
{
    $teks = trim(preg_replace('/\s+/', ' ', $teks));

    return mb_strlen($teks) > $panjang ? rtrim(mb_substr($teks, 0, $panjang - 1)) . '...' : $teks;
}

// ---------------------------------------------------------------------------
// Data laptop dan status
// ---------------------------------------------------------------------------

const KATEGORI_LAPTOP = [
    'kuliah'        => 'Untuk kuliah',
    'kerja'         => 'Untuk kerja kantoran',
    'desain-gaming' => 'Untuk desain dan gaming',
];

const KATEGORI_CHIP = [
    'kuliah'        => 'Untuk kuliah',
    'kerja'         => 'Untuk kerja',
    'desain-gaming' => 'Desain dan gaming',
];

const METODE_BAYAR = [
    'tunai'    => 'Tunai',
    'transfer' => 'Transfer',
    'qris'     => 'QRIS',
];

/**
 * Masa garansi: mulai dari tanggal beli, berakhir setelah $bulan bulan.
 * @return array{akhir: ?string, sisa_hari: int, aktif: bool}  akhir null jika tanpa garansi
 */
function garansi_info(string $tanggalBeli, int $bulan, ?string $hariIni = null): array
{
    if ($bulan <= 0) {
        return ['akhir' => null, 'sisa_hari' => 0, 'aktif' => false];
    }

    $mulai = new DateTime(substr($tanggalBeli, 0, 10));
    $akhir = (clone $mulai)->modify('+' . $bulan . ' months');
    $hari  = new DateTime($hariIni ?? date('Y-m-d'));
    $sisa  = (int) $hari->diff($akhir)->format('%r%a');

    return ['akhir' => $akhir->format('Y-m-d'), 'sisa_hari' => max(0, $sisa), 'aktif' => $sisa >= 0];
}

/** Lencana dan teks singkat garansi, mis. "Garansi sampai 5 Mar 2027 (sisa 88 hari)". */
function teks_garansi(array $g): string
{
    if ($g['akhir'] === null) {
        return 'Tanpa garansi';
    }

    return $g['aktif']
        ? 'Garansi sampai ' . tanggal_id($g['akhir']) . ' (sisa ' . $g['sisa_hari'] . ' hari)'
        : 'Garansi berakhir ' . tanggal_id($g['akhir']);
}

/** Rangkaian spesifikasi: "Core i5 · 8 GB · 512 GB SSD". */
function spesifikasi(array $l): string
{
    $bagian = array_filter([$l['prosesor'] ?? '', $l['ram'] ?? '', $l['penyimpanan'] ?? '', $l['gpu'] ?? ''], 'strlen');

    return implode(' · ', $bagian);
}

function badge(string $teks, string $warna = 'abu'): string
{
    return '<span class="badge badge-' . e($warna) . '">' . e($teks) . '</span>';
}

function badge_stok(int $stok): string
{
    if ($stok <= 0) {
        return badge('Habis', 'merah');
    }

    return $stok <= STOK_MENIPIS ? badge('Menipis', 'kuning') : badge('Aman', 'hijau');
}

function badge_ketersediaan(int $stok): string
{
    if ($stok <= 0) {
        return badge('Habis', 'merah');
    }

    return $stok <= STOK_MENIPIS ? badge('Sisa sedikit', 'kuning') : badge('Tersedia', 'hijau');
}

/** Label dan warna status penjualan. Admin melihat "Lunas", customer melihat "Selesai". */
function badge_status_jual(string $status, bool $admin = true): string
{
    $peta = [
        'menunggu_bayar' => ['Menunggu bayar', 'kuning'],
        'dibayar'        => ['Dibayar', 'biru'],
        'diproses'       => ['Diproses', 'biru'],
        'dikirim'        => ['Dikirim', 'biru'],
        'selesai'        => [$admin ? 'Lunas' : 'Selesai', 'hijau'],
        'dibatalkan'     => ['Dibatalkan', 'merah'],
    ];
    [$teks, $warna] = $peta[$status] ?? [$status, 'abu'];

    return badge($teks, $warna);
}

function label_status_jual(string $status, bool $admin = true): string
{
    $peta = [
        'menunggu_bayar' => 'Menunggu bayar',
        'dibayar'        => 'Dibayar',
        'diproses'       => 'Diproses',
        'dikirim'        => 'Dikirim',
        'selesai'        => $admin ? 'Lunas' : 'Selesai',
        'dibatalkan'     => 'Dibatalkan',
    ];

    return $peta[$status] ?? $status;
}

function badge_komplain(string $status): string
{
    $peta = ['baru' => ['Baru', 'merah'], 'diproses' => ['Diproses', 'biru'], 'selesai' => ['Selesai', 'hijau']];
    [$teks, $warna] = $peta[$status] ?? [$status, 'abu'];

    return badge($teks, $warna);
}

/** Berapa langkah dari 4 (Dibayar, Diproses, Dikirim, Selesai) yang sudah dilalui. */
function langkah_pesanan(string $status): int
{
    return ['menunggu_bayar' => 0, 'dibayar' => 1, 'diproses' => 2, 'dikirim' => 3, 'selesai' => 4][$status] ?? 0;
}

/** Batang progres 4 langkah untuk customer. */
function progres_pesanan(string $status): string
{
    if ($status === 'dibatalkan') {
        return '';
    }

    $sudah  = langkah_pesanan($status);
    $nama   = ['Dibayar', 'Diproses', 'Dikirim', 'Selesai'];
    $html   = '<ol class="langkah" aria-label="Progres pesanan">';

    foreach ($nama as $i => $n) {
        $kelas = $i < $sudah ? ' selesai' : '';
        $aktif = ($i + 1) === $sudah ? ' aria-current="step"' : '';
        $html .= '<li class="langkah-item' . $kelas . '"' . $aktif . '><span class="langkah-batang"></span>'
            . '<span class="langkah-nama">' . e($n) . '</span></li>';
    }

    return $html . '</ol>';
}

// ---------------------------------------------------------------------------
// Ikon, logo, ilustrasi
// ---------------------------------------------------------------------------

/** Ikon inline (gaya garis, mengikuti warna teks). */
function ikon(string $nama): string
{
    static $isi = [
        'laptop'   => '<path d="M20 16V7a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v9m16 0H4m16 0 1.28 2.55a1 1 0 0 1-.9 1.45H3.62a1 1 0 0 1-.9-1.45L4 16"/>',
        'servis'   => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
        'cpu'      => '<rect width="16" height="16" x="4" y="4" rx="2"/><rect width="6" height="6" x="9" y="9" rx="1"/><path d="M15 2v2M15 20v2M2 15h2M2 9h2M20 15h2M20 9h2M9 2v2M9 20v2"/>',
        'tambah'   => '<path d="M5 12h14"/><path d="M12 5v14"/>',
        'kurang'   => '<path d="M5 12h14"/>',
        'cari'     => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'galat'    => '<circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/>',
        'sukses'   => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/>',
        'info'     => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
        'awas'     => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
        'lihat'    => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
        'sembunyi' => '<path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><path d="m2 2 20 20"/>',
        'cetak'    => '<path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/><rect x="6" y="14" width="12" height="8" rx="1"/>',
        'kembali'  => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
        'tutup'    => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
        'menu'     => '<path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/>',
        'unggah'   => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/>',
        'unduh'    => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
    ];

    if (!isset($isi[$nama])) {
        return '';
    }

    return '<svg class="ikon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" '
        . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        . $isi[$nama] . '</svg>';
}

/** Logo toko: kotak biru bercentang dengan garis di bawahnya. */
function logo(): string
{
    return '<svg class="logo" viewBox="0 0 32 24" aria-hidden="true" focusable="false">'
        . '<rect x="3" y="1" width="26" height="17" rx="3.5" fill="var(--color-primer)"/>'
        . '<path d="m11 9.5 3.5 3.5 7-7" fill="none" stroke="var(--color-primer-teks)" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>'
        . '<rect x="0" y="20.5" width="32" height="3" rx="1.5" fill="var(--color-garis-kuat)"/></svg>';
}

/** Gambar laptop sederhana untuk hero dan halaman masuk. */
function ilustrasi_laptop(): string
{
    return '<svg class="ilustrasi" viewBox="0 0 240 150" aria-hidden="true" focusable="false">'
        . '<rect x="48" y="6" width="144" height="100" rx="12" fill="var(--color-permukaan)" stroke="var(--color-ilustrasi)" stroke-width="4"/>'
        . '<rect x="58" y="16" width="124" height="80" rx="6" fill="var(--color-latar)"/>'
        . '<rect x="68" y="26" width="42" height="6" rx="3" fill="var(--color-primer)"/>'
        . '<rect x="68" y="38" width="76" height="4" rx="2" fill="var(--color-garis-kuat)"/>'
        . '<rect x="68" y="46" width="58" height="4" rx="2" fill="var(--color-garis-kuat)"/>'
        . '<rect x="68" y="66" width="30" height="16" rx="4" fill="var(--color-primer)"/>'
        . '<rect x="136" y="62" width="34" height="22" rx="5" fill="var(--color-aksen)"/>'
        . '<path d="M8 116h224l-12 20a8 8 0 0 1-7 4H27a8 8 0 0 1-7-4z" fill="var(--color-ilustrasi)"/>'
        . '<rect x="98" y="116" width="44" height="5" rx="2.5" fill="var(--color-garis-kuat)"/></svg>';
}

/** Tautan WhatsApp dengan pesan awal. */
function tautan_wa(string $pesan): string
{
    return 'https://wa.me/' . NOMOR_WA . '?text=' . rawurlencode($pesan);
}

// ---------------------------------------------------------------------------
// Pesan singkat (flash) yang tampil sekali setelah redirect
// ---------------------------------------------------------------------------

function flash(string $tipe, string $pesan): void
{
    $_SESSION['flash'][] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function ambil_flash(): array
{
    $daftar = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $daftar;
}

// ---------------------------------------------------------------------------
// Perlindungan CSRF untuk semua form POST
// ---------------------------------------------------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $kirim = $_POST['csrf'] ?? '';

    return is_string($kirim) && $kirim !== ''
        && hash_equals($_SESSION['csrf'] ?? '', $kirim);
}

function adalah_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

/**
 * Dipanggil di awal blok pemrosesan POST. Jika token salah, kembali ke halaman asal.
 */
function wajib_csrf(string $kembaliKe): void
{
    if (!csrf_valid()) {
        flash('galat', 'Sesi formulir sudah kedaluwarsa. Muat ulang halaman, lalu coba lagi.');
        redirect($kembaliKe);
    }
}

// ---------------------------------------------------------------------------
// Login dan peran
// ---------------------------------------------------------------------------

function user_sekarang(): ?array
{
    return $_SESSION['user'] ?? null;
}

function beranda_peran(string $peran): string
{
    return $peran === 'admin' ? 'admin/index.php' : 'customer/index.php';
}

/** Menahan halaman khusus peran tertentu. Belum masuk: ke login. Salah peran: ke beranda perannya. */
function wajib_peran(string $peran): array
{
    $user = user_sekarang();

    if ($user === null) {
        redirect('login.php');
    }

    if ($user['peran'] !== $peran) {
        flash('info', 'Halaman itu khusus ' . ($peran === 'admin' ? 'admin' : 'customer') . '.');
        redirect(beranda_peran($user['peran']));
    }

    return $user;
}

/** Menu samping sesuai peran. Setiap item: [kunci, label, alamat]. */
function menu_untuk(string $peran): array
{
    if ($peran === 'admin') {
        return [
            ['dashboard', 'Dashboard', 'admin/index.php'],
            ['stok', 'Data Stok', 'admin/stok/'],
            ['mutasi', 'Barang Masuk/Keluar', 'admin/mutasi/'],
            ['penjualan', 'Penjualan', 'admin/penjualan/'],
            ['komplain', 'Komplain', 'admin/komplain/'],
            ['tanya', 'Tanya Jawab', 'admin/tanya/'],
            ['harian', 'Laporan Harian', 'admin/laporan/harian.php'],
            ['mingguan', 'Laporan Mingguan', 'admin/laporan/mingguan.php'],
            ['bulanan', 'Laporan Bulanan', 'admin/laporan/bulanan.php'],
        ];
    }

    return [
        ['dashboard', 'Dashboard', 'customer/index.php'],
        ['katalog', 'Katalog', 'customer/katalog.php'],
        ['pesanan', 'Pesanan', 'customer/pesanan.php'],
        ['komplain', 'Komplain', 'customer/komplain.php'],
        ['tanya', 'Tanya Jawab', 'tanya.php'],
    ];
}

// ---------------------------------------------------------------------------
// Halaman berurutan dan tautan dengan query
// ---------------------------------------------------------------------------

/** Menggabungkan parameter GET saat ini dengan perubahan. Nilai null atau kosong dibuang. */
function url_query(array $ubah = []): string
{
    $q = array_merge($_GET, $ubah);
    $q = array_filter($q, static fn($v) => $v !== null && $v !== '' && !is_array($v));

    return '?' . http_build_query($q);
}

function paginasi(int $total, int $perHalaman, $halaman): array
{
    $jumlah  = max(1, (int) ceil($total / $perHalaman));
    $halaman = min(max(1, (int) $halaman), $jumlah);

    return [
        'total'   => $total,
        'per'     => $perHalaman,
        'jumlah'  => $jumlah,
        'halaman' => $halaman,
        'offset'  => ($halaman - 1) * $perHalaman,
    ];
}

function paginasi_html(array $p, int $tampil, string $satuan = 'data'): string
{
    $html = '<div class="paginasi"><p class="paginasi-info">Menampilkan ' . angka($tampil) . ' dari '
        . angka($p['total']) . ' ' . e($satuan) . '</p><div class="paginasi-tombol">';

    if ($p['halaman'] > 1) {
        $html .= '<a class="tombol tombol-garis" href="' . e(url_query(['hal' => $p['halaman'] - 1])) . '">Sebelumnya</a>';
    } else {
        $html .= '<span class="tombol tombol-garis" aria-disabled="true">Sebelumnya</span>';
    }

    if ($p['halaman'] < $p['jumlah']) {
        $html .= '<a class="tombol tombol-garis" href="' . e(url_query(['hal' => $p['halaman'] + 1])) . '">Berikutnya</a>';
    } else {
        $html .= '<span class="tombol tombol-garis" aria-disabled="true">Berikutnya</span>';
    }

    return $html . '</div></div>';
}

// ---------------------------------------------------------------------------
// Unggah foto
// ---------------------------------------------------------------------------

/**
 * Menyimpan foto dari $_FILES[$kolom] ke folder uploads/$folder.
 * Mengembalikan path relatif (mis. "komplain/ab12.jpg") atau null jika tidak ada file.
 * Melempar UsahaGalat jika file bermasalah.
 */
function unggah_gambar(string $kolom, string $folder): ?string
{
    if (!isset($_FILES[$kolom]) || ($_FILES[$kolom]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $f = $_FILES[$kolom];

    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new UsahaGalat('Foto gagal diunggah. Coba lagi dengan file yang lebih kecil.');
    }

    if ($f['size'] > 2 * 1024 * 1024) {
        throw new UsahaGalat('Ukuran foto maksimal 2 MB.');
    }

    $info = @getimagesize($f['tmp_name']);
    $tipe = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];

    if (!$info || !isset($tipe[$info[2]])) {
        throw new UsahaGalat('Foto harus berformat JPG, PNG, atau WebP.');
    }

    if (!in_array($folder, ['laptop', 'komplain'], true)) {
        throw new InvalidArgumentException('Folder unggahan tidak dikenal.');
    }

    $dir = __DIR__ . '/../uploads/' . $folder;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new UsahaGalat('Folder uploads tidak bisa dibuat. Cek izin folder.');
    }

    $nama = bin2hex(random_bytes(12)) . '.' . $tipe[$info[2]];

    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $nama)) {
        throw new UsahaGalat('Foto tidak bisa disimpan. Cek izin folder uploads.');
    }

    return $folder . '/' . $nama;
}

function hapus_unggahan(?string $relatif): void
{
    if ($relatif !== null && preg_match('~^(laptop|komplain)/[a-f0-9]{24}\.(jpg|png|webp)$~', $relatif)) {
        @unlink(__DIR__ . '/../uploads/' . $relatif);
    }
}

function url_foto(?string $relatif): ?string
{
    return ($relatif !== null && $relatif !== '') ? url('uploads/' . $relatif) : null;
}

/** Foto laptop, atau kotak abu bergambar laptop jika belum ada foto. */
function foto_laptop(array $l, string $kelas = 'foto-laptop'): string
{
    $src = url_foto($l['foto'] ?? null);

    if ($src !== null) {
        return '<img class="' . e($kelas) . '" src="' . e($src) . '" alt="' . e($l['nama']) . '" loading="lazy">';
    }

    return '<div class="' . e($kelas) . ' foto-kosong" role="img" aria-label="Belum ada foto ' . e($l['nama']) . '">' . ikon('laptop') . '</div>';
}
