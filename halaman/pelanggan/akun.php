<?php
/* Halaman pelanggan: Akun Saya (profil, sandi, notifikasi, alamat) */
function halaman_akun() {
    global $me;
    $u = q('SELECT * FROM pengguna WHERE id=?', [$me['id']])->fetch();
    echo '<div class="g"><div>';
    echo '<div class="card"><b>Profil</b><form method=post>' . m_hid('akun_profil') . m_in('nama', 'Nama lengkap', $u['nama_lengkap'], 'text', 'required') . m_in('telp', 'No. HP / WhatsApp', $u['no_telp'] ?? '') . m_in('alamat', 'Alamat utama', $u['alamat'] ?? '') . '<label>Email</label><input value="' . h($u['email']) . '" disabled><br><br><button>Simpan profil</button></form></div>';
    echo '<div class="card"><b>Ganti kata sandi</b><form method=post>' . m_hid('akun_sandi') . m_in('lama', 'Kata sandi lama', '', 'password', 'required') . m_in('baru', 'Kata sandi baru (min. 6)', '', 'password', 'required minlength=6') . m_in('baru2', 'Ulangi kata sandi baru', '', 'password', 'required') . '<br><button>Ganti kata sandi</button></form></div>';
    echo '<div class="card"><b>Preferensi notifikasi</b><form method=post>' . m_hid('akun_notif') . m_cek('notif_pesanan', 'Update status pesanan', $u['notif_pesanan']) . m_cek('notif_promo', 'Info promo & diskon', $u['notif_promo']) . m_cek('notif_email', 'Kirim juga lewat email', $u['notif_email']) . '<button>Simpan preferensi</button></form></div>';
    echo '<div class="card"><b>Alamat pengiriman</b>';
    foreach (q('SELECT * FROM alamat_pengiriman WHERE pengguna_id=? ORDER BY utama DESC,id', [$me['id']])->fetchAll() as $a) echo '<div class="row" style="margin-top:8px"><span><b>' . h($a['label']) . '</b>' . ($a['utama'] ? ' ' . m_badge('utama') : '') . '<div class="mut">' . h($a['alamat']) . '</div></span>' . m_hapus('alamat_hapus', $a['id']) . '</div>';
    echo '<form method=post style="margin-top:10px">' . m_hid('alamat_simpan') . m_in('label', 'Label (Rumah, Kantor...)', '', 'text', 'required') . m_in('alamat', 'Alamat lengkap', '', 'text', 'required') . m_cek('utama', 'Jadikan alamat utama', 0) . '<button>Tambah alamat</button></form></div>';
    echo '</div><div class="card" id="notif"><div class="row"><b>Notifikasi</b><form class="i" method=post>' . m_hid('notif_baca') . '<button class="gh" style="padding:3px 10px">Tandai dibaca</button></form></div>';
    $n = q('SELECT * FROM notifikasi WHERE pengguna_id=? ORDER BY id DESC LIMIT 15', [$me['id']])->fetchAll();
    if (!$n) echo '<p class="mut">Belum ada notifikasi.</p>';
    foreach ($n as $x) echo '<div style="margin-top:8px;' . ($x['dibaca'] ? 'opacity:.6' : '') . '"><b>' . h($x['judul']) . '</b><div class="mut">' . date('d/m H:i', strtotime($x['dibuat'])) . ($x['isi'] ? ' · ' . h($x['isi']) : '') . '</div></div>';
    echo '</div></div>';
}
