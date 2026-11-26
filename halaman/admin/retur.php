<?php
/* Halaman admin: Pengembalian & Penukaran */
function halaman_retur() {
    $st = $_GET['st'] ?? ''; $ops = ['diajukan' => 'Diajukan', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'selesai' => 'Selesai'];
    echo '<div class="chips"><a class="chip' . (!$st ? ' on' : '') . '" href="?p=retur">Semua</a>'; foreach ($ops as $k => $v) echo '<a class="chip' . ($st == $k ? ' on' : '') . '" href="?p=retur&st=' . $k . '">' . $v . '</a>'; echo '</div>';
    $l = q('SELECT r.*, p.no_pesanan, p.total_bayar, u.nama_lengkap FROM retur r JOIN pesanan p ON p.id=r.pesanan_id JOIN pengguna u ON u.id=r.pengguna_id' . (isset($ops[$st]) ? ' WHERE r.status=?' : '') . ' ORDER BY r.id DESC LIMIT 100', isset($ops[$st]) ? [$st] : [])->fetchAll();
    if (!$l) echo '<p class="mut">Belum ada pengajuan.</p>';
    foreach ($l as $r) {
        echo '<div class="card"><div class="row"><span><b>' . h($r['no_pesanan']) . '</b> · ' . h($r['nama_lengkap']) . '<div class="mut">' . date('d/m/Y H:i', strtotime($r['dibuat'])) . ' · ' . ucfirst($r['jenis']) . ' · ' . rp($r['total_bayar']) . '</div></span>' . m_badge($ops[$r['status']], warna_status($r['status'])) . '</div><p style="margin:8px 0">' . nl2br(h($r['alasan'])) . '</p>';
        if ($r['catatan_admin']) echo '<div class="mut">Catatan: ' . h($r['catatan_admin']) . '</div>';
        $pil = ['diajukan' => ['disetujui' => 'Setujui', 'ditolak' => 'Tolak'], 'disetujui' => ['selesai' => 'Selesaikan' . ($r['jenis'] == 'pengembalian' ? ' (refund + stok kembali)' : ''), 'ditolak' => 'Tolak']][$r['status']] ?? [];
        if ($pil) echo '<form method=post class="fr">' . m_hid('retur_proses', ['id' => $r['id']]) . m_sel('status', '', $pil) . '<input name=catatan placeholder="Catatan untuk pelanggan"><button onclick="return confirm(\'Proses pengajuan ini?\')">Proses</button></form>';
        echo '</div>';
    }
}
