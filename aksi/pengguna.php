<?php
/* Aksi pelanggan, pengguna staf & hak akses. Fungsi aksi_pengguna($a) dipanggil index.php; aksi yang tidak dikenali diabaikan. */
function aksi_pengguna($a) {
    global $pdo, $me;
    switch ($a) {
    // ---------- pelanggan & pengguna ----------
    case 'user_simpan':
        $tipe = ($_POST['tipe'] ?? '') == 'staf' ? 'staf' : 'pelanggan'; izin($tipe == 'staf' ? 'pengguna' : 'pelanggan');
        $id = (int)$_POST['id']; $n = trim($_POST['nama'] ?? ''); $e = trim($_POST['email'] ?? ''); $sd = $_POST['sandi'] ?? '';
        if (!$n || !filter_var($e, FILTER_VALIDATE_EMAIL)) throw new Exception('Isi nama dan email yang valid.');
        if (q('SELECT id FROM pengguna WHERE email=? AND id<>?', [$e, $id])->fetch()) throw new Exception('Email sudah dipakai pengguna lain.');
        $peran = $tipe == 'staf' ? (in_array($_POST['peran'] ?? '', ['superadmin', 'gudang', 'kasir']) ? $_POST['peran'] : 'kasir') : 'pelanggan'; $aktif = (int)($_POST['aktif'] ?? 1) ? 1 : 0;
        $tel = trim($_POST['telp'] ?? '') ?: null; $al = trim($_POST['alamat'] ?? '') ?: null;
        if ($id) {
            $cek = q('SELECT peran FROM pengguna WHERE id=?', [$id])->fetch();
            if (!$cek || ($tipe == 'staf') == ($cek['peran'] == 'pelanggan')) throw new Exception('Data tidak ditemukan.');
            if ($id == $me['id'] && ($peran != $me['peran'] || !$aktif)) throw new Exception('Anda tidak dapat mengubah peran atau menonaktifkan akun sendiri.');
            q('UPDATE pengguna SET nama_lengkap=?,email=?,no_telp=?,alamat=?,peran=?,status_aktif=? WHERE id=?', [$n, $e, $tel, $al, $peran, $aktif, $id]);
            if ($sd !== '') { if (strlen($sd) < 6) throw new Exception('Kata sandi minimal 6 karakter.'); q('UPDATE pengguna SET kata_sandi=? WHERE id=?', [password_hash($sd, PASSWORD_DEFAULT), $id]); }
            kembali('Data pengguna diperbarui.');
        }
        if (strlen($sd) < 6) throw new Exception('Kata sandi minimal 6 karakter.');
        q('INSERT INTO pengguna(nama_lengkap,email,kata_sandi,no_telp,alamat,peran,status_aktif) VALUES(?,?,?,?,?,?,?)', [$n, $e, password_hash($sd, PASSWORD_DEFAULT), $tel, $al, $peran, $aktif]); kembali('Pengguna ditambahkan.');
    case 'user_hapus':
        $tipe = ($_POST['tipe'] ?? '') == 'staf' ? 'staf' : 'pelanggan'; izin($tipe == 'staf' ? 'pengguna' : 'pelanggan'); $id = (int)$_POST['id'];
        if ($id == $me['id']) throw new Exception('Anda tidak dapat menghapus akun sendiri.');
        $cek = q('SELECT peran FROM pengguna WHERE id=?', [$id])->fetch(); if (!$cek || ($tipe == 'staf') == ($cek['peran'] == 'pelanggan')) throw new Exception('Data tidak ditemukan.');
        try { q('DELETE FROM pengguna WHERE id=?', [$id]); kembali('Pengguna dihapus.'); }
        catch (PDOException $e) { q('UPDATE pengguna SET status_aktif=0 WHERE id=?', [$id]); kembali('Pengguna punya riwayat transaksi, jadi dinonaktifkan (tidak dihapus).'); }
    case 'akses_simpan':
        izin('pengguna');
        foreach (['dash', 'produk', 'kasir', 'keuangan', 'warehouse', 'pesanan', 'kategori', 'pelanggan', 'pengiriman', 'pembayaran', 'stok', 'retur', 'crm', 'analitik', 'konten', 'web'] as $h) foreach (['gudang', 'kasir'] as $r)
            q('INSERT INTO hak_akses(peran,halaman,boleh) VALUES(?,?,?) ON DUPLICATE KEY UPDATE boleh=VALUES(boleh)', [$r, $h, isset($_POST['h'][$h][$r]) ? 1 : 0]);
        kembali('Hak akses disimpan.');
    }
}
