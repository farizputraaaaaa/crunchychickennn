<?php
/* =====================================================================
   modul.php — fitur tambahan Crunchy Chicken
   Letakkan di folder yang sama dengan index.php dan config.php.
   File ini hanya berisi fungsi (tidak mencetak apa pun saat di-require).
   ===================================================================== */
const PUBLIK = ['home', 'tentang', 'kontak', 'faq', 'syarat', 'privasi', 'testimoni', 'blog', 'promo', 'katalog', 'lacak'];
const STATUS_PESANAN = ['menunggu_pembayaran' => 'Menunggu pembayaran', 'diproses' => 'Diproses', 'dikirim' => 'Dikirim', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan', 'dikembalikan' => 'Dikembalikan'];
const HARI_RETUR = 7; // batas hari pengajuan retur sejak tanggal pesanan

// ---------------------------------------------------------------- UMUM
function cfg($k, $def = '') {
    static $c = null;
    if ($c === null) { $c = []; try { foreach (q('SELECT kunci,nilai FROM pengaturan')->fetchAll() as $r) $c[$r['kunci']] = $r['nilai']; } catch (Throwable $e) {} }
    return (($c[$k] ?? '') !== '') ? $c[$k] : $def;
}
function login_ok() { return !empty($_SESSION['u']); }
function kembali($pesan) { $_SESSION['m'] = $pesan; header('Location: ' . $_SERVER['REQUEST_URI']); exit; }
function izin($h) { global $ACL, $me; if (!in_array($me['peran'], $ACL[$h] ?? [])) throw new Exception('Anda tidak punya akses untuk aksi ini.'); }
function wajib_pelanggan() { global $me; if ($me['peran'] != 'pelanggan') throw new Exception('Khusus akun pelanggan.'); }

function muat_dinamis() { // ongkir & metode bayar dari database (fallback: nilai default di index.php)
    global $ONGKIR, $METODE_BAYAR;
    try {
        $k = q('SELECT nama,biaya FROM kurir WHERE aktif=1 ORDER BY nama')->fetchAll();
        if ($k) { $ONGKIR = []; foreach ($k as $x) $ONGKIR[$x['nama']] = (float)$x['biaya']; }
        $m = q('SELECT kode,nama FROM metode_pembayaran WHERE aktif=1 ORDER BY id')->fetchAll();
        if ($m) { $METODE_BAYAR = []; foreach ($m as $x) $METODE_BAYAR[$x['kode']] = $x['nama']; }
    } catch (Throwable $e) {}
}
function muat_hak_akses() { // override $ACL dari tabel hak_akses
    global $ACL;
    try {
        foreach (q('SELECT peran,halaman,boleh FROM hak_akses')->fetchAll() as $r) {
            if (!isset($ACL[$r['halaman']]) || $r['peran'] == 'superadmin' || $r['halaman'] == 'pengguna') continue;
            $has = in_array($r['peran'], $ACL[$r['halaman']]);
            if ($r['boleh'] && !$has) $ACL[$r['halaman']][] = $r['peran'];
            if (!$r['boleh'] && $has) $ACL[$r['halaman']] = array_values(array_diff($ACL[$r['halaman']], [$r['peran']]));
        }
    } catch (Throwable $e) {}
}
function css_tambahan() {
    $fav = cfg('favicon');
    return ($fav ? '<link rel="icon" href="' . h($fav) . '">' : '') . '<style>
textarea{font:inherit;padding:9px;border:1px solid var(--line);border-radius:8px;background:var(--card);color:var(--ink);width:100%}
#side{overflow-y:auto}
.pub{background:var(--acc);color:#fff;padding:10px 20px;display:flex;flex-wrap:wrap;align-items:center;gap:6px 16px}
.pub a{text-decoration:none;font-weight:600}.pub .sp{margin-left:auto}
.hero{background:linear-gradient(135deg,var(--acc),var(--gold));color:#fff;border-radius:14px;padding:34px 22px;margin-bottom:18px}
.hero h1{margin:0 0 6px;font-size:32px;font-weight:800}
table.t{width:100%;border-collapse:collapse}table.t td,table.t th{padding:7px 6px;border-bottom:1px solid var(--line);text-align:left;font-size:14px;vertical-align:top}
.wrap{overflow-x:auto}.bar{height:10px;background:var(--gold);border-radius:6px;min-width:2px}
.badge{display:inline-block;padding:2px 9px;border-radius:99px;font-size:12px;font-weight:700;background:var(--line);color:var(--ink)}
.star{color:var(--gold)}iframe.peta{width:100%;height:280px;border:0;border-radius:12px}
footer.pf{text-align:center;padding:24px;color:var(--mut);font-size:13px}
.fr{display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin-top:8px}.fr input,.fr select{width:auto;flex:1;min-width:110px}
.um{position:relative}.um summary{list-style:none;cursor:pointer;color:#fff;font-weight:600;padding:4px 8px;border-radius:8px;max-width:190px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.um summary::-webkit-details-marker{display:none}.um summary:hover,.um[open] summary{background:#ffffff26}
.umm{position:absolute;right:0;top:calc(100% + 6px);min-width:170px;background:var(--card);color:var(--ink);border:1px solid var(--line);border-radius:10px;box-shadow:0 8px 24px #0003;overflow:hidden;z-index:20}
.umm a{display:block;padding:11px 14px;text-decoration:none;color:var(--ink)}.umm a:hover{background:var(--gold)}
footer.pf a{display:inline-block;margin:2px 8px}
</style>';
}
function logo_html() { $l = cfg('logo'); return ($l ? '<img src="' . h($l) . '" alt="" style="height:26px;vertical-align:middle;margin-right:6px">' : '') . h(cfg('nama_toko', 'Crunchy Chicken')); }
function notif_badge() {
    global $me; if (($me['peran'] ?? '') != 'pelanggan') return '';
    try { $n = (int)q('SELECT COUNT(*) FROM notifikasi WHERE pengguna_id=? AND dibaca=0', [$me['id']])->fetchColumn(); } catch (Throwable $e) { return ''; }
    return $n ? '<a href="?p=akun#notif" style="color:#fff;text-decoration:none">🔔 ' . $n . '</a>' : '';
}
function track($p) { // catat kunjungan halaman (untuk Analitik)
    if (($_SERVER['REQUEST_METHOD'] ?? '') != 'GET') return;
    try { q('INSERT INTO kunjungan(halaman,ip_hash,pengguna_id) VALUES(?,?,?)', [substr($p, 0, 30), substr(sha1(($_SERVER['REMOTE_ADDR'] ?? '') . date('Y-m-d')), 0, 16), $_SESSION['u']['id'] ?? null]); } catch (Throwable $e) {}
}
function notif($uid, $judul, $isi = '') {
    if (!$uid) return;
    try {
        $u = q('SELECT notif_pesanan FROM pengguna WHERE id=?', [$uid])->fetch();
        if ($u && !$u['notif_pesanan']) return;
        q('INSERT INTO notifikasi(pengguna_id,judul,isi) VALUES(?,?,?)', [$uid, $judul, $isi]);
    } catch (Throwable $e) {}
}

// ---------------------------------------------------------------- HELPER FORM / TABEL
function m_in($n, $l, $v = '', $t = 'text', $x = '') { return '<label>' . $l . '</label><input type=' . $t . ' name=' . $n . ' value="' . h((string)$v) . '" ' . $x . '>'; }
function m_ta($n, $l, $v = '', $r = 4) { return '<label>' . $l . '</label><textarea name=' . $n . ' rows=' . $r . '>' . h((string)$v) . '</textarea>'; }
function m_sel($n, $l, $opts, $cur = '') {
    $s = ($l !== '' ? '<label>' . $l . '</label>' : '') . '<select name=' . $n . '>';
    foreach ($opts as $k => $v) $s .= '<option value="' . h((string)$k) . '"' . ((string)$k === (string)$cur ? ' selected' : '') . '>' . h((string)$v) . '</option>';
    return $s . '</select>';
}
function m_cek($n, $l, $on) { return '<label class="radiorow"><input type=checkbox name=' . $n . ' value=1' . ($on ? ' checked' : '') . '> ' . $l . '</label>'; }
function m_hid($a, $x = []) { $s = T() . '<input type=hidden name=a value=' . $a . '>'; foreach ($x as $k => $v) $s .= '<input type=hidden name=' . $k . ' value="' . h((string)$v) . '">'; return $s; }
function m_hapus($a, $id, $msg = 'Hapus data ini?', $x = []) { return '<form class="i" method=post onsubmit="return confirm(\'' . $msg . '\')">' . m_hid($a, ['id' => $id] + $x) . '<button class="gh bad">Hapus</button></form>'; }
function m_badge($t, $c = '') { return '<span class="badge ' . $c . '">' . h((string)$t) . '</span>'; }
function m_tabel($head, $rows) {
    $s = '<div class="wrap"><table class="t"><tr>'; foreach ($head as $x) $s .= '<th>' . $x . '</th>'; $s .= '</tr>';
    foreach ($rows as $r) { $s .= '<tr>'; foreach ($r as $c) $s .= '<td>' . $c . '</td>'; $s .= '</tr>'; }
    return $s . '</table></div>';
}
function m_tab($p, $items, $cur) { $s = '<div class="chips">'; foreach ($items as $k => $v) $s .= '<a class="chip' . ($k == $cur ? ' on' : '') . '" href="?p=' . $p . '&tab=' . $k . '">' . $v . '</a>'; return $s . '</div>'; }
function m_bar($v, $max) { return '<div class="bar" style="width:' . ($max > 0 ? max(1, round($v / $max * 100)) : 1) . '%"></div>'; }
function warna_status($s) { return in_array($s, ['selesai', 'lunas', 'terkirim', 'disetujui', 'tampil']) ? 'ok' : (in_array($s, ['dibatalkan', 'dikembalikan', 'ditolak', 'gagal', 'belum_bayar']) ? 'bad' : ''); }
function simpan_aset($file, $nama) {
    if (empty($file['name']) || !is_uploaded_file($file['tmp_name'])) return null;
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'ico']) || $file['size'] > 1024 * 1024) throw new Exception('Logo/favicon harus jpg/png/webp/ico, maksimal 1MB.');
    $dir = __DIR__ . '/img/web'; if (!is_dir($dir)) mkdir($dir, 0755, true);
    $fn = $nama . '-' . substr(uniqid(), -6) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], "$dir/$fn")) throw new Exception('Gagal menyimpan file.');
    return "img/web/$fn";
}

// ---------------------------------------------------------------- LOGISTIK / INVENTARIS / KEUANGAN
function buat_pengiriman($o) {
    if (($o['metode_pengiriman'] ?? '') != 'delivery') return;
    q('INSERT INTO pengiriman(pesanan_id,kurir,biaya,alamat,status) VALUES(?,?,?,?,"disiapkan")', [$o['id'], $o['kurir'], $o['ongkir'], $o['alamat_pengiriman']]);
}
function balik_penjualan($o) { // dipakai saat batal / retur: kembalikan stok & balik jurnal (jika sudah tercatat)
    global $me;
    $reserved = in_array($o['status_pesanan'], ['diproses', 'dikirim', 'selesai']);
    $lunas = $o['status_pembayaran'] == 'lunas'; $hpp = 0;
    foreach (q('SELECT * FROM detail_pesanan WHERE pesanan_id=?', [$o['id']])->fetchAll() as $it) {
        $hpp += $it['hpp_satuan'] * $it['kuantitas'];
        if (!$reserved) continue;
        $r = q('SELECT stok FROM produk WHERE id=? FOR UPDATE', [$it['produk_id']])->fetch(); if (!$r) continue;
        q('UPDATE produk SET stok=stok+? WHERE id=?', [$it['kuantitas'], $it['produk_id']]);
        q("INSERT INTO mutasi_stok(produk_id,jenis_mutasi,jumlah,stok_sebelum,stok_sesudah,keterangan,nomor_referensi,pengguna_id) VALUES(?,'masuk_restock',?,?,?,?,?,?)",
          [$it['produk_id'], $it['kuantitas'], $r['stok'], $r['stok'] + $it['kuantitas'], 'Stok kembali (batal/retur)', $o['no_pesanan'], $me['id']]);
    }
    if ($lunas) {
        $no = 'JRN-R' . $o['no_pesanan'];
        jurnal($no, '401', $o['total_bayar'], 0, 'Pembatalan/retur ' . $o['no_pesanan'], $o['no_pesanan']); jurnal($no, '102', 0, $o['total_bayar'], 'Pembatalan/retur ' . $o['no_pesanan'], $o['no_pesanan']);
        jurnal($no . '-H', '103', $hpp, 0, 'Balik HPP ' . $o['no_pesanan'], $o['no_pesanan']); jurnal($no . '-H', '501', 0, $hpp, 'Balik HPP ' . $o['no_pesanan'], $o['no_pesanan']);
    }
}
function ubah_status_pesanan($oid, $baru) {
    global $pdo;
    if (!isset(STATUS_PESANAN[$baru]) || $baru == 'menunggu_pembayaran') throw new Exception('Status tidak valid.');
    $pdo->beginTransaction();
    $o = q('SELECT * FROM pesanan WHERE id=? FOR UPDATE', [$oid])->fetch();
    if (!$o) throw new Exception('Pesanan tidak ditemukan.');
    $lama = $o['status_pesanan'];
    if ($lama == $baru) { $pdo->commit(); return; }
    if (in_array($lama, ['dibatalkan', 'dikembalikan'])) throw new Exception('Pesanan yang sudah dibatalkan/dikembalikan tidak dapat diubah.');
    if (in_array($baru, ['dibatalkan', 'dikembalikan'])) balik_penjualan($o);
    elseif ($lama == 'menunggu_pembayaran') throw new Exception('Pesanan belum dibayar/dikonfirmasi, hanya bisa dibatalkan.');
    q('UPDATE pesanan SET status_pesanan=? WHERE id=?', [$baru, $oid]);
    if ($baru == 'dikirim') q("UPDATE pengiriman SET status='dikirim', tgl_kirim=COALESCE(tgl_kirim,NOW()) WHERE pesanan_id=?", [$oid]);
    if ($baru == 'selesai') q("UPDATE pengiriman SET status='terkirim', tgl_terima=NOW() WHERE pesanan_id=?", [$oid]);
    if (in_array($baru, ['dibatalkan', 'dikembalikan'])) q("UPDATE pengiriman SET status='dibatalkan' WHERE pesanan_id=? AND status<>'terkirim'", [$oid]);
    $pdo->commit();
    notif($o['pengguna_id'], 'Pesanan ' . $o['no_pesanan'] . ': ' . strtolower(STATUS_PESANAN[$baru]));
}

