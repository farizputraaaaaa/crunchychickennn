<?php
/* Halaman publik: Testimoni pelanggan */
function halaman_testimoni() {
    foreach (q("SELECT t.*, u.nama_lengkap FROM testimoni t JOIN pengguna u ON u.id=t.pengguna_id WHERE t.status='tampil' ORDER BY t.id DESC LIMIT 50")->fetchAll() as $x) echo kartu_testimoni($x);
    if (!login_ok()) { echo '<p class="mut"><a href="?p=login">Masuk</a> untuk menulis testimoni setelah Anda memesan.</p>'; return; }
    $me = $_SESSION['u'];
    if ($me['peran'] != 'pelanggan') return;
    if (!q("SELECT COUNT(*) FROM pesanan WHERE pengguna_id=? AND status_pembayaran='lunas'", [$me['id']])->fetchColumn()) { echo '<p class="mut">Testimoni bisa ditulis setelah Anda menyelesaikan satu pesanan.</p>'; return; }
    echo '<div class="card"><b>Tulis testimoni</b><form method=post>' . m_hid('testi_kirim') . m_sel('rating', 'Rating', [5 => '★★★★★', 4 => '★★★★', 3 => '★★★', 2 => '★★', 1 => '★'], 5) . m_ta('isi', 'Pengalaman Anda', '', 4) . '<p class="mut">Testimoni tampil setelah disetujui admin.</p><button>Kirim</button></form></div>';
}
