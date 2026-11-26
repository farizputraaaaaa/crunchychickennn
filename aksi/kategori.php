<?php
/* Aksi kategori. Fungsi aksi_kategori($a) dipanggil index.php; aksi yang tidak dikenali diabaikan. */
function aksi_kategori($a) {
    global $pdo, $me;
    switch ($a) {
    // ---------- kategori ----------
    case 'kat_simpan':
        izin('kategori'); $id = (int)$_POST['id']; $n = trim($_POST['nama'] ?? ''); if (!$n) throw new Exception('Isi nama kategori.'); $g = simpan_foto($_FILES['gambar'] ?? [], $n);
        if ($id) { q('UPDATE kategori SET nama_kategori=?,urutan=? WHERE id=?', [$n, (int)$_POST['urutan'], $id]); if ($g) q('UPDATE kategori SET gambar=? WHERE id=?', [$g, $id]); }
        else q('INSERT INTO kategori(nama_kategori,urutan,gambar) VALUES(?,?,?)', [$n, (int)$_POST['urutan'], $g]);
        kembali('Kategori disimpan.');
    case 'kat_hapus':
        izin('kategori'); if (q('SELECT COUNT(*) FROM produk WHERE kategori_id=?', [(int)$_POST['id']])->fetchColumn()) throw new Exception('Kategori masih punya menu. Pindahkan/hapus menunya dulu.');
        q('DELETE FROM kategori WHERE id=?', [(int)$_POST['id']]); kembali('Kategori dihapus.');
    }
}
