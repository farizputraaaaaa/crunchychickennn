<?php
/* Halaman publik: Kontak Kami (form, alamat, peta) */
function halaman_kontak() {
    $al = cfg('alamat', 'Alamat belum diatur'); $u = $_SESSION['u'] ?? [];
    echo '<div class="g"><div><div class="card"><b>Alamat</b><p class="mut" style="margin:4px 0 10px">' . nl2br(h($al)) . '</p><b>Telepon / WhatsApp</b><p class="mut" style="margin:4px 0 10px">' . h(cfg('telepon', '-')) . '</p><b>Email</b><p class="mut" style="margin:4px 0 10px">' . h(cfg('email', '-')) . '</p><b>Jam buka</b><p class="mut" style="margin:4px 0 0">' . h(cfg('jam_buka', '-')) . '</p></div>';
    $peta = cfg('peta_embed'); $src = strpos($peta, 'https://www.google.com/maps/embed') === 0 ? $peta : 'https://maps.google.com/maps?q=' . rawurlencode($al) . '&output=embed';
    echo '<iframe class="peta" loading="lazy" src="' . h($src) . '"></iframe></div>';
    echo '<div class="card"><b>Kirim pesan</b><form method=post>' . m_hid('kontak') . '<div style="display:none"><input name=website tabindex=-1 autocomplete=off></div>' . m_in('nama', 'Nama', $u['nama_lengkap'] ?? '', 'text', 'required') . m_in('email', 'Email', $u['email'] ?? '', 'email', 'required') . m_in('telp', 'No. telepon (opsional)', $u['no_telp'] ?? '') . m_ta('pesan', 'Pesan', '', 5) . '<br><button>Kirim pesan</button></form></div></div>';
}