// ---------------------------------------------------------------- MENU / HEADER / FOOTER
function menu_samping($p) { // isi menu burger: pelanggan hanya 6 menu utama, staf sesuai hak akses
    global $NAMA, $ACL, $me;
    $pel = $me['peran'] == 'pelanggan';
    $s = '';
    foreach ($pel ? ['belanja', 'keranjang', 'riwayat', 'wishlist', 'promo', 'lacak'] : array_keys($NAMA) as $c)
        if (isset($ACL[$c]) && in_array($me['peran'], $ACL[$c])) $s .= '<a class="' . ($c == $p ? 'on' : '') . '" href="?p=' . $c . '">' . h($NAMA[$c]) . '</a>';
    return $s . ($pel ? '' : '<a href="?p=logout" style="margin-top:auto">Keluar</a>');
}
function menu_pengguna() { // nama di header: pelanggan = dropdown (Akun Saya, Keluar)
    global $me;
    if ($me['peran'] != 'pelanggan') return '<span style="color:#fff">' . h($me['nama_lengkap']) . ' (' . h($me['peran']) . ')</span>';
    return '<details class="um"><summary>👤 ' . h($me['nama_lengkap']) . ' ▾</summary><div class="umm"><a href="?p=akun">⚙ Akun Saya</a><a href="?p=logout">⎋ Keluar</a></div></details>';
}
function footer_links() {
    $s = '';
    foreach (['faq' => 'FAQ', 'blog' => 'Blog & Berita', 'testimoni' => 'Testimoni', 'tentang' => 'Tentang Kami', 'kontak' => 'Kontak Kami', 'syarat' => 'Syarat & Ketentuan', 'privasi' => 'Kebijakan Privasi'] as $k => $v) $s .= '<a href="?p=' . $k . '">' . h($v) . '</a>';
    return $s;
}
function footer_app() { // footer halaman pelanggan + skrip penutup dropdown
    global $me;
    $js = '<script>document.addEventListener("click",function(e){document.querySelectorAll("details.um[open]").forEach(function(d){if(!d.contains(e.target))d.removeAttribute("open")})})</script>';
    if (($me['peran'] ?? '') != 'pelanggan') return $js;
    return '<footer class="pf"><div style="margin-bottom:6px">' . footer_links() . '</div>' . h(cfg('nama_toko', 'Crunchy Chicken')) . ' · ' . h(cfg('alamat')) . ' · ' . h(cfg('telepon')) . '</footer>' . $js;
}

// ---------------------------------------------------------------- HALAMAN PUBLIK
function vk($logis) { // nama kolom sebenarnya di tabel voucher: jenis, nilai, min, maks, sampai, aktif (null jika tidak ada)
    static $m = null;
    if ($m === null) {
        $m = []; $c = [];
        try { $c = q('SHOW COLUMNS FROM voucher')->fetchAll(PDO::FETCH_COLUMN); } catch (Throwable $e) {}
        $pola = ['jenis' => '/^(jenis|tipe)/i', 'nilai' => '/^(nilai|potongan|besar)/i', 'min' => '/^min\w*(belanja|beli|order|transaksi|pembelian|pesan)/i',
                 'maks' => '/^(maks|max)\w*(diskon|potongan)/i', 'sampai' => '/(sampai|hingga|akhir|kadaluarsa|expired?)/i', 'aktif' => '/^(aktif|status)/i'];
        $persis = ['jenis' => 'jenis', 'nilai' => 'nilai', 'min' => 'min_belanja', 'maks' => 'maks_diskon', 'sampai' => 'berlaku_sampai', 'aktif' => 'aktif'];
        foreach ($pola as $k => $re) {
            $m[$k] = in_array($persis[$k], $c) ? $persis[$k] : null;
            if (!$m[$k]) foreach ($c as $x) if (preg_match($re, $x)) { $m[$k] = $x; break; }
        }
    }
    return $m[$logis] ?? null;
}
function vv($v, $logis, $def = null) { $c = vk($logis); return ($c && is_array($v) && array_key_exists($c, $v)) ? $v[$c] : $def; }
function kol_jenis_voucher() { return vk('jenis'); }
function voucher_persen($v) { return in_array(strtolower((string)vv($v, 'jenis', '')), ['persen', 'percent', 'percentage', 'persentase', '%']); }
function sql_voucher_aktif() { $a = vk('aktif'); $s = vk('sampai'); $w = '1=1'; if ($a) $w .= " AND `$a`=1"; if ($s) $w .= " AND (`$s` IS NULL OR `$s`>=CURDATE())"; return $w; }
function ket_voucher($v) {
    $nilai = vv($v, 'nilai', 0); $maks = vv($v, 'maks'); $min = (float)vv($v, 'min', 0); $sd = vv($v, 'sampai');
    $d = voucher_persen($v) ? 'Diskon ' . (float)$nilai . '%' . ($maks !== null ? ' (maks ' . rp($maks) . ')' : '') : 'Potongan ' . rp($nilai);
    return $d . ($min > 0 ? ' · min. belanja ' . rp($min) : '') . ($sd ? ' · s/d ' . date('d/m/Y', strtotime($sd)) : '');
}
function tile_produk($r) {
    $img = gambar_produk($r); $in = login_ok();
    return '<div class="pcard" style="cursor:default">' . ($img ? '<img src="' . h($img) . '" class="pimg" alt="">' : '<div class="pimg-ph">🍗</div>') .
        '<b style="font-size:14px">' . h($r['nama_produk']) . '</b><p class="pdesc">' . ($r['deskripsi'] ? h($r['deskripsi']) : '&nbsp;') . '</p><div class="pfoot"><b>' . rp($r['harga_jual']) . '</b><a class="btn" style="padding:5px 12px" href="' . ($in ? '?p=belanja&k=' . (int)$r['kategori_id'] : '?p=login') . '">' . ($in ? 'Pesan' : 'Masuk untuk pesan') . '</a></div></div>';
}
function kartu_testimoni($x) { return '<div class="card"><div class="row"><b>' . h($x['nama_lengkap']) . '</b><span class="star">' . str_repeat('★', (int)$x['rating']) . str_repeat('☆', 5 - (int)$x['rating']) . '</span></div><p style="margin:6px 0 0">' . nl2br(h($x['isi'])) . '</p></div>'; }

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
    isi_publik($p);
    echo '</main><footer class="pf">' . h(cfg('nama_toko', 'Crunchy Chicken')) . ' · ' . h(cfg('alamat')) . ' · ' . h(cfg('telepon')) . '<br>' . footer_links() . '</footer></body></html>';
}
function isi_publik($p) {
    switch ($p) {
        case 'home': p_home(); break; case 'katalog': p_katalog(); break; case 'tentang': p_tentang(); break; case 'kontak': p_kontak(); break;
        case 'faq': p_faq(); break; case 'syarat': p_teks('syarat'); break; case 'privasi': p_teks('privasi'); break;
        case 'testimoni': p_testimoni(); break; case 'blog': p_blog(); break; case 'promo': p_promo(); break; case 'lacak': p_lacak(); break;
    }
}
function p_home() {
    $in = login_ok();
    echo '<div class="hero"><h1>' . h(cfg('nama_toko', 'Crunchy Chicken')) . '</h1><p style="margin:0 0 14px;font-size:17px">' . h(cfg('tagline', 'Ayam crispy garing di luar, juicy di dalam.')) . '</p><a class="btn" style="background:#fff;color:var(--acc)" href="' . ($in ? '?p=belanja' : '?p=katalog') . '">Lihat menu</a>' . ($in ? '' : ' <a class="btn gh" style="color:#fff;border-color:#fff" href="?p=daftar">Daftar gratis</a>') . '</div>';
    $v = q('SELECT * FROM voucher WHERE ' . sql_voucher_aktif() . ' ORDER BY id DESC LIMIT 3')->fetchAll();
    if ($v) { echo '<h2>Promo untukmu</h2>'; foreach ($v as $x) echo '<div class="card row"><b>' . h($x['kode']) . '</b><span class="mut">' . h(ket_voucher($x)) . '</span></div>'; echo '<p><a href="?p=promo">Lihat semua promo →</a></p>'; }
    $l = q("SELECT pr.*, COALESCE(s.n,0) n FROM produk pr LEFT JOIN (SELECT d.produk_id, SUM(d.kuantitas) n FROM detail_pesanan d JOIN pesanan p ON p.id=d.pesanan_id WHERE p.status_pembayaran='lunas' GROUP BY d.produk_id) s ON s.produk_id=pr.id WHERE pr.status='aktif' ORDER BY n DESC, pr.id DESC LIMIT 6")->fetchAll();
    echo '<h2>Menu favorit</h2><div class="grid" style="margin-bottom:10px">'; foreach ($l as $r) echo tile_produk($r); echo '</div><p><a href="?p=katalog">Lihat semua menu →</a></p>';
    $t = q("SELECT t.*, u.nama_lengkap FROM testimoni t JOIN pengguna u ON u.id=t.pengguna_id WHERE t.status='tampil' ORDER BY t.id DESC LIMIT 3")->fetchAll();
    if ($t) { echo '<h2>Kata pelanggan</h2>'; foreach ($t as $x) echo kartu_testimoni($x); echo '<p><a href="?p=testimoni">Lihat semua testimoni →</a></p>'; }
}
function p_katalog() {
    $KAT = q('SELECT * FROM kategori ORDER BY urutan')->fetchAll(); $k = (int)($_GET['k'] ?? 0); $cari = trim($_GET['cari'] ?? '');
    echo '<form method=get style="display:flex;gap:6px;margin-bottom:10px"><input type=hidden name=p value=katalog><input name=cari value="' . h($cari) . '" placeholder="Cari menu..."><button>Cari</button></form>';
    echo '<div class="chips"><a class="chip' . (!$k ? ' on' : '') . '" href="?p=katalog">Semua</a>';
    foreach ($KAT as $c) echo '<a class="chip' . ($c['id'] == $k ? ' on' : '') . '" href="?p=katalog&k=' . $c['id'] . '">' . h($c['nama_kategori']) . '</a>';
    echo '</div>';
    $sql = "SELECT * FROM produk WHERE status='aktif'"; $par = [];
    if ($k) { $sql .= ' AND kategori_id=?'; $par[] = $k; }
    if ($cari !== '') { $sql .= ' AND nama_produk LIKE ?'; $par[] = '%' . $cari . '%'; }
    $l = q($sql . ' ORDER BY nama_produk', $par)->fetchAll();
    if (!$l) echo '<p class="mut">Menu tidak ditemukan.</p>';
    echo '<div class="grid">'; foreach ($l as $r) echo tile_produk($r); echo '</div>';
}
function p_tentang() {
    echo '<div class="card"><p style="line-height:1.6;margin:0">' . nl2br(h(cfg('tentang', 'Kami adalah toko ayam crispy yang berkomitmen menyajikan menu segar, renyah, dan terjangkau.'))) . '</p></div>';
    echo '<div class="g"><div class="card"><b>Visi</b><p class="mut" style="font-size:15px;line-height:1.5">' . nl2br(h(cfg('visi', 'Menjadi pilihan utama ayam crispy berkualitas di kota kami.'))) . '</p></div>';
    echo '<div class="card"><b>Misi</b><p class="mut" style="font-size:15px;line-height:1.5">' . nl2br(h(cfg('misi', "Menggunakan bahan segar setiap hari.\nMelayani dengan cepat dan ramah.\nMenjaga harga tetap terjangkau."))) . '</p></div></div>';
}
function p_kontak() {
    $al = cfg('alamat', 'Alamat belum diatur'); $u = $_SESSION['u'] ?? [];
    echo '<div class="g"><div><div class="card"><b>Alamat</b><p class="mut" style="margin:4px 0 10px">' . nl2br(h($al)) . '</p><b>Telepon / WhatsApp</b><p class="mut" style="margin:4px 0 10px">' . h(cfg('telepon', '-')) . '</p><b>Email</b><p class="mut" style="margin:4px 0 10px">' . h(cfg('email', '-')) . '</p><b>Jam buka</b><p class="mut" style="margin:4px 0 0">' . h(cfg('jam_buka', '-')) . '</p></div>';
    $peta = cfg('peta_embed'); $src = strpos($peta, 'https://www.google.com/maps/embed') === 0 ? $peta : 'https://maps.google.com/maps?q=' . rawurlencode($al) . '&output=embed';
    echo '<iframe class="peta" loading="lazy" src="' . h($src) . '"></iframe></div>';
    echo '<div class="card"><b>Kirim pesan</b><form method=post>' . m_hid('kontak') . '<div style="display:none"><input name=website tabindex=-1 autocomplete=off></div>' . m_in('nama', 'Nama', $u['nama_lengkap'] ?? '', 'text', 'required') . m_in('email', 'Email', $u['email'] ?? '', 'email', 'required') . m_in('telp', 'No. telepon (opsional)', $u['no_telp'] ?? '') . m_ta('pesan', 'Pesan', '', 5) . '<br><button>Kirim pesan</button></form></div></div>';
}
function p_faq() {
    $l = q('SELECT * FROM faq WHERE aktif=1 ORDER BY urut,id')->fetchAll();
    if (!$l) echo '<p class="mut">Belum ada FAQ.</p>';
    foreach ($l as $x) echo '<details class="card"><summary><b>' . h($x['pertanyaan']) . '</b></summary><p style="margin:8px 0 0;line-height:1.5">' . nl2br(h($x['jawaban'])) . '</p></details>';
}
function p_teks($k) {
    $def = ['syarat' => "1. Dengan menggunakan situs ini Anda menyetujui syarat dan ketentuan yang berlaku.\n2. Harga dan ketersediaan menu dapat berubah sewaktu-waktu.\n3. Pesanan yang sudah dibayar diproses sesuai antrean; pembatalan mengikuti kebijakan toko.\n4. Pengembalian/penukaran dapat diajukan maksimal " . HARI_RETUR . " hari setelah pesanan.\n5. Kami berhak menolak pesanan yang mencurigakan.",
            'privasi' => "1. Kami mengumpulkan data yang Anda berikan (nama, email, telepon, alamat) untuk memproses pesanan.\n2. Data tidak dijual ke pihak ketiga; hanya dibagikan ke kurir sebatas keperluan pengantaran.\n3. Kata sandi disimpan dalam bentuk terenkripsi (hash).\n4. Anda dapat mengubah data profil kapan saja di halaman Akun, atau meminta penghapusan akun lewat halaman Kontak."];
    echo '<div class="card"><p style="line-height:1.7;margin:0">' . nl2br(h(cfg($k, $def[$k]))) . '</p></div>';
}
function p_testimoni() {
    foreach (q("SELECT t.*, u.nama_lengkap FROM testimoni t JOIN pengguna u ON u.id=t.pengguna_id WHERE t.status='tampil' ORDER BY t.id DESC LIMIT 50")->fetchAll() as $x) echo kartu_testimoni($x);
    if (!login_ok()) { echo '<p class="mut"><a href="?p=login">Masuk</a> untuk menulis testimoni setelah Anda memesan.</p>'; return; }
    $me = $_SESSION['u'];
    if ($me['peran'] != 'pelanggan') return;
    if (!q("SELECT COUNT(*) FROM pesanan WHERE pengguna_id=? AND status_pembayaran='lunas'", [$me['id']])->fetchColumn()) { echo '<p class="mut">Testimoni bisa ditulis setelah Anda menyelesaikan satu pesanan.</p>'; return; }
    echo '<div class="card"><b>Tulis testimoni</b><form method=post>' . m_hid('testi_kirim') . m_sel('rating', 'Rating', [5 => '★★★★★', 4 => '★★★★', 3 => '★★★', 2 => '★★', 1 => '★'], 5) . m_ta('isi', 'Pengalaman Anda', '', 4) . '<p class="mut">Testimoni tampil setelah disetujui admin.</p><button>Kirim</button></form></div>';
}
function p_blog() {
    $id = (int)($_GET['id'] ?? 0);
    if ($id && ($b = q('SELECT * FROM blog WHERE id=? AND publish=1', [$id])->fetch())) {
        echo '<div class="card"><h2>' . h($b['judul']) . '</h2><div class="mut">' . date('d/m/Y', strtotime($b['dibuat'])) . '</div><p style="line-height:1.7">' . nl2br(h($b['isi'])) . '</p></div><p><a href="?p=blog">← Semua artikel</a></p>'; return;
    }
    $l = q('SELECT * FROM blog WHERE publish=1 ORDER BY id DESC LIMIT 30')->fetchAll();
    if (!$l) echo '<p class="mut">Belum ada artikel.</p>';
    foreach ($l as $b) echo '<a class="card" style="display:block;text-decoration:none" href="?p=blog&id=' . $b['id'] . '"><b>' . h($b['judul']) . '</b><div class="mut">' . date('d/m/Y', strtotime($b['dibuat'])) . '</div><p style="margin:6px 0 0">' . h($b['ringkasan'] ?: mb_strimwidth($b['isi'], 0, 140, '…')) . '</p></a>';
}
function p_promo() {
    $v = q('SELECT * FROM voucher WHERE ' . sql_voucher_aktif() . ' ORDER BY id DESC')->fetchAll();
    if (!$v) echo '<p class="mut">Belum ada promo yang berlaku saat ini.</p>';
    foreach ($v as $x) echo '<div class="card row"><div><b style="font-size:18px;letter-spacing:1px">' . h($x['kode']) . '</b><div class="mut">' . h(ket_voucher($x)) . '</div></div><span class="mut">Masukkan kode di keranjang</span></div>';
}
function timeline($o) {
    if (in_array($o['status_pesanan'], ['dibatalkan', 'dikembalikan'])) return '<p class="bad"><b>' . STATUS_PESANAN[$o['status_pesanan']] . '</b></p>';
    $d = $o['metode_pengiriman'] == 'delivery';
    $st = $d ? ['menunggu_pembayaran' => 'Menunggu pembayaran', 'diproses' => 'Pesanan diproses', 'dikirim' => 'Dalam pengiriman', 'selesai' => 'Pesanan diterima'] : ['menunggu_pembayaran' => 'Menunggu pembayaran', 'diproses' => 'Disiapkan / siap diambil', 'selesai' => 'Sudah diambil'];
    $i = array_search($o['status_pesanan'], array_keys($st)); $n = 0; $s = '';
    foreach ($st as $lbl) { $s .= '<div class="row" style="justify-content:flex-start;margin:6px 0"><span style="font-size:18px">' . ($n <= $i ? '✅' : '⚪') . '</span><span class="' . ($n == $i ? '' : 'mut') . '">' . $lbl . '</span></div>'; $n++; }
    return $s;
}
function p_lacak() {
    $no = trim($_GET['no'] ?? ''); $em = trim($_GET['email'] ?? ($_SESSION['u']['email'] ?? ''));
    echo '<div class="card"><form method=get><input type=hidden name=p value=lacak>' . m_in('no', 'Nomor pesanan', $no, 'text', 'placeholder="ORD-20260101-001" required') . m_in('email', 'Email akun pemesan', $em, 'email', 'required') . '<br><button>Lacak</button></form></div>';
    if (!$no || !$em) return;
    $o = q('SELECT p.* FROM pesanan p JOIN pengguna u ON u.id=p.pengguna_id WHERE p.no_pesanan=? AND LOWER(u.email)=LOWER(?)', [$no, $em])->fetch();
    if (!$o) { echo '<p class="bad">Pesanan tidak ditemukan. Periksa nomor pesanan dan email.</p>'; return; }
    echo '<div class="card"><div class="row"><b>' . h($o['no_pesanan']) . '</b><span class="mut">' . date('d/m/Y H:i', strtotime($o['tanggal_pesanan'])) . '</span></div>' . timeline($o);
    $g = q('SELECT * FROM pengiriman WHERE pesanan_id=? ORDER BY id DESC LIMIT 1', [$o['id']])->fetch();
    if ($g) echo '<hr><div class="mut">Kurir: ' . h($g['kurir']) . ' · Resi: ' . h($g['no_resi'] ?: '-') . ' · Status: ' . h(ucfirst($g['status'])) . '<br>Alamat: ' . h($g['alamat']) . ($g['catatan'] ? '<br>Catatan: ' . h($g['catatan']) : '') . '</div>';
    elseif ($o['metode_pengiriman'] != 'delivery') echo '<hr><div class="mut">Ambil sendiri di toko.</div>';
    echo '<hr><div class="row"><b>Total</b><b>' . rp($o['total_bayar']) . '</b></div></div>';
}

