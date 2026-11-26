<?php
/* Halaman admin: Manajemen Pengiriman & Kurir */
function halaman_pengiriman() {
    $tab = $_GET['tab'] ?? 'kirim'; echo m_tab('pengiriman', ['kirim' => 'Daftar pengiriman', 'kurir' => 'Kurir & biaya'], $tab);
    if ($tab == 'kurir') {
        $e = (int)($_GET['edit'] ?? 0);
        foreach (q('SELECT * FROM kurir ORDER BY nama')->fetchAll() as $k) {
            echo '<div class="card"><div class="row"><span><b>' . h($k['nama']) . '</b> · ' . rp($k['biaya']) . ' ' . ($k['aktif'] ? '' : m_badge('nonaktif', 'bad')) . '</span><span><a class="btn gh" href="?p=pengiriman&tab=kurir&edit=' . $k['id'] . '">Edit</a> ' . m_hapus('kurir_hapus', $k['id']) . '</span></div>';
            if ($e == $k['id']) echo '<form method=post>' . m_hid('kurir_simpan', ['id' => $k['id']]) . m_in('nama', 'Nama kurir', $k['nama'], 'text', 'required') . m_in('biaya', 'Biaya kirim (Rp)', $k['biaya'], 'number', 'required min=0') . m_cek('aktif', 'Aktif', $k['aktif']) . '<button>Simpan</button></form>';
            echo '</div>';
        }
        echo '<div class="card"><b>Tambah kurir</b><form method=post>' . m_hid('kurir_simpan', ['id' => 0]) . m_in('nama', 'Nama kurir', '', 'text', 'required') . m_in('biaya', 'Biaya kirim (Rp)', '', 'number', 'required min=0') . m_cek('aktif', 'Aktif', 1) . '<button>Tambah</button></form></div>'; return;
    }
    $st = $_GET['st'] ?? ''; $ops = ['disiapkan' => 'Disiapkan', 'dikirim' => 'Dikirim', 'terkirim' => 'Terkirim', 'gagal' => 'Gagal', 'dibatalkan' => 'Dibatalkan'];
    echo '<div class="chips"><a class="chip' . (!$st ? ' on' : '') . '" href="?p=pengiriman">Semua</a>'; foreach ($ops as $k => $v) echo '<a class="chip' . ($st == $k ? ' on' : '') . '" href="?p=pengiriman&st=' . $k . '">' . $v . '</a>'; echo '</div>';
    $l = q('SELECT g.*, p.no_pesanan FROM pengiriman g JOIN pesanan p ON p.id=g.pesanan_id' . (isset($ops[$st]) ? ' WHERE g.status=?' : '') . ' ORDER BY g.id DESC LIMIT 100', isset($ops[$st]) ? [$st] : [])->fetchAll();
    if (!$l) echo '<p class="mut">Belum ada pengiriman.</p>';
    foreach ($l as $g) echo '<div class="card"><div class="row"><b>' . h($g['no_pesanan']) . '</b>' . m_badge($ops[$g['status']], warna_status($g['status'])) . '</div><div class="mut">' . h($g['kurir']) . ' · ongkir ' . rp($g['biaya']) . '<br>' . h($g['alamat']) . '</div><form method=post class="fr">' . m_hid('kirim_simpan', ['id' => $g['id']]) . m_sel('status', '', $ops, $g['status']) . '<input name=resi value="' . h($g['no_resi'] ?? '') . '" placeholder="No. resi"><input name=catatan value="' . h($g['catatan'] ?? '') . '" placeholder="Catatan"><button>Simpan</button></form><div style="margin-top:6px">' . m_hapus('kirim_hapus', $g['id']) . '</div></div>';
    $o = q("SELECT id,no_pesanan FROM pesanan WHERE metode_pengiriman='delivery' AND status_pesanan IN ('diproses','dikirim','selesai') AND id NOT IN (SELECT pesanan_id FROM pengiriman) ORDER BY id DESC")->fetchAll();
    if ($o) { $opt = []; foreach ($o as $x) $opt[$x['id']] = $x['no_pesanan']; echo '<div class="card"><b>Tambah pengiriman manual</b><form method=post>' . m_hid('kirim_tambah') . m_sel('pesanan', 'Pesanan delivery', $opt) . '<br><button>Buat pengiriman</button></form></div>'; }
}
