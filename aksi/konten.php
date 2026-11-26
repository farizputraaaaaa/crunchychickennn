<?php
/* Aksi website & konten (pengaturan, FAQ, blog, testimoni, voucher). Fungsi aksi_konten($a) dipanggil index.php; aksi yang tidak dikenali diabaikan. */
function aksi_konten($a) {
    global $pdo, $me;
    switch ($a) {
    // ---------- website & konten ----------
    case 'web_simpan':
        izin('web');
        foreach (['nama_toko', 'tagline', 'alamat', 'telepon', 'email', 'jam_buka', 'peta_embed', 'tentang', 'visi', 'misi', 'syarat', 'privasi'] as $k) q('INSERT INTO pengaturan(kunci,nilai) VALUES(?,?) ON DUPLICATE KEY UPDATE nilai=VALUES(nilai)', [$k, trim($_POST[$k] ?? '')]);
        foreach (['logo', 'favicon'] as $k) if ($f = simpan_aset($_FILES[$k] ?? [], $k)) q('INSERT INTO pengaturan(kunci,nilai) VALUES(?,?) ON DUPLICATE KEY UPDATE nilai=VALUES(nilai)', [$k, $f]);
        kembali('Pengaturan website disimpan.');
    case 'faq_simpan':
        izin('konten'); $id = (int)$_POST['id']; $d = [trim($_POST['tanya'] ?? ''), trim($_POST['jawab'] ?? ''), (int)$_POST['urut'], isset($_POST['aktif']) ? 1 : 0]; if (!$d[0] || !$d[1]) throw new Exception('Isi pertanyaan dan jawaban.');
        if ($id) q('UPDATE faq SET pertanyaan=?,jawaban=?,urut=?,aktif=? WHERE id=?', array_merge($d, [$id])); else q('INSERT INTO faq(pertanyaan,jawaban,urut,aktif) VALUES(?,?,?,?)', $d); kembali('FAQ disimpan.');
    case 'faq_hapus': izin('konten'); q('DELETE FROM faq WHERE id=?', [(int)$_POST['id']]); kembali('FAQ dihapus.');
    case 'blog_simpan':
        izin('konten'); $id = (int)$_POST['id']; $d = [trim($_POST['judul'] ?? ''), trim($_POST['ringkasan'] ?? '') ?: null, trim($_POST['isi'] ?? ''), isset($_POST['publish']) ? 1 : 0]; if (!$d[0] || !$d[2]) throw new Exception('Isi judul dan isi artikel.');
        if ($id) q('UPDATE blog SET judul=?,ringkasan=?,isi=?,publish=? WHERE id=?', array_merge($d, [$id])); else q('INSERT INTO blog(judul,ringkasan,isi,publish) VALUES(?,?,?,?)', $d); kembali('Artikel disimpan.');
    case 'blog_hapus': izin('konten'); q('DELETE FROM blog WHERE id=?', [(int)$_POST['id']]); kembali('Artikel dihapus.');
    case 'testi_status': izin('konten'); if (!in_array($_POST['status'] ?? '', ['menunggu', 'tampil', 'sembunyi'])) throw new Exception('Status tidak valid.'); q('UPDATE testimoni SET status=? WHERE id=?', [$_POST['status'], (int)$_POST['id']]); kembali('Testimoni diperbarui.');
    case 'testi_hapus': izin('konten'); q('DELETE FROM testimoni WHERE id=?', [(int)$_POST['id']]); kembali('Testimoni dihapus.');
    case 'voucher_simpan':
        izin('konten'); $id = (int)$_POST['id']; $kode = strtoupper(trim($_POST['kode'] ?? '')); if (!preg_match('/^[A-Z0-9]{3,20}$/', $kode)) throw new Exception('Kode voucher 3-20 huruf/angka.');
        $dt = [];
        if ($c = vk('jenis')) $dt[$c] = $_POST['jenis'] ?? '';
        if ($c = vk('nilai')) $dt[$c] = (float)($_POST['nilai'] ?? 0); else throw new Exception('Kolom nilai voucher tidak ditemukan di tabel voucher.');
        if ($c = vk('min')) $dt[$c] = (float)($_POST['min'] ?? 0);
        if ($c = vk('maks')) $dt[$c] = ($_POST['maks'] ?? '') !== '' ? (float)$_POST['maks'] : null;
        if ($c = vk('sampai')) $dt[$c] = ($_POST['sampai'] ?? '') ?: null;
        if ($c = vk('aktif')) $dt[$c] = isset($_POST['aktif']) ? 1 : 0;
        $kol = array_map(fn($c) => "`$c`", array_keys($dt));
        if ($id) q('UPDATE voucher SET ' . implode('=?,', $kol) . '=? WHERE id=?', array_merge(array_values($dt), [$id]));
        elseif (q('SELECT 1 FROM voucher WHERE kode=?', [$kode])->fetch()) throw new Exception('Kode voucher sudah ada.');
        else q('INSERT INTO voucher(kode,' . implode(',', $kol) . ') VALUES(?' . str_repeat(',?', count($dt)) . ')', array_merge([$kode], array_values($dt)));
        kembali('Voucher disimpan.');
    case 'voucher_hapus':
        izin('konten'); try { q('DELETE FROM voucher WHERE id=?', [(int)$_POST['id']]); kembali('Voucher dihapus.'); }
        catch (PDOException $e) { q('UPDATE voucher SET `' . (vk('aktif') ?: 'aktif') . '`=0 WHERE id=?', [(int)$_POST['id']]); kembali('Voucher tidak bisa dihapus, jadi dinonaktifkan.'); }
    }
}