// ---------------------------------------------------------------- HALAMAN PELANGGAN (login)
function wishlist_ids($uid) { try { return array_map('intval', q('SELECT produk_id FROM wishlist WHERE pengguna_id=?', [$uid])->fetchAll(PDO::FETCH_COLUMN)); } catch (Throwable $e) { return []; } }
function alamat_dropdown($uid) {
    try { $a = q('SELECT * FROM alamat_pengiriman WHERE pengguna_id=? ORDER BY utama DESC,id', [$uid])->fetchAll(); } catch (Throwable $e) { return ''; }
    if (!$a) return '';
    $s = '<label>Alamat tersimpan</label><select onchange="document.querySelector(\'input[name=alamat]\').value=this.value"><option value="">— pilih alamat tersimpan —</option>';
    foreach ($a as $x) $s .= '<option value="' . h($x['alamat']) . '">' . h($x['label']) . ' — ' . h(mb_strimwidth($x['alamat'], 0, 40, '…')) . '</option>';
    return $s . '</select>';
}
function ringkas_pesanan($o) {
    $s = '<div class="card"><div class="row"><b>' . h($o['no_pesanan']) . '</b><span class="mut">' . date('d/m/Y H:i', strtotime($o['tanggal_pesanan'])) . '</span></div>';
    foreach (q('SELECT * FROM detail_pesanan WHERE pesanan_id=?', [$o['id']])->fetchAll() as $x) $s .= '<div class="row" style="margin-top:6px"><span>' . $x['kuantitas'] . 'x ' . h($x['nama_produk']) . '</span><span>' . rp($x['subtotal']) . '</span></div>';
    if ($o['diskon'] > 0) $s .= '<div class="row mut"><span>Voucher ' . h($o['voucher_kode']) . '</span><span>-' . rp($o['diskon']) . '</span></div>';
    if ($o['ongkir'] > 0) $s .= '<div class="row mut"><span>Ongkos kirim (' . h($o['kurir']) . ')</span><span>' . rp($o['ongkir']) . '</span></div>';
    return $s . '<hr><div class="row"><b>Total bayar</b><b class="big">' . rp($o['total_bayar']) . '</b></div></div>';
}
function checkout_cod($o) {
    echo ringkas_pesanan($o) . '<div class="card" style="text-align:center">';
    if ($o['status_pesanan'] == 'menunggu_pembayaran')
        echo '<p><b>Bayar di tempat (COD)</b></p><p class="mut">Siapkan uang tunai ' . rp($o['total_bayar']) . ' saat kurir tiba di ' . h($o['alamat_pengiriman']) . '. Tekan tombol di bawah untuk mengonfirmasi pesanan.</p><form method=post>' . m_hid('konfirmasi_cod', ['id' => $o['id']]) . '<button style="width:100%">Konfirmasi Pesanan COD</button></form>';
    elseif ($o['status_pesanan'] == 'dibatalkan') echo '<p class="bad"><b>Pesanan dibatalkan.</b></p>';
    else echo '<div style="font-size:42px">✅</div><p><b>Pesanan COD dikonfirmasi</b></p><p class="mut">Siapkan uang tunai ' . rp($o['total_bayar']) . ' · Status: ' . h(STATUS_PESANAN[$o['status_pesanan']] ?? $o['status_pesanan']) . '</p>';
    echo '<p><a class="btn" href="?p=riwayat">Pesanan Saya</a> <a class="btn gh" href="?p=lacak&no=' . urlencode($o['no_pesanan']) . '&email=' . urlencode($_SESSION['u']['email']) . '">Lacak</a></p></div>';
}
function aksi_riwayat($o) { // tombol tambahan di halaman Pesanan Saya
    $s = '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px"><a class="btn gh" href="?p=lacak&no=' . urlencode($o['no_pesanan']) . '&email=' . urlencode($_SESSION['u']['email']) . '">Lacak pesanan</a>';
    if ($o['status_pesanan'] == 'menunggu_pembayaran') $s .= '<form class="i" method=post onsubmit="return confirm(\'Batalkan pesanan ini?\')">' . m_hid('batal_pesanan', ['id' => $o['id']]) . '<button class="gh bad">Batalkan</button></form>';
    $s .= '</div>';
    $r = q('SELECT * FROM retur WHERE pesanan_id=? ORDER BY id DESC LIMIT 1', [$o['id']])->fetch();
    if ($r) $s .= '<p class="mut">Pengajuan ' . h($r['jenis']) . ': <b>' . h(ucfirst($r['status'])) . '</b>' . ($r['catatan_admin'] ? ' — ' . h($r['catatan_admin']) : '') . '</p>';
    elseif ($o['status_pesanan'] == 'selesai' && $o['status_pembayaran'] == 'lunas' && strtotime($o['tanggal_pesanan']) >= strtotime('-' . HARI_RETUR . ' days'))
        $s .= '<details style="margin-top:8px"><summary class="mut">Ajukan pengembalian / penukaran</summary><form method=post>' . m_hid('retur_ajukan', ['id' => $o['id']]) . m_sel('jenis', 'Jenis', ['pengembalian' => 'Pengembalian dana', 'penukaran' => 'Penukaran menu']) . m_ta('alasan', 'Alasan', '', 3) . '<br><button>Kirim pengajuan</button></form></details>';
    return $s;
}
function p_wishlist() {
    global $me;
    $l = q("SELECT p.* FROM wishlist w JOIN produk p ON p.id=w.produk_id WHERE w.pengguna_id=? AND p.status='aktif' ORDER BY w.id DESC", [$me['id']])->fetchAll();
    if (!$l) { echo '<p class="mut">Wishlist masih kosong. Tekan ♡ pada menu untuk menyimpannya. <a href="?p=belanja">Ke menu</a></p>'; return; }
    foreach ($l as $r) echo '<div class="card row"><div><b>' . h($r['nama_produk']) . '</b><div class="mut">' . rp($r['harga_jual']) . ' · ' . ($r['stok'] > 0 ? 'stok ' . $r['stok'] : 'stok habis') . '</div></div><span style="display:flex;gap:6px"><form class="i" method=post>' . m_hid('cart', ['id' => $r['id'], 'd' => 1]) . '<button' . ($r['stok'] > 0 ? '' : ' disabled') . '>+ Keranjang</button></form><form class="i" method=post>' . m_hid('wish', ['id' => $r['id']]) . '<button class="gh bad">Hapus</button></form></span></div>';
}
function p_akun() {
    global $me;
    $u = q('SELECT * FROM pengguna WHERE id=?', [$me['id']])->fetch();
    echo '<div class="g"><div>';
    echo '<div class="card"><b>Profil</b><form method=post>' . m_hid('akun_profil') . m_in('nama', 'Nama lengkap', $u['nama_lengkap'], 'text', 'required') . m_in('telp', 'No. HP / WhatsApp', $u['no_telp'] ?? '') . m_in('alamat', 'Alamat utama', $u['alamat'] ?? '') . '<label>Email</label><input value="' . h($u['email']) . '" disabled><br><br><button>Simpan profil</button></form></div>';
    echo '<div class="card"><b>Ganti kata sandi</b><form method=post>' . m_hid('akun_sandi') . m_in('lama', 'Kata sandi lama', '', 'password', 'required') . m_in('baru', 'Kata sandi baru (min. 6)', '', 'password', 'required minlength=6') . m_in('baru2', 'Ulangi kata sandi baru', '', 'password', 'required') . '<br><button>Ganti kata sandi</button></form></div>';
    echo '<div class="card"><b>Preferensi notifikasi</b><form method=post>' . m_hid('akun_notif') . m_cek('notif_pesanan', 'Update status pesanan', $u['notif_pesanan']) . m_cek('notif_promo', 'Info promo & diskon', $u['notif_promo']) . m_cek('notif_email', 'Kirim juga lewat email', $u['notif_email']) . '<button>Simpan preferensi</button></form></div>';
    echo '<div class="card"><b>Alamat pengiriman</b>';
    foreach (q('SELECT * FROM alamat_pengiriman WHERE pengguna_id=? ORDER BY utama DESC,id', [$me['id']])->fetchAll() as $a) echo '<div class="row" style="margin-top:8px"><span><b>' . h($a['label']) . '</b>' . ($a['utama'] ? ' ' . m_badge('utama') : '') . '<div class="mut">' . h($a['alamat']) . '</div></span>' . m_hapus('alamat_hapus', $a['id']) . '</div>';
    echo '<form method=post style="margin-top:10px">' . m_hid('alamat_simpan') . m_in('label', 'Label (Rumah, Kantor...)', '', 'text', 'required') . m_in('alamat', 'Alamat lengkap', '', 'text', 'required') . m_cek('utama', 'Jadikan alamat utama', 0) . '<button>Tambah alamat</button></form></div>';
    echo '</div><div class="card" id="notif"><div class="row"><b>Notifikasi</b><form class="i" method=post>' . m_hid('notif_baca') . '<button class="gh" style="padding:3px 10px">Tandai dibaca</button></form></div>';
    $n = q('SELECT * FROM notifikasi WHERE pengguna_id=? ORDER BY id DESC LIMIT 15', [$me['id']])->fetchAll();
    if (!$n) echo '<p class="mut">Belum ada notifikasi.</p>';
    foreach ($n as $x) echo '<div style="margin-top:8px;' . ($x['dibaca'] ? 'opacity:.6' : '') . '"><b>' . h($x['judul']) . '</b><div class="mut">' . date('d/m H:i', strtotime($x['dibuat'])) . ($x['isi'] ? ' · ' . h($x['isi']) : '') . '</div></div>';
    echo '</div></div>';
}

