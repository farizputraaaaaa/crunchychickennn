<?php
/* Halaman admin: Manajemen Pesanan */
function halaman_pesanan() {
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
