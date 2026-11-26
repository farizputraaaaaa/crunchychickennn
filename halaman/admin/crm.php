<?php
/* Halaman admin: CRM (leads, interaksi, analisis pelanggan) */
function segmen($r) {
    if ($r['n'] == 0) return ['Prospek', ''];
    if ($r['n'] >= 5 || $r['tot'] >= 500000) return ['VIP', 'ok'];
    if ((time() - strtotime($r['terakhir'])) / 86400 > 30) return ['Tidak aktif', 'bad'];
    return $r['n'] >= 2 ? ['Loyal', ''] : ['Baru', ''];
}

function halaman_crm() {
    $tab = $_GET['tab'] ?? 'leads'; echo m_tab('crm', ['leads' => 'Leads', 'interaksi' => 'Riwayat interaksi', 'analisis' => 'Analisis pelanggan'], $tab);
    $stl = ['baru' => 'Baru', 'dihubungi' => 'Dihubungi', 'prospek' => 'Prospek', 'deal' => 'Deal', 'batal' => 'Batal'];
    $jn = ['telepon' => 'Telepon', 'whatsapp' => 'WhatsApp', 'email' => 'Email', 'tatap_muka' => 'Tatap muka', 'lainnya' => 'Lainnya'];
    if ($tab == 'leads') {
        foreach (q('SELECT * FROM crm_leads ORDER BY id DESC LIMIT 100')->fetchAll() as $l) {
            echo '<div class="card"><div class="row"><span><b>' . h($l['nama']) . '</b> <span class="mut">· ' . h($l['sumber']) . ' · ' . date('d/m/Y', strtotime($l['dibuat'])) . '</span><div class="mut">' . h($l['email'] ?? '') . ' ' . h($l['telp'] ?? '') . '</div></span>' . m_badge($stl[$l['status']], warna_status($l['status'] == 'deal' ? 'selesai' : ($l['status'] == 'batal' ? 'ditolak' : ''))) . '</div>';
            if ($l['pesan']) echo '<p style="margin:6px 0">' . nl2br(h($l['pesan'])) . '</p>';
            echo '<form method=post class="fr">' . m_hid('crm_lead_status', ['id' => $l['id']]) . m_sel('status', '', $stl, $l['status']) . '<button>Ubah status</button></form></div>';
        }
        echo '<div class="card"><b>Tambah lead manual</b><form method=post>' . m_hid('crm_lead_tambah') . m_in('nama', 'Nama', '', 'text', 'required') . m_in('email', 'Email') . m_in('telp', 'Telepon') . m_sel('sumber', 'Sumber', ['walk-in' => 'Walk-in', 'media sosial' => 'Media sosial', 'referral' => 'Referral', 'lainnya' => 'Lainnya']) . m_ta('pesan', 'Catatan', '', 2) . '<br><button>Tambah</button></form></div>'; return;
    }
    if ($tab == 'interaksi') {
        $opt = []; foreach (q('SELECT id,nama FROM crm_leads ORDER BY id DESC LIMIT 100')->fetchAll() as $x) $opt['L:' . $x['id']] = 'Lead — ' . $x['nama'];
        foreach (q("SELECT id,nama_lengkap FROM pengguna WHERE peran='pelanggan' ORDER BY nama_lengkap LIMIT 300")->fetchAll() as $x) $opt['P:' . $x['id']] = 'Pelanggan — ' . $x['nama_lengkap'];
        echo '<div class="card"><b>Catat interaksi</b><form method=post>' . m_hid('crm_interaksi') . m_sel('target', 'Dengan siapa', $opt) . m_sel('jenis', 'Jenis', $jn) . m_ta('catatan', 'Catatan', '', 3) . '<br><button>Simpan</button></form></div>';
        $rows = []; foreach (q('SELECT i.*, l.nama ln, u.nama_lengkap un, s.nama_lengkap staf FROM crm_interaksi i LEFT JOIN crm_leads l ON l.id=i.lead_id LEFT JOIN pengguna u ON u.id=i.pengguna_id LEFT JOIN pengguna s ON s.id=i.staf_id ORDER BY i.id DESC LIMIT 100')->fetchAll() as $i) $rows[] = [date('d/m/Y H:i', strtotime($i['dibuat'])), h($i['ln'] ?? $i['un'] ?? '-'), h($jn[$i['jenis']] ?? $i['jenis']), nl2br(h($i['catatan'])), h($i['staf'] ?? '-')];
        echo m_tabel(['Waktu', 'Kontak', 'Jenis', 'Catatan', 'Staf'], $rows); return;
    }
    $rows = q("SELECT u.id,u.nama_lengkap,u.email, COUNT(p.id) n, COALESCE(SUM(p.total_bayar),0) tot, MAX(p.tanggal_pesanan) terakhir FROM pengguna u LEFT JOIN pesanan p ON p.pengguna_id=u.id AND p.status_pembayaran='lunas' AND p.status_pesanan NOT IN ('dibatalkan','dikembalikan') WHERE u.peran='pelanggan' GROUP BY u.id,u.nama_lengkap,u.email ORDER BY tot DESC")->fetchAll();
    $cnt = []; $out = [];
    foreach ($rows as $r) { [$sg, $w] = segmen($r); $cnt[$sg] = ($cnt[$sg] ?? 0) + 1; $out[] = ['<b>' . h($r['nama_lengkap']) . '</b><div class="mut">' . h($r['email']) . '</div>', $r['n'], rp($r['tot']), $r['terakhir'] ? date('d/m/Y', strtotime($r['terakhir'])) : '-', m_badge($sg, $w)]; }
    echo '<p class="mut">Segmen: VIP = ≥5 pesanan atau ≥Rp500.000 · Loyal = ≥2 pesanan · Baru = 1 pesanan · Tidak aktif = terakhir pesan >30 hari · Prospek = belum pernah beli.</p><div class="chips">';
    foreach (['VIP', 'Loyal', 'Baru', 'Tidak aktif', 'Prospek'] as $s) echo '<span class="chip">' . $s . ': <b>' . ($cnt[$s] ?? 0) . '</b></span>';
    echo '</div>' . m_tabel(['Pelanggan', 'Pesanan', 'Total belanja', 'Terakhir', 'Segmen'], $out);
}
