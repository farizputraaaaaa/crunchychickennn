<?php
/* Halaman pelanggan: Wishlist */
function halaman_wishlist() {
    global $me;
    $l = q("SELECT p.* FROM wishlist w JOIN produk p ON p.id=w.produk_id WHERE w.pengguna_id=? AND p.status='aktif' ORDER BY w.id DESC", [$me['id']])->fetchAll();
    if (!$l) { echo '<p class="mut">Wishlist masih kosong. Tekan ♡ pada menu untuk menyimpannya. <a href="?p=belanja">Ke menu</a></p>'; return; }
    foreach ($l as $r) echo '<div class="card row"><div><b>' . h($r['nama_produk']) . '</b><div class="mut">' . rp($r['harga_jual']) . ' · ' . ($r['stok'] > 0 ? 'stok ' . $r['stok'] : 'stok habis') . '</div></div><span style="display:flex;gap:6px"><form class="i" method=post>' . m_hid('cart', ['id' => $r['id'], 'd' => 1]) . '<button' . ($r['stok'] > 0 ? '' : ' disabled') . '>+ Keranjang</button></form><form class="i" method=post>' . m_hid('wish', ['id' => $r['id']]) . '<button class="gh bad">Hapus</button></form></span></div>';
}
