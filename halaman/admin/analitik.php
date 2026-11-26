<?php
/* Halaman admin: Analitik & Statistik */
function halaman_analitik() {
    $hari = (int)($_GET['hari'] ?? 30); if (!in_array($hari, [7, 30, 90])) $hari = 30; $dari = date('Y-m-d', strtotime("-$hari days"));
    echo '<div class="chips">'; foreach ([7, 30, 90] as $h) echo '<a class="chip' . ($h == $hari ? ' on' : '') . '" href="?p=analitik&hari=' . $h . '">' . $h . ' hari</a>'; echo '</div>';
    $ok = "status_pembayaran='lunas' AND status_pesanan NOT IN ('dibatalkan','dikembalikan')";
    $vis = q('SELECT DATE(waktu) d, COUNT(*) pv, COUNT(DISTINCT ip_hash) uv FROM kunjungan WHERE DATE(waktu)>=? GROUP BY DATE(waktu) ORDER BY d DESC', [$dari])->fetchAll();
    $jual = q("SELECT DATE(tanggal_pesanan) d, COUNT(*) n, SUM(total_bayar) s FROM pesanan WHERE DATE(tanggal_pesanan)>=? AND $ok GROUP BY DATE(tanggal_pesanan) ORDER BY d DESC", [$dari])->fetchAll();
    $pv = array_sum(array_column($vis, 'pv')); $uv = array_sum(array_column($vis, 'uv')); $om = array_sum(array_column($jual, 's')); $np = array_sum(array_column($jual, 'n'));
    echo '<div class="g" style="grid-template-columns:repeat(2,1fr)">';
    foreach (['Kunjungan halaman' => $pv, 'Pengunjung (unik/hari)' => $uv, 'Pesanan lunas' => $np, 'Penjualan' => rp($om)] as $l => $v) echo '<div class="card"><span class="mut">' . $l . '</span><div class="big">' . $v . '</div></div>'; echo '</div>';
    echo '<h2>Laporan pengunjung</h2>'; $mx = max(1, ...array_merge([1], array_column($vis, 'pv'))); $rows = [];
    foreach ($vis as $v) $rows[] = [date('d/m/Y', strtotime($v['d'])), $v['uv'], $v['pv'], m_bar($v['pv'], $mx)];
    echo m_tabel(['Tanggal', 'Unik', 'Halaman', ''], $rows);
    $hal = q('SELECT halaman, COUNT(*) n FROM kunjungan WHERE DATE(waktu)>=? GROUP BY halaman ORDER BY n DESC LIMIT 10', [$dari])->fetchAll(); $rows = []; foreach ($hal as $x) $rows[] = [h($x['halaman']), $x['n']];
    echo '<h2 style="margin-top:18px">Halaman terpopuler</h2>' . m_tabel(['Halaman', 'Kunjungan'], $rows);
    echo '<h2 style="margin-top:18px">Laporan penjualan</h2>'; $mx = max(1, ...array_merge([1], array_map('floatval', array_column($jual, 's')))); $rows = [];
    foreach ($jual as $j) $rows[] = [date('d/m/Y', strtotime($j['d'])), $j['n'], rp($j['s']), m_bar($j['s'], $mx)];
    echo m_tabel(['Tanggal', 'Pesanan', 'Penjualan', ''], $rows);
    $top = q("SELECT d.nama_produk, SUM(d.kuantitas) q, SUM(d.subtotal) s FROM detail_pesanan d JOIN pesanan p ON p.id=d.pesanan_id WHERE DATE(p.tanggal_pesanan)>=? AND p.$ok GROUP BY d.nama_produk ORDER BY q DESC LIMIT 10", [$dari])->fetchAll(); $rows = []; $n = 1;
    foreach ($top as $t) $rows[] = [$n++, h($t['nama_produk']), $t['q'], rp($t['s'])];
    echo '<h2 style="margin-top:18px">Produk terlaris</h2>' . m_tabel(['#', 'Menu', 'Terjual', 'Omzet'], $rows);
}