// ================================================================= ERP (ADMIN)
function a_kategori() {
    $e = (int)($_GET['edit'] ?? 0);
    foreach (q('SELECT k.*, (SELECT COUNT(*) FROM produk WHERE kategori_id=k.id) n FROM kategori k ORDER BY urutan,id')->fetchAll() as $c) {
        $img = !empty($c['gambar']) && file_exists(__DIR__ . '/' . $c['gambar']) ? '<img src="' . h($c['gambar']) . '" style="width:52px;height:52px;object-fit:cover;border-radius:8px">' : '';
        echo '<div class="card"><div class="row"><span style="display:flex;gap:10px;align-items:center">' . $img . '<b>' . h($c['nama_kategori']) . '</b><span class="mut">' . $c['n'] . ' menu · urutan ' . $c['urutan'] . '</span></span><span><a class="btn gh" href="?p=kategori&edit=' . $c['id'] . '">Edit</a> ' . m_hapus('kat_hapus', $c['id']) . '</span></div>';
        if ($e == $c['id']) echo '<form method=post enctype="multipart/form-data">' . m_hid('kat_simpan', ['id' => $c['id']]) . m_in('nama', 'Nama kategori', $c['nama_kategori'], 'text', 'required') . m_in('urutan', 'Urutan', $c['urutan'], 'number') . '<label>Gambar kategori (jpg/png/webp maks 2MB)</label><input type=file name=gambar accept="image/*"><br><br><button>Simpan</button></form>';
        echo '</div>';
    }
    echo '<div class="card"><b>Tambah kategori</b><form method=post enctype="multipart/form-data">' . m_hid('kat_simpan', ['id' => 0]) . m_in('nama', 'Nama kategori', '', 'text', 'required') . m_in('urutan', 'Urutan', 0, 'number') . '<label>Gambar kategori (opsional)</label><input type=file name=gambar accept="image/*"><br><br><button>Tambah</button></form></div>';
}
function form_user($u, $tipe) {
    $baru = !$u;
    $s = '<form method=post>' . m_hid('user_simpan', ['id' => $u['id'] ?? 0, 'tipe' => $tipe]) . m_in('nama', 'Nama lengkap', $u['nama_lengkap'] ?? '', 'text', 'required') . m_in('email', 'Email', $u['email'] ?? '', 'email', 'required') . m_in('telp', 'No. telepon', $u['no_telp'] ?? '') . m_in('alamat', 'Alamat', $u['alamat'] ?? '') .
        m_in('sandi', $baru ? 'Kata sandi (min. 6)' : 'Kata sandi baru (kosongkan jika tidak diganti)', '', 'password', $baru ? 'required minlength=6' : '');
    if ($tipe == 'staf') $s .= m_sel('peran', 'Peran', ['superadmin' => 'Superadmin', 'gudang' => 'Gudang', 'kasir' => 'Kasir'], $u['peran'] ?? 'kasir');
    return $s . m_sel('aktif', 'Status', ['1' => 'Aktif', '0' => 'Nonaktif'], (string)($u['status_aktif'] ?? 1)) . '<br><button>' . ($baru ? 'Tambah' : 'Simpan') . '</button></form>';
}
function a_pelanggan() {
    $id = (int)($_GET['id'] ?? 0);
    if ($id) {
        $u = q("SELECT * FROM pengguna WHERE id=? AND peran='pelanggan'", [$id])->fetch();
        if (!$u) { echo '<p class="mut">Pelanggan tidak ditemukan.</p>'; return; }
        echo '<p><a href="?p=pelanggan">← Daftar pelanggan</a></p><div class="g"><div><h2>Riwayat pesanan</h2>';
        $os = q('SELECT * FROM pesanan WHERE pengguna_id=? ORDER BY id DESC LIMIT 50', [$id])->fetchAll();
        if (!$os) echo '<p class="mut">Belum pernah memesan.</p>';
        foreach ($os as $o) echo '<div class="card row"><span><b>' . h($o['no_pesanan']) . '</b><div class="mut">' . date('d/m/Y H:i', strtotime($o['tanggal_pesanan'])) . ' · ' . h(STATUS_PESANAN[$o['status_pesanan']] ?? $o['status_pesanan']) . '</div></span><b>' . rp($o['total_bayar']) . '</b></div>';
        echo '</div><div class="card"><b>Edit pelanggan</b>' . form_user($u, 'pelanggan') . '</div></div>'; return;
    }
    $cari = trim($_GET['cari'] ?? ''); $par = []; $w = '';
    if ($cari !== '') { $w = ' AND (u.nama_lengkap LIKE ? OR u.email LIKE ?)'; $par = ["%$cari%", "%$cari%"]; }
    $l = q("SELECT u.*, (SELECT COUNT(*) FROM pesanan WHERE pengguna_id=u.id) n, (SELECT COALESCE(SUM(total_bayar),0) FROM pesanan WHERE pengguna_id=u.id AND status_pembayaran='lunas') tot FROM pengguna u WHERE u.peran='pelanggan'$w ORDER BY u.id DESC LIMIT 200", $par)->fetchAll();
    echo '<form method=get style="display:flex;gap:6px;margin-bottom:10px"><input type=hidden name=p value=pelanggan><input name=cari value="' . h($cari) . '" placeholder="Cari nama / email"><button>Cari</button></form>';
    $rows = []; foreach ($l as $u) $rows[] = ['<b>' . h($u['nama_lengkap']) . '</b><div class="mut">' . h($u['email']) . '</div>', h($u['no_telp'] ?? '-'), $u['n'], rp($u['tot']), $u['status_aktif'] ? m_badge('aktif', 'ok') : m_badge('nonaktif', 'bad'), '<a class="btn gh" href="?p=pelanggan&id=' . $u['id'] . '">Detail</a> ' . m_hapus('user_hapus', $u['id'], 'Hapus pelanggan ini?', ['tipe' => 'pelanggan'])];
    echo m_tabel(['Pelanggan', 'Telepon', 'Pesanan', 'Total belanja', 'Status', ''], $rows);
    echo '<div class="card" style="margin-top:12px"><b>Tambah pelanggan</b>' . form_user(null, 'pelanggan') . '</div>';
}
function a_pengguna() {
    global $NAMA;
    $tab = $_GET['tab'] ?? 'staf'; echo m_tab('pengguna', ['staf' => 'Pengguna', 'akses' => 'Hak akses'], $tab);
    if ($tab == 'akses') {
        $hal = ['dash', 'produk', 'kasir', 'keuangan', 'warehouse', 'pesanan', 'kategori', 'pelanggan', 'pengiriman', 'pembayaran', 'stok', 'retur', 'crm', 'analitik', 'konten', 'web'];
        global $ACL;
        echo '<p class="mut">Superadmin selalu punya akses penuh. Atur halaman yang boleh dibuka peran lain.</p><form method=post>' . m_hid('akses_simpan') . '<div class="wrap"><table class="t"><tr><th>Halaman</th><th>Gudang</th><th>Kasir</th></tr>';
        foreach ($hal as $x) { echo '<tr><td>' . h($NAMA[$x]) . '</td>'; foreach (['gudang', 'kasir'] as $r) echo '<td><input type=checkbox style="width:auto" name="h[' . $x . '][' . $r . ']" value=1' . (in_array($r, $ACL[$x]) ? ' checked' : '') . '></td>'; echo '</tr>'; }
        echo '</table></div><br><button>Simpan hak akses</button></form>'; return;
    }
    $e = (int)($_GET['edit'] ?? 0);
    foreach (q("SELECT * FROM pengguna WHERE peran<>'pelanggan' ORDER BY id")->fetchAll() as $u) {
        echo '<div class="card"><div class="row"><span><b>' . h($u['nama_lengkap']) . '</b> ' . m_badge($u['peran']) . ($u['status_aktif'] ? '' : ' ' . m_badge('nonaktif', 'bad')) . '<div class="mut">' . h($u['email']) . '</div></span><span><a class="btn gh" href="?p=pengguna&edit=' . $u['id'] . '">Edit</a> ' . m_hapus('user_hapus', $u['id'], 'Hapus pengguna ini?', ['tipe' => 'staf']) . '</span></div>' . ($e == $u['id'] ? form_user($u, 'staf') : '') . '</div>';
    }
    echo '<div class="card"><b>Tambah pengguna</b>' . form_user(null, 'staf') . '</div>';
}
function a_pengiriman() {
    $tab = $_GET['tab'] ?? 'kirim'; echo m_tab('pengiriman', ['kirim' => 'Daftar pengiriman', 'kurir' => 'Kurir & biaya'], $tab);
    if ($tab == 'kurir') {
        $e = (int)($_GET['edit'] ?? 0);
        foreach (q('SELECT * FROM kurir ORDER BY nama')->fetchAll() as $k) {
            echo '<div class="card"><div class="row"><span><b>' . h($k['nama']) . '</b> · ' . rp($k['biaya']) . ' ' . ($k['aktif'] ? '' : m_badge('nonaktif', 'bad')) . '</span><span><a class="btn gh" href="?p=pengiriman&tab=kurir&edit=' . $k['id'] . '">Edit</a> ' . m_hapus('kurir_hapus', $k['id']) . '</span></div>';
            if ($e == $k['id']) echo '<form method=post>' . m_hid('kurir_simpan', ['id' => $k['id']]) . m_in('nama', 'Nama kurir', $k['nama'], 'text', 'required') . m_in('biaya', 'Biaya kirim (Rp)', $k['biaya'], 'number', 'required min=0') . m_cek('aktif', 'Aktif', $k['aktif']) . '<button>Simpan</button></form>';
            echo '</div>';
        }
        echo '<div class="card"><b>Tambah kurir</b><form method=post>' . m_hid('kurir_simpan', ['id' => 0]) . m_in('nama', 'Nama kurir', '', 'text', 'required') . m_in('biaya', 'Biaya kirim (Rp)', '', 'number', 'required min=0') . m_cek('aktif', 'Aktif', 1) . '<button>Tambah</button></form></div>'; return;
    }
    $st = $_GET['st'] ?? ''; $ops = ['disiapkan' => 'Disiapkan', 'dikirim' => 'Dikirim', 'terkirim' => 'Terkirim', 'gagal' => 'Gagal', 'dibatalkan' => 'Dibatalkan'];
    echo '<div class="chips"><a class="chip' . (!$st ? ' on' : '') . '" href="?p=pengiriman">Semua</a>'; foreach ($ops as $k => $v) echo '<a class="chip' . ($st == $k ? ' on' : '') . '" href="?p=pengiriman&st=' . $k . '">' . $v . '</a>'; echo '</div>';
    $l = q('SELECT g.*, p.no_pesanan FROM pengiriman g JOIN pesanan p ON p.id=g.pesanan_id' . (isset($ops[$st]) ? ' WHERE g.status=?' : '') . ' ORDER BY g.id DESC LIMIT 100', isset($ops[$st]) ? [$st] : [])->fetchAll();
    if (!$l) echo '<p class="mut">Belum ada pengiriman.</p>';
    foreach ($l as $g) echo '<div class="card"><div class="row"><b>' . h($g['no_pesanan']) . '</b>' . m_badge($ops[$g['status']], warna_status($g['status'])) . '</div><div class="mut">' . h($g['kurir']) . ' · ongkir ' . rp($g['biaya']) . '<br>' . h($g['alamat']) . '</div><form method=post class="fr">' . m_hid('kirim_simpan', ['id' => $g['id']]) . m_sel('status', '', $ops, $g['status']) . '<input name=resi value="' . h($g['no_resi'] ?? '') . '" placeholder="No. resi"><input name=catatan value="' . h($g['catatan'] ?? '') . '" placeholder="Catatan"><button>Simpan</button></form><div style="margin-top:6px">' . m_hapus('kirim_hapus', $g['id']) . '</div></div>';
    $o = q("SELECT id,no_pesanan FROM pesanan WHERE metode_pengiriman='delivery' AND status_pesanan IN ('diproses','dikirim','selesai') AND id NOT IN (SELECT pesanan_id FROM pengiriman) ORDER BY id DESC")->fetchAll();
    if ($o) { $opt = []; foreach ($o as $x) $opt[$x['id']] = $x['no_pesanan']; echo '<div class="card"><b>Tambah pengiriman manual</b><form method=post>' . m_hid('kirim_tambah') . m_sel('pesanan', 'Pesanan delivery', $opt) . '<br><button>Buat pengiriman</button></form></div>'; }
}
function a_pembayaran() {
    $tab = $_GET['tab'] ?? 'bayar'; echo m_tab('pembayaran', ['bayar' => 'Daftar pembayaran', 'metode' => 'Metode pembayaran'], $tab);
    if ($tab == 'metode') {
        $e = (int)($_GET['edit'] ?? 0);
        foreach (q('SELECT * FROM metode_pembayaran ORDER BY id')->fetchAll() as $m) {
            echo '<div class="card"><div class="row"><span><b>' . h($m['nama']) . '</b> <span class="mut">(' . h($m['kode']) . ')</span> ' . ($m['aktif'] ? '' : m_badge('nonaktif', 'bad')) . '<div class="mut">' . h($m['keterangan'] ?? '') . '</div></span><span><a class="btn gh" href="?p=pembayaran&tab=metode&edit=' . $m['id'] . '">Edit</a> ' . m_hapus('metode_hapus', $m['id']) . '</span></div>';
            if ($e == $m['id']) echo '<form method=post>' . m_hid('metode_simpan', ['id' => $m['id']]) . m_in('nama', 'Nama tampil', $m['nama'], 'text', 'required') . m_in('ket', 'Keterangan / no. rekening', $m['keterangan'] ?? '') . m_cek('aktif', 'Aktif', $m['aktif']) . '<button>Simpan</button></form>';
            echo '</div>';
        }
        echo '<div class="card"><b>Tambah metode</b><form method=post>' . m_hid('metode_simpan', ['id' => 0]) . m_in('kode', 'Kode (huruf kecil/angka/_ , mis. dana)', '', 'text', 'required pattern="[a-z0-9_]{2,30}"') . m_in('nama', 'Nama tampil', '', 'text', 'required') . m_in('ket', 'Keterangan / no. rekening') . m_cek('aktif', 'Aktif', 1) . '<button>Tambah</button></form></div>'; return;
    }
    global $METODE_BAYAR;
    $s = q("SELECT COALESCE(SUM(CASE WHEN status_pembayaran='lunas' THEN total_bayar END),0) lunas, COALESCE(SUM(CASE WHEN status_pembayaran<>'lunas' AND status_pesanan<>'dibatalkan' THEN total_bayar END),0) tunggu FROM pesanan")->fetch();
    echo '<div class="g" style="grid-template-columns:1fr 1fr"><div class="card"><span class="mut">Sudah lunas</span><div class="big ok">' . rp($s['lunas']) . '</div></div><div class="card"><span class="mut">Belum dibayar</span><div class="big bad">' . rp($s['tunggu']) . '</div></div></div>';
    foreach (q('SELECT * FROM pesanan ORDER BY id DESC LIMIT 100')->fetchAll() as $o) {
        $cod = $o['metode_pembayaran'] == 'cod'; $lunas = $o['status_pembayaran'] == 'lunas';
        echo '<div class="card"><div class="row"><span><b>' . h($o['no_pesanan']) . '</b><div class="mut">' . date('d/m/Y H:i', strtotime($o['tanggal_pesanan'])) . ' · ' . h($METODE_BAYAR[$o['metode_pembayaran']] ?? strtoupper((string)$o['metode_pembayaran'])) . '</div></span><span style="text-align:right"><b>' . rp($o['total_bayar']) . '</b><div>' . m_badge($lunas ? 'Lunas' : 'Belum bayar', $lunas ? 'ok' : 'bad') . ' ' . m_badge(STATUS_PESANAN[$o['status_pesanan']] ?? $o['status_pesanan']) . '</div></span></div>';
        $aksi = '';
        if ($cod && !$lunas && in_array($o['status_pesanan'], ['diproses', 'dikirim', 'selesai'])) $aksi .= '<form class="i" method=post onsubmit="return confirm(\'Uang COD sudah diterima?\')">' . m_hid('cod_lunas', ['id' => $o['id']]) . '<button>Terima pembayaran COD</button></form> ';
        if ($o['status_pesanan'] == 'menunggu_pembayaran') $aksi .= '<form class="i" method=post onsubmit="return confirm(\'Batalkan pesanan belum bayar ini?\')">' . m_hid('bayar_batal', ['id' => $o['id']]) . '<button class="gh bad">Batalkan / hapus</button></form>';
        if ($aksi) echo '<div style="margin-top:8px">' . $aksi . '</div>';
        echo '</div>';
    }
}
function a_stok() {
    $rendah = q("SELECT nama_produk,stok,stok_minimum FROM produk WHERE status='aktif' AND stok<=stok_minimum ORDER BY stok")->fetchAll();
    if ($rendah) { echo '<div class="card" style="border-color:var(--bad)"><b class="bad">⚠ Peringatan stok menipis / habis</b>'; foreach ($rendah as $x) echo '<div class="row mut" style="margin-top:4px"><span>' . h($x['nama_produk']) . '</span><b class="bad">' . ($x['stok'] <= 0 ? 'HABIS' : 'sisa ' . $x['stok']) . ' (min ' . $x['stok_minimum'] . ')</b></div>'; echo '</div>'; }
    foreach (q("SELECT * FROM produk WHERE status='aktif' ORDER BY nama_produk")->fetchAll() as $r) {
        $low = $r['stok'] <= $r['stok_minimum'];
        echo '<div class="card"><div class="row"><b>' . h($r['nama_produk']) . '</b><span class="' . ($low ? 'bad' : '') . '">Stok <b>' . $r['stok'] . '</b> · min ' . $r['stok_minimum'] . '</span></div><form method=post class="fr">' . m_hid('stok_tambah', ['id' => $r['id']]) . '<input type=number name=qty min=1 placeholder="Jumlah restock" required><input name=ket placeholder="Keterangan (opsional)"><button>+ Tambah stok</button></form>';
        echo '<details><summary class="mut" style="margin-top:6px">Koreksi stok / batas minimum</summary><form method=post class="fr">' . m_hid('stok_set', ['id' => $r['id']]) . '<input type=number name=stok min=0 value=' . (int)$r['stok'] . ' required><input type=number name=minimum min=0 value=' . (int)$r['stok_minimum'] . ' required><input name=ket placeholder="Alasan koreksi"><button class="gh">Simpan</button></form></details></div>';
    }
    echo '<h2 style="margin-top:18px">Riwayat mutasi stok</h2>';
    $rows = []; foreach (q('SELECT m.*, p.nama_produk FROM mutasi_stok m JOIN produk p ON p.id=m.produk_id ORDER BY m.id DESC LIMIT 40')->fetchAll() as $m) $rows[] = [h($m['nama_produk']), h(str_replace('_', ' ', $m['jenis_mutasi'])), ($m['jumlah'] > 0 ? '+' : '') . $m['jumlah'], $m['stok_sebelum'] . ' → ' . $m['stok_sesudah'], h($m['nomor_referensi'] ?? $m['keterangan'] ?? '')];
    echo m_tabel(['Menu', 'Jenis', 'Jumlah', 'Stok', 'Ref'], $rows);
}
function a_pesanan() {
    global $METODE_BAYAR;
    $st = $_GET['st'] ?? ''; $cari = trim($_GET['cari'] ?? '');
    echo '<div class="chips"><a class="chip' . (!$st ? ' on' : '') . '" href="?p=pesanan">Semua</a>'; foreach (STATUS_PESANAN as $k => $v) echo '<a class="chip' . ($st == $k ? ' on' : '') . '" href="?p=pesanan&st=' . $k . '">' . $v . '</a>'; echo '</div>';
    echo '<form method=get style="display:flex;gap:6px;margin-bottom:10px"><input type=hidden name=p value=pesanan><input name=cari value="' . h($cari) . '" placeholder="Cari no. pesanan"><button>Cari</button></form>';
    $w = ' WHERE 1=1'; $par = [];
    if (isset(STATUS_PESANAN[$st])) { $w .= ' AND p.status_pesanan=?'; $par[] = $st; }
    if ($cari !== '') { $w .= ' AND p.no_pesanan LIKE ?'; $par[] = "%$cari%"; }
    $rows = q('SELECT p.*, pu.nama_lengkap nama_pelanggan, pu.no_telp telp, ku.nama_lengkap nama_kasir FROM pesanan p LEFT JOIN pengguna pu ON pu.id=p.pengguna_id LEFT JOIN pengguna ku ON ku.id=p.kasir_id' . $w . ' ORDER BY p.id DESC LIMIT 100', $par)->fetchAll();
    if (!$rows) echo '<p class="mut">Tidak ada pesanan.</p>';
    foreach ($rows as $o) {
        $its = q('SELECT nama_produk,kuantitas,harga_satuan FROM detail_pesanan WHERE pesanan_id=?', [$o['id']])->fetchAll();
        $sumber = $o['nama_pelanggan'] ? 'Pelanggan: ' . h($o['nama_pelanggan']) . ' (' . h($o['telp'] ?? '-') . ')' : 'Kasir: ' . h($o['nama_kasir'] ?? '-');
        $pgr = $o['metode_pengiriman'] == 'delivery' ? 'Diantar ' . h($o['kurir']) . ' ke ' . h($o['alamat_pengiriman']) : 'Ambil sendiri';
        echo '<details class="card"><summary class="row" style="display:flex"><b>' . h($o['no_pesanan']) . '</b><span class="mut">' . date('d/m/Y H:i', strtotime($o['tanggal_pesanan'])) . '</span>' . m_badge(STATUS_PESANAN[$o['status_pesanan']] ?? $o['status_pesanan'], warna_status($o['status_pesanan'])) . '</summary><div class="mut" style="margin:8px 0">' . $sumber . ' · ' . h($METODE_BAYAR[$o['metode_pembayaran']] ?? strtoupper((string)$o['metode_pembayaran'])) . ' (' . h(str_replace('_', ' ', $o['status_pembayaran'])) . ')<br>' . $pgr . '</div>';
        foreach ($its as $x) echo '<div class="row"><span>' . $x['kuantitas'] . 'x ' . h($x['nama_produk']) . '</span><span>' . rp($x['harga_satuan'] * $x['kuantitas']) . '</span></div>';
        if ($o['diskon'] > 0) echo '<div class="row mut"><span>Voucher ' . h($o['voucher_kode']) . '</span><span>-' . rp($o['diskon']) . '</span></div>';
        if ($o['ongkir'] > 0) echo '<div class="row mut"><span>Ongkos kirim</span><span>' . rp($o['ongkir']) . '</span></div>';
        echo '<hr><div class="row"><b>Total</b><b>' . rp($o['total_bayar']) . '</b></div>';
        $pil = $o['status_pesanan'] == 'menunggu_pembayaran' ? ['dibatalkan'] : (in_array($o['status_pesanan'], ['dibatalkan', 'dikembalikan']) ? [] : ['diproses', 'dikirim', 'selesai', 'dibatalkan']);
        if ($pil) { $opt = []; foreach ($pil as $x) $opt[$x] = STATUS_PESANAN[$x]; echo '<form method=post class="fr">' . m_hid('status_pesanan', ['id' => $o['id']]) . m_sel('status', '', $opt, $o['status_pesanan']) . '<button onclick="return confirm(\'Ubah status pesanan? Pembatalan akan mengembalikan stok dan membalik jurnal.\')">Ubah status</button></form>'; }
        echo '</details>';
    }
}
function a_retur() {
    $st = $_GET['st'] ?? ''; $ops = ['diajukan' => 'Diajukan', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'selesai' => 'Selesai'];
    echo '<div class="chips"><a class="chip' . (!$st ? ' on' : '') . '" href="?p=retur">Semua</a>'; foreach ($ops as $k => $v) echo '<a class="chip' . ($st == $k ? ' on' : '') . '" href="?p=retur&st=' . $k . '">' . $v . '</a>'; echo '</div>';
    $l = q('SELECT r.*, p.no_pesanan, p.total_bayar, u.nama_lengkap FROM retur r JOIN pesanan p ON p.id=r.pesanan_id JOIN pengguna u ON u.id=r.pengguna_id' . (isset($ops[$st]) ? ' WHERE r.status=?' : '') . ' ORDER BY r.id DESC LIMIT 100', isset($ops[$st]) ? [$st] : [])->fetchAll();
    if (!$l) echo '<p class="mut">Belum ada pengajuan.</p>';
    foreach ($l as $r) {
        echo '<div class="card"><div class="row"><span><b>' . h($r['no_pesanan']) . '</b> · ' . h($r['nama_lengkap']) . '<div class="mut">' . date('d/m/Y H:i', strtotime($r['dibuat'])) . ' · ' . ucfirst($r['jenis']) . ' · ' . rp($r['total_bayar']) . '</div></span>' . m_badge($ops[$r['status']], warna_status($r['status'])) . '</div><p style="margin:8px 0">' . nl2br(h($r['alasan'])) . '</p>';
        if ($r['catatan_admin']) echo '<div class="mut">Catatan: ' . h($r['catatan_admin']) . '</div>';
        $pil = ['diajukan' => ['disetujui' => 'Setujui', 'ditolak' => 'Tolak'], 'disetujui' => ['selesai' => 'Selesaikan' . ($r['jenis'] == 'pengembalian' ? ' (refund + stok kembali)' : ''), 'ditolak' => 'Tolak']][$r['status']] ?? [];
        if ($pil) echo '<form method=post class="fr">' . m_hid('retur_proses', ['id' => $r['id']]) . m_sel('status', '', $pil) . '<input name=catatan placeholder="Catatan untuk pelanggan"><button onclick="return confirm(\'Proses pengajuan ini?\')">Proses</button></form>';
        echo '</div>';
    }
}
function a_web() {
    $f = ['nama_toko' => 'Nama toko', 'tagline' => 'Tagline', 'alamat' => 'Alamat', 'telepon' => 'Telepon / WhatsApp', 'email' => 'Email', 'jam_buka' => 'Jam buka', 'peta_embed' => 'URL embed Google Maps (opsional, mulai https://www.google.com/maps/embed...)'];
    echo '<form method=post enctype="multipart/form-data" class="card"><b>Pengaturan umum & kontak</b>' . m_hid('web_simpan');
    foreach ($f as $k => $l) echo m_in($k, $l, cfg($k));
    echo '<label>Logo (jpg/png/webp, maks 1MB)</label>' . (cfg('logo') ? '<img src="' . h(cfg('logo')) . '" style="height:40px;display:block;margin:4px 0">' : '') . '<input type=file name=logo accept="image/*">';
    echo '<label>Favicon (png/ico, maks 1MB)</label>' . (cfg('favicon') ? '<img src="' . h(cfg('favicon')) . '" style="height:24px;display:block;margin:4px 0">' : '') . '<input type=file name=favicon accept="image/*,.ico">';
    echo m_ta('tentang', 'Tentang kami', cfg('tentang'), 4) . m_ta('visi', 'Visi', cfg('visi'), 3) . m_ta('misi', 'Misi (satu poin per baris)', cfg('misi'), 4) . m_ta('syarat', 'Syarat & Ketentuan (kosongkan = teks bawaan)', cfg('syarat'), 6) . m_ta('privasi', 'Kebijakan Privasi (kosongkan = teks bawaan)', cfg('privasi'), 6) . '<br><button>Simpan pengaturan</button></form>';
}
function a_konten() {
    $tab = $_GET['tab'] ?? 'faq'; $e = (int)($_GET['edit'] ?? 0);
    echo m_tab('konten', ['faq' => 'FAQ', 'blog' => 'Blog', 'testimoni' => 'Testimoni', 'promo' => 'Promo / Voucher'], $tab);
    if ($tab == 'faq') {
        foreach (q('SELECT * FROM faq ORDER BY urut,id')->fetchAll() as $x) {
            echo '<div class="card"><div class="row"><b>' . h($x['pertanyaan']) . ($x['aktif'] ? '' : ' ' . m_badge('nonaktif', 'bad')) . '</b><span><a class="btn gh" href="?p=konten&tab=faq&edit=' . $x['id'] . '">Edit</a> ' . m_hapus('faq_hapus', $x['id']) . '</span></div>';
            if ($e == $x['id']) echo form_faq($x); echo '</div>';
        }
        echo '<div class="card"><b>Tambah FAQ</b>' . form_faq(null) . '</div>';
    } elseif ($tab == 'blog') {
        foreach (q('SELECT * FROM blog ORDER BY id DESC')->fetchAll() as $x) {
            echo '<div class="card"><div class="row"><b>' . h($x['judul']) . ($x['publish'] ? '' : ' ' . m_badge('draft')) . '</b><span><a class="btn gh" href="?p=konten&tab=blog&edit=' . $x['id'] . '">Edit</a> ' . m_hapus('blog_hapus', $x['id']) . '</span></div>';
            if ($e == $x['id']) echo form_blog($x); echo '</div>';
        }
        echo '<div class="card"><b>Tulis artikel</b>' . form_blog(null) . '</div>';
    } elseif ($tab == 'testimoni') {
        $l = q('SELECT t.*, u.nama_lengkap FROM testimoni t JOIN pengguna u ON u.id=t.pengguna_id ORDER BY t.id DESC LIMIT 100')->fetchAll();
        if (!$l) echo '<p class="mut">Belum ada testimoni.</p>';
        foreach ($l as $x) echo '<div class="card">' . kartu_testimoni($x) . '<div class="fr"><form method=post class="fr" style="margin:0">' . m_hid('testi_status', ['id' => $x['id']]) . m_sel('status', '', ['menunggu' => 'Menunggu', 'tampil' => 'Tampilkan', 'sembunyi' => 'Sembunyikan'], $x['status']) . '<button>Simpan</button></form>' . m_hapus('testi_hapus', $x['id']) . '</div></div>';
    } else {
        $kj = kol_jenis_voucher(); $jopt = [];
        if ($kj) foreach (q("SELECT DISTINCT `$kj` FROM voucher")->fetchAll(PDO::FETCH_COLUMN) as $jv) if ($jv !== null && $jv !== '') $jopt[$jv] = $jv;
        if ($kj && !$jopt) $jopt = ['persen' => 'persen', 'nominal' => 'nominal'];
        foreach (q('SELECT * FROM voucher ORDER BY id DESC')->fetchAll() as $x) {
            echo '<div class="card"><div class="row"><span><b>' . h($x['kode']) . '</b> ' . ($x['aktif'] ? '' : m_badge('nonaktif', 'bad')) . '<div class="mut">' . h(ket_voucher($x)) . '</div></span><span><a class="btn gh" href="?p=konten&tab=promo&edit=' . $x['id'] . '">Edit</a> ' . m_hapus('voucher_hapus', $x['id']) . '</span></div>';
            if ($e == $x['id']) echo form_voucher($x, $jopt); echo '</div>';
        }
        echo '<div class="card"><b>Tambah voucher</b>' . form_voucher(null, $jopt) . '</div>';
    }
}
function form_faq($x) { return '<form method=post>' . m_hid('faq_simpan', ['id' => $x['id'] ?? 0]) . m_in('tanya', 'Pertanyaan', $x['pertanyaan'] ?? '', 'text', 'required') . m_ta('jawab', 'Jawaban', $x['jawaban'] ?? '', 3) . m_in('urut', 'Urutan', $x['urut'] ?? 0, 'number') . m_cek('aktif', 'Tampilkan', $x['aktif'] ?? 1) . '<button>Simpan</button></form>'; }
function form_blog($x) { return '<form method=post>' . m_hid('blog_simpan', ['id' => $x['id'] ?? 0]) . m_in('judul', 'Judul', $x['judul'] ?? '', 'text', 'required') . m_in('ringkasan', 'Ringkasan', $x['ringkasan'] ?? '') . m_ta('isi', 'Isi artikel', $x['isi'] ?? '', 8) . m_cek('publish', 'Publikasikan', $x['publish'] ?? 1) . '<button>Simpan</button></form>'; }
function form_voucher($x, $jopt) {
    $f = '<form method=post>' . m_hid('voucher_simpan', ['id' => $x['id'] ?? 0]) . m_in('kode', 'Kode', $x['kode'] ?? '', 'text', 'required' . ($x ? ' readonly' : ''));
    if (vk('jenis')) $f .= m_sel('jenis', 'Jenis (persen / nominal)', $jopt, vv($x, 'jenis', array_key_first($jopt)));
    $f .= m_in('nilai', 'Nilai (% atau Rp)', vv($x, 'nilai', ''), 'number', 'required step=any');
    if (vk('min')) $f .= m_in('min', 'Minimal belanja (Rp)', vv($x, 'min', 0), 'number');
    if (vk('maks')) $f .= m_in('maks', 'Maks. diskon (Rp, kosong = tanpa batas)', vv($x, 'maks', ''), 'number');
    if (vk('sampai')) $f .= m_in('sampai', 'Berlaku sampai (kosong = tanpa batas)', vv($x, 'sampai', ''), 'date');
    return $f . m_cek('aktif', 'Aktif', $x ? vv($x, 'aktif', 1) : 1) . '<button>Simpan</button></form>';
}

