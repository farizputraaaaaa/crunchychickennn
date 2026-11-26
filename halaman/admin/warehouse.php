<?php
/* WAREHOUSE — skrip halaman, dijalankan oleh index.php */
echo '<div class="g"><div><h2>Stok bahan</h2>';
$bh = q("SELECT * FROM bahan_baku WHERE status='aktif' ORDER BY nama_bahan")->fetchAll();
foreach ($bh as $x) echo '<div class="card row"><span>' . h($x['nama_bahan']) . '</span><b class="' . ($x['stok'] < $x['stok_minimum'] ? 'bad' : '') . '">' . (float)$x['stok'] . ' ' . h($x['satuan']) . ($x['stok'] < $x['stok_minimum'] ? ' · perlu order' : '') . '</b></div>';
echo '<h2 style="margin-top:18px">Supply masuk per minggu</h2>';
$w = [];
foreach (q('SELECT * FROM v_penerimaan_mingguan ORDER BY awal_minggu DESC, nama_bahan LIMIT 80') as $x) $w[$x['awal_minggu']][] = $x;
foreach ($w as $tgl => $rows) { echo '<div class="card"><b>Minggu mulai ' . date('d/m/Y', strtotime($tgl)) . '</b>'; foreach ($rows as $x) echo '<div class="row mut" style="margin-top:6px"><span>' . h($x['nama_bahan']) . ' · ' . h($x['nama_supplier']) . '</span><span>' . (float)$x['total_kuantitas'] . ' ' . h($x['satuan']) . ' · ' . rp($x['total_nilai']) . '</span></div>'; echo '</div>'; }
if (!$w) echo '<p class="mut">Belum ada supply tercatat.</p>';
echo '</div><div class="card"><b>Catat supply masuk</b><form method=post>' . T() . '<input type=hidden name=a value=terima><label>Supplier</label><select name=sup>';
foreach (q('SELECT * FROM supplier WHERE status_aktif=1')->fetchAll() as $x) echo '<option value=' . $x['id'] . '>' . h($x['nama_supplier']) . '</option>';
echo '</select><label>Bahan</label><select name=bahan>';
foreach ($bh as $x) echo '<option value=' . $x['id'] . '>' . h($x['nama_bahan']) . ' (' . h($x['satuan']) . ')</option>';
echo '</select><label>Jumlah</label><input type=number step=0.01 name=qty required><label>Harga per satuan</label><input type=number name=harga required><label>Tanggal terima</label><input type=date name=tgl value=' . date('Y-m-d') . ' required><label>No faktur / surat jalan</label><input name=faktur><br><br><button>Simpan supply</button></form></div></div>';
