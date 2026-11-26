<?php
/* KERANJANG (pelanggan: ubah jumlah, pilih pickup/delivery & kurir, voucher, lalu lanjut bayar) — skrip halaman, dijalankan oleh index.php */
$items = []; $sub = 0;
if ($cart) {
    $ids = implode(',', array_map('intval', array_keys($cart)));
    foreach (q("SELECT id,nama_produk,harga_jual FROM produk WHERE id IN ($ids)")->fetchAll() as $r) { $items[] = $r; $sub += $r['harga_jual'] * $cart[$r['id']]; }
}
if (!$items) { echo '<p class="mut">Keranjang masih kosong. <a href="?p=belanja">Pilih menu dulu, yuk.</a></p>'; }
else {
    foreach ($items as $r) {
        $q = $cart[$r['id']];
        echo '<div class="card row"><div><b>' . h($r['nama_produk']) . '</b><div class="mut">' . rp($r['harga_jual']) . ' x ' . $q . ' = ' . rp($r['harga_jual'] * $q) . '</div></div><span style="display:flex;gap:6px">';
        echo '<form class="i" method=post>' . T() . '<input type=hidden name=a value=cart><input type=hidden name=id value=' . $r['id'] . '><input type=hidden name=d value=-1><button class="gh">−</button></form>';
        echo '<form class="i" method=post>' . T() . '<input type=hidden name=a value=cart><input type=hidden name=id value=' . $r['id'] . '><input type=hidden name=d value=1><button class="gh">+</button></form>';
        echo '<form class="i" method=post>' . T() . '<input type=hidden name=a value=cart><input type=hidden name=id value=' . $r['id'] . '><input type=hidden name=d value=-' . $q . '><button class="gh bad">Hapus</button></form>';
        echo '</span></div>';
    }
    echo '<div class="card"><b>Pengambilan & pembayaran</b><form method=post id="frmBayar">' . T() . '<input type=hidden name=a value=bayar>';
    echo '<fieldset><label class="radiorow"><input type=radio name=pengiriman value=pickup checked onchange="ubahPengiriman()"> Ambil sendiri di toko (pickup)</label>';
    echo '<label class="radiorow"><input type=radio name=pengiriman value=delivery onchange="ubahPengiriman()"> Diantar kurir (delivery)</label></fieldset>';
    echo '<div id="opsiKurir" style="display:none"><label>Pilih kurir</label><select name=kurir onchange="hitungTotal()">';
    foreach ($ONGKIR as $nm => $biaya) echo '<option value="' . $nm . '">' . $nm . ' (estimasi ' . rp($biaya) . ')</option>';
    echo '</select>' . alamat_dropdown($me['id']) . '<label>Alamat pengiriman</label><input name=alamat value="' . h($me['alamat'] ?? '') . '" placeholder="Nama jalan, nomor rumah, patokan"><p class="mut">Ongkos kirim di atas perkiraan dan kurir masih dummy. Tarif pasti & pelacakan sungguhan mengikuti aplikasi Gojek/Grab/ShopeeFood masing-masing.</p></div>';
    echo '<label>Kode voucher (opsional)</label><input name=voucher placeholder="Contoh: HEMATCC">';
    echo '<label>Metode pembayaran</label><select name=metode>';
    foreach ($METODE_BAYAR as $kode => $lbl) echo '<option value="' . $kode . '">' . $lbl . '</option>';
    echo '</select><p class="mut">Setelah ini kamu akan melihat Virtual Account atau kode QR (dummy) untuk menyelesaikan pembayaran.</p>';
    echo '<div class="row" style="margin-top:12px"><span>Subtotal menu</span><b>' . rp($sub) . '</b></div><div class="row" id="rowOngkir" style="display:none"><span>Ongkos kirim</span><b id="lblOngkir">Rp0</b></div><hr><div class="row"><b>Perkiraan total</b><b class="big" id="lblTotal">' . rp($sub) . '</b></div><p class="mut">Total akhir (termasuk potongan voucher jika valid) dihitung ulang di halaman checkout.</p>';
    echo '<button style="width:100%;margin-top:10px" onclick="return confirm(\'Lanjut ke pembayaran?\')">Lanjut ke Pembayaran</button></form></div>';
    echo '<script>
    const SUB=' . $sub . ', ONGKIR=' . json_encode($ONGKIR) . ';
    function ubahPengiriman(){
        const isDeliv = document.querySelector(\'input[name=pengiriman]:checked\').value==\'delivery\';
        document.getElementById(\'opsiKurir\').style.display = isDeliv ? \'block\' : \'none\';
        document.getElementById(\'rowOngkir\').style.display = isDeliv ? \'flex\' : \'none\';
        hitungTotal();
    }
    function hitungTotal(){
        const isDeliv = document.querySelector(\'input[name=pengiriman]:checked\').value==\'delivery\';
        const kurir = document.querySelector(\'select[name=kurir]\').value;
        const ongkir = isDeliv ? (ONGKIR[kurir]||0) : 0;
        document.getElementById(\'lblOngkir\').textContent = \'Rp\' + ongkir.toLocaleString(\'id-ID\');
        document.getElementById(\'lblTotal\').textContent = \'Rp\' + (SUB+ongkir).toLocaleString(\'id-ID\');
    }
    </script>';
}
