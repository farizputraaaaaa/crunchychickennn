<?php
/* Halaman admin: Manajemen Pelanggan */
function halaman_pelanggan() {
    $id = (int)($_GET['id'] ?? 0);
    if ($id) {
        $u = q("SELECT * FROM pengguna WHERE id=? AND peran='pelanggan'", [$id])->fetch();
        if (!$u) { echo '<p class="mut">Pelanggan tidak ditemukan.</p>'; return; }
        echo '<p><a href="?p=pelanggan">← Daftar pelanggan</a></p><div class="g"><div><h2>Riwayat pesanan</h2>';
        $os = q('SELECT * FROM pesanan WHERE pengguna_id=? ORDER BY id DESC LIMIT 50', [$id])->fetchAll();
        if (!$os) echo '<p class="mut">Belum pernah memesan.</p>';
        foreach ($os as $o) echo '<div class="card row"><span><b>' . h($o['no_pesanan']) . '</b><div class="mut">' . date('d/m/Y H:i', strtotime($o['tanggal_pesanan'])) . ' · ' . h(STATUS_PESANAN[$o['status_pesanan']] ?? $o['status_pesanan']) . '</div></span><b>' . rp($o['total_bayar']) . '</b></div>';
        echo '</div><div class="card"><b>Edit pelanggan</b>' . form_user($u, 'pelanggan') . '</div></div>'; return;
    }
    $cari = trim($_GET['cari'] ?? ''); $par = []; $w = '';
    if ($cari !== '') { $w = ' AND (u.nama_lengkap LIKE ? OR u.email LIKE ?)'; $par = ["%$cari%", "%$cari%"]; }
    $l = q("SELECT u.*, (SELECT COUNT(*) FROM pesanan WHERE pengguna_id=u.id) n, (SELECT COALESCE(SUM(total_bayar),0) FROM pesanan WHERE pengguna_id=u.id AND status_pembayaran='lunas') tot FROM pengguna u WHERE u.peran='pelanggan'$w ORDER BY u.id DESC LIMIT 200", $par)->fetchAll();
    echo '<form method=get style="display:flex;gap:6px;margin-bottom:10px"><input type=hidden name=p value=pelanggan><input name=cari value="' . h($cari) . '" placeholder="Cari nama / email"><button>Cari</button></form>';
    $rows = []; foreach ($l as $u) $rows[] = ['<b>' . h($u['nama_lengkap']) . '</b><div class="mut">' . h($u['email']) . '</div>', h($u['no_telp'] ?? '-'), $u['n'], rp($u['tot']), $u['status_aktif'] ? m_badge('aktif', 'ok') : m_badge('nonaktif', 'bad'), '<a class="btn gh" href="?p=pelanggan&id=' . $u['id'] . '">Detail</a> ' . m_hapus('user_hapus', $u['id'], 'Hapus pelanggan ini?', ['tipe' => 'pelanggan'])];
    echo m_tabel(['Pelanggan', 'Telepon', 'Pesanan', 'Total belanja', 'Status', ''], $rows);
    echo '<div class="card" style="margin-top:12px"><b>Tambah pelanggan</b>' . form_user(null, 'pelanggan') . '</div>';
}
