<?php
/* Aksi belanja pelanggan & kasir (keranjang, bayar, konfirmasi bayar) — skrip, dijalankan di dalam try{} milik index.php */
if ($a == 'cart') {
    $id = (int)$_POST['id']; $n = ($cart[$id] ?? 0) + (int)$_POST['d'];
    if ($n > 0) $cart[$id] = $n; else unset($cart[$id]);
    header('Location: ' . $_SERVER['REQUEST_URI']); exit;
}

if ($a == 'bayar') {
    if (!$cart) throw new Exception('Keranjang kosong.');
    $pdo->beginTransaction();
    $items = []; $tot = 0; $hpp = 0;
    foreach ($cart as $id => $n) {
        $r = q("SELECT * FROM produk WHERE id=? AND status='aktif' FOR UPDATE", [$id])->fetch();
        if (!$r || $r['stok'] < $n) throw new Exception('Stok ' . ($r['nama_produk'] ?? 'menu') . ' tidak cukup.');
        $items[] = [$r, $n]; $tot += $r['harga_jual'] * $n; $hpp += $r['harga_pokok'] * $n;
    }
    global $METODE_BAYAR, $ONGKIR;
    $m = array_key_exists($_POST['metode'] ?? '', $METODE_BAYAR) ? $_POST['metode'] : 'qris';
    $pelangganId = $me['peran'] == 'pelanggan' ? $me['id'] : null;
    $kasirId = $me['peran'] == 'pelanggan' ? null : $me['id'];
    // Pengiriman & voucher hanya berlaku utk checkout pelanggan; kasir di toko selalu pickup tanpa voucher.
    $pengiriman = ($pelangganId && ($_POST['pengiriman'] ?? '') == 'delivery') ? 'delivery' : 'pickup';
    if ($m == 'cod' && $pengiriman != 'delivery') throw new Exception('Bayar di tempat (COD) hanya untuk pengiriman delivery.');
    $kurir = null; $alamat = null; $ongkir = 0;
    if ($pengiriman == 'delivery') {
        $kurir = array_key_exists($_POST['kurir'] ?? '', $ONGKIR) ? $_POST['kurir'] : 'Gojek';
        $alamat = trim($_POST['alamat'] ?? '');
        if (!$alamat) throw new Exception('Isi alamat pengiriman dulu, ya.');
        $ongkir = $ONGKIR[$kurir];
    }
    [$diskon, $voucherKode] = $pelangganId ? cek_voucher(trim($_POST['voucher'] ?? ''), $tot) : [0, null];
    $totalBayar = $tot - $diskon + $ongkir;
    $no = 'ORD-' . date('Ymd') . '-' . str_pad(q('SELECT COUNT(*)+1 FROM pesanan WHERE DATE(tanggal_pesanan)=?', [date('Y-m-d')])->fetchColumn(), 3, '0', STR_PAD_LEFT);

    if ($pelangganId) {
        // Pelanggan: pesanan dibuat menunggu pembayaran dulu. Stok & jurnal baru jalan setelah tombol "Saya Sudah Bayar" ditekan.
        $kodeBayar = $m == 'transfer_bank' ? ('8808' . substr(preg_replace('/\D/', '', $no), -10)) : $no;
        q("INSERT INTO pesanan(no_pesanan,pengguna_id,kasir_id,total_belanja,ongkir,voucher_kode,diskon,total_bayar,metode_pembayaran,kode_bayar,metode_pengiriman,kurir,alamat_pengiriman,status_pembayaran,status_pesanan) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,'belum_bayar','menunggu_pembayaran')",
          [$no, $pelangganId, $kasirId, $tot, $ongkir, $voucherKode, $diskon, $totalBayar, $m, $kodeBayar, $pengiriman, $kurir, $alamat]);
        $oid = $pdo->lastInsertId();
        foreach ($items as [$r, $n]) q('INSERT INTO detail_pesanan(pesanan_id,produk_id,nama_produk,kuantitas,harga_satuan,hpp_satuan,subtotal) VALUES(?,?,?,?,?,?,?)', [$oid, $r['id'], $r['nama_produk'], $n, $r['harga_jual'], $r['harga_pokok'], $r['harga_jual'] * $n]);
        $pdo->commit(); $cart = [];
        header('Location: ?p=checkout&id=' . $oid); exit;
    }

    // Kasir/staf: transaksi di toko, langsung lunas & stok berkurang seketika.
    q("INSERT INTO pesanan(no_pesanan,pengguna_id,kasir_id,total_belanja,ongkir,voucher_kode,diskon,total_bayar,metode_pembayaran,metode_pengiriman,status_pembayaran,dibayar_pada,status_pesanan) VALUES(?,?,?,?,?,?,?,?,?,?,'lunas',NOW(),'selesai')",
      [$no, $pelangganId, $kasirId, $tot, $ongkir, $voucherKode, $diskon, $totalBayar, $m, $pengiriman]);
    $oid = $pdo->lastInsertId();
    foreach ($items as [$r, $n]) {
        q('INSERT INTO detail_pesanan(pesanan_id,produk_id,nama_produk,kuantitas,harga_satuan,hpp_satuan,subtotal) VALUES(?,?,?,?,?,?,?)', [$oid, $r['id'], $r['nama_produk'], $n, $r['harga_jual'], $r['harga_pokok'], $r['harga_jual'] * $n]);
        q('UPDATE produk SET stok=stok-? WHERE id=?', [$n, $r['id']]);
        q("INSERT INTO mutasi_stok(produk_id,jenis_mutasi,jumlah,stok_sebelum,stok_sesudah,nomor_referensi,pengguna_id) VALUES(?,'keluar_penjualan',?,?,?,?,?)", [$r['id'], -$n, $r['stok'], $r['stok'] - $n, $no, $me['id']]);
    }
    jurnal('JRN-' . $no, '102', $totalBayar, 0, 'Penjualan ' . $no, $no); jurnal('JRN-' . $no, '401', 0, $totalBayar, 'Penjualan ' . $no, $no);
    jurnal('JRN-' . $no . '-H', '501', $hpp, 0, 'HPP ' . $no, $no); jurnal('JRN-' . $no . '-H', '103', 0, $hpp, 'HPP ' . $no, $no);
    $pdo->commit(); $cart = [];
    flash("Pembayaran $no berhasil (" . rp($totalBayar) . ').');
}

