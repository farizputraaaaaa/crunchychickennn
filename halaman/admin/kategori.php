<?php
/* Halaman admin: Manajemen Kategori */
function halaman_kategori() {
    $e = (int)($_GET['edit'] ?? 0);
    foreach (q('SELECT k.*, (SELECT COUNT(*) FROM produk WHERE kategori_id=k.id) n FROM kategori k ORDER BY urutan,id')->fetchAll() as $c) {
        $img = !empty($c['gambar']) && file_exists(__DIR__ . '/' . $c['gambar']) ? '<img src="' . h($c['gambar']) . '" style="width:52px;height:52px;object-fit:cover;border-radius:8px">' : '';
        echo '<div class="card"><div class="row"><span style="display:flex;gap:10px;align-items:center">' . $img . '<b>' . h($c['nama_kategori']) . '</b><span class="mut">' . $c['n'] . ' menu · urutan ' . $c['urutan'] . '</span></span><span><a class="btn gh" href="?p=kategori&edit=' . $c['id'] . '">Edit</a> ' . m_hapus('kat_hapus', $c['id']) . '</span></div>';
        if ($e == $c['id']) echo '<form method=post enctype="multipart/form-data">' . m_hid('kat_simpan', ['id' => $c['id']]) . m_in('nama', 'Nama kategori', $c['nama_kategori'], 'text', 'required') . m_in('urutan', 'Urutan', $c['urutan'], 'number') . '<label>Gambar kategori (jpg/png/webp maks 2MB)</label><input type=file name=gambar accept="image/*"><br><br><button>Simpan</button></form>';
        echo '</div>';
    }
    echo '<div class="card"><b>Tambah kategori</b><form method=post enctype="multipart/form-data">' . m_hid('kat_simpan', ['id' => 0]) . m_in('nama', 'Nama kategori', '', 'text', 'required') . m_in('urutan', 'Urutan', 0, 'number') . '<label>Gambar kategori (opsional)</label><input type=file name=gambar accept="image/*"><br><br><button>Tambah</button></form></div>';
}
