<?php
/* Logistik, inventaris & keuangan: pengiriman, status pesanan, pembatalan/retur (stok + jurnal). */
function buat_pengiriman($o) {
    if (($o['metode_pengiriman'] ?? '') != 'delivery') return;
    q('INSERT INTO pengiriman(pesanan_id,kurir,biaya,alamat,status) VALUES(?,?,?,?,"disiapkan")', [$o['id'], $o['kurir'], $o['ongkir'], $o['alamat_pengiriman']]);
}

function balik_penjualan($o) { // dipakai saat batal / retur: kembalikan stok & balik jurnal (jika sudah tercatat)
    global $me;
    $reserved = in_array($o['status_pesanan'], ['diproses', 'dikirim', 'selesai']);
    $lunas = $o['status_pembayaran'] == 'lunas'; $hpp = 0;
    foreach (q('SELECT * FROM detail_pesanan WHERE pesanan_id=?', [$o['id']])->fetchAll() as $it) {
        $hpp += $it['hpp_satuan'] * $it['kuantitas'];
        if (!$reserved) continue;
        $r = q('SELECT stok FROM produk WHERE id=? FOR UPDATE', [$it['produk_id']])->fetch(); if (!$r) continue;
        q('UPDATE produk SET stok=stok+? WHERE id=?', [$it['kuantitas'], $it['produk_id']]);
        q("INSERT INTO mutasi_stok(produk_id,jenis_mutasi,jumlah,stok_sebelum,stok_sesudah,keterangan,nomor_referensi,pengguna_id) VALUES(?,'masuk_restock',?,?,?,?,?,?)",
          [$it['produk_id'], $it['kuantitas'], $r['stok'], $r['stok'] + $it['kuantitas'], 'Stok kembali (batal/retur)', $o['no_pesanan'], $me['id']]);
    }
    if ($lunas) {
        $no = 'JRN-R' . $o['no_pesanan'];
        jurnal($no, '401', $o['total_bayar'], 0, 'Pembatalan/retur ' . $o['no_pesanan'], $o['no_pesanan']); jurnal($no, '102', 0, $o['total_bayar'], 'Pembatalan/retur ' . $o['no_pesanan'], $o['no_pesanan']);
        jurnal($no . '-H', '103', $hpp, 0, 'Balik HPP ' . $o['no_pesanan'], $o['no_pesanan']); jurnal($no . '-H', '501', 0, $hpp, 'Balik HPP ' . $o['no_pesanan'], $o['no_pesanan']);
    }
}

function ubah_status_pesanan($oid, $baru) {
    global $pdo;
    if (!isset(STATUS_PESANAN[$baru]) || $baru == 'menunggu_pembayaran') throw new Exception('Status tidak valid.');
    $pdo->beginTransaction();
    $o = q('SELECT * FROM pesanan WHERE id=? FOR UPDATE', [$oid])->fetch();
    if (!$o) throw new Exception('Pesanan tidak ditemukan.');
    $lama = $o['status_pesanan'];
    if ($lama == $baru) { $pdo->commit(); return; }
    if (in_array($lama, ['dibatalkan', 'dikembalikan'])) throw new Exception('Pesanan yang sudah dibatalkan/dikembalikan tidak dapat diubah.');
    if (in_array($baru, ['dibatalkan', 'dikembalikan'])) balik_penjualan($o);
    elseif ($lama == 'menunggu_pembayaran') throw new Exception('Pesanan belum dibayar/dikonfirmasi, hanya bisa dibatalkan.');
    q('UPDATE pesanan SET status_pesanan=? WHERE id=?', [$baru, $oid]);
    if ($baru == 'dikirim') q("UPDATE pengiriman SET status='dikirim', tgl_kirim=COALESCE(tgl_kirim,NOW()) WHERE pesanan_id=?", [$oid]);
    if ($baru == 'selesai') q("UPDATE pengiriman SET status='terkirim', tgl_terima=NOW() WHERE pesanan_id=?", [$oid]);
    if (in_array($baru, ['dibatalkan', 'dikembalikan'])) q("UPDATE pengiriman SET status='dibatalkan' WHERE pesanan_id=? AND status<>'terkirim'", [$oid]);
    $pdo->commit();
    notif($o['pengguna_id'], 'Pesanan ' . $o['no_pesanan'] . ': ' . strtolower(STATUS_PESANAN[$baru]));
}
