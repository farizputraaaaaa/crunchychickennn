<?php
/* Halaman admin: Pengaturan Website */
function halaman_web() {
    $f = ['nama_toko' => 'Nama toko', 'tagline' => 'Tagline', 'alamat' => 'Alamat', 'telepon' => 'Telepon / WhatsApp', 'email' => 'Email', 'jam_buka' => 'Jam buka', 'peta_embed' => 'URL embed Google Maps (opsional, mulai https://www.google.com/maps/embed...)'];
    echo '<form method=post enctype="multipart/form-data" class="card"><b>Pengaturan umum & kontak</b>' . m_hid('web_simpan');
    foreach ($f as $k => $l) echo m_in($k, $l, cfg($k));
    echo '<label>Logo (jpg/png/webp, maks 1MB)</label>' . (cfg('logo') ? '<img src="' . h(cfg('logo')) . '" style="height:40px;display:block;margin:4px 0">' : '') . '<input type=file name=logo accept="image/*">';
    echo '<label>Favicon (png/ico, maks 1MB)</label>' . (cfg('favicon') ? '<img src="' . h(cfg('favicon')) . '" style="height:24px;display:block;margin:4px 0">' : '') . '<input type=file name=favicon accept="image/*,.ico">';
    echo m_ta('tentang', 'Tentang kami', cfg('tentang'), 4) . m_ta('visi', 'Visi', cfg('visi'), 3) . m_ta('misi', 'Misi (satu poin per baris)', cfg('misi'), 4) . m_ta('syarat', 'Syarat & Ketentuan (kosongkan = teks bawaan)', cfg('syarat'), 6) . m_ta('privasi', 'Kebijakan Privasi (kosongkan = teks bawaan)', cfg('privasi'), 6) . '<br><button>Simpan pengaturan</button></form>';
}
