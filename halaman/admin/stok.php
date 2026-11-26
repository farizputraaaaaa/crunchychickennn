<?php
/* Halaman admin: Manajemen Stok */
function halaman_stok() {
    $rendah = q("SELECT nama_produk,stok,stok_minimum FROM produk WHERE status='aktif' AND stok<=stok_minimum ORDER BY stok")->fetchAll();
    if ($rendah) { echo '<div class="card" style="border-color:var(--bad)"><b class="bad">⚠ Peringatan stok menipis / habis</b>'; foreach ($rendah as $x) echo '<div class="row mut" style="margin-top:4px"><span>' . h($x['nama_produk']) . '</span><b class="bad">' . ($x['stok'] <= 0 ? 'HABIS' : 'sisa ' . $x['stok']) . ' (min ' . $x['stok_minimum'] . ')</b></div>'; echo '</div>'; }
    foreach (q("SELECT * FROM produk WHERE status='aktif' ORDER BY nama_produk")->fetchAll() as $r) {
        $low = $r['stok'] <= $r['stok_minimum'];
        echo '<div class="card"><div class="row"><b>' . h($r['nama_produk']) . '</b><span class="' . ($low ? 'bad' : '') . '">Stok <b>' . $r['stok'] . '</b> · min ' . $r['stok_minimum'] . '</span></div><form method=post class="fr">' . m_hid('stok_tambah', ['id' => $r['id']]) . '<input type=number name=qty min=1 placeholder="Jumlah restock" required><input name=ket placeholder="Keterangan (opsional)"><button>+ Tambah stok</button></form>';
        echo '<details><summary class="mut" style="margin-top:6px">Koreksi stok / batas minimum</summary><form method=post class="fr">' . m_hid('stok_set', ['id' => $r['id']]) . '<input type=number name=stok min=0 value=' . (int)$r['stok'] . ' required><input type=number name=minimum min=0 value=' . (int)$r['stok_minimum'] . ' required><input name=ket placeholder="Alasan koreksi"><button class="gh">Simpan</button></form></details></div>';
    }
    echo '<h2 style="margin-top:18px">Riwayat mutasi stok</h2>';
    $rows = []; foreach (q('SELECT m.*, p.nama_produk FROM mutasi_stok m JOIN produk p ON p.id=m.produk_id ORDER BY m.id DESC LIMIT 40')->fetchAll() as $m) $rows[] = [h($m['nama_produk']), h(str_replace('_', ' ', $m['jenis_mutasi'])), ($m['jumlah'] > 0 ? '+' : '') . $m['jumlah'], $m['stok_sebelum'] . ' → ' . $m['stok_sesudah'], h($m['nomor_referensi'] ?? $m['keterangan'] ?? '')];
    echo m_tabel(['Menu', 'Jenis', 'Jumlah', 'Stok', 'Ref'], $rows);
}
