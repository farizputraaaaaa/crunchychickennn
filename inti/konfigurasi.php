<?php
/* Konfigurasi: nama menu ($NAMA), hak akses ($ACL), kurir, metode bayar, peta halaman & aksi. */
$NAMA = ['dash' => 'Beranda', 'produk' => 'Menu', 'kasir' => 'Transaksi', 'keuangan' => 'Keuangan', 'warehouse' => 'Warehouse', 'pesanan' => 'Kelola Pesanan',
         'kategori' => 'Kategori', 'pelanggan' => 'Pelanggan', 'pengiriman' => 'Pengiriman', 'pembayaran' => 'Pembayaran', 'stok' => 'Stok', 'retur' => 'Retur & Penukaran',
         'crm' => 'CRM', 'analitik' => 'Analitik', 'konten' => 'Konten & Promo', 'web' => 'Pengaturan Website', 'pengguna' => 'Pengguna & Hak Akses',
         'belanja' => 'Menu & Pesan', 'keranjang' => 'Keranjang', 'checkout' => 'Checkout', 'riwayat' => 'Pesanan Saya', 'wishlist' => 'Wishlist', 'akun' => 'Akun Saya',
         'home' => 'Beranda Toko', 'katalog' => 'Katalog', 'promo' => 'Promo & Diskon', 'lacak' => 'Lacak Pesanan', 'blog' => 'Blog & Berita', 'testimoni' => 'Testimoni',
         'tentang' => 'Tentang Kami', 'kontak' => 'Kontak Kami', 'faq' => 'FAQ', 'syarat' => 'Syarat & Ketentuan', 'privasi' => 'Kebijakan Privasi'];
$ACL = ['dash' => ['superadmin', 'gudang', 'kasir'], 'produk' => ['superadmin', 'gudang'], 'kasir' => ['superadmin', 'kasir'],
        'keuangan' => ['superadmin'], 'warehouse' => ['superadmin', 'gudang'], 'pesanan' => ['superadmin', 'kasir', 'gudang'],
        'kategori' => ['superadmin', 'gudang'], 'pelanggan' => ['superadmin', 'kasir'], 'pengiriman' => ['superadmin', 'gudang'], 'pembayaran' => ['superadmin', 'kasir'],
        'stok' => ['superadmin', 'gudang'], 'retur' => ['superadmin', 'kasir'], 'crm' => ['superadmin', 'kasir'], 'analitik' => ['superadmin'],
        'konten' => ['superadmin'], 'web' => ['superadmin'], 'pengguna' => ['superadmin'],
        'belanja' => ['pelanggan'], 'keranjang' => ['pelanggan'], 'checkout' => ['pelanggan'], 'riwayat' => ['pelanggan'], 'wishlist' => ['pelanggan'], 'akun' => ['pelanggan'],
        'home' => ['pelanggan'], 'katalog' => [], 'promo' => ['pelanggan'], 'lacak' => ['pelanggan'], 'blog' => ['pelanggan'], 'testimoni' => ['pelanggan'],
        'tentang' => ['pelanggan'], 'kontak' => ['pelanggan'], 'faq' => ['pelanggan'], 'syarat' => ['pelanggan'], 'privasi' => ['pelanggan']];
// Pengelompokan menu staf. Burger = grup operasional (bisa dilipat), dropdown bar atas = pengaturan & keluar.
// Menambah halaman admin baru: cukup tambahkan kodenya ke salah satu grup di bawah.
$GRUP_ADMIN = [
    '🧾 Penjualan'       => ['kasir', 'pesanan', 'pembayaran', 'pengiriman', 'retur'],
    '🍗 Produk & Stok'   => ['produk', 'kategori', 'stok', 'warehouse'],
    '👥 Pelanggan'       => ['pelanggan', 'crm', 'konten'],
    '📊 Laporan'         => ['keuangan', 'analitik'],
];
$MENU_ATAS = ['web', 'pengguna']; // tampil di dropdown nama (pojok kanan atas), bersama tombol Keluar

