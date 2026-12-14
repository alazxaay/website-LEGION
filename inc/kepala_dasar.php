<?php
/**
 * Isi <head> yang sama untuk halaman publik, masuk, daftar, dan nota.
 * Dipanggil di dalam <head>, setelah <title>.
 */
$versi_css = @filemtime(__DIR__ . '/../assets/css/style.css') ?: 1;
?>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="data:,">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;700&display=swap">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=<?= (int) $versi_css ?>">
    <script>document.documentElement.classList.add('js');</script>
    <script src="<?= e(url('assets/js/app.js')) ?>?v=<?= (int) $versi_css ?>" defer></script>
