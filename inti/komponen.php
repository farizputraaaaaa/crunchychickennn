<?php
/* Komponen tampilan yang dipakai banyak halaman. */
function tile_produk($r) {
    $img = gambar_produk($r); $in = login_ok();
    return '<div class="pcard" style="cursor:default">' . ($img ? '<img src="' . h($img) . '" class="pimg" alt="">' : '<div class="pimg-ph">🍗</div>') .
        '<b style="font-size:14px">' . h($r['nama_produk']) . '</b><p class="pdesc">' . ($r['deskripsi'] ? h($r['deskripsi']) : '&nbsp;') . '</p><div class="pfoot"><b>' . rp($r['harga_jual']) . '</b><a class="btn" style="padding:5px 12px" href="' . ($in ? '?p=belanja&k=' . (int)$r['kategori_id'] : '?p=login') . '">' . ($in ? 'Pesan' : 'Masuk untuk pesan') . '</a></div></div>';
}

function kartu_testimoni($x) { return '<div class="card"><div class="row"><b>' . h($x['nama_lengkap']) . '</b><span class="star">' . str_repeat('★', (int)$x['rating']) . str_repeat('☆', 5 - (int)$x['rating']) . '</span></div><p style="margin:6px 0 0">' . nl2br(h($x['isi'])) . '</p></div>'; }

function form_user($u, $tipe) {
    $baru = !$u;
    $s = '<form method=post>' . m_hid('user_simpan', ['id' => $u['id'] ?? 0, 'tipe' => $tipe]) . m_in('nama', 'Nama lengkap', $u['nama_lengkap'] ?? '', 'text', 'required') . m_in('email', 'Email', $u['email'] ?? '', 'email', 'required') . m_in('telp', 'No. telepon', $u['no_telp'] ?? '') . m_in('alamat', 'Alamat', $u['alamat'] ?? '') .
        m_in('sandi', $baru ? 'Kata sandi (min. 6)' : 'Kata sandi baru (kosongkan jika tidak diganti)', '', 'password', $baru ? 'required minlength=6' : '');
    if ($tipe == 'staf') $s .= m_sel('peran', 'Peran', ['superadmin' => 'Superadmin', 'gudang' => 'Gudang', 'kasir' => 'Kasir'], $u['peran'] ?? 'kasir');
    return $s . m_sel('aktif', 'Status', ['1' => 'Aktif', '0' => 'Nonaktif'], (string)($u['status_aktif'] ?? 1)) . '<br><button>' . ($baru ? 'Tambah' : 'Simpan') . '</button></form>';
}

function teks_halaman($k) {
    $def = ['syarat' => "1. Dengan menggunakan situs ini Anda menyetujui syarat dan ketentuan yang berlaku.\n2. Harga dan ketersediaan menu dapat berubah sewaktu-waktu.\n3. Pesanan yang sudah dibayar diproses sesuai antrean; pembatalan mengikuti kebijakan toko.\n4. Pengembalian/penukaran dapat diajukan maksimal " . HARI_RETUR . " hari setelah pesanan.\n5. Kami berhak menolak pesanan yang mencurigakan.",
            'privasi' => "1. Kami mengumpulkan data yang Anda berikan (nama, email, telepon, alamat) untuk memproses pesanan.\n2. Data tidak dijual ke pihak ketiga; hanya dibagikan ke kurir sebatas keperluan pengantaran.\n3. Kata sandi disimpan dalam bentuk terenkripsi (hash).\n4. Anda dapat mengubah data profil kapan saja di halaman Akun, atau meminta penghapusan akun lewat halaman Kontak."];
    echo '<div class="card"><p style="line-height:1.7;margin:0">' . nl2br(h(cfg($k, $def[$k]))) . '</p></div>';
}
