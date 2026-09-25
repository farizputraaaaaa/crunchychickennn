<?php
require 'config.php';
$n = q('UPDATE pengguna SET kata_sandi=?, status_aktif=1 WHERE email=?',
       [password_hash('Admin123!', PASSWORD_DEFAULT), 'admin@crunchychicken.id'])->rowCount();
echo $n ? 'Berhasil. Sandi admin sekarang: Admin123!' : 'Baris admin tidak ditemukan, impor SQL belum benar.';