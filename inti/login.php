<?php
/* Logout, halaman tamu (publik), serta form Masuk & Daftar. */
if ($p == 'logout') { session_destroy(); header('Location: index.php'); exit; }

// ---------- LOGIN & DAFTAR (belum masuk) ----------
if (empty($_SESSION['u']) && (!isset($_GET['p']) || in_array($p, PUBLIK))) { halaman_tamu(isset($_GET['p']) ? $p : 'home'); exit; }

if (empty($_SESSION['u'])) {
    // --- Daftar akun pelanggan baru ---
    if ($p == 'daftar') {
        $err = '';
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $nama = trim($_POST['nama'] ?? ''); $email = trim($_POST['email'] ?? ''); $sandi = $_POST['sandi'] ?? ''; $sandi2 = $_POST['sandi2'] ?? '';
            if (!$nama || !filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Isi nama dan email yang valid.';
            elseif (strlen($sandi) < 6) $err = 'Kata sandi minimal 6 karakter.';
            elseif ($sandi !== $sandi2) $err = 'Konfirmasi kata sandi tidak cocok.';
            elseif (q('SELECT id FROM pengguna WHERE email=?', [$email])->fetch()) $err = 'Email sudah terdaftar. Silakan masuk.';
            else {
                try {
                    q('INSERT INTO pengguna(nama_lengkap,email,kata_sandi,no_telp,alamat,peran) VALUES(?,?,?,?,?,"pelanggan")',
                      [$nama, $email, password_hash($sandi, PASSWORD_DEFAULT), trim($_POST['telp'] ?? '') ?: null, trim($_POST['alamat'] ?? '') ?: null]);
                    $u = q('SELECT * FROM pengguna WHERE email=?', [$email])->fetch();
                    session_regenerate_id(true); $_SESSION['u'] = $u; header('Location: index.php?p=belanja'); exit;
                } catch (PDOException $e) { $err = 'Email sudah terdaftar. Silakan masuk.'; }
            }
        }
        echo '<!doctype html><meta charset=utf-8><meta name=viewport content="width=device-width,initial-scale=1"><title>Daftar - Crunchy Chicken</title>' . $CSS .
        '<form class="login" method=post><h1 style="font-weight:800;margin:0">Daftar akun</h1><p class=mut>Buat akun pelanggan Crunchy Chicken</p>' . ($err ? '<p class=bad>' . h($err) . '</p>' : '') .
        '<label>Nama lengkap</label><input name=nama required><label>Email</label><input type=email name=email required><label>No. HP / WhatsApp (opsional)</label><input name=telp><label>Alamat (opsional)</label><input name=alamat><label>Kata sandi</label><input type=password name=sandi required minlength=6><label>Ulangi kata sandi</label><input type=password name=sandi2 required><br><br><button style="width:100%">Daftar & masuk</button></form><p style="text-align:center"><a href="?p=login">Sudah punya akun? Masuk</a></p>';
        exit;
    }
    // --- Masuk ---
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $u = q('SELECT * FROM pengguna WHERE email=? AND status_aktif=1', [trim($_POST['email'] ?? '')])->fetch();
        if ($u && password_verify($_POST['sandi'] ?? '', $u['kata_sandi'])) { session_regenerate_id(true); $_SESSION['u'] = $u; header('Location: index.php'); exit; }
        $err = 'Email atau kata sandi salah.';
    }
    echo '<!doctype html><meta charset=utf-8><meta name=viewport content="width=device-width,initial-scale=1"><title>Masuk - Crunchy Chicken</title>' . $CSS .
    '<form class="login" method=post><h1 style="font-weight:800;margin:0">Crunchy Chicken</h1><p class=mut>Masuk ke aplikasi toko dan ERP</p>' . ($err ? '<p class=bad>' . h($err) . '</p>' : '') .
    '<label>Email</label><input type=email name=email required><label>Kata sandi</label><input type=password name=sandi required><br><br><button style="width:100%">Masuk</button></form><p style="text-align:center"><a href="?p=daftar">Pelanggan baru? Daftar di sini</a></p>';
    exit;
}
