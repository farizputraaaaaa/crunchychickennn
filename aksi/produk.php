<?php
/* Aksi produk (tambah, ganti gambar, stok, hapus) — skrip, dijalankan di dalam try{} milik index.php */
if ($a == 'add_produk') {
    $n = trim($_POST['nama']);
    $gambar = simpan_foto($_FILES['gambar'] ?? [], $n);
    q('INSERT INTO produk(kategori_id,kode_produk,nama_produk,slug,deskripsi,gambar,harga_jual,harga_pokok,stok) VALUES(?,?,?,?,?,?,?,?,?)',
      [(int)$_POST['kat'], trim($_POST['kode']), $n, slug($n) . '-' . substr(uniqid(), -4), trim($_POST['deskripsi'] ?? '') ?: null, $gambar, (float)$_POST['harga'], (float)$_POST['hpp'], (int)$_POST['stok']]);
    flash('Menu ditambahkan.');
}

if ($a == 'ganti_gambar') {
    $pid = (int)$_POST['id'];
    $r = q('SELECT nama_produk FROM produk WHERE id=?', [$pid])->fetch();
    $gambar = simpan_foto($_FILES['gambar'] ?? [], $r['nama_produk'] ?? 'menu');
    if ($gambar) q('UPDATE produk SET gambar=? WHERE id=?', [$gambar, $pid]);
    flash('Foto menu diperbarui.');
}

if ($a == 'stok') {
    $pdo->beginTransaction();
    $r = q('SELECT id,stok FROM produk WHERE id=? FOR UPDATE', [(int)$_POST['id']])->fetch();
    $d = (int)$_POST['d']; $baru = max(0, $r['stok'] + $d); $d = $baru - $r['stok'];
    q('UPDATE produk SET stok=? WHERE id=?', [$baru, $r['id']]);
    q('INSERT INTO mutasi_stok(produk_id,jenis_mutasi,jumlah,stok_sebelum,stok_sesudah,keterangan,pengguna_id) VALUES(?,?,?,?,?,?,?)',
      [$r['id'], $d >= 0 ? 'masuk_restock' : 'penyesuaian_opname', $d, $r['stok'], $baru, 'Ubah stok manual', $me['id']]);
    $pdo->commit(); flash('Stok diperbarui.');
}

if ($a == 'del_produk') {
    try { q('DELETE FROM produk WHERE id=?', [(int)$_POST['id']]); flash('Menu dihapus.'); }
    catch (PDOException $e) { q("UPDATE produk SET status='nonaktif' WHERE id=?", [(int)$_POST['id']]); flash('Menu sudah punya riwayat penjualan, jadi dinonaktifkan (tidak dihapus).'); }
}
