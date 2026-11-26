<?php
/* PRODUK (staf: kelola menu, stok, foto) — skrip halaman, dijalankan oleh index.php */
chips('produk', $k);
$l = q("SELECT * FROM produk WHERE kategori_id=? AND status='aktif' ORDER BY nama_produk", [$k])->fetchAll();
foreach ($l as $r) {
    $img = gambar_produk($r);
    echo '<div class="card"><div class="row">';
    if ($img) echo '<img src="' . h($img) . '" style="width:52px;height:52px;object-fit:cover;border-radius:8px;flex-shrink:0">';
    echo '<b style="flex:1">' . h($r['nama_produk']) . '</b><form class="i" method=post onsubmit="return confirm(\'Hapus menu ini?\')">' . T() . '<input type=hidden name=a value=del_produk><input type=hidden name=id value=' . $r['id'] . '><button class="gh bad">Hapus</button></form></div>';
    echo '<div class="mut">' . h($r['kode_produk']) . ' · Jual ' . rp($r['harga_jual']) . ' · HPP ' . rp($r['harga_pokok']) . '</div><div class="row" style="margin-top:8px"><span class="' . ($r['stok'] <= $r['stok_minimum'] ? 'bad' : '') . '">Stok: <b>' . $r['stok'] . '</b>' . ($r['stok'] <= $r['stok_minimum'] ? ' (menipis)' : '') . '</span><span>';
    foreach ([-1, 1, 10] as $d) echo '<form class="i" method=post>' . T() . '<input type=hidden name=a value=stok><input type=hidden name=id value=' . $r['id'] . '><input type=hidden name=d value=' . $d . '><button class="gh">' . ($d > 0 ? '+' : '−') . abs($d) . '</button></form> ';
    echo '</span></div>';
    echo '<form class="i" method=post enctype="multipart/form-data" style="margin-top:8px;display:flex;gap:6px;align-items:center">' . T() . '<input type=hidden name=a value=ganti_gambar><input type=hidden name=id value=' . $r['id'] . '><input type=file name=gambar accept="image/*" style="width:auto" required><button class="gh" style="padding:4px 10px">' . ($img ? 'Ganti' : 'Tambah') . ' foto</button></form>';
    echo '</div>';
}
if (!$l) echo '<p class="mut">Belum ada menu di kategori ini. Tambahkan lewat formulir di bawah.</p>';
echo '<div class="card"><b>Tambah menu</b><form method=post enctype="multipart/form-data">' . T() . '<input type=hidden name=a value=add_produk><label>Kategori</label><select name=kat>';
foreach ($KAT as $c) echo '<option value=' . $c['id'] . ($c['id'] == $k ? ' selected' : '') . '>' . h($c['nama_kategori']) . '</option>';
echo '</select><label>Kode (SKU)</label><input name=kode required><label>Nama menu</label><input name=nama required><label>Deskripsi (bumbu/isi, tampil di aplikasi pelanggan)</label><input name=deskripsi placeholder="Contoh: Nasi, ayam crispy paha atas, sambal pilihan, es teh manis"><label>Foto menu (opsional, jpg/png/webp maks 2MB)</label><input type=file name=gambar accept="image/*"><label>Harga jual</label><input type=number name=harga required><label>HPP</label><input type=number name=hpp value=0><label>Stok awal</label><input type=number name=stok value=0><br><br><button>Simpan menu</button></form></div>';
