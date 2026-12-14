<?php
/**
 * Pengaturan aplikasi dan koneksi database (PDO).
 *
 * Ubah DB_USER dan DB_PASS sesuai MySQL kamu.
 * XAMPP bawaan: user "root" dan password kosong.
 * Di hosting: isi dengan data dari panel hosting.
 */

const DB_HOST = 'localhost';
const DB_NAME = 'db_idzhaar';
const DB_USER = 'root';
const DB_PASS = '';

// true hanya saat mengerjakan di komputer sendiri, supaya error PHP terlihat.
// Di hosting biarkan false agar pengunjung tidak melihat pesan error mentah.
const MODE_DEBUG = false;

// ---------------------------------------------------------------------------
// Data toko. Semua tulisan di landing page, nota, dan struk diambil dari sini.
// Ganti dengan data toko yang asli.
// ---------------------------------------------------------------------------
const NAMA_TOKO        = 'LEGION_laptop';
const TAGLINE_TOKO     = 'Jual laptop · Servis · Upgrade';
const ALAMAT_TOKO      = 'Jl. Contoh No. 12, Kota Anda';
const JAM_BUKA         = 'Senin sampai Sabtu, 09.00 sampai 17.00';
const NOMOR_WA         = '082285187277';   // format internasional, tanpa tanda plus
const TAMPIL_WA        = '082285187277';  // tulisan yang dilihat orang
const FACEBOOK_URL     = 'https://www.facebook.com/share/1Q3ev8GBKr/';   // ganti dengan halaman Facebook toko
const SYARAT_GARANSI   = 'Garansi berlaku untuk kerusakan hardware, di luar kerusakan akibat jatuh atau cairan. Masa garansi tertera di setiap laptop.';
const KEBIJAKAN_RETUR  = 'Barang bisa ditukar maksimal 3 hari setelah pembelian, dengan nota dan kondisi utuh.';
const REKENING_TOKO    = 'BCA 000 000 0000 a.n. LEGION_laptop';

// Laptop dengan stok sama dengan atau di bawah angka ini dianggap menipis.
const STOK_MENIPIS = 3;

// Menampilkan kotak akun contoh di halaman masuk. Matikan (false) kalau aplikasi sudah di hosting.
const TAMPIL_AKUN_DEMO = true;

// Isi manual jika alamat otomatis salah, contoh: '/idzhaar-computer'. Kosongkan untuk otomatis.
const BASE_URL_MANUAL = '';

error_reporting(E_ALL);
ini_set('display_errors', MODE_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

date_default_timezone_set('Asia/Jakarta');

/**
 * Mengembalikan satu koneksi PDO yang dipakai ulang di seluruh halaman.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+07:00'",
        ]);
    } catch (PDOException $e) {
        error_log('Koneksi database gagal: ' . $e->getMessage());
        http_response_code(500);
        echo '<!doctype html><html lang="id"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>Database belum siap</title></head>'
            . '<body style="font-family:system-ui,sans-serif;max-width:36rem;margin:3rem auto;padding:0 1rem;line-height:1.6">'
            . '<h1>Database belum bisa dihubungi</h1>'
            . '<p>Aplikasi tidak bisa terhubung ke MySQL. Pastikan MySQL sudah berjalan, '
            . 'file <code>database.sql</code> sudah diimpor, dan isi <code>config/koneksi.php</code> sudah benar.</p>'
            . '</body></html>';
        exit;
    }

    return $pdo;
}
