<?php
/* DASHBOARD — skrip halaman, dijalankan oleh index.php */
$t = date('Y-m-d');
$o = q("SELECT COALESCE(SUM(total_belanja),0) s, COUNT(*) n FROM pesanan WHERE DATE(tanggal_pesanan)=? AND status_pesanan IN ('diproses','dikirim','selesai')", [$t])->fetch();
$top = q('SELECT nama_produk, jumlah_terjual FROM v_penjualan_harian_menu WHERE tanggal=? ORDER BY jumlah_terjual DESC LIMIT 5', [$t])->fetchAll();
echo '<div class="card"><span class="mut">Penjualan hari ini</span><div class="big">' . rp($o['s']) . '</div><span class="mut">' . $o['n'] . ' pesanan</span></div><h2>5 menu terlaris hari ini</h2>';
foreach ($top as $i => $r) echo '<div class="card row"><span>' . ($i + 1) . '. ' . h($r['nama_produk']) . '</span><b>' . $r['jumlah_terjual'] . ' porsi</b></div>';
if (!$top) echo '<p class="mut">Belum ada penjualan hari ini.</p>';
tambahan_dash(); // ringkasan "perlu perhatian"

function tambahan_dash() { // ringkasan tambahan di Beranda staf
    global $me, $ACL;
    $c = function ($sql) { try { return (int)q($sql)->fetchColumn(); } catch (Throwable $e) { return 0; } };
    $t = fn($h, $l, $n) => '<div class="card row"><span>' . $l . '</span>' . (in_array($me['peran'], $ACL[$h]) ? '<a href="?p=' . $h . '"><b>' . $n . '</b> →</a>' : '<b>' . $n . '</b>') . '</div>';
    echo '<h2 style="margin-top:18px">Perlu perhatian</h2>';
    echo $t('stok', 'Menu dengan stok menipis/habis', $c("SELECT COUNT(*) FROM produk WHERE status='aktif' AND stok<=stok_minimum"));
    echo $t('pesanan', 'Pesanan diproses (belum dikirim/selesai)', $c("SELECT COUNT(*) FROM pesanan WHERE status_pesanan='diproses'"));
    echo $t('pengiriman', 'Pengiriman sedang berjalan', $c("SELECT COUNT(*) FROM pengiriman WHERE status IN ('disiapkan','dikirim')"));
    echo $t('retur', 'Pengajuan retur/tukar baru', $c("SELECT COUNT(*) FROM retur WHERE status='diajukan'"));
    echo $t('crm', 'Lead baru', $c("SELECT COUNT(*) FROM crm_leads WHERE status='baru'"));
}
