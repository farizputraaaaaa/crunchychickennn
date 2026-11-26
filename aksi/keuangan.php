<?php
/* Aksi keuangan (catat beban operasional) — skrip, dijalankan di dalam try{} milik index.php */
if ($a == 'beban') {
    $j = (float)$_POST['jumlah']; if ($j <= 0) throw new Exception('Isi jumlah beban.');
    $no = 'JRN-B' . date('YmdHis');
    jurnal($no, $_POST['akun'], $j, 0, trim($_POST['ket']) ?: 'Beban operasional', null); jurnal($no, '101', 0, $j, trim($_POST['ket']) ?: 'Beban operasional', null);
    flash('Beban operasional dicatat.');
}
