# idzhaar-computer — UAS Pemrograman Web (Kelompok 13)

Sistem toko laptop: HTML, CSS, JavaScript, PHP (PDO) dan MySQL.

## Cara pasang (XAMPP)
1. Salin folder ini ke `C:\xampp\htdocs\idzhaar-computer`.
2. Nyalakan Apache dan MySQL di XAMPP.
3. Buka `http://localhost/phpmyadmin`, tab Import, pilih `database.sql`, klik Import. Database `db_idzhaar` dibuat otomatis.
4. Buka `http://localhost/idzhaar-computer/`.
5. Kalau MySQL punya kata sandi, ubah `DB_USER` dan `DB_PASS` di `config/koneksi.php`.

## Akun contoh
| Peran | Email | Kata sandi |
|---|---|---|
| Admin (pemilik toko) | admin@idzhaar.test | admin123 |
| Customer (pembeli) | budi@idzhaar.test | customer123 |

Ganti `TAMPIL_AKUN_DEMO` menjadi `false` di `config/koneksi.php` sebelum dipublikasikan.

## Yang perlu kamu isi sendiri
Semua ada di `config/koneksi.php`: alamat, jam buka, nomor WhatsApp, link Facebook, rekening, syarat garansi. Harga dan stok contoh ada di `database.sql` dan bisa diubah dari halaman Data Stok.

## Fitur dan pemetaan ke syarat tugas
- **CRUD**: Data Stok (laptop) tambah, lihat, ubah, hapus. Komplain, Tanya Jawab dan pengguna juga dikelola lewat form.
- **Transaksi (database transaction)**: pembuatan nota, pesanan online, pembatalan, dan barang masuk/keluar memakai `beginTransaction / commit / rollBack` (`inc/transaksi.php`). Stok dikunci dengan `SELECT ... FOR UPDATE`, dikurangi dengan `UPDATE ... WHERE stok >= ?`, dan harga selalu diambil dari database. Jika satu item gagal, seluruh nota dibatalkan dan stok tidak berubah.
- **Garansi**: tiap laptop punya masa garansi; salinannya disimpan di item nota supaya pesanan lama tidak berubah. Komplain hanya diterima selama garansi aktif, dicek di server.
- **Struk dan nota**: struk 80 mm setelah pesan, nota A4 untuk dicetak.
- **Laporan** harian, mingguan, bulanan (stok awal, masuk, keluar, akhir; produk terlaris; ringkasan komplain). Tombol "Ekspor PDF" membuka dialog cetak browser, pilih "Simpan sebagai PDF".
- **Tanya jawab**, tombol WhatsApp dan Facebook.
- **Keamanan**: prepared statement, token CSRF, password bcrypt, sesi diperbarui saat login, batas percobaan login, pengecekan peran, pelanggan hanya bisa melihat pesanannya sendiri, validasi unggah gambar.
- **Tampilan**: responsif (HP sampai desktop), mode gelap otomatis, ikuti desain idzhaar-computer.

## Penjelasan transaksi untuk presentasi
Saat kasir atau customer membuat pesanan, empat langkah harus berhasil bersamaan: simpan nota, simpan item, kurangi stok, catat mutasi stok. Semuanya dibungkus satu transaksi. Kalau stok tidak cukup atau terjadi error di langkah mana pun, `rollBack()` mengembalikan semuanya, jadi tidak ada nota tanpa pengurangan stok, atau stok berkurang tanpa nota.

## Hosting (opsional)
Hosting gratis PHP + MySQL (misalnya InfinityFree): unggah isi folder ke `htdocs`, buat database di panel, impor `database.sql` (hapus dua baris `CREATE DATABASE` dan `USE` bila perlu), lalu isi `config/koneksi.php` dengan data database dari panel.

## Catatan untuk laporan
Kode memakai PHP PDO, bukan mysqli. Tema warna mengikuti desain (biru); ganti satu variabel di `:root` pada `assets/css/style.css` kalau ingin kuning.
