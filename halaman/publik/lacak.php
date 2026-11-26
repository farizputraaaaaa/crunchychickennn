<?php
/* Halaman publik: Lacak Pesanan */
function timeline($o) {
    if (in_array($o['status_pesanan'], ['dibatalkan', 'dikembalikan'])) return '<p class="bad"><b>' . STATUS_PESANAN[$o['status_pesanan']] . '</b></p>';
    $d = $o['metode_pengiriman'] == 'delivery';
    $st = $d ? ['menunggu_pembayaran' => 'Menunggu pembayaran', 'diproses' => 'Pesanan diproses', 'dikirim' => 'Dalam pengiriman', 'selesai' => 'Pesanan diterima'] : ['menunggu_pembayaran' => 'Menunggu pembayaran', 'diproses' => 'Disiapkan / siap diambil', 'selesai' => 'Sudah diambil'];
    $i = array_search($o['status_pesanan'], array_keys($st)); $n = 0; $s = '';
    foreach ($st as $lbl) { $s .= '<div class="row" style="justify-content:flex-start;margin:6px 0"><span style="font-size:18px">' . ($n <= $i ? '✅' : '⚪') . '</span><span class="' . ($n == $i ? '' : 'mut') . '">' . $lbl . '</span></div>'; $n++; }
    return $s;
}

function halaman_lacak() {
    $no = trim($_GET['no'] ?? ''); $em = trim($_GET['email'] ?? ($_SESSION['u']['email'] ?? ''));
    echo '<div class="card"><form method=get><input type=hidden name=p value=lacak>' . m_in('no', 'Nomor pesanan', $no, 'text', 'placeholder="ORD-20260101-001" required') . m_in('email', 'Email akun pemesan', $em, 'email', 'required') . '<br><button>Lacak</button></form></div>';
    if (!$no || !$em) return;
    $o = q('SELECT p.* FROM pesanan p JOIN pengguna u ON u.id=p.pengguna_id WHERE p.no_pesanan=? AND LOWER(u.email)=LOWER(?)', [$no, $em])->fetch();
    if (!$o) { echo '<p class="bad">Pesanan tidak ditemukan. Periksa nomor pesanan dan email.</p>'; return; }
    echo '<div class="card"><div class="row"><b>' . h($o['no_pesanan']) . '</b><span class="mut">' . date('d/m/Y H:i', strtotime($o['tanggal_pesanan'])) . '</span></div>' . timeline($o);
    $g = q('SELECT * FROM pengiriman WHERE pesanan_id=? ORDER BY id DESC LIMIT 1', [$o['id']])->fetch();
    if ($g) echo '<hr><div class="mut">Kurir: ' . h($g['kurir']) . ' · Resi: ' . h($g['no_resi'] ?: '-') . ' · Status: ' . h(ucfirst($g['status'])) . '<br>Alamat: ' . h($g['alamat']) . ($g['catatan'] ? '<br>Catatan: ' . h($g['catatan']) : '') . '</div>';
    elseif ($o['metode_pengiriman'] != 'delivery') echo '<hr><div class="mut">Ambil sendiri di toko.</div>';
    echo '<hr><div class="row"><b>Total</b><b>' . rp($o['total_bayar']) . '</b></div></div>';
}
