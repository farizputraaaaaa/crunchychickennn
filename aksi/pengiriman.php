<?php
/* Aksi pengiriman & kurir. Fungsi aksi_pengiriman($a) dipanggil index.php; aksi yang tidak dikenali diabaikan. */
function aksi_pengiriman($a) {
    global $pdo, $me;
    switch ($a) {
    // ---------- pengiriman & kurir ----------
    case 'kirim_simpan':
        izin('pengiriman'); $g = q('SELECT * FROM pengiriman WHERE id=?', [(int)$_POST['id']])->fetch(); if (!$g) throw new Exception('Pengiriman tidak ditemukan.');
        $st = $_POST['status'] ?? ''; if (!in_array($st, ['disiapkan', 'dikirim', 'terkirim', 'gagal', 'dibatalkan'])) throw new Exception('Status tidak valid.');
        q('UPDATE pengiriman SET status=?,no_resi=?,catatan=? WHERE id=?', [$st, trim($_POST['resi'] ?? '') ?: null, trim($_POST['catatan'] ?? '') ?: null, $g['id']]);
        if ($st != $g['status']) { if ($st == 'dikirim') ubah_status_pesanan($g['pesanan_id'], 'dikirim'); if ($st == 'terkirim') ubah_status_pesanan($g['pesanan_id'], 'selesai'); }
        kembali('Pengiriman diperbarui.');
    case 'kirim_tambah':
        izin('pengiriman'); $o = q("SELECT * FROM pesanan WHERE id=? AND metode_pengiriman='delivery'", [(int)$_POST['pesanan']])->fetch(); if (!$o) throw new Exception('Pesanan tidak valid.');
        if (q('SELECT 1 FROM pengiriman WHERE pesanan_id=?', [$o['id']])->fetch()) throw new Exception('Pesanan sudah punya pengiriman.'); buat_pengiriman($o); kembali('Pengiriman dibuat.');
    case 'kirim_hapus': izin('pengiriman'); q('DELETE FROM pengiriman WHERE id=?', [(int)$_POST['id']]); kembali('Data pengiriman dihapus.');
    case 'kurir_simpan':
        izin('pengiriman'); $id = (int)$_POST['id']; $n = trim($_POST['nama'] ?? ''); $b = (float)($_POST['biaya'] ?? 0); if (!$n || $b < 0) throw new Exception('Isi nama kurir dan biaya.');
        if (q('SELECT 1 FROM kurir WHERE nama=? AND id<>?', [$n, $id])->fetch()) throw new Exception('Nama kurir sudah ada.');
        if ($id) q('UPDATE kurir SET nama=?,biaya=?,aktif=? WHERE id=?', [$n, $b, isset($_POST['aktif']) ? 1 : 0, $id]); else q('INSERT INTO kurir(nama,biaya,aktif) VALUES(?,?,?)', [$n, $b, isset($_POST['aktif']) ? 1 : 0]);
        kembali('Kurir disimpan.');
    case 'kurir_hapus': izin('pengiriman'); q('DELETE FROM kurir WHERE id=?', [(int)$_POST['id']]); kembali('Kurir dihapus (pesanan lama tetap tersimpan).');
    }
}