function segmen($r) {
    if ($r['n'] == 0) return ['Prospek', ''];
    if ($r['n'] >= 5 || $r['tot'] >= 500000) return ['VIP', 'ok'];
    if ((time() - strtotime($r['terakhir'])) / 86400 > 30) return ['Tidak aktif', 'bad'];
    return $r['n'] >= 2 ? ['Loyal', ''] : ['Baru', ''];
}
function a_crm() {
    $tab = $_GET['tab'] ?? 'leads'; echo m_tab('crm', ['leads' => 'Leads', 'interaksi' => 'Riwayat interaksi', 'analisis' => 'Analisis pelanggan'], $tab);
    $stl = ['baru' => 'Baru', 'dihubungi' => 'Dihubungi', 'prospek' => 'Prospek', 'deal' => 'Deal', 'batal' => 'Batal'];
    $jn = ['telepon' => 'Telepon', 'whatsapp' => 'WhatsApp', 'email' => 'Email', 'tatap_muka' => 'Tatap muka', 'lainnya' => 'Lainnya'];
    if ($tab == 'leads') {
        foreach (q('SELECT * FROM crm_leads ORDER BY id DESC LIMIT 100')->fetchAll() as $l) {
            echo '<div class="card"><div class="row"><span><b>' . h($l['nama']) . '</b> <span class="mut">· ' . h($l['sumber']) . ' · ' . date('d/m/Y', strtotime($l['dibuat'])) . '</span><div class="mut">' . h($l['email'] ?? '') . ' ' . h($l['telp'] ?? '') . '</div></span>' . m_badge($stl[$l['status']], warna_status($l['status'] == 'deal' ? 'selesai' : ($l['status'] == 'batal' ? 'ditolak' : ''))) . '</div>';
            if ($l['pesan']) echo '<p style="margin:6px 0">' . nl2br(h($l['pesan'])) . '</p>';
            echo '<form method=post class="fr">' . m_hid('crm_lead_status', ['id' => $l['id']]) . m_sel('status', '', $stl, $l['status']) . '<button>Ubah status</button></form></div>';
        }
        echo '<div class="card"><b>Tambah lead manual</b><form method=post>' . m_hid('crm_lead_tambah') . m_in('nama', 'Nama', '', 'text', 'required') . m_in('email', 'Email') . m_in('telp', 'Telepon') . m_sel('sumber', 'Sumber', ['walk-in' => 'Walk-in', 'media sosial' => 'Media sosial', 'referral' => 'Referral', 'lainnya' => 'Lainnya']) . m_ta('pesan', 'Catatan', '', 2) . '<br><button>Tambah</button></form></div>'; return;
    }
    if ($tab == 'interaksi') {
        $opt = []; foreach (q('SELECT id,nama FROM crm_leads ORDER BY id DESC LIMIT 100')->fetchAll() as $x) $opt['L:' . $x['id']] = 'Lead — ' . $x['nama'];
        foreach (q("SELECT id,nama_lengkap FROM pengguna WHERE peran='pelanggan' ORDER BY nama_lengkap LIMIT 300")->fetchAll() as $x) $opt['P:' . $x['id']] = 'Pelanggan — ' . $x['nama_lengkap'];
        echo '<div class="card"><b>Catat interaksi</b><form method=post>' . m_hid('crm_interaksi') . m_sel('target', 'Dengan siapa', $opt) . m_sel('jenis', 'Jenis', $jn) . m_ta('catatan', 'Catatan', '', 3) . '<br><button>Simpan</button></form></div>';
        $rows = []; foreach (q('SELECT i.*, l.nama ln, u.nama_lengkap un, s.nama_lengkap staf FROM crm_interaksi i LEFT JOIN crm_leads l ON l.id=i.lead_id LEFT JOIN pengguna u ON u.id=i.pengguna_id LEFT JOIN pengguna s ON s.id=i.staf_id ORDER BY i.id DESC LIMIT 100')->fetchAll() as $i) $rows[] = [date('d/m/Y H:i', strtotime($i['dibuat'])), h($i['ln'] ?? $i['un'] ?? '-'), h($jn[$i['jenis']] ?? $i['jenis']), nl2br(h($i['catatan'])), h($i['staf'] ?? '-')];
        echo m_tabel(['Waktu', 'Kontak', 'Jenis', 'Catatan', 'Staf'], $rows); return;
    }
    $rows = q("SELECT u.id,u.nama_lengkap,u.email, COUNT(p.id) n, COALESCE(SUM(p.total_bayar),0) tot, MAX(p.tanggal_pesanan) terakhir FROM pengguna u LEFT JOIN pesanan p ON p.pengguna_id=u.id AND p.status_pembayaran='lunas' AND p.status_pesanan NOT IN ('dibatalkan','dikembalikan') WHERE u.peran='pelanggan' GROUP BY u.id,u.nama_lengkap,u.email ORDER BY tot DESC")->fetchAll();
    $cnt = []; $out = [];
    foreach ($rows as $r) { [$sg, $w] = segmen($r); $cnt[$sg] = ($cnt[$sg] ?? 0) + 1; $out[] = ['<b>' . h($r['nama_lengkap']) . '</b><div class="mut">' . h($r['email']) . '</div>', $r['n'], rp($r['tot']), $r['terakhir'] ? date('d/m/Y', strtotime($r['terakhir'])) : '-', m_badge($sg, $w)]; }
    echo '<p class="mut">Segmen: VIP = ≥5 pesanan atau ≥Rp500.000 · Loyal = ≥2 pesanan · Baru = 1 pesanan · Tidak aktif = terakhir pesan >30 hari · Prospek = belum pernah beli.</p><div class="chips">';
    foreach (['VIP', 'Loyal', 'Baru', 'Tidak aktif', 'Prospek'] as $s) echo '<span class="chip">' . $s . ': <b>' . ($cnt[$s] ?? 0) . '</b></span>';
    echo '</div>' . m_tabel(['Pelanggan', 'Pesanan', 'Total belanja', 'Terakhir', 'Segmen'], $out);
}
function a_analitik() {
    $hari = (int)($_GET['hari'] ?? 30); if (!in_array($hari, [7, 30, 90])) $hari = 30; $dari = date('Y-m-d', strtotime("-$hari days"));
    echo '<div class="chips">'; foreach ([7, 30, 90] as $h) echo '<a class="chip' . ($h == $hari ? ' on' : '') . '" href="?p=analitik&hari=' . $h . '">' . $h . ' hari</a>'; echo '</div>';
    $ok = "status_pembayaran='lunas' AND status_pesanan NOT IN ('dibatalkan','dikembalikan')";
    $vis = q('SELECT DATE(waktu) d, COUNT(*) pv, COUNT(DISTINCT ip_hash) uv FROM kunjungan WHERE DATE(waktu)>=? GROUP BY DATE(waktu) ORDER BY d DESC', [$dari])->fetchAll();
    $jual = q("SELECT DATE(tanggal_pesanan) d, COUNT(*) n, SUM(total_bayar) s FROM pesanan WHERE DATE(tanggal_pesanan)>=? AND $ok GROUP BY DATE(tanggal_pesanan) ORDER BY d DESC", [$dari])->fetchAll();
    $pv = array_sum(array_column($vis, 'pv')); $uv = array_sum(array_column($vis, 'uv')); $om = array_sum(array_column($jual, 's')); $np = array_sum(array_column($jual, 'n'));
    echo '<div class="g" style="grid-template-columns:repeat(2,1fr)">';
    foreach (['Kunjungan halaman' => $pv, 'Pengunjung (unik/hari)' => $uv, 'Pesanan lunas' => $np, 'Penjualan' => rp($om)] as $l => $v) echo '<div class="card"><span class="mut">' . $l . '</span><div class="big">' . $v . '</div></div>'; echo '</div>';
    echo '<h2>Laporan pengunjung</h2>'; $mx = max(1, ...array_merge([1], array_column($vis, 'pv'))); $rows = [];
    foreach ($vis as $v) $rows[] = [date('d/m/Y', strtotime($v['d'])), $v['uv'], $v['pv'], m_bar($v['pv'], $mx)];
    echo m_tabel(['Tanggal', 'Unik', 'Halaman', ''], $rows);
    $hal = q('SELECT halaman, COUNT(*) n FROM kunjungan WHERE DATE(waktu)>=? GROUP BY halaman ORDER BY n DESC LIMIT 10', [$dari])->fetchAll(); $rows = []; foreach ($hal as $x) $rows[] = [h($x['halaman']), $x['n']];
    echo '<h2 style="margin-top:18px">Halaman terpopuler</h2>' . m_tabel(['Halaman', 'Kunjungan'], $rows);
    echo '<h2 style="margin-top:18px">Laporan penjualan</h2>'; $mx = max(1, ...array_merge([1], array_map('floatval', array_column($jual, 's')))); $rows = [];
    foreach ($jual as $j) $rows[] = [date('d/m/Y', strtotime($j['d'])), $j['n'], rp($j['s']), m_bar($j['s'], $mx)];
    echo m_tabel(['Tanggal', 'Pesanan', 'Penjualan', ''], $rows);
    $top = q("SELECT d.nama_produk, SUM(d.kuantitas) q, SUM(d.subtotal) s FROM detail_pesanan d JOIN pesanan p ON p.id=d.pesanan_id WHERE DATE(p.tanggal_pesanan)>=? AND p.$ok GROUP BY d.nama_produk ORDER BY q DESC LIMIT 10", [$dari])->fetchAll(); $rows = []; $n = 1;
    foreach ($top as $t) $rows[] = [$n++, h($t['nama_produk']), $t['q'], rp($t['s'])];
    echo '<h2 style="margin-top:18px">Produk terlaris</h2>' . m_tabel(['#', 'Menu', 'Terjual', 'Omzet'], $rows);
}
function tambahan_dash() { // ringkasan tambahan di Beranda staf
    global $me, $ACL;
    $c = function ($sql) { try { return (int)q($sql)->fetchColumn(); } catch (Throwable $e) { return 0; } };
    $t = fn($h, $l, $n) => '<div class="card row"><span>' . $l . '</span>' . (in_array($me['peran'], $ACL[$h]) ? '<a href="?p=' . $h . '"><b>' . $n . '</b> →</a>' : '<b>' . $n . '</b>') . '</div>';
    echo '<h2 style="margin-top:18px">Perlu perhatian</h2>';
    echo $t('stok', 'Menu dengan stok menipis/habis', $c("SELECT COUNT(*) FROM produk WHERE status='aktif' AND stok<=stok_minimum"));
    echo $t('pesanan', 'Pesanan diproses (belum dikirim/selesai)', $c("SELECT COUNT(*) FROM pesanan WHERE status_pesanan='diproses'"));
    echo $t('pengiriman', 'Pengiriman sedang berjalan', $c("SELECT COUNT(*) FROM pengiriman WHERE status IN ('disiapkan','dikirim')"));
    echo $t('retur', 'Pengajuan retur/tukar baru', $c("SELECT COUNT(*) FROM retur WHERE status='diajukan'"));
    echo $t('crm', 'Lead baru', $c("SELECT COUNT(*) FROM crm_leads WHERE status='baru'"));
}
function tambahan_keuangan() { // laporan pendapatan & pengeluaran 12 bulan
    echo '<h2 style="margin-top:22px">Laporan pendapatan & pengeluaran (12 bulan terakhir)</h2>';
    $rows = []; $tp = $tk = 0;
    foreach (q('SELECT * FROM v_laba_rugi_bulanan ORDER BY periode DESC LIMIT 12')->fetchAll() as $r) {
        $k = $r['hpp'] + $r['beban_operasional']; $tp += $r['omzet']; $tk += $k;
        $rows[] = [h($r['periode']), rp($r['omzet']), rp($r['hpp']), rp($r['beban_operasional']), rp($k), '<b class="' . ($r['laba_bersih'] >= 0 ? 'ok' : 'bad') . '">' . rp($r['laba_bersih']) . '</b>'];
    }
    $rows[] = ['<b>Total</b>', '<b>' . rp($tp) . '</b>', '', '', '<b>' . rp($tk) . '</b>', '<b>' . rp($tp - $tk) . '</b>'];
    echo m_tabel(['Periode', 'Pendapatan', 'HPP', 'Beban operasional', 'Total pengeluaran', 'Laba bersih'], $rows) . '<p><button class="gh" onclick="window.print()">Cetak laporan</button></p>';
}
function halaman_baru($p) { // dipanggil index.php setelah semua blok halaman lama
    global $me;
    if ($me['peran'] == 'pelanggan') track($p);
    $peta = ['kategori' => 'a_kategori', 'pelanggan' => 'a_pelanggan', 'pengiriman' => 'a_pengiriman', 'pembayaran' => 'a_pembayaran', 'stok' => 'a_stok', 'pesanan' => 'a_pesanan', 'retur' => 'a_retur', 'pengguna' => 'a_pengguna', 'web' => 'a_web', 'konten' => 'a_konten', 'crm' => 'a_crm', 'analitik' => 'a_analitik', 'wishlist' => 'p_wishlist', 'akun' => 'p_akun'];
    if (in_array($p, PUBLIK)) isi_publik($p);
    elseif (isset($peta[$p])) $peta[$p]();
    elseif ($p == 'dash') tambahan_dash();
    elseif ($p == 'keuangan') tambahan_keuangan();
}

