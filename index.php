<?php
/* ======================================================================
   index.php — pintu masuk aplikasi (router). Isinya sengaja tipis:
     inti/     fungsi & pengaturan bersama (menu, hak akses, helper, tampilan)
     aksi/     kode untuk tombol/form (POST): simpan, hapus, bayar, dst.
     halaman/  satu file = satu halaman (publik/, pelanggan/, admin/)
   Menambah halaman baru: buat file di halaman/, daftarkan di $HALAMAN,
   $NAMA dan $ACL pada inti/konfigurasi.php. Lihat README.txt.
   ====================================================================== */
require 'config.php';
foreach (['dasar', 'form', 'komponen', 'voucher', 'logistik', 'produk', 'pelanggan', 'tamu', 'konfigurasi', 'tampilan'] as $modul) require_once __DIR__ . "/inti/$modul.php";
$p = $_GET['p'] ?? 'dash';
require __DIR__ . '/inti/login.php'; // logout, halaman tamu, login & daftar (berhenti di sini jika belum login)

$me = $_SESSION['u'];
$DEFAULT_PAGE = ['superadmin' => 'dash', 'gudang' => 'produk', 'kasir' => 'kasir', 'pelanggan' => 'belanja'];
muat_hak_akses();
if (!in_array($p, PUBLIK) && (!isset($ACL[$p]) || !in_array($me['peran'], $ACL[$p]))) { $p = $DEFAULT_PAGE[$me['peran']] ?? 'dash'; }
$KAT = q('SELECT * FROM kategori ORDER BY urutan')->fetchAll();
$k = (int)($_GET['k'] ?? ($KAT[0]['id'] ?? 0));
$cart = &$_SESSION['c']; $cart = $cart ?? [];

// ---------- AKSI (POST) ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (($_POST['t'] ?? '') !== csrf()) die('Sesi tidak valid, muat ulang halaman.');
    if (!in_array($p, PUBLIK) && !in_array($me['peran'], $ACL[$p])) die('Tidak punya akses.');
    global $pdo;
    try {
        $a = $_POST['a'] ?? '';
        foreach ($AKSI as $modul) require_once __DIR__ . "/aksi/$modul.php";                          // aksi lama (skrip)
        foreach ($AKSI as $modul) if (function_exists("aksi_$modul")) call_user_func("aksi_$modul", $a); // aksi baru (fungsi)
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $_SESSION['m'] = $e->getMessage(); header('Location: ' . $_SERVER['REQUEST_URI']); exit; }
}

$msg = $_SESSION['m'] ?? ''; unset($_SESSION['m']);
?>
<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= h($NAMA[$p]) ?> - <?= h(cfg('nama_toko', 'Crunchy Chicken')) ?></title><?= $CSS ?>
<body>
<header><button class="burger" aria-label="Buka menu" onclick="document.body.classList.toggle('open')">☰</button><b><?= logo_html() ?></b><span style="margin-left:auto;display:flex;gap:12px;align-items:center" class="mut"><?= ikon_keranjang() ?><?= notif_badge() ?><?= menu_pengguna() ?></span></header>
<nav id="side"><h2 style="padding:0 12px">Menu</h2>
<?= menu_samping($p) ?></nav>
<main><h2><?= h($NAMA[$p]) ?></h2><?php if ($msg) echo '<div class="msg">' . h($msg) . '</div>';

// ---------- HALAMAN: satu file per halaman (lihat $HALAMAN di inti/konfigurasi.php) ----------
$fileHalaman = __DIR__ . '/halaman/' . ($HALAMAN[$p] ?? '-') . '.php';
if (isset($HALAMAN[$p]) && is_file($fileHalaman)) require_once $fileHalaman;
if (function_exists('halaman_' . $p)) call_user_func('halaman_' . $p);
?></main><?= footer_app() ?></body></html>