<?php
/* Aksi pembayaran & metode (termasuk COD lunas). Fungsi aksi_pembayaran($a) dipanggil index.php; aksi yang tidak dikenali diabaikan. */
function aksi_pembayaran($a) {
    global $pdo, $me;
    switch ($a) {
    // ---------- pembayaran ----------
    case 'metode_simpan':
        izin('pembayaran'); $id = (int)$_POST['id']; $n = trim($_POST['nama'] ?? ''); if (!$n) throw new Exception('Isi nama metode.');
        if ($id) q('UPDATE metode_pembayaran SET nama=?,keterangan=?,aktif=? WHERE id=?', [$n, trim($_POST['ket'] ?? '') ?: null, isset($_POST['aktif']) ? 1 : 0, $id]);
        else {
            $k = trim($_POST['kode'] ?? ''); if (!preg_match('/^[a-z0-9_]{2,30}$/', $k)) throw new Exception('Kode: huruf kecil, angka, atau _ (2-30 karakter).');
            if (q('SELECT 1 FROM metode_pembayaran WHERE kode=?', [$k])->fetch()) throw new Exception('Kode sudah ada.');
            q('INSERT INTO metode_pembayaran(kode,nama,keterangan,aktif) VALUES(?,?,?,?)', [$k, $n, trim($_POST['ket'] ?? '') ?: null, isset($_POST['aktif']) ? 1 : 0]);
        }
        kembali('Metode pembayaran disimpan.');
    case 'metode_hapus':
        izin('pembayaran'); $m = q('SELECT kode FROM metode_pembayaran WHERE id=?', [(int)$_POST['id']])->fetch(); if (!$m) throw new Exception('Tidak ditemukan.');
        if (q('SELECT COUNT(*) FROM pesanan WHERE metode_pembayaran=?', [$m['kode']])->fetchColumn()) { q('UPDATE metode_pembayaran SET aktif=0 WHERE id=?', [(int)$_POST['id']]); kembali('Metode sudah dipakai pesanan, jadi dinonaktifkan.'); }
        q('DELETE FROM metode_pembayaran WHERE id=?', [(int)$_POST['id']]); kembali('Metode dihapus.');
    case 'cod_lunas':
        izin('pembayaran'); $pdo->beginTransaction();
        $o = q("SELECT * FROM pesanan WHERE id=? AND metode_pembayaran='cod' AND status_pembayaran<>'lunas' AND status_pesanan IN ('diproses','dikirim','selesai') FOR UPDATE", [(int)$_POST['id']])->fetch();
        if (!$o) throw new Exception('Pesanan COD tidak ditemukan atau sudah lunas.');
        $hpp = 0; foreach (q('SELECT hpp_satuan,kuantitas FROM detail_pesanan WHERE pesanan_id=?', [$o['id']])->fetchAll() as $it) $hpp += $it['hpp_satuan'] * $it['kuantitas'];
        $no = $o['no_pesanan'];
        jurnal('JRN-' . $no, '102', $o['total_bayar'], 0, 'Penjualan ' . $no, $no); jurnal('JRN-' . $no, '401', 0, $o['total_bayar'], 'Penjualan ' . $no, $no);
        jurnal('JRN-' . $no . '-H', '501', $hpp, 0, 'HPP ' . $no, $no); jurnal('JRN-' . $no . '-H', '103', 0, $hpp, 'HPP ' . $no, $no);
        q("UPDATE pesanan SET status_pembayaran='lunas', dibayar_pada=NOW() WHERE id=?", [$o['id']]); $pdo->commit(); kembali('Pembayaran COD ' . $no . ' tercatat lunas & masuk jurnal.');
    case 'bayar_batal':
        izin('pembayaran'); $o = q("SELECT id FROM pesanan WHERE id=? AND status_pesanan='menunggu_pembayaran'", [(int)$_POST['id']])->fetch(); if (!$o) throw new Exception('Hanya pesanan belum bayar yang dapat dibatalkan.');
        ubah_status_pesanan($o['id'], 'dibatalkan'); kembali('Pesanan dibatalkan.');
    }
}