// ================================================================= AKSI POST
function aksi_baru($a) { // return false jika aksi bukan milik modul ini
    global $pdo, $me;
    switch ($a) {
    case 'kontak': simpan_kontak(); kembali('Pesan terkirim. Tim kami akan menghubungi Anda.');

    // ---------- pelanggan ----------
    case 'wish':
        wajib_pelanggan(); $id = (int)$_POST['id'];
        if (q('SELECT 1 FROM wishlist WHERE pengguna_id=? AND produk_id=?', [$me['id'], $id])->fetch()) { q('DELETE FROM wishlist WHERE pengguna_id=? AND produk_id=?', [$me['id'], $id]); kembali('Dihapus dari wishlist.'); }
        q('INSERT INTO wishlist(pengguna_id,produk_id) VALUES(?,?)', [$me['id'], $id]); kembali('Disimpan ke wishlist ♥');
    case 'akun_profil':
        wajib_pelanggan(); $n = trim($_POST['nama'] ?? ''); if (!$n) throw new Exception('Nama tidak boleh kosong.');
        q('UPDATE pengguna SET nama_lengkap=?,no_telp=?,alamat=? WHERE id=?', [$n, trim($_POST['telp'] ?? '') ?: null, trim($_POST['alamat'] ?? '') ?: null, $me['id']]);
        $_SESSION['u'] = q('SELECT * FROM pengguna WHERE id=?', [$me['id']])->fetch(); kembali('Profil diperbarui.');
    case 'akun_sandi':
        wajib_pelanggan(); $u = q('SELECT kata_sandi FROM pengguna WHERE id=?', [$me['id']])->fetch();
        if (!password_verify($_POST['lama'] ?? '', $u['kata_sandi'])) throw new Exception('Kata sandi lama salah.');
        if (strlen($_POST['baru'] ?? '') < 6) throw new Exception('Kata sandi baru minimal 6 karakter.');
        if ($_POST['baru'] !== ($_POST['baru2'] ?? '')) throw new Exception('Konfirmasi kata sandi baru tidak cocok.');
        q('UPDATE pengguna SET kata_sandi=? WHERE id=?', [password_hash($_POST['baru'], PASSWORD_DEFAULT), $me['id']]); kembali('Kata sandi berhasil diganti.');
    case 'akun_notif':
        wajib_pelanggan(); q('UPDATE pengguna SET notif_pesanan=?,notif_promo=?,notif_email=? WHERE id=?', [isset($_POST['notif_pesanan']) ? 1 : 0, isset($_POST['notif_promo']) ? 1 : 0, isset($_POST['notif_email']) ? 1 : 0, $me['id']]);
        $_SESSION['u'] = q('SELECT * FROM pengguna WHERE id=?', [$me['id']])->fetch(); kembali('Preferensi notifikasi disimpan.');
    case 'notif_baca': wajib_pelanggan(); q('UPDATE notifikasi SET dibaca=1 WHERE pengguna_id=?', [$me['id']]); kembali('Semua notifikasi ditandai dibaca.');
    case 'alamat_simpan':
        wajib_pelanggan(); $l = trim($_POST['label'] ?? ''); $al = trim($_POST['alamat'] ?? ''); if (!$l || !$al) throw new Exception('Isi label dan alamat.');
        $ut = isset($_POST['utama']) ? 1 : 0; if ($ut) q('UPDATE alamat_pengiriman SET utama=0 WHERE pengguna_id=?', [$me['id']]);
        q('INSERT INTO alamat_pengiriman(pengguna_id,label,alamat,utama) VALUES(?,?,?,?)', [$me['id'], $l, $al, $ut]); kembali('Alamat ditambahkan.');
    case 'alamat_hapus': wajib_pelanggan(); q('DELETE FROM alamat_pengiriman WHERE id=? AND pengguna_id=?', [(int)$_POST['id'], $me['id']]); kembali('Alamat dihapus.');
    case 'testi_kirim':
        wajib_pelanggan(); $isi = trim($_POST['isi'] ?? ''); $rt = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        if (strlen($isi) < 5) throw new Exception('Tulis testimoni minimal 5 karakter.');
        if (!q("SELECT COUNT(*) FROM pesanan WHERE pengguna_id=? AND status_pembayaran='lunas'", [$me['id']])->fetchColumn()) throw new Exception('Selesaikan satu pesanan dulu.');
        q('INSERT INTO testimoni(pengguna_id,rating,isi) VALUES(?,?,?)', [$me['id'], $rt, $isi]); kembali('Terima kasih! Testimoni Anda tampil setelah disetujui admin.');
    case 'batal_pesanan':
        wajib_pelanggan(); $o = q("SELECT id FROM pesanan WHERE id=? AND pengguna_id=? AND status_pesanan='menunggu_pembayaran'", [(int)$_POST['id'], $me['id']])->fetch();
        if (!$o) throw new Exception('Pesanan tidak dapat dibatalkan.'); ubah_status_pesanan($o['id'], 'dibatalkan'); kembali('Pesanan dibatalkan.');
    case 'konfirmasi_cod':
        wajib_pelanggan(); $pdo->beginTransaction();
        $o = q("SELECT * FROM pesanan WHERE id=? AND pengguna_id=? AND metode_pembayaran='cod' AND status_pesanan='menunggu_pembayaran' FOR UPDATE", [(int)$_POST['id'], $me['id']])->fetch();
        if (!$o) throw new Exception('Pesanan COD tidak ditemukan atau sudah diproses.');
        $its = q('SELECT * FROM detail_pesanan WHERE pesanan_id=?', [$o['id']])->fetchAll();
        foreach ($its as $it) { $r = q('SELECT stok FROM produk WHERE id=? FOR UPDATE', [$it['produk_id']])->fetch(); if (!$r || $r['stok'] < $it['kuantitas']) throw new Exception('Maaf, stok ' . $it['nama_produk'] . ' tidak cukup.'); }
        foreach ($its as $it) {
            $b = q('SELECT stok FROM produk WHERE id=?', [$it['produk_id']])->fetch()['stok'];
            q('UPDATE produk SET stok=stok-? WHERE id=?', [$it['kuantitas'], $it['produk_id']]);
            q("INSERT INTO mutasi_stok(produk_id,jenis_mutasi,jumlah,stok_sebelum,stok_sesudah,nomor_referensi,pengguna_id) VALUES(?,'keluar_penjualan',?,?,?,?,?)", [$it['produk_id'], -$it['kuantitas'], $b, $b - $it['kuantitas'], $o['no_pesanan'], $me['id']]);
        }
        q("UPDATE pesanan SET status_pesanan='diproses' WHERE id=?", [$o['id']]); buat_pengiriman($o); $pdo->commit();
        notif($me['id'], 'Pesanan COD ' . $o['no_pesanan'] . ' dikonfirmasi', 'Siapkan uang tunai saat kurir tiba.'); kembali('Pesanan COD dikonfirmasi.');
    case 'retur_ajukan':
        wajib_pelanggan(); $o = q("SELECT * FROM pesanan WHERE id=? AND pengguna_id=? AND status_pesanan='selesai' AND status_pembayaran='lunas'", [(int)$_POST['id'], $me['id']])->fetch();
        if (!$o) throw new Exception('Pesanan tidak memenuhi syarat retur.');
        if (strtotime($o['tanggal_pesanan']) < strtotime('-' . HARI_RETUR . ' days')) throw new Exception('Batas pengajuan retur ' . HARI_RETUR . ' hari sudah lewat.');
        if (q('SELECT 1 FROM retur WHERE pesanan_id=?', [$o['id']])->fetch()) throw new Exception('Pesanan ini sudah pernah diajukan.');
        $alasan = trim($_POST['alasan'] ?? ''); if (strlen($alasan) < 5) throw new Exception('Tulis alasan minimal 5 karakter.');
        q('INSERT INTO retur(pesanan_id,pengguna_id,jenis,alasan) VALUES(?,?,?,?)', [$o['id'], $me['id'], $_POST['jenis'] == 'penukaran' ? 'penukaran' : 'pengembalian', $alasan]); kembali('Pengajuan terkirim. Kami akan menghubungi Anda.');

    // ---------- kategori ----------
    case 'kat_simpan':
        izin('kategori'); $id = (int)$_POST['id']; $n = trim($_POST['nama'] ?? ''); if (!$n) throw new Exception('Isi nama kategori.'); $g = simpan_foto($_FILES['gambar'] ?? [], $n);
        if ($id) { q('UPDATE kategori SET nama_kategori=?,urutan=? WHERE id=?', [$n, (int)$_POST['urutan'], $id]); if ($g) q('UPDATE kategori SET gambar=? WHERE id=?', [$g, $id]); }
        else q('INSERT INTO kategori(nama_kategori,urutan,gambar) VALUES(?,?,?)', [$n, (int)$_POST['urutan'], $g]);
        kembali('Kategori disimpan.');
    case 'kat_hapus':
        izin('kategori'); if (q('SELECT COUNT(*) FROM produk WHERE kategori_id=?', [(int)$_POST['id']])->fetchColumn()) throw new Exception('Kategori masih punya menu. Pindahkan/hapus menunya dulu.');
        q('DELETE FROM kategori WHERE id=?', [(int)$_POST['id']]); kembali('Kategori dihapus.');

    // ---------- pelanggan & pengguna ----------
    case 'user_simpan':
        $tipe = ($_POST['tipe'] ?? '') == 'staf' ? 'staf' : 'pelanggan'; izin($tipe == 'staf' ? 'pengguna' : 'pelanggan');
        $id = (int)$_POST['id']; $n = trim($_POST['nama'] ?? ''); $e = trim($_POST['email'] ?? ''); $sd = $_POST['sandi'] ?? '';
        if (!$n || !filter_var($e, FILTER_VALIDATE_EMAIL)) throw new Exception('Isi nama dan email yang valid.');
        if (q('SELECT id FROM pengguna WHERE email=? AND id<>?', [$e, $id])->fetch()) throw new Exception('Email sudah dipakai pengguna lain.');
        $peran = $tipe == 'staf' ? (in_array($_POST['peran'] ?? '', ['superadmin', 'gudang', 'kasir']) ? $_POST['peran'] : 'kasir') : 'pelanggan'; $aktif = (int)($_POST['aktif'] ?? 1) ? 1 : 0;
        $tel = trim($_POST['telp'] ?? '') ?: null; $al = trim($_POST['alamat'] ?? '') ?: null;
        if ($id) {
            $cek = q('SELECT peran FROM pengguna WHERE id=?', [$id])->fetch();
            if (!$cek || ($tipe == 'staf') == ($cek['peran'] == 'pelanggan')) throw new Exception('Data tidak ditemukan.');
            if ($id == $me['id'] && ($peran != $me['peran'] || !$aktif)) throw new Exception('Anda tidak dapat mengubah peran atau menonaktifkan akun sendiri.');
            q('UPDATE pengguna SET nama_lengkap=?,email=?,no_telp=?,alamat=?,peran=?,status_aktif=? WHERE id=?', [$n, $e, $tel, $al, $peran, $aktif, $id]);
            if ($sd !== '') { if (strlen($sd) < 6) throw new Exception('Kata sandi minimal 6 karakter.'); q('UPDATE pengguna SET kata_sandi=? WHERE id=?', [password_hash($sd, PASSWORD_DEFAULT), $id]); }
            kembali('Data pengguna diperbarui.');
        }
        if (strlen($sd) < 6) throw new Exception('Kata sandi minimal 6 karakter.');
        q('INSERT INTO pengguna(nama_lengkap,email,kata_sandi,no_telp,alamat,peran,status_aktif) VALUES(?,?,?,?,?,?,?)', [$n, $e, password_hash($sd, PASSWORD_DEFAULT), $tel, $al, $peran, $aktif]); kembali('Pengguna ditambahkan.');
    case 'user_hapus':
        $tipe = ($_POST['tipe'] ?? '') == 'staf' ? 'staf' : 'pelanggan'; izin($tipe == 'staf' ? 'pengguna' : 'pelanggan'); $id = (int)$_POST['id'];
        if ($id == $me['id']) throw new Exception('Anda tidak dapat menghapus akun sendiri.');
        $cek = q('SELECT peran FROM pengguna WHERE id=?', [$id])->fetch(); if (!$cek || ($tipe == 'staf') == ($cek['peran'] == 'pelanggan')) throw new Exception('Data tidak ditemukan.');
        try { q('DELETE FROM pengguna WHERE id=?', [$id]); kembali('Pengguna dihapus.'); }
        catch (PDOException $e) { q('UPDATE pengguna SET status_aktif=0 WHERE id=?', [$id]); kembali('Pengguna punya riwayat transaksi, jadi dinonaktifkan (tidak dihapus).'); }
    case 'akses_simpan':
        izin('pengguna');
        foreach (['dash', 'produk', 'kasir', 'keuangan', 'warehouse', 'pesanan', 'kategori', 'pelanggan', 'pengiriman', 'pembayaran', 'stok', 'retur', 'crm', 'analitik', 'konten', 'web'] as $h) foreach (['gudang', 'kasir'] as $r)
            q('INSERT INTO hak_akses(peran,halaman,boleh) VALUES(?,?,?) ON DUPLICATE KEY UPDATE boleh=VALUES(boleh)', [$r, $h, isset($_POST['h'][$h][$r]) ? 1 : 0]);
        kembali('Hak akses disimpan.');

    // ---------- pengiriman & kurir ----------
    case 'kirim_simpan':
        izin('pengiriman'); $g = q('SELECT * FROM pengiriman WHERE id=?', [(int)$_POST['id']])->fetch(); if (!$g) throw new Exception('Pengiriman tidak ditemukan.');
        $st = $_POST['status'] ?? ''; if (!in_array($st, ['disiapkan', 'dikirim', 'terkirim', 'gagal', 'dibatalkan'])) throw new Exception('Status tidak valid.');
        q('UPDATE pengiriman SET status=?,no_resi=?,catatan=? WHERE id=?', [$st, trim($_POST['resi'] ?? '') ?: null, trim($_POST['catatan'] ?? '') ?: null, $g['id']]);
        if ($st != $g['status']) { if ($st == 'dikirim') ubah_status_pesanan($g['pesanan_id'], 'dikirim'); if ($st == 'terkirim') ubah_status_pesanan($g['pesanan_id'], 'selesai'); }
        kembali('Pengiriman diperbarui.');
    case 'kirim_tambah':
        izin('pengiriman'); $o = q("SELECT * FROM pesanan WHERE id=? AND metode_pengiriman='delivery'", [(int)$_POST['pesanan']])->fetch(); if (!$o) throw new Exception('Pesanan tidak valid.');
        if (q('SELECT 1 FROM pengiriman WHERE pesanan_id=?', [$o['id']])->fetch()) throw new Exception('Pesanan sudah punya pengiriman.'); buat_pengiriman($o); kembali('Pengiriman dibuat.');
    case 'kirim_hapus': izin('pengiriman'); q('DELETE FROM pengiriman WHERE id=?', [(int)$_POST['id']]); kembali('Data pengiriman dihapus.');
    case 'kurir_simpan':
        izin('pengiriman'); $id = (int)$_POST['id']; $n = trim($_POST['nama'] ?? ''); $b = (float)($_POST['biaya'] ?? 0); if (!$n || $b < 0) throw new Exception('Isi nama kurir dan biaya.');
        if (q('SELECT 1 FROM kurir WHERE nama=? AND id<>?', [$n, $id])->fetch()) throw new Exception('Nama kurir sudah ada.');
        if ($id) q('UPDATE kurir SET nama=?,biaya=?,aktif=? WHERE id=?', [$n, $b, isset($_POST['aktif']) ? 1 : 0, $id]); else q('INSERT INTO kurir(nama,biaya,aktif) VALUES(?,?,?)', [$n, $b, isset($_POST['aktif']) ? 1 : 0]);
        kembali('Kurir disimpan.');
    case 'kurir_hapus': izin('pengiriman'); q('DELETE FROM kurir WHERE id=?', [(int)$_POST['id']]); kembali('Kurir dihapus (pesanan lama tetap tersimpan).');

    // ---------- pembayaran ----------
    case 'metode_simpan':
        izin('pembayaran'); $id = (int)$_POST['id']; $n = trim($_POST['nama'] ?? ''); if (!$n) throw new Exception('Isi nama metode.');
        if ($id) q('UPDATE metode_pembayaran SET nama=?,keterangan=?,aktif=? WHERE id=?', [$n, trim($_POST['ket'] ?? '') ?: null, isset($_POST['aktif']) ? 1 : 0, $id]);
        else {
            $k = trim($_POST['kode'] ?? ''); if (!preg_match('/^[a-z0-9_]{2,30}$/', $k)) throw new Exception('Kode: huruf kecil, angka, atau _ (2-30 karakter).');
            if (q('SELECT 1 FROM metode_pembayaran WHERE kode=?', [$k])->fetch()) throw new Exception('Kode sudah ada.');
            q('INSERT INTO metode_pembayaran(kode,nama,keterangan,aktif) VALUES(?,?,?,?)', [$k, $n, trim($_POST['ket'] ?? '') ?: null, isset($_POST['aktif']) ? 1 : 0]);
        }
        kembali('Metode pembayaran disimpan.');
    case 'metode_hapus':
        izin('pembayaran'); $m = q('SELECT kode FROM metode_pembayaran WHERE id=?', [(int)$_POST['id']])->fetch(); if (!$m) throw new Exception('Tidak ditemukan.');
        if (q('SELECT COUNT(*) FROM pesanan WHERE metode_pembayaran=?', [$m['kode']])->fetchColumn()) { q('UPDATE metode_pembayaran SET aktif=0 WHERE id=?', [(int)$_POST['id']]); kembali('Metode sudah dipakai pesanan, jadi dinonaktifkan.'); }
        q('DELETE FROM metode_pembayaran WHERE id=?', [(int)$_POST['id']]); kembali('Metode dihapus.');
    case 'cod_lunas':
        izin('pembayaran'); $pdo->beginTransaction();
        $o = q("SELECT * FROM pesanan WHERE id=? AND metode_pembayaran='cod' AND status_pembayaran<>'lunas' AND status_pesanan IN ('diproses','dikirim','selesai') FOR UPDATE", [(int)$_POST['id']])->fetch();
        if (!$o) throw new Exception('Pesanan COD tidak ditemukan atau sudah lunas.');
        $hpp = 0; foreach (q('SELECT hpp_satuan,kuantitas FROM detail_pesanan WHERE pesanan_id=?', [$o['id']])->fetchAll() as $it) $hpp += $it['hpp_satuan'] * $it['kuantitas'];
        $no = $o['no_pesanan'];
        jurnal('JRN-' . $no, '102', $o['total_bayar'], 0, 'Penjualan ' . $no, $no); jurnal('JRN-' . $no, '401', 0, $o['total_bayar'], 'Penjualan ' . $no, $no);
        jurnal('JRN-' . $no . '-H', '501', $hpp, 0, 'HPP ' . $no, $no); jurnal('JRN-' . $no . '-H', '103', 0, $hpp, 'HPP ' . $no, $no);
        q("UPDATE pesanan SET status_pembayaran='lunas', dibayar_pada=NOW() WHERE id=?", [$o['id']]); $pdo->commit(); kembali('Pembayaran COD ' . $no . ' tercatat lunas & masuk jurnal.');
    case 'bayar_batal':
        izin('pembayaran'); $o = q("SELECT id FROM pesanan WHERE id=? AND status_pesanan='menunggu_pembayaran'", [(int)$_POST['id']])->fetch(); if (!$o) throw new Exception('Hanya pesanan belum bayar yang dapat dibatalkan.');
        ubah_status_pesanan($o['id'], 'dibatalkan'); kembali('Pesanan dibatalkan.');

    // ---------- stok ----------
    case 'stok_tambah':
        izin('stok'); $qty = (int)$_POST['qty']; if ($qty <= 0) throw new Exception('Jumlah harus lebih dari 0.');
        $pdo->beginTransaction(); $r = q('SELECT id,stok FROM produk WHERE id=? FOR UPDATE', [(int)$_POST['id']])->fetch(); if (!$r) throw new Exception('Menu tidak ditemukan.');
        q('UPDATE produk SET stok=stok+? WHERE id=?', [$qty, $r['id']]);
        q("INSERT INTO mutasi_stok(produk_id,jenis_mutasi,jumlah,stok_sebelum,stok_sesudah,keterangan,pengguna_id) VALUES(?,'masuk_restock',?,?,?,?,?)", [$r['id'], $qty, $r['stok'], $r['stok'] + $qty, trim($_POST['ket'] ?? '') ?: 'Restock', $me['id']]);
        $pdo->commit(); kembali('Stok ditambah.');
    case 'stok_set':
        izin('stok'); $baru = max(0, (int)$_POST['stok']); $min = max(0, (int)$_POST['minimum']);
        $pdo->beginTransaction(); $r = q('SELECT id,stok FROM produk WHERE id=? FOR UPDATE', [(int)$_POST['id']])->fetch(); if (!$r) throw new Exception('Menu tidak ditemukan.');
        q('UPDATE produk SET stok=?,stok_minimum=? WHERE id=?', [$baru, $min, $r['id']]);
        if ($baru != $r['stok']) q("INSERT INTO mutasi_stok(produk_id,jenis_mutasi,jumlah,stok_sebelum,stok_sesudah,keterangan,pengguna_id) VALUES(?,'penyesuaian_opname',?,?,?,?,?)", [$r['id'], $baru - $r['stok'], $r['stok'], $baru, trim($_POST['ket'] ?? '') ?: 'Koreksi stok', $me['id']]);
        $pdo->commit(); kembali('Stok/minimum diperbarui.');

    // ---------- pesanan & retur ----------
    case 'status_pesanan': izin('pesanan'); ubah_status_pesanan((int)$_POST['id'], $_POST['status'] ?? ''); kembali('Status pesanan diperbarui.');
    case 'retur_proses':
        izin('retur'); $pdo->beginTransaction(); $r = q('SELECT * FROM retur WHERE id=? FOR UPDATE', [(int)$_POST['id']])->fetch(); if (!$r) throw new Exception('Pengajuan tidak ditemukan.');
        $st = $_POST['status'] ?? ''; $ok = ['diajukan' => ['disetujui', 'ditolak'], 'disetujui' => ['selesai', 'ditolak']][$r['status']] ?? [];
        if (!in_array($st, $ok)) throw new Exception('Perubahan status tidak valid.');
        $o = q('SELECT * FROM pesanan WHERE id=?', [$r['pesanan_id']])->fetch(); $refund = 0;
        if ($st == 'selesai' && $r['jenis'] == 'pengembalian') { $pdo->commit(); ubah_status_pesanan($o['id'], 'dikembalikan'); $pdo->beginTransaction(); $refund = $o['total_bayar']; }
        q('UPDATE retur SET status=?,catatan_admin=?,jumlah_refund=? WHERE id=?', [$st, trim($_POST['catatan'] ?? '') ?: null, $refund, $r['id']]); $pdo->commit();
        notif($r['pengguna_id'], 'Pengajuan ' . $r['jenis'] . ' ' . $o['no_pesanan'] . ': ' . $st); kembali('Pengajuan diproses.');

    // ---------- website & konten ----------
    case 'web_simpan':
        izin('web');
        foreach (['nama_toko', 'tagline', 'alamat', 'telepon', 'email', 'jam_buka', 'peta_embed', 'tentang', 'visi', 'misi', 'syarat', 'privasi'] as $k) q('INSERT INTO pengaturan(kunci,nilai) VALUES(?,?) ON DUPLICATE KEY UPDATE nilai=VALUES(nilai)', [$k, trim($_POST[$k] ?? '')]);
        foreach (['logo', 'favicon'] as $k) if ($f = simpan_aset($_FILES[$k] ?? [], $k)) q('INSERT INTO pengaturan(kunci,nilai) VALUES(?,?) ON DUPLICATE KEY UPDATE nilai=VALUES(nilai)', [$k, $f]);
        kembali('Pengaturan website disimpan.');
    case 'faq_simpan':
        izin('konten'); $id = (int)$_POST['id']; $d = [trim($_POST['tanya'] ?? ''), trim($_POST['jawab'] ?? ''), (int)$_POST['urut'], isset($_POST['aktif']) ? 1 : 0]; if (!$d[0] || !$d[1]) throw new Exception('Isi pertanyaan dan jawaban.');
        if ($id) q('UPDATE faq SET pertanyaan=?,jawaban=?,urut=?,aktif=? WHERE id=?', array_merge($d, [$id])); else q('INSERT INTO faq(pertanyaan,jawaban,urut,aktif) VALUES(?,?,?,?)', $d); kembali('FAQ disimpan.');
    case 'faq_hapus': izin('konten'); q('DELETE FROM faq WHERE id=?', [(int)$_POST['id']]); kembali('FAQ dihapus.');
    case 'blog_simpan':
        izin('konten'); $id = (int)$_POST['id']; $d = [trim($_POST['judul'] ?? ''), trim($_POST['ringkasan'] ?? '') ?: null, trim($_POST['isi'] ?? ''), isset($_POST['publish']) ? 1 : 0]; if (!$d[0] || !$d[2]) throw new Exception('Isi judul dan isi artikel.');
        if ($id) q('UPDATE blog SET judul=?,ringkasan=?,isi=?,publish=? WHERE id=?', array_merge($d, [$id])); else q('INSERT INTO blog(judul,ringkasan,isi,publish) VALUES(?,?,?,?)', $d); kembali('Artikel disimpan.');
    case 'blog_hapus': izin('konten'); q('DELETE FROM blog WHERE id=?', [(int)$_POST['id']]); kembali('Artikel dihapus.');
    case 'testi_status': izin('konten'); if (!in_array($_POST['status'] ?? '', ['menunggu', 'tampil', 'sembunyi'])) throw new Exception('Status tidak valid.'); q('UPDATE testimoni SET status=? WHERE id=?', [$_POST['status'], (int)$_POST['id']]); kembali('Testimoni diperbarui.');
    case 'testi_hapus': izin('konten'); q('DELETE FROM testimoni WHERE id=?', [(int)$_POST['id']]); kembali('Testimoni dihapus.');
    case 'voucher_simpan':
        izin('konten'); $id = (int)$_POST['id']; $kode = strtoupper(trim($_POST['kode'] ?? '')); if (!preg_match('/^[A-Z0-9]{3,20}$/', $kode)) throw new Exception('Kode voucher 3-20 huruf/angka.');
        $dt = [];
        if ($c = vk('jenis')) $dt[$c] = $_POST['jenis'] ?? '';
        if ($c = vk('nilai')) $dt[$c] = (float)($_POST['nilai'] ?? 0); else throw new Exception('Kolom nilai voucher tidak ditemukan di tabel voucher.');
        if ($c = vk('min')) $dt[$c] = (float)($_POST['min'] ?? 0);
        if ($c = vk('maks')) $dt[$c] = ($_POST['maks'] ?? '') !== '' ? (float)$_POST['maks'] : null;
        if ($c = vk('sampai')) $dt[$c] = ($_POST['sampai'] ?? '') ?: null;
        if ($c = vk('aktif')) $dt[$c] = isset($_POST['aktif']) ? 1 : 0;
        $kol = array_map(fn($c) => "`$c`", array_keys($dt));
        if ($id) q('UPDATE voucher SET ' . implode('=?,', $kol) . '=? WHERE id=?', array_merge(array_values($dt), [$id]));
        elseif (q('SELECT 1 FROM voucher WHERE kode=?', [$kode])->fetch()) throw new Exception('Kode voucher sudah ada.');
        else q('INSERT INTO voucher(kode,' . implode(',', $kol) . ') VALUES(?' . str_repeat(',?', count($dt)) . ')', array_merge([$kode], array_values($dt)));
        kembali('Voucher disimpan.');
    case 'voucher_hapus':
        izin('konten'); try { q('DELETE FROM voucher WHERE id=?', [(int)$_POST['id']]); kembali('Voucher dihapus.'); }
        catch (PDOException $e) { q('UPDATE voucher SET `' . (vk('aktif') ?: 'aktif') . '`=0 WHERE id=?', [(int)$_POST['id']]); kembali('Voucher tidak bisa dihapus, jadi dinonaktifkan.'); }

    // ---------- CRM ----------
    case 'crm_lead_tambah':
        izin('crm'); $n = trim($_POST['nama'] ?? ''); if (!$n) throw new Exception('Isi nama lead.');
        q("INSERT INTO crm_leads(nama,email,telp,sumber,status,pesan) VALUES(?,?,?,?,'baru',?)", [$n, trim($_POST['email'] ?? '') ?: null, trim($_POST['telp'] ?? '') ?: null, substr($_POST['sumber'] ?? 'lainnya', 0, 30), trim($_POST['pesan'] ?? '') ?: null]); kembali('Lead ditambahkan.');
    case 'crm_lead_status':
        izin('crm'); if (!in_array($_POST['status'] ?? '', ['baru', 'dihubungi', 'prospek', 'deal', 'batal'])) throw new Exception('Status tidak valid.'); q('UPDATE crm_leads SET status=? WHERE id=?', [$_POST['status'], (int)$_POST['id']]); kembali('Status lead diubah.');
    case 'crm_interaksi':
        izin('crm'); [$tp, $tid] = explode(':', ($_POST['target'] ?? '') . ':0'); $tid = (int)$tid; $cat = trim($_POST['catatan'] ?? '');
        if (!in_array($tp, ['L', 'P']) || !$tid || !$cat) throw new Exception('Pilih kontak dan isi catatan.');
        q('INSERT INTO crm_interaksi(lead_id,pengguna_id,jenis,catatan,staf_id) VALUES(?,?,?,?,?)', [$tp == 'L' ? $tid : null, $tp == 'P' ? $tid : null, substr($_POST['jenis'] ?? 'lainnya', 0, 20), $cat, $me['id']]); kembali('Interaksi dicatat.');
    }
    return false;
}