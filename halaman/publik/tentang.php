<?php
/* Halaman publik: Tentang Kami (visi & misi) */
function halaman_tentang() {
    echo '<div class="card"><p style="line-height:1.6;margin:0">' . nl2br(h(cfg('tentang', 'Kami adalah toko ayam crispy yang berkomitmen menyajikan menu segar, renyah, dan terjangkau.'))) . '</p></div>';
    echo '<div class="g"><div class="card"><b>Visi</b><p class="mut" style="font-size:15px;line-height:1.5">' . nl2br(h(cfg('visi', 'Menjadi pilihan utama ayam crispy berkualitas di kota kami.'))) . '</p></div>';
    echo '<div class="card"><b>Misi</b><p class="mut" style="font-size:15px;line-height:1.5">' . nl2br(h(cfg('misi', "Menggunakan bahan segar setiap hari.\nMelayani dengan cepat dan ramah.\nMenjaga harga tetap terjangkau."))) . '</p></div></div>';
}
