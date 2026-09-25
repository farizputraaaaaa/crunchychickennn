<?php
require 'config.php';
$p = $_GET['p'] ?? 'dash';
$NAMA = ['dash' => 'Dashboard', 'produk' => 'Produk & Stok', 'kasir' => 'Kasir', 'keuangan' => 'Keuangan', 'warehouse' => 'Warehouse'];
$ACL = ['dash' => ['superadmin', 'gudang', 'kasir'], 'produk' => ['superadmin', 'gudang'], 'kasir' => ['superadmin', 'kasir'],
        'keuangan' => ['superadmin'], 'warehouse' => ['superadmin', 'gudang']];
$CSS = '<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@400;600;800&display=swap" rel="stylesheet"><style>
:root{--bg:#f6f1e7;--card:#fffdf8;--ink:#2a1a10;--mut:#7a6a5c;--acc:#d9480f;--gold:#f2b134;--ok:#2f7d3b;--bad:#b3261e;--line:#e6dccb}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:15px "Bricolage Grotesque",system-ui,sans-serif}
a{color:inherit}button,.btn{font:inherit;cursor:pointer;border:0;border-radius:8px;padding:8px 14px;background:var(--acc);color:#fff;font-weight:600;text-decoration:none;display:inline-block}
.gh{background:transparent;color:var(--ink);border:1px solid var(--line)}.bad{color:var(--bad)}.ok{color:var(--ok)}.mut{color:var(--mut);font-size:13px}
input,select{font:inherit;padding:9px;border:1px solid var(--line);border-radius:8px;background:var(--card);color:var(--ink);width:100%}
label{font-size:13px;color:var(--mut);display:block;margin:8px 0 3px}
header{background:var(--acc);color:#fff;display:flex;align-items:center;gap:14px;padding:12px 20px}header b{font-size:19px}
.burger{background:transparent;font-size:24px;padding:2px 8px}
#side{position:fixed;top:0;left:-280px;width:270px;height:100%;background:var(--card);z-index:5;padding:18px 10px;transition:left .25s;display:flex;flex-direction:column;gap:4px;border-right:1px solid var(--line)}
body.open #side{left:0}#side a{padding:12px;border-radius:8px;text-decoration:none}#side a.on{background:var(--gold)}
main{max-width:1000px;margin:auto;padding:20px}h2{margin:0 0 12px;font-weight:800}
.card{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:14px;margin-bottom:10px}
.row{display:flex;justify-content:space-between;align-items:center;gap:10px}.g{display:grid;grid-template-columns:2fr 1fr;gap:16px}
@media(max-width:800px){.g{grid-template-columns:1fr}}
.chips{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}.chip{border:1px solid var(--line);border-radius:99px;padding:6px 14px;text-decoration:none;background:var(--card)}.chip.on{background:var(--ink);color:var(--bg)}
.big{font-size:30px;font-weight:800}form.i{display:inline}
.car{overflow:hidden;border-radius:14px;margin-bottom:16px}.trk{display:flex;transition:transform .5s}
.sl{min-width:100%;height:190px;padding:24px;color:#fff;display:flex;flex-direction:column;justify-content:flex-end;font-size:26px;font-weight:800;text-shadow:0 1px 6px #0008}
.msg{background:var(--ink);color:var(--bg);padding:10px 14px;border-radius:8px;margin-bottom:12px}
.login{max-width:360px;margin:12vh auto;padding:20px}
</style>';

if ($p == 'logout') { session_destroy(); header('Location: index.php'); exit; }

// ---------- LOGIN ----------
if (empty($_SESSION['u'])) {
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $u = q("SELECT * FROM pengguna WHERE email=? AND status_aktif=1 AND peran<>'pelanggan'", [trim($_POST['email'] ?? '')])->fetch();
        if ($u && password_verify($_POST['sandi'] ?? '', $u['kata_sandi'])) { session_regenerate_id(true); $_SESSION['u'] = $u; header('Location: index.php'); exit; }
        $err = 'Email atau kata sandi salah.';
    }
    echo '<!doctype html><meta charset=utf-8><meta name=viewport content="width=device-width,initial-scale=1"><title>Masuk - Crunchy Chicken</title>' . $CSS .
    '<form class="login" method=post><h1 style="font-weight:800;margin:0">Crunchy Chicken</h1><p class=mut>Masuk ke aplikasi toko dan ERP</p>' . ($err ? '<p class=bad>' . h($err) . '</p>' : '') .
    '<label>Email</label><input type=email name=email required><label>Kata sandi</label><input type=password name=sandi required><br><br><button style="width:100%">Masuk</button></form>';
    exit;
}
$me = $_SESSION['u'];
if (!isset($ACL[$p]) || !in_array($me['peran'], $ACL[$p])) { $p = 'dash'; }
$KAT = q('SELECT * FROM kategori ORDER BY urutan')->fetchAll();
$k = (int)($_GET['k'] ?? ($KAT[0]['id'] ?? 0));
$cart = &$_SESSION['c']; $cart = $cart ?? [];

// ---------- AKSI (POST) ----------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (($_POST['t'] ?? '') !== csrf()) die('Sesi tidak valid, muat ulang halaman.');
    if (!in_array($me['peran'], $ACL[$p])) die('Tidak punya akses.');
    global $pdo;
    try {
        $a = $_POST['a'] ?? '';
        if ($a == 'add_produk') {
            $n = trim($_POST['nama']);
            q('INSERT INTO produk(kategori_id,kode_produk,nama_produk,slug,harga_jual,harga_pokok,stok) VALUES(?,?,?,?,?,?,?)',
              [(int)$_POST['kat'], trim($_POST['kode']), $n, slug($n) . '-' . substr(uniqid(), -4), (float)$_POST['harga'], (float)$_POST['hpp'], (int)$_POST['stok']]);
            flash('Menu ditambahkan.');
        }
        if ($a == 'stok') {
            $pdo->beginTransaction();
            $r = q('SELECT id,stok FROM produk WHERE id=? FOR UPDATE', [(int)$_POST['id']])->fetch();
            $d = (int)$_POST['d']; $baru = max(0, $r['stok'] + $d); $d = $baru - $r['stok'];
            q('UPDATE produk SET stok=? WHERE id=?', [$baru, $r['id']]);
            q('INSERT INTO mutasi_stok(produk_id,jenis_mutasi,jumlah,stok_sebelum,stok_sesudah,keterangan,pengguna_id) VALUES(?,?,?,?,?,?,?)',
              [$r['id'], $d >= 0 ? 'masuk_restock' : 'penyesuaian_opname', $d, $r['stok'], $baru, 'Ubah stok manual', $me['id']]);
            $pdo->commit(); flash('Stok diperbarui.');
        }
        if ($a == 'del_produk') {
            try { q('DELETE FROM produk WHERE id=?', [(int)$_POST['id']]); flash('Menu dihapus.'); }
            catch (PDOException $e) { q("UPDATE produk SET status='nonaktif' WHERE id=?", [(int)$_POST['id']]); flash('Menu sudah punya riwayat penjualan, jadi dinonaktifkan (tidak dihapus).'); }
        }
        if ($a == 'cart') {
            $id = (int)$_POST['id']; $n = ($cart[$id] ?? 0) + (int)$_POST['d'];
            if ($n > 0) $cart[$id] = $n; else unset($cart[$id]);
            header('Location: ' . $_SERVER['REQUEST_URI']); exit;
        }
        if ($a == 'bayar') {
            if (!$cart) throw new Exception('Keranjang kosong.');
            $pdo->beginTransaction();
            $items = []; $tot = 0; $hpp = 0;
            foreach ($cart as $id => $n) {
                $r = q("SELECT * FROM produk WHERE id=? AND status='aktif' FOR UPDATE", [$id])->fetch();
                if (!$r || $r['stok'] < $n) throw new Exception('Stok ' . ($r['nama_produk'] ?? 'menu') . ' tidak cukup.');
                $items[] = [$r, $n]; $tot += $r['harga_jual'] * $n; $hpp += $r['harga_pokok'] * $n;
            }
            $m = $_POST['metode'] == 'transfer_bank' ? 'transfer_bank' : 'qris';
            $no = 'ORD-' . date('Ymd') . '-' . str_pad(q('SELECT COUNT(*)+1 FROM pesanan WHERE DATE(tanggal_pesanan)=?', [date('Y-m-d')])->fetchColumn(), 3, '0', STR_PAD_LEFT);
            q("INSERT INTO pesanan(no_pesanan,kasir_id,total_belanja,total_bayar,metode_pembayaran,status_pembayaran,dibayar_pada,status_pesanan) VALUES(?,?,?,?,?,'lunas',NOW(),'selesai')", [$no, $me['id'], $tot, $tot, $m]);
            $oid = $pdo->lastInsertId();
            foreach ($items as [$r, $n]) {
                q('INSERT INTO detail_pesanan(pesanan_id,produk_id,nama_produk,kuantitas,harga_satuan,hpp_satuan,subtotal) VALUES(?,?,?,?,?,?,?)', [$oid, $r['id'], $r['nama_produk'], $n, $r['harga_jual'], $r['harga_pokok'], $r['harga_jual'] * $n]);
                q('UPDATE produk SET stok=stok-? WHERE id=?', [$n, $r['id']]);
                q("INSERT INTO mutasi_stok(produk_id,jenis_mutasi,jumlah,stok_sebelum,stok_sesudah,nomor_referensi,pengguna_id) VALUES(?,'keluar_penjualan',?,?,?,?,?)", [$r['id'], -$n, $r['stok'], $r['stok'] - $n, $no, $me['id']]);
            }
            jurnal('JRN-' . $no, '102', $tot, 0, 'Penjualan ' . $no, $no); jurnal('JRN-' . $no, '401', 0, $tot, 'Penjualan ' . $no, $no);
            jurnal('JRN-' . $no . '-H', '501', $hpp, 0, 'HPP ' . $no, $no); jurnal('JRN-' . $no . '-H', '103', 0, $hpp, 'HPP ' . $no, $no);
            $pdo->commit(); $cart = [];
            flash("Pembayaran $no berhasil (" . rp($tot) . ').');
        }
        if ($a == 'beban') {
            $j = (float)$_POST['jumlah']; if ($j <= 0) throw new Exception('Isi jumlah beban.');
            $no = 'JRN-B' . date('YmdHis');
            jurnal($no, $_POST['akun'], $j, 0, trim($_POST['ket']) ?: 'Beban operasional', null); jurnal($no, '101', 0, $j, trim($_POST['ket']) ?: 'Beban operasional', null);
            flash('Beban operasional dicatat.');
        }
        if ($a == 'terima') {
            $qty = (float)$_POST['qty']; $hg = (float)$_POST['harga']; if ($qty <= 0) throw new Exception('Isi jumlah bahan.');
            $pdo->beginTransaction();
            $b = q('SELECT * FROM bahan_baku WHERE id=? FOR UPDATE', [(int)$_POST['bahan']])->fetch();
            $no = 'SUP-' . date('YmdHis'); $tot = $qty * $hg;
            q('INSERT INTO penerimaan_bahan(no_penerimaan,supplier_id,tanggal_terima,no_faktur,total_nilai,pengguna_id) VALUES(?,?,?,?,?,?)', [$no, (int)$_POST['sup'], $_POST['tgl'], trim($_POST['faktur']) ?: null, $tot, $me['id']]);
            q('INSERT INTO detail_penerimaan_bahan(penerimaan_id,bahan_id,kuantitas,harga_satuan,subtotal) VALUES(?,?,?,?,?)', [$pdo->lastInsertId(), $b['id'], $qty, $hg, $tot]);
            q('UPDATE bahan_baku SET stok=stok+?,harga_terakhir=? WHERE id=?', [$qty, $hg, $b['id']]);
            q("INSERT INTO mutasi_bahan(bahan_id,jenis_mutasi,jumlah,stok_sebelum,stok_sesudah,nomor_referensi,pengguna_id) VALUES(?,'masuk_supply',?,?,?,?,?)", [$b['id'], $qty, $b['stok'], $b['stok'] + $qty, $no, $me['id']]);
            jurnal('JRN-' . $no, '103', $tot, 0, 'Supply ' . $b['nama_bahan'], $no); jurnal('JRN-' . $no, '101', 0, $tot, 'Supply ' . $b['nama_bahan'], $no);
            $pdo->commit(); flash('Supply bahan tercatat.');
        }
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $_SESSION['m'] = $e->getMessage(); header('Location: ' . $_SERVER['REQUEST_URI']); exit; }
}

function chips($p, $k) { global $KAT; echo '<div class="chips">'; foreach ($KAT as $c) echo '<a class="chip' . ($c['id'] == $k ? ' on' : '') . '" href="?p=' . $p . '&k=' . $c['id'] . '">' . h($c['nama_kategori']) . '</a>'; echo '</div>'; }
function T() { return '<input type=hidden name=t value="' . csrf() . '">'; }
$msg = $_SESSION['m'] ?? ''; unset($_SESSION['m']);
?>
<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= h($NAMA[$p]) ?> - Crunchy Chicken</title><?= $CSS ?>
<body>
<header><button class="burger" aria-label="Buka menu" onclick="document.body.classList.toggle('open')">☰</button><b>Crunchy Chicken</b><span style="margin-left:auto" class="mut"><span style="color:#fff"><?= h($me['nama_lengkap']) ?> (<?= h($me['peran']) ?>)</span></span></header>
<nav id="side"><h2 style="padding:0 12px">Menu</h2>
<?php foreach ($NAMA as $c => $n) if (in_array($me['peran'], $ACL[$c])) echo '<a class="' . ($c == $p ? 'on' : '') . '" href="?p=' . $c . '">' . $n . '</a>'; ?>
<a href="?p=logout" style="margin-top:auto">Keluar</a></nav>
<main><h2><?= h($NAMA[$p]) ?></h2><?php if ($msg) echo '<div class="msg">' . h($msg) . '</div>';

// ---------- DASHBOARD ----------
if ($p == 'dash') {
    $t = date('Y-m-d');
    $o = q("SELECT COALESCE(SUM(total_belanja),0) s, COUNT(*) n FROM pesanan WHERE DATE(tanggal_pesanan)=? AND status_pesanan IN ('diproses','dikirim','selesai')", [$t])->fetch();
    $top = q('SELECT nama_produk, jumlah_terjual FROM v_penjualan_harian_menu WHERE tanggal=? ORDER BY jumlah_terjual DESC LIMIT 5', [$t])->fetchAll();
    $sl = [['Ayam crispy baru', '#d9480f,#f2b134'], ['Paket Hemat 1 & 2', '#7a2e0e,#d9480f'], ['Ayam geprek pedas', '#2f7d3b,#f2b134']];
    // Taruh foto di folder img/slide1.jpg, slide2.jpg, slide3.jpg (gradien tampil jika foto belum ada)
    echo '<div class="car"><div class="trk" id="trk">';
    foreach ($sl as $i => $s) echo '<div class="sl" style="background:url(img/slide' . ($i + 1) . '.jpg) center/cover,linear-gradient(135deg,' . $s[1] . ')">' . $s[0] . '</div>';
    echo '</div></div><script>let i=0;setInterval(()=>{i=(i+1)%3;document.getElementById("trk").style.transform="translateX(-"+i*100+"%)"},1000)</script>';
    echo '<div class="card"><span class="mut">Penjualan hari ini</span><div class="big">' . rp($o['s']) . '</div><span class="mut">' . $o['n'] . ' pesanan</span></div><h2>5 menu terlaris hari ini</h2>';
    foreach ($top as $i => $r) echo '<div class="card row"><span>' . ($i + 1) . '. ' . h($r['nama_produk']) . '</span><b>' . $r['jumlah_terjual'] . ' porsi</b></div>';
    if (!$top) echo '<p class="mut">Belum ada penjualan hari ini.</p>';
}

// ---------- PRODUK ----------
if ($p == 'produk') {
    chips('produk', $k);
    $l = q("SELECT * FROM produk WHERE kategori_id=? AND status='aktif' ORDER BY nama_produk", [$k])->fetchAll();
    foreach ($l as $r) {
        echo '<div class="card"><div class="row"><b>' . h($r['nama_produk']) . '</b><form class="i" method=post onsubmit="return confirm(\'Hapus menu ini?\')">' . T() . '<input type=hidden name=a value=del_produk><input type=hidden name=id value=' . $r['id'] . '><button class="gh bad">Hapus</button></form></div>';
        echo '<div class="mut">' . h($r['kode_produk']) . ' · Jual ' . rp($r['harga_jual']) . ' · HPP ' . rp($r['harga_pokok']) . '</div><div class="row" style="margin-top:8px"><span class="' . ($r['stok'] <= $r['stok_minimum'] ? 'bad' : '') . '">Stok: <b>' . $r['stok'] . '</b>' . ($r['stok'] <= $r['stok_minimum'] ? ' (menipis)' : '') . '</span><span>';
        foreach ([-1, 1, 10] as $d) echo '<form class="i" method=post>' . T() . '<input type=hidden name=a value=stok><input type=hidden name=id value=' . $r['id'] . '><input type=hidden name=d value=' . $d . '><button class="gh">' . ($d > 0 ? '+' : '−') . abs($d) . '</button></form> ';
        echo '</span></div></div>';
    }
    if (!$l) echo '<p class="mut">Belum ada menu di kategori ini. Tambahkan lewat formulir di bawah.</p>';
    echo '<div class="card"><b>Tambah menu</b><form method=post>' . T() . '<input type=hidden name=a value=add_produk><label>Kategori</label><select name=kat>';
    foreach ($KAT as $c) echo '<option value=' . $c['id'] . ($c['id'] == $k ? ' selected' : '') . '>' . h($c['nama_kategori']) . '</option>';
    echo '</select><label>Kode (SKU)</label><input name=kode required><label>Nama menu</label><input name=nama required><label>Harga jual</label><input type=number name=harga required><label>HPP</label><input type=number name=hpp value=0><label>Stok awal</label><input type=number name=stok value=0><br><br><button>Simpan menu</button></form></div>';
}

// ---------- KASIR ----------
if ($p == 'kasir') {
    echo '<div class="g"><div>'; chips('kasir', $k);
    foreach (q("SELECT * FROM produk WHERE kategori_id=? AND status='aktif' ORDER BY nama_produk", [$k])->fetchAll() as $r) {
        echo '<div class="card row"><div><b>' . h($r['nama_produk']) . '</b><div class="mut">' . rp($r['harga_jual']) . ' · stok ' . $r['stok'] . '</div></div><span>';
        foreach ([-1, 1] as $d) echo '<form class="i" method=post>' . T() . '<input type=hidden name=a value=cart><input type=hidden name=id value=' . $r['id'] . '><input type=hidden name=d value=' . $d . '><button class="gh">' . ($d > 0 ? '+' : '−') . '</button></form> ';
        echo '<b>' . ($cart[$r['id']] ?? 0) . '</b></span></div>';
    }
    echo '</div><div class="card"><b>Pesanan</b>';
    $tot = 0;
    if ($cart) foreach (q('SELECT id,nama_produk,harga_jual FROM produk WHERE id IN (' . implode(',', array_map('intval', array_keys($cart))) . ')')->fetchAll() as $r) {
        $s = $r['harga_jual'] * $cart[$r['id']]; $tot += $s;
        echo '<div class="row" style="margin-top:8px"><span>' . $cart[$r['id']] . 'x ' . h($r['nama_produk']) . '</span><span>' . rp($s) . '</span></div>';
    } else echo '<p class="mut">Pilih menu di sebelah kiri.</p>';
    if ($cart) echo '<hr><div class="row"><b>Total</b><b class="big">' . rp($tot) . '</b></div><form method=post>' . T() . '<input type=hidden name=a value=bayar><label>Metode pembayaran</label><select name=metode><option value=qris>QRIS</option><option value=transfer_bank>Transfer Bank</option></select><br><br><button style="width:100%" onclick="return confirm(\'Pembayaran sudah diterima?\')">Konfirmasi pembayaran</button></form>';
    echo '</div></div>';
}

// ---------- KEUANGAN ----------
if ($p == 'keuangan') {
    $b = preg_match('/^\d{4}-\d{2}$/', $_GET['b'] ?? '') ? $_GET['b'] : date('Y-m'); $m = ($_GET['m'] ?? '') == 'bulanan' ? 'bulanan' : 'harian';
    echo '<div class="chips"><a class="chip' . ($m == 'harian' ? ' on' : '') . '" href="?p=keuangan&m=harian&b=' . $b . '">Harian</a><a class="chip' . ($m == 'bulanan' ? ' on' : '') . '" href="?p=keuangan&m=bulanan&b=' . $b . '">Bulanan</a>
    <form method=get style="display:flex;gap:6px"><input type=hidden name=p value=keuangan><input type=hidden name=m value=' . $m . '><input type=month name=b value=' . $b . '><button>Tampilkan</button></form></div>';
    if ($m == 'bulanan') {
        $r = q('SELECT * FROM v_laba_rugi_bulanan WHERE periode=?', [$b])->fetch();
        if (!$r) echo '<p class="mut">Belum ada data di bulan ini.</p>'; else {
            echo '<div class="card"><div class="row"><span>Penjualan</span><b>' . rp($r['omzet']) . '</b></div><div class="row"><span>HPP</span><b>' . rp($r['hpp']) . '</b></div><div class="row"><span>Beban operasional</span><b>' . rp($r['beban_operasional']) . '</b></div><hr><div class="row"><b>' . ($r['laba_bersih'] >= 0 ? 'Untung bersih' : 'Rugi bersih') . '</b><b class="big ' . ($r['laba_bersih'] >= 0 ? 'ok' : 'bad') . '">' . rp($r['laba_bersih']) . '</b></div></div><h2>Menu terlaris bulan ini</h2>';
            foreach (q('SELECT * FROM v_menu_terlaris_bulanan WHERE periode=? AND peringkat<=10 ORDER BY peringkat', [$b])->fetchAll() as $x) echo '<div class="card row"><span>' . $x['peringkat'] . '. ' . h($x['nama_produk']) . '</span><b>' . $x['jumlah_terjual'] . ' terjual · ' . rp($x['omzet']) . '</b></div>';
        }
    } else {
        $det = [];
        foreach (q('SELECT tanggal,nama_produk,jumlah_terjual FROM v_penjualan_harian_menu WHERE DATE_FORMAT(tanggal,"%Y-%m")=? ORDER BY jumlah_terjual DESC', [$b]) as $x) $det[$x['tanggal']][] = $x;
        foreach (q('SELECT * FROM v_laba_rugi_harian WHERE DATE_FORMAT(tanggal,"%Y-%m")=? ORDER BY tanggal DESC', [$b])->fetchAll() as $r) {
            $L = $r['laba_bersih'];
            echo '<details class="card"><summary class="row" style="display:flex"><b>' . date('d/m/Y', strtotime($r['tanggal'])) . '</b><span class="mut">Penjualan ' . rp($r['omzet']) . '</span><b class="' . ($L >= 0 ? 'ok' : 'bad') . '">' . ($L >= 0 ? 'Untung ' : 'Rugi ') . rp(abs($L)) . '</b></summary><div class="mut" style="margin:8px 0">HPP ' . rp($r['hpp']) . ' · Beban operasional ' . rp($r['beban_operasional']) . '</div>';
            foreach ($det[$r['tanggal']] ?? [] as $x) echo '<div class="row"><span>' . h($x['nama_produk']) . '</span><b>' . $x['jumlah_terjual'] . 'x</b></div>';
            echo '</details>';
        }
    }
    echo '<div class="card"><b>Catat beban operasional</b><form method=post>' . T() . '<input type=hidden name=a value=beban><label>Jenis beban</label><select name=akun>';
    foreach (q("SELECT * FROM akun_rekening WHERE kelompok_akun='Beban_Operasional'")->fetchAll() as $x) echo '<option value=' . h($x['kode_akun']) . '>' . h($x['nama_akun']) . '</option>';
    echo '</select><label>Jumlah (Rp)</label><input type=number name=jumlah required><label>Keterangan</label><input name=ket><br><br><button>Simpan beban</button></form></div>';
}

// ---------- WAREHOUSE ----------
if ($p == 'warehouse') {
    echo '<div class="g"><div><h2>Stok bahan</h2>';
    $bh = q("SELECT * FROM bahan_baku WHERE status='aktif' ORDER BY nama_bahan")->fetchAll();
    foreach ($bh as $x) echo '<div class="card row"><span>' . h($x['nama_bahan']) . '</span><b class="' . ($x['stok'] < $x['stok_minimum'] ? 'bad' : '') . '">' . (float)$x['stok'] . ' ' . h($x['satuan']) . ($x['stok'] < $x['stok_minimum'] ? ' · perlu order' : '') . '</b></div>';
    echo '<h2 style="margin-top:18px">Supply masuk per minggu</h2>';
    $w = [];
    foreach (q('SELECT * FROM v_penerimaan_mingguan ORDER BY awal_minggu DESC, nama_bahan LIMIT 80') as $x) $w[$x['awal_minggu']][] = $x;
    foreach ($w as $tgl => $rows) { echo '<div class="card"><b>Minggu mulai ' . date('d/m/Y', strtotime($tgl)) . '</b>'; foreach ($rows as $x) echo '<div class="row mut" style="margin-top:6px"><span>' . h($x['nama_bahan']) . ' · ' . h($x['nama_supplier']) . '</span><span>' . (float)$x['total_kuantitas'] . ' ' . h($x['satuan']) . ' · ' . rp($x['total_nilai']) . '</span></div>'; echo '</div>'; }
    if (!$w) echo '<p class="mut">Belum ada supply tercatat.</p>';
    echo '</div><div class="card"><b>Catat supply masuk</b><form method=post>' . T() . '<input type=hidden name=a value=terima><label>Supplier</label><select name=sup>';
    foreach (q('SELECT * FROM supplier WHERE status_aktif=1')->fetchAll() as $x) echo '<option value=' . $x['id'] . '>' . h($x['nama_supplier']) . '</option>';
    echo '</select><label>Bahan</label><select name=bahan>';
    foreach ($bh as $x) echo '<option value=' . $x['id'] . '>' . h($x['nama_bahan']) . ' (' . h($x['satuan']) . ')</option>';
    echo '</select><label>Jumlah</label><input type=number step=0.01 name=qty required><label>Harga per satuan</label><input type=number name=harga required><label>Tanggal terima</label><input type=date name=tgl value=' . date('Y-m-d') . ' required><label>No faktur / surat jalan</label><input name=faktur><br><br><button>Simpan supply</button></form></div></div>';
}
?></main></body></html>