<?php
/* CHECKOUT (pelanggan: VA/QR dummy + konfirmasi "Saya Sudah Bayar") — skrip halaman, dijalankan oleh index.php */
$oid = (int)($_GET['id'] ?? 0);
$o = q('SELECT * FROM pesanan WHERE id=? AND pengguna_id=?', [$oid, $me['id']])->fetch();
if ($o && $o['metode_pembayaran'] == 'cod') { checkout_cod($o); } else
if (!$o) echo '<p class="mut">Pesanan tidak ditemukan. <a href="?p=belanja">Kembali ke menu.</a></p>';
else {
    $its = q('SELECT * FROM detail_pesanan WHERE pesanan_id=?', [$oid])->fetchAll();
    echo '<div class="card"><div class="row"><b>' . h($o['no_pesanan']) . '</b><span class="mut">' . date('d/m/Y H:i', strtotime($o['tanggal_pesanan'])) . '</span></div>';
    foreach ($its as $x) echo '<div class="row" style="margin-top:6px"><span>' . $x['kuantitas'] . 'x ' . h($x['nama_produk']) . '</span><span>' . rp($x['subtotal']) . '</span></div>';
    if ($o['diskon'] > 0) echo '<div class="row mut"><span>Voucher ' . h($o['voucher_kode']) . '</span><span>-' . rp($o['diskon']) . '</span></div>';
    if ($o['ongkir'] > 0) echo '<div class="row mut"><span>Ongkos kirim (' . h($o['kurir']) . ')</span><span>' . rp($o['ongkir']) . '</span></div>';
    echo '<hr><div class="row"><b>Total bayar</b><b class="big">' . rp($o['total_bayar']) . '</b></div></div>';

    if ($o['status_pembayaran'] == 'lunas') {
        echo '<div class="card" style="text-align:center;padding:26px"><div style="font-size:42px">✅</div><h2 style="margin:8px 0 4px">Pembayaran berhasil</h2><p class="mut">Pesanan ' . h($o['no_pesanan']) . ' sudah dikonfirmasi lunas.</p><a href="?p=riwayat" class="btn" style="display:inline-block;margin-top:10px">Lihat Pesanan Saya</a></div>';
    } else {
        echo '<div class="card" style="text-align:center">';
        if ($o['metode_pembayaran'] == 'transfer_bank') {
            echo '<p class="mut">Transfer sejumlah ' . rp($o['total_bayar']) . ' ke Virtual Account berikut (dummy)</p><div class="big" style="letter-spacing:2px;margin:6px 0">' . h($o['kode_bayar']) . '</div><p class="mut">a.n. Crunchy Chicken</p>';
        } else {
            echo '<p class="mut">Scan kode QRIS berikut untuk membayar</p><img src="qris.jpg" style="width:220px;max-width:100%;border-radius:12px">';
        }
        echo '<form method=post>' . T() . '<input type=hidden name=a value=konfirmasi_bayar><input type=hidden name=id value=' . $oid . '><button style="width:100%;margin-top:10px" onclick="return confirm(\'Konfirmasi: sudah membayar sejumlah ' . rp($o['total_bayar']) . '?\')">Saya Sudah Bayar</button></form>';
        echo '</div>';
    }
}
