<?php
/* Helper khusus sisi pelanggan: wishlist, alamat, ringkasan pesanan, COD, QR. */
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

function fake_qr_svg($seed) {
    $h = 0; foreach (str_split((string)$seed) as $c) $h = ($h * 31 + ord($c)) % 999983;
    $rects = '';
    for ($y = 0; $y < 21; $y++) for ($x = 0; $x < 21; $x++) {
        $on = false;
        if ($x < 7 && $y < 7) $on = ($x == 0 || $x == 6 || $y == 0 || $y == 6 || ($x > 1 && $x < 5 && $y > 1 && $y < 5));
        elseif ($x > 13 && $y < 7) { $lx = $x - 14; $on = ($lx == 0 || $lx == 6 || $y == 0 || $y == 6 || ($lx > 1 && $lx < 5 && $y > 1 && $y < 5)); }
        elseif ($x < 7 && $y > 13) { $ly = $y - 14; $on = ($x == 0 || $x == 6 || $ly == 0 || $ly == 6 || ($x > 1 && $x < 5 && $ly > 1 && $ly < 5)); }
        else $on = (($h + $x * 7 + $y * 13 + $x * $y) % 3) == 0;
        if ($on) $rects .= '<rect x="' . $x . '" y="' . $y . '" width="1" height="1"/>';
    }
    return '<svg viewBox="0 0 21 21" width="190" height="190" style="background:#fff;padding:10px;border-radius:12px" fill="#000">' . $rects . '</svg>';
}