$ONGKIR = ['Gojek' => 10000, 'Grab' => 9000, 'ShopeeFood' => 8000]; // estimasi dummy, belum tersambung API kurir asli
$METODE_BAYAR = ['qris' => 'QRIS', 'gopay' => 'GoPay', 'ovo' => 'OVO', 'shopeepay' => 'ShopeePay', 'transfer_bank' => 'Transfer Bank'];
muat_dinamis(); // ongkir & metode bayar dibaca dari database

$HALAMAN = [ // kode halaman => file di folder halaman/
    'home' => 'publik/home',
    'katalog' => 'publik/katalog',
    'tentang' => 'publik/tentang',
    'kontak' => 'publik/kontak',
    'faq' => 'publik/faq',
    'syarat' => 'publik/syarat',
    'privasi' => 'publik/privasi',
    'testimoni' => 'publik/testimoni',
    'blog' => 'publik/blog',
    'promo' => 'publik/promo',
    'lacak' => 'publik/lacak',
    'belanja' => 'pelanggan/belanja',
    'keranjang' => 'pelanggan/keranjang',
    'checkout' => 'pelanggan/checkout',
    'riwayat' => 'pelanggan/riwayat',
    'wishlist' => 'pelanggan/wishlist',
    'akun' => 'pelanggan/akun',
    'dash' => 'admin/dashboard',
    'produk' => 'admin/produk',
    'kasir' => 'admin/kasir',
    'keuangan' => 'admin/keuangan',
    'warehouse' => 'admin/warehouse',
    'pesanan' => 'admin/pesanan',
    'kategori' => 'admin/kategori',
    'pelanggan' => 'admin/pelanggan',
    'pengiriman' => 'admin/pengiriman',
    'pembayaran' => 'admin/pembayaran',
    'stok' => 'admin/stok',
    'retur' => 'admin/retur',
    'pengguna' => 'admin/pengguna',
    'web' => 'admin/web',
    'konten' => 'admin/konten',
    'crm' => 'admin/crm',
    'analitik' => 'admin/analitik',
];

$AKSI = ['produk', 'belanja', 'keuangan', 'warehouse', 'akun', 'kategori', 'pengguna', 'pengiriman', 'pembayaran', 'stok', 'pesanan', 'konten', 'crm']; // modul aksi (POST) => file di folder aksi/

function muat_dinamis() { // ongkir & metode bayar dari database (fallback: nilai default di index.php)
    global $ONGKIR, $METODE_BAYAR;
    try {
        $k = q('SELECT nama,biaya FROM kurir WHERE aktif=1 ORDER BY nama')->fetchAll();
        if ($k) { $ONGKIR = []; foreach ($k as $x) $ONGKIR[$x['nama']] = (float)$x['biaya']; }
        $m = q('SELECT kode,nama FROM metode_pembayaran WHERE aktif=1 ORDER BY id')->fetchAll();
        if ($m) { $METODE_BAYAR = []; foreach ($m as $x) $METODE_BAYAR[$x['kode']] = $x['nama']; }
    } catch (Throwable $e) {}
}

function muat_hak_akses() { // override $ACL dari tabel hak_akses
    global $ACL;
    try {
        foreach (q('SELECT peran,halaman,boleh FROM hak_akses')->fetchAll() as $r) {
            if (!isset($ACL[$r['halaman']]) || $r['peran'] == 'superadmin' || $r['halaman'] == 'pengguna') continue;
            $has = in_array($r['peran'], $ACL[$r['halaman']]);
            if ($r['boleh'] && !$has) $ACL[$r['halaman']][] = $r['peran'];
            if (!$r['boleh'] && $has) $ACL[$r['halaman']] = array_values(array_diff($ACL[$r['halaman']], [$r['peran']]));
        }
    } catch (Throwable $e) {}
}