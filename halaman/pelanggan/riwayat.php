<?php
/* RIWAYAT (pesanan milik pelanggan yang sedang login) — skrip halaman, dijalankan oleh index.php */
$os = q('SELECT * FROM pesanan WHERE pengguna_id=? ORDER BY tanggal_pesanan DESC LIMIT 50', [$me['id']])->fetchAll();
if (!$os) echo '<p class="mut">Anda belum pernah memesan. Yuk pilih menu di halaman Menu & Pesan.</p>';
foreach ($os as $o) {
    $its = q('SELECT nama_produk,kuantitas,harga_satuan FROM detail_pesanan WHERE pesanan_id=?', [$o['id']])->fetchAll();
    $belumBayar = $o['status_pembayaran'] == 'belum_bayar';
    $warna = $belumBayar ? 'bad' : ($o['status_pesanan'] == 'selesai' ? 'ok' : '');
    $label = $belumBayar ? 'Menunggu pembayaran' : ucfirst(str_replace('_', ' ', $o['status_pesanan']));
    $pgr = $o['metode_pengiriman'] == 'delivery' ? ('Diantar ' . h($o['kurir']) . ' ke ' . h($o['alamat_pengiriman'])) : 'Ambil sendiri di toko';
    echo '<details class="card"' . ($belumBayar ? ' open' : '') . '><summary class="row" style="display:flex"><b>' . h($o['no_pesanan']) . '</b><span class="mut">' . date('d/m/Y H:i', strtotime($o['tanggal_pesanan'])) . '</span><b class="' . $warna . '">' . h($label) . '</b></summary><div class="mut" style="margin:8px 0">Bayar ' . h($METODE_BAYAR[$o['metode_pembayaran']] ?? strtoupper($o['metode_pembayaran'])) . ' · ' . $pgr . '</div>';
    foreach ($its as $x) echo '<div class="row"><span>' . $x['kuantitas'] . 'x ' . h($x['nama_produk']) . '</span><span>' . rp($x['harga_satuan'] * $x['kuantitas']) . '</span></div>';
    if ($o['diskon'] > 0) echo '<div class="row mut"><span>Voucher ' . h($o['voucher_kode']) . '</span><span>-' . rp($o['diskon']) . '</span></div>';
    if ($o['ongkir'] > 0) echo '<div class="row mut"><span>Ongkos kirim</span><span>' . rp($o['ongkir']) . '</span></div>';
    echo '<hr><div class="row"><b>Total</b><b>' . rp($o['total_bayar']) . '</b></div>';
    if ($belumBayar) echo '<a href="?p=checkout&id=' . $o['id'] . '" class="btn" style="display:block;text-align:center;margin-top:8px">Lanjutkan Pembayaran</a>';
    echo aksi_riwayat($o);
    echo '</details>';
}
