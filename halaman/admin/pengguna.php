<?php
/* Halaman admin: Manajemen Pengguna & Hak Akses */
function halaman_pengguna() {
    global $NAMA;
    $tab = $_GET['tab'] ?? 'staf'; echo m_tab('pengguna', ['staf' => 'Pengguna', 'akses' => 'Hak akses'], $tab);
    if ($tab == 'akses') {
        $hal = ['dash', 'produk', 'kasir', 'keuangan', 'warehouse', 'pesanan', 'kategori', 'pelanggan', 'pengiriman', 'pembayaran', 'stok', 'retur', 'crm', 'analitik', 'konten', 'web'];
        global $ACL;
        echo '<p class="mut">Superadmin selalu punya akses penuh. Atur halaman yang boleh dibuka peran lain.</p><form method=post>' . m_hid('akses_simpan') . '<div class="wrap"><table class="t"><tr><th>Halaman</th><th>Gudang</th><th>Kasir</th></tr>';
        foreach ($hal as $x) { echo '<tr><td>' . h($NAMA[$x]) . '</td>'; foreach (['gudang', 'kasir'] as $r) echo '<td><input type=checkbox style="width:auto" name="h[' . $x . '][' . $r . ']" value=1' . (in_array($r, $ACL[$x]) ? ' checked' : '') . '></td>'; echo '</tr>'; }
        echo '</table></div><br><button>Simpan hak akses</button></form>'; return;
    }
    $e = (int)($_GET['edit'] ?? 0);
    foreach (q("SELECT * FROM pengguna WHERE peran<>'pelanggan' ORDER BY id")->fetchAll() as $u) {
        echo '<div class="card"><div class="row"><span><b>' . h($u['nama_lengkap']) . '</b> ' . m_badge($u['peran']) . ($u['status_aktif'] ? '' : ' ' . m_badge('nonaktif', 'bad')) . '<div class="mut">' . h($u['email']) . '</div></span><span><a class="btn gh" href="?p=pengguna&edit=' . $u['id'] . '">Edit</a> ' . m_hapus('user_hapus', $u['id'], 'Hapus pengguna ini?', ['tipe' => 'staf']) . '</span></div>' . ($e == $u['id'] ? form_user($u, 'staf') : '') . '</div>';
    }
    echo '<div class="card"><b>Tambah pengguna</b>' . form_user(null, 'staf') . '</div>';
}
