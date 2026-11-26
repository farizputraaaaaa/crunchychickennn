<?php
/* Aksi warehouse (terima supply bahan) — skrip, dijalankan di dalam try{} milik index.php */
if ($a == 'terima') {
    $qty = (float)$_POST['qty']; $hg = (float)$_POST['harga']; if ($qty <= 0) throw new Exception('Isi jumlah bahan.');
    $pdo->beginTransaction();
    $b = q('SELECT * FROM bahan_baku WHERE id=? FOR UPDATE', [(int)$_POST['bahan']])->fetch();
    $no = 'SUP-' . date('YmdHis'); $tot = $qty * $hg;
    q('INSERT INTO penerimaan_bahan(no_penerimaan,supplier_id,tanggal_terima,no_faktur,total_nilai,pengguna_id) VALUES(?,?,?,?,?,?)', [$no, (int)$_POST['sup'], $_POST['tgl'], trim($_POST['faktur']) ?: null, $tot, $me['id']]);
    q('INSERT INTO detail_penerimaan_bahan(penerimaan_id,bahan_id,kuantitas,harga_satuan,subtotal) VALUES(?,?,?,?,?)', [$pdo->lastInsertId(), $b['id'], $qty, $hg, $tot]);
    q('UPDATE bahan_baku SET stok=stok+?,harga_terakhir=? WHERE id=?', [$qty, $hg, $b['id']]);
    q("INSERT INTO mutasi_bahan(bahan_id,jenis_mutasi,jumlah,stok_sebelum,stok_sesudah,nomor_referensi,pengguna_id) VALUES(?,'masuk_supply',?,?,?,?,?)", [$b['id'], $qty, $b['stok'], $b['stok'] + $qty, $no, $me['id']]);
    jurnal('JRN-' . $no, '103', $tot, 0, 'Supply ' . $b['nama_bahan'], $no); jurnal('JRN-' . $no, '101', 0, $tot, 'Supply ' . $b['nama_bahan'], $no);
    $pdo->commit(); flash('Supply bahan tercatat.');
}
