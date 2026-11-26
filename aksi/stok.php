<?php
/* Aksi stok (restock, koreksi). Fungsi aksi_stok($a) dipanggil index.php; aksi yang tidak dikenali diabaikan. */
function aksi_stok($a) {
    global $pdo, $me;
    switch ($a) {
    // ---------- stok ----------
    case 'stok_tambah':
        izin('stok'); $qty = (int)$_POST['qty']; if ($qty <= 0) throw new Exception('Jumlah harus lebih dari 0.');
        $pdo->beginTransaction(); $r = q('SELECT id,stok FROM produk WHERE id=? FOR UPDATE', [(int)$_POST['id']])->fetch(); if (!$r) throw new Exception('Menu tidak ditemukan.');
        q('UPDATE produk SET stok=stok+? WHERE id=?', [$qty, $r['id']]);
        q("INSERT INTO mutasi_stok(produk_id,jenis_mutasi,jumlah,stok_sebelum,stok_sesudah,keterangan,pengguna_id) VALUES(?,'masuk_restock',?,?,?,?,?)", [$r['id'], $qty, $r['stok'], $r['stok'] + $qty, trim($_POST['ket'] ?? '') ?: 'Restock', $me['id']]);
        $pdo->commit(); kembali('Stok ditambah.');
    case 'stok_set':
        izin('stok'); $baru = max(0, (int)$_POST['stok']); $min = max(0, (int)$_POST['minimum']);
        $pdo->beginTransaction(); $r = q('SELECT id,stok FROM produk WHERE id=? FOR UPDATE', [(int)$_POST['id']])->fetch(); if (!$r) throw new Exception('Menu tidak ditemukan.');
        q('UPDATE produk SET stok=?,stok_minimum=? WHERE id=?', [$baru, $min, $r['id']]);
        if ($baru != $r['stok']) q("INSERT INTO mutasi_stok(produk_id,jenis_mutasi,jumlah,stok_sebelum,stok_sesudah,keterangan,pengguna_id) VALUES(?,'penyesuaian_opname',?,?,?,?,?)", [$r['id'], $baru - $r['stok'], $r['stok'], $baru, trim($_POST['ket'] ?? '') ?: 'Koreksi stok', $me['id']]);
        $pdo->commit(); kembali('Stok/minimum diperbarui.');
    }
}
