<?php
require_once __DIR__ . '/inc/fungsi.php';

// Keluar hanya lewat POST dengan token CSRF, supaya tidak bisa dipicu dari tautan atau gambar di situs lain.
if (!adalah_post() || !csrf_valid()) {
    $u = user_sekarang();
    redirect($u ? beranda_peran($u['peran']) : 'login.php');
}

$_SESSION = [];
session_regenerate_id(true);
flash('info', 'Kamu sudah keluar.');
redirect('login.php');
