<?php
/* Helper produk & kasir: gambar, upload foto, chip kategori, blok POS. */
function gambar_produk($r) { return ($r['gambar'] && $r['gambar'] != 'default_ayam_.jpg' && file_exists(__DIR__ . '/' . $r['gambar'])) ? $r['gambar'] : null; }

function simpan_foto($file, $namaDasar) {
    if (empty($file['name']) || !is_uploaded_file($file['tmp_name'])) return null;
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp']) || $file['size'] > 2 * 1024 * 1024) throw new Exception('Foto harus jpg/png/webp dan maksimal 2MB.');
    $dir = __DIR__ . '/img/produk'; if (!is_dir($dir)) mkdir($dir, 0755, true);
    $fn = slug($namaDasar) . '-' . substr(uniqid(), -6) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], "$dir/$fn")) throw new Exception('Gagal menyimpan foto.');
    return "img/produk/$fn";
}

function chips($p, $k) { global $KAT; echo '<div class="chips">'; foreach ($KAT as $c) echo '<a class="chip' . ($c['id'] == $k ? ' on' : '') . '" href="?p=' . $p . '&k=' . $c['id'] . '">' . h($c['nama_kategori']) . '</a>'; echo '</div>'; }

function pos_block($p, $k, $cart, $pelanggan) {
    echo '<div class="g"><div>'; chips($p, $k);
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
    if ($cart) {
        echo '<hr><div class="row"><b>Total</b><b class="big">' . rp($tot) . '</b></div><form method=post>' . T() . '<input type=hidden name=a value=bayar><label>Metode pembayaran</label><select name=metode><option value=qris>QRIS</option><option value=transfer_bank>Transfer Bank</option></select><br><br><button style="width:100%" onclick="return confirm(\'Pembayaran sudah diterima?\')">Konfirmasi pembayaran</button></form>';
    }
    echo '</div></div>';
}
