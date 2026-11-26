<?php
/* Halaman publik: Beranda toko */
function halaman_home() {
    $in = login_ok();
    echo '<div class="hero"><h1>' . h(cfg('nama_toko', 'Crunchy Chicken')) . '</h1><p style="margin:0 0 14px;font-size:17px">' . h(cfg('tagline', 'Ayam crispy garing di luar, juicy di dalam.')) . '</p><a class="btn" style="background:#fff;color:var(--acc)" href="' . ($in ? '?p=belanja' : '?p=katalog') . '">Lihat menu</a>' . ($in ? '' : ' <a class="btn gh" style="color:#fff;border-color:#fff" href="?p=daftar">Daftar gratis</a>') . '</div>';
    $v = q('SELECT * FROM voucher WHERE ' . sql_voucher_aktif() . ' ORDER BY id DESC LIMIT 3')->fetchAll();
    if ($v) { echo '<h2>Promo untukmu</h2>'; foreach ($v as $x) echo '<div class="card row"><b>' . h($x['kode']) . '</b><span class="mut">' . h(ket_voucher($x)) . '</span></div>'; echo '<p><a href="?p=promo">Lihat semua promo →</a></p>'; }
    $l = q("SELECT pr.*, COALESCE(s.n,0) n FROM produk pr LEFT JOIN (SELECT d.produk_id, SUM(d.kuantitas) n FROM detail_pesanan d JOIN pesanan p ON p.id=d.pesanan_id WHERE p.status_pembayaran='lunas' GROUP BY d.produk_id) s ON s.produk_id=pr.id WHERE pr.status='aktif' ORDER BY n DESC, pr.id DESC LIMIT 6")->fetchAll();
    echo '<h2>Menu favorit</h2><div class="grid" style="margin-bottom:10px">'; foreach ($l as $r) echo tile_produk($r); echo '</div><p><a href="?p=katalog">Lihat semua menu →</a></p>';
    $t = q("SELECT t.*, u.nama_lengkap FROM testimoni t JOIN pengguna u ON u.id=t.pengguna_id WHERE t.status='tampil' ORDER BY t.id DESC LIMIT 3")->fetchAll();
    if ($t) { echo '<h2>Kata pelanggan</h2>'; foreach ($t as $x) echo kartu_testimoni($x); echo '<p><a href="?p=testimoni">Lihat semua testimoni →</a></p>'; }
}
