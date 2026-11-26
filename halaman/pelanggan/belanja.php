<?php
/* BELANJA (pelanggan: lihat menu & pesan sendiri, tampilan kotak-kotak) — skrip halaman, dijalankan oleh index.php */
$sl = [['Paket Hemat favorit', '#d9480f,#f2b134'], ['Ayam crispy garing di luar, juicy di dalam', '#7a2e0e,#d9480f'], ['Pilih menu, bayar sendiri, ambil atau diantar', '#2f7d3b,#f2b134']];
// Taruh foto di folder img/promo1.jpg, promo2.jpg, promo3.jpg (gradien tampil jika foto belum ada)
echo '<div class="car"><div class="trk" id="trk">';
foreach ($sl as $i => $s) echo '<div class="sl" style="background:url(img/promo' . ($i + 1) . '.jpg) center/cover,linear-gradient(135deg,' . $s[1] . ')">' . $s[0] . '</div>';
echo '</div></div><script>let si=0;setInterval(()=>{si=(si+1)%' . count($sl) . ';document.getElementById("trk").style.transform="translateX(-"+si*100+"%)"},2000)</script>';

chips('belanja', $k);
$l = q("SELECT * FROM produk WHERE kategori_id=? AND status='aktif' ORDER BY nama_produk", [$k])->fetchAll();
if (!$l) echo '<p class="mut">Belum ada menu di kategori ini.</p>';
$WISH = wishlist_ids($me['id']);
echo '<div class="grid">';
foreach ($l as $r) {
    $qty = $cart[$r['id']] ?? 0;
    $img = gambar_produk($r);
            echo '<div class="pcard" onclick="detail(this)" data-id="' . $r['id'] . '" data-n="' . h($r['nama_produk']) . '" data-h="' . rp($r['harga_jual']) . '" data-s="' . (int)$r['stok'] . '" data-i="' . h($img ?: '') . '" data-d="' . h($r['deskripsi'] ?? '') . '">';
    echo $img ? ('<img src="' . h($img) . '" class="pimg" alt="">') : '<div class="pimg-ph">🍗</div>';
    echo '<div class="pcard-top"><b>' . h($r['nama_produk']) . '</b><span style="display:flex;gap:4px" onclick="event.stopPropagation()"><form class="i" method=post>' . T() . '<input type=hidden name=a value=wish><input type=hidden name=id value=' . $r['id'] . '><button class="plus gh" title="Wishlist">' . (in_array((int)$r['id'], $WISH) ? '♥' : '♡') . '</button></form><form class="i" method=post>' . T() . '<input type=hidden name=a value=cart><input type=hidden name=id value=' . $r['id'] . '><input type=hidden name=d value=1><button class="plus" title="Tambah ke keranjang">+</button></form></span></div>';
    echo '<p class="pdesc">' . ($r['deskripsi'] ? h($r['deskripsi']) : 'Belum ada deskripsi menu.') . '</p>';
    echo '<div class="pfoot"><b>' . rp($r['harga_jual']) . '</b>' . ($qty ? '<span class="qtybadge">' . $qty . ' di keranjang</span>' : '<span class="mut">Stok ' . $r['stok'] . '</span>') . '</div></div>';
}
echo '</div>';
    // Pop-up detail menu (satu dialog dipakai bersama oleh semua kartu)
echo '<dialog id="dm" onclick="if(event.target===this)this.close()"><div id="dph" class="pimg-ph dbig">🍗</div><img id="di" class="pimg dbig" alt="" style="display:none">
<h2 id="dn" style="margin:4px 0"></h2><div class="big" id="dh" style="font-size:24px"></div><p class="mut" id="ds" style="margin:4px 0 10px"></p><p id="dd" style="line-height:1.5"></p>
<div class="row" style="margin-top:14px"><form method="dialog"><button class="gh">Tutup</button></form>
<form method=post>' . T() . '<input type=hidden name=a value=cart><input type=hidden name=id id="dk" value=""><input type=hidden name=d value=1><button id="db">+ Tambah ke keranjang</button></form></div></dialog>
<script>function detail(e){var d=e.dataset,hab=+d.s<=0;
document.getElementById("dn").textContent=d.n;
document.getElementById("dh").textContent=d.h;
document.getElementById("ds").textContent=hab?"Stok habis":"Stok tersedia: "+d.s;
document.getElementById("dd").textContent=d.d||"Belum ada deskripsi menu.";
document.getElementById("dk").value=d.id;
var im=document.getElementById("di"),ph=document.getElementById("dph");
if(d.i){im.src=d.i;im.style.display="block";ph.style.display="none"}else{im.style.display="none";ph.style.display="flex"}
var b=document.getElementById("db");b.disabled=hab;b.textContent=hab?"Stok habis":"+ Tambah ke keranjang";
document.getElementById("dm").showModal()}</script>';
$totCart = array_sum($cart); $subCart = 0;
if ($cart) { $ids = implode(',', array_map('intval', array_keys($cart))); foreach (q("SELECT id,harga_jual FROM produk WHERE id IN ($ids)")->fetchAll() as $r) $subCart += $r['harga_jual'] * $cart[$r['id']]; }
if ($totCart) echo '<a href="?p=keranjang" class="cartbar"><span>' . $totCart . ' item · ' . rp($subCart) . '</span><span>Lihat Keranjang →</span></a>';
