<?php
/* Aksi akun pelanggan (wishlist, profil, sandi, notifikasi, alamat, testimoni, batal, COD, retur, kontak). Fungsi aksi_akun($a) dipanggil index.php; aksi yang tidak dikenali diabaikan. */
function aksi_akun($a) {
    global $pdo, $me;
    switch ($a) {
    case 'kontak': simpan_kontak(); kembali('Pesan terkirim. Tim kami akan menghubungi Anda.');

    // ---------- pelanggan ----------
    case 'wish':
        wajib_pelanggan(); $id = (int)$_POST['id'];
        if (q('SELECT 1 FROM wishlist WHERE pengguna_id=? AND produk_id=?', [$me['id'], $id])->fetch()) { q('DELETE FROM wishlist WHERE pengguna_id=? AND produk_id=?', [$me['id'], $id]); kembali('Dihapus dari wishlist.'); }
        q('INSERT INTO wishlist(pengguna_id,produk_id) VALUES(?,?)', [$me['id'], $id]); kembali('Disimpan ke wishlist ♥');
    case 'akun_profil':
        wajib_pelanggan(); $n = trim($_POST['nama'] ?? ''); if (!$n) throw new Exception('Nama tidak boleh kosong.');
        q('UPDATE pengguna SET nama_lengkap=?,no_telp=?,alamat=? WHERE id=?', [$n, trim($_POST['telp'] ?? '') ?: null, trim($_POST['alamat'] ?? '') ?: null, $me['id']]);
        $_SESSION['u'] = q('SELECT * FROM pengguna WHERE id=?', [$me['id']])->fetch(); kembali('Profil diperbarui.');
    case 'akun_sandi':
        wajib_pelanggan(); $u = q('SELECT kata_sandi FROM pengguna WHERE id=?', [$me['id']])->fetch();
        if (!password_verify($_POST['lama'] ?? '', $u['kata_sandi'])) throw new Exception('Kata sandi lama salah.');
        if (strlen($_POST['baru'] ?? '') < 6) throw new Exception('Kata sandi baru minimal 6 karakter.');
        if ($_POST['baru'] !== ($_POST['baru2'] ?? '')) throw new Exception('Konfirmasi kata sandi baru tidak cocok.');
        q('UPDATE pengguna SET kata_sandi=? WHERE id=?', [password_hash($_POST['baru'], PASSWORD_DEFAULT), $me['id']]); kembali('Kata sandi berhasil diganti.');
    case 'akun_notif':
        wajib_pelanggan(); q('UPDATE pengguna SET notif_pesanan=?,notif_promo=?,notif_email=? WHERE id=?', [isset($_POST['notif_pesanan']) ? 1 : 0, isset($_POST['notif_promo']) ? 1 : 0, isset($_POST['notif_email']) ? 1 : 0, $me['id']]);
        $_SESSION['u'] = q('SELECT * FROM pengguna WHERE id=?', [$me['id']])->fetch(); kembali('Preferensi notifikasi disimpan.');
    case 'notif_baca': wajib_pelanggan(); q('UPDATE notifikasi SET dibaca=1 WHERE pengguna_id=?', [$me['id']]); kembali('Semua notifikasi ditandai dibaca.');
    case 'alamat_simpan':
        wajib_pelanggan(); $l = trim($_POST['label'] ?? ''); $al = trim($_POST['alamat'] ?? ''); if (!$l || !$al) throw new Exception('Isi label dan alamat.');
        $ut = isset($_POST['utama']) ? 1 : 0; if ($ut) q('UPDATE alamat_pengiriman SET utama=0 WHERE pengguna_id=?', [$me['id']]);
        q('INSERT INTO alamat_pengiriman(pengguna_id,label,alamat,utama) VALUES(?,?,?,?)', [$me['id'], $l, $al, $ut]); kembali('Alamat ditambahkan.');
    case 'alamat_hapus': wajib_pelanggan(); q('DELETE FROM alamat_pengiriman WHERE id=? AND pengguna_id=?', [(int)$_POST['id'], $me['id']]); kembali('Alamat dihapus.');
    case 'testi_kirim':
        wajib_pelanggan(); $isi = trim($_POST['isi'] ?? ''); $rt = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        if (strlen($isi) < 5) throw new Exception('Tulis testimoni minimal 5 karakter.');
        if (!q("SELECT COUNT(*) FROM pesanan WHERE pengguna_id=? AND status_pembayaran='lunas'", [$me['id']])->fetchColumn()) throw new Exception('Selesaikan satu pesanan dulu.');
        q('INSERT INTO testimoni(pengguna_id,rating,isi) VALUES(?,?,?)', [$me['id'], $rt, $isi]); kembali('Terima kasih! Testimoni Anda tampil setelah disetujui admin.');
    case 'batal_pesanan':
        wajib_pelanggan(); $o = q("SELECT id FROM pesanan WHERE id=? AND pengguna_id=? AND status_pesanan='menunggu_pembayaran'", [(int)$_POST['id'], $me['id']])->fetch();
        if (!$o) throw new Exception('Pesanan tidak dapat dibatalkan.'); ubah_status_pesanan($o['id'], 'dibatalkan'); kembali('Pesanan dibatalkan.');
    case 'konfirmasi_cod':
        wajib_pelanggan(); $pdo->beginTransaction();
        $o = q("SELECT * FROM pesanan WHERE id=? AND pengguna_id=? AND metode_pembayaran='cod' AND status_pesanan='menunggu_pembayaran' FOR UPDATE", [(int)$_POST['id'], $me['id']])->fetch();
        if (!$o) throw new Exception('Pesanan COD tidak ditemukan atau sudah diproses.');
        $its = q('SELECT * FROM detail_pesanan WHERE pesanan_id=?', [$o['id']])->fetchAll();
        foreach ($its as $it) { $r = q('SELECT stok FROM produk WHERE id=? FOR UPDATE', [$it['produk_id']])->fetch(); if (!$r || $r['stok'] < $it['kuantitas']) throw new Exception('Maaf, stok ' . $it['nama_produk'] . ' tidak cukup.'); }
        foreach ($its as $it) {
            $b = q('SELECT stok FROM produk WHERE id=?', [$it['produk_id']])->fetch()['stok'];
            q('UPDATE produk SET stok=stok-? WHERE id=?', [$it['kuantitas'], $it['produk_id']]);
            q("INSERT INTO mutasi_stok(produk_id,jenis_mutasi,jumlah,stok_sebelum,stok_sesudah,nomor_referensi,pengguna_id) VALUES(?,'keluar_penjualan',?,?,?,?,?)", [$it['produk_id'], -$it['kuantitas'], $b, $b - $it['kuantitas'], $o['no_pesanan'], $me['id']]);
        }
        q("UPDATE pesanan SET status_pesanan='diproses' WHERE id=?", [$o['id']]); buat_pengiriman($o); $pdo->commit();
        notif($me['id'], 'Pesanan COD ' . $o['no_pesanan'] . ' dikonfirmasi', 'Siapkan uang tunai saat kurir tiba.'); kembali('Pesanan COD dikonfirmasi.');
    case 'retur_ajukan':
        wajib_pelanggan(); $o = q("SELECT * FROM pesanan WHERE id=? AND pengguna_id=? AND status_pesanan='selesai' AND status_pembayaran='lunas'", [(int)$_POST['id'], $me['id']])->fetch();
        if (!$o) throw new Exception('Pesanan tidak memenuhi syarat retur.');
        if (strtotime($o['tanggal_pesanan']) < strtotime('-' . HARI_RETUR . ' days')) throw new Exception('Batas pengajuan retur ' . HARI_RETUR . ' hari sudah lewat.');
        if (q('SELECT 1 FROM retur WHERE pesanan_id=?', [$o['id']])->fetch()) throw new Exception('Pesanan ini sudah pernah diajukan.');
        $alasan = trim($_POST['alasan'] ?? ''); if (strlen($alasan) < 5) throw new Exception('Tulis alasan minimal 5 karakter.');
        q('INSERT INTO retur(pesanan_id,pengguna_id,jenis,alasan) VALUES(?,?,?,?)', [$o['id'], $me['id'], $_POST['jenis'] == 'penukaran' ? 'penukaran' : 'pengembalian', $alasan]); kembali('Pengajuan terkirim. Kami akan menghubungi Anda.');
    }
}
