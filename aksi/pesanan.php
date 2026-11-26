<?php
/* Aksi pesanan (ubah status) & retur. Fungsi aksi_pesanan($a) dipanggil index.php; aksi yang tidak dikenali diabaikan. */
function aksi_pesanan($a) {
    global $pdo, $me;
    switch ($a) {
    // ---------- pesanan & retur ----------
    case 'status_pesanan': izin('pesanan'); ubah_status_pesanan((int)$_POST['id'], $_POST['status'] ?? ''); kembali('Status pesanan diperbarui.');
    case 'retur_proses':
        izin('retur'); $pdo->beginTransaction(); $r = q('SELECT * FROM retur WHERE id=? FOR UPDATE', [(int)$_POST['id']])->fetch(); if (!$r) throw new Exception('Pengajuan tidak ditemukan.');
        $st = $_POST['status'] ?? ''; $ok = ['diajukan' => ['disetujui', 'ditolak'], 'disetujui' => ['selesai', 'ditolak']][$r['status']] ?? [];
        if (!in_array($st, $ok)) throw new Exception('Perubahan status tidak valid.');
        $o = q('SELECT * FROM pesanan WHERE id=?', [$r['pesanan_id']])->fetch(); $refund = 0;
        if ($st == 'selesai' && $r['jenis'] == 'pengembalian') { $pdo->commit(); ubah_status_pesanan($o['id'], 'dikembalikan'); $pdo->beginTransaction(); $refund = $o['total_bayar']; }
        q('UPDATE retur SET status=?,catatan_admin=?,jumlah_refund=? WHERE id=?', [$st, trim($_POST['catatan'] ?? '') ?: null, $refund, $r['id']]); $pdo->commit();
        notif($r['pengguna_id'], 'Pengajuan ' . $r['jenis'] . ' ' . $o['no_pesanan'] . ': ' . $st); kembali('Pengajuan diproses.');
    }
}
