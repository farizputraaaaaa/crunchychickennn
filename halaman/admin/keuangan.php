<?php
/* KEUANGAN — skrip halaman, dijalankan oleh index.php */
$b = preg_match('/^\d{4}-\d{2}$/', $_GET['b'] ?? '') ? $_GET['b'] : date('Y-m'); $m = ($_GET['m'] ?? '') == 'bulanan' ? 'bulanan' : 'harian';
echo '<div class="chips"><a class="chip' . ($m == 'harian' ? ' on' : '') . '" href="?p=keuangan&m=harian&b=' . $b . '">Harian</a><a class="chip' . ($m == 'bulanan' ? ' on' : '') . '" href="?p=keuangan&m=bulanan&b=' . $b . '">Bulanan</a>
<form method=get style="display:flex;gap:6px"><input type=hidden name=p value=keuangan><input type=hidden name=m value=' . $m . '><input type=month name=b value=' . $b . '><button>Tampilkan</button></form></div>';
if ($m == 'bulanan') {
    $r = q('SELECT * FROM v_laba_rugi_bulanan WHERE periode=?', [$b])->fetch();
    if (!$r) echo '<p class="mut">Belum ada data di bulan ini.</p>'; else {
        echo '<div class="card"><div class="row"><span>Penjualan</span><b>' . rp($r['omzet']) . '</b></div><div class="row"><span>HPP</span><b>' . rp($r['hpp']) . '</b></div><div class="row"><span>Beban operasional</span><b>' . rp($r['beban_operasional']) . '</b></div><hr><div class="row"><b>' . ($r['laba_bersih'] >= 0 ? 'Untung bersih' : 'Rugi bersih') . '</b><b class="big ' . ($r['laba_bersih'] >= 0 ? 'ok' : 'bad') . '">' . rp($r['laba_bersih']) . '</b></div></div><h2>Menu terlaris bulan ini</h2>';
        foreach (q('SELECT * FROM v_menu_terlaris_bulanan WHERE periode=? AND peringkat<=10 ORDER BY peringkat', [$b])->fetchAll() as $x) echo '<div class="card row"><span>' . $x['peringkat'] . '. ' . h($x['nama_produk']) . '</span><b>' . $x['jumlah_terjual'] . ' terjual · ' . rp($x['omzet']) . '</b></div>';
    }
} else {
    $det = [];
    foreach (q('SELECT tanggal,nama_produk,jumlah_terjual FROM v_penjualan_harian_menu WHERE DATE_FORMAT(tanggal,"%Y-%m")=? ORDER BY jumlah_terjual DESC', [$b]) as $x) $det[$x['tanggal']][] = $x;
    foreach (q('SELECT * FROM v_laba_rugi_harian WHERE DATE_FORMAT(tanggal,"%Y-%m")=? ORDER BY tanggal DESC', [$b])->fetchAll() as $r) {
        $L = $r['laba_bersih'];
        echo '<details class="card"><summary class="row" style="display:flex"><b>' . date('d/m/Y', strtotime($r['tanggal'])) . '</b><span class="mut">Penjualan ' . rp($r['omzet']) . '</span><b class="' . ($L >= 0 ? 'ok' : 'bad') . '">' . ($L >= 0 ? 'Untung ' : 'Rugi ') . rp(abs($L)) . '</b></summary><div class="mut" style="margin:8px 0">HPP ' . rp($r['hpp']) . ' · Beban operasional ' . rp($r['beban_operasional']) . '</div>';
        foreach ($det[$r['tanggal']] ?? [] as $x) echo '<div class="row"><span>' . h($x['nama_produk']) . '</span><b>' . $x['jumlah_terjual'] . 'x</b></div>';
        echo '</details>';
    }
}
echo '<div class="card"><b>Catat beban operasional</b><form method=post>' . T() . '<input type=hidden name=a value=beban><label>Jenis beban</label><select name=akun>';
foreach (q("SELECT * FROM akun_rekening WHERE kelompok_akun='Beban_Operasional'")->fetchAll() as $x) echo '<option value=' . h($x['kode_akun']) . '>' . h($x['nama_akun']) . '</option>';
echo '</select><label>Jumlah (Rp)</label><input type=number name=jumlah required><label>Keterangan</label><input name=ket><br><br><button>Simpan beban</button></form></div>';
tambahan_keuangan(); // laporan pendapatan & pengeluaran

function tambahan_keuangan() { // laporan pendapatan & pengeluaran 12 bulan
    echo '<h2 style="margin-top:22px">Laporan pendapatan & pengeluaran (12 bulan terakhir)</h2>';
    $rows = []; $tp = $tk = 0;
    foreach (q('SELECT * FROM v_laba_rugi_bulanan ORDER BY periode DESC LIMIT 12')->fetchAll() as $r) {
        $k = $r['hpp'] + $r['beban_operasional']; $tp += $r['omzet']; $tk += $k;
        $rows[] = [h($r['periode']), rp($r['omzet']), rp($r['hpp']), rp($r['beban_operasional']), rp($k), '<b class="' . ($r['laba_bersih'] >= 0 ? 'ok' : 'bad') . '">' . rp($r['laba_bersih']) . '</b>'];
    }
    $rows[] = ['<b>Total</b>', '<b>' . rp($tp) . '</b>', '', '', '<b>' . rp($tk) . '</b>', '<b>' . rp($tp - $tk) . '</b>'];
    echo m_tabel(['Periode', 'Pendapatan', 'HPP', 'Beban operasional', 'Total pengeluaran', 'Laba bersih'], $rows) . '<p><button class="gh" onclick="window.print()">Cetak laporan</button></p>';
}
