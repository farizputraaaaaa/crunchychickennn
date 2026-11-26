<?php
/* Halaman untuk pengunjung yang belum login (kerangka + pemuat halaman publik). */
function simpan_kontak() {
    if (!empty($_POST['website'])) return; // honeypot anti-spam
    $n = trim($_POST['nama'] ?? ''); $e = trim($_POST['email'] ?? ''); $t = trim($_POST['telp'] ?? ''); $m = trim($_POST['pesan'] ?? '');
    if (!$n || !filter_var($e, FILTER_VALIDATE_EMAIL) || strlen($m) < 5) throw new Exception('Isi nama, email yang valid, dan pesan Anda.');
    q("INSERT INTO crm_leads(nama,email,telp,sumber,status,pesan) VALUES(?,?,?,'kontak','baru',?)", [$n, $e, $t ?: null, $m]);
}

function halaman_tamu($p) { // dipanggil index.php untuk pengunjung yang belum login
    global $CSS, $NAMA;
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        if (($_POST['t'] ?? '') !== csrf()) die('Sesi tidak valid, muat ulang halaman.');
        try { if (($_POST['a'] ?? '') == 'kontak') { simpan_kontak(); kembali('Pesan terkirim. Tim kami akan menghubungi Anda.'); } }
        catch (Throwable $e) { kembali($e->getMessage()); }
        header('Location: ?p=login'); exit;
    }
    track($p);
    $msg = $_SESSION['m'] ?? ''; unset($_SESSION['m']);
    echo '<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . h($NAMA[$p]) . ' - ' . h(cfg('nama_toko', 'Crunchy Chicken')) . '</title>' . $CSS . '<body>';
    echo '<div class="pub"><b style="font-size:19px"><a href="?p=home">' . logo_html() . '</a></b>';
    foreach (['katalog' => 'Menu', 'promo' => 'Promo', 'blog' => 'Blog', 'testimoni' => 'Testimoni', 'tentang' => 'Tentang', 'faq' => 'FAQ', 'kontak' => 'Kontak', 'lacak' => 'Lacak Pesanan'] as $k => $v) echo '<a href="?p=' . $k . '"' . ($k == $p ? ' style="text-decoration:underline"' : '') . '>' . $v . '</a>';
    echo '<span class="sp"><a href="?p=login">Masuk</a> · <a href="?p=daftar">Daftar</a></span></div><main>';
    if ($msg) echo '<div class="msg">' . h($msg) . '</div>';
    if ($p != 'home') echo '<h2>' . h($NAMA[$p]) . '</h2>';
    tampilkan_publik($p);
    echo '</main><footer class="pf">' . h(cfg('nama_toko', 'Crunchy Chicken')) . ' · ' . h(cfg('alamat')) . ' · ' . h(cfg('telepon')) . '<br>' . footer_links() . '</footer></body></html>';
}

function tampilkan_publik($p) { // muat file halaman publik lalu jalankan fungsinya
    global $HALAMAN;
    require_once __DIR__ . '/../halaman/' . $HALAMAN[$p] . '.php';
    call_user_func('halaman_' . $p);
}