if ($a == 'konfirmasi_bayar') {
    $oid = (int)$_POST['id'];
    $pdo->beginTransaction();
    $o = q("SELECT * FROM pesanan WHERE id=? AND pengguna_id=? AND status_pembayaran='belum_bayar' FOR UPDATE", [$oid, $me['id']])->fetch();
    if (!$o) throw new Exception('Pesanan tidak ditemukan atau sudah diproses sebelumnya.');
    $its = q('SELECT * FROM detail_pesanan WHERE pesanan_id=?', [$oid])->fetchAll();
    foreach ($its as $it) {
        $r = q('SELECT stok FROM produk WHERE id=? FOR UPDATE', [$it['produk_id']])->fetch();
        if (!$r || $r['stok'] < $it['kuantitas']) throw new Exception('Maaf, stok ' . $it['nama_produk'] . ' sudah habis sebelum sempat dikonfirmasi. Hubungi toko untuk pengembalian dana.');
    }
    $hpp = 0;
    foreach ($its as $it) {
        $before = q('SELECT stok FROM produk WHERE id=?', [$it['produk_id']])->fetch()['stok'];
        q('UPDATE produk SET stok=stok-? WHERE id=?', [$it['kuantitas'], $it['produk_id']]);
        q("INSERT INTO mutasi_stok(produk_id,jenis_mutasi,jumlah,stok_sebelum,stok_sesudah,nomor_referensi,pengguna_id) VALUES(?,'keluar_penjualan',?,?,?,?,?)",
          [$it['produk_id'], -$it['kuantitas'], $before, $before - $it['kuantitas'], $o['no_pesanan'], $me['id']]);
        $hpp += $it['hpp_satuan'] * $it['kuantitas'];
    }
    jurnal('JRN-' . $o['no_pesanan'], '102', $o['total_bayar'], 0, 'Penjualan ' . $o['no_pesanan'], $o['no_pesanan']);
    jurnal('JRN-' . $o['no_pesanan'], '401', 0, $o['total_bayar'], 'Penjualan ' . $o['no_pesanan'], $o['no_pesanan']);
    jurnal('JRN-' . $o['no_pesanan'] . '-H', '501', $hpp, 0, 'HPP ' . $o['no_pesanan'], $o['no_pesanan']);
    jurnal('JRN-' . $o['no_pesanan'] . '-H', '103', 0, $hpp, 'HPP ' . $o['no_pesanan'], $o['no_pesanan']);
    q("UPDATE pesanan SET status_pembayaran='lunas', dibayar_pada=NOW(), status_pesanan='diproses' WHERE id=?", [$oid]);
    buat_pengiriman($o); notif($o['pengguna_id'], 'Pembayaran diterima', 'Pesanan ' . $o['no_pesanan'] . ' sedang diproses.');
    $pdo->commit();
    flash('Pembayaran ' . $o['no_pesanan'] . ' berhasil dikonfirmasi. Terima kasih!');
}
