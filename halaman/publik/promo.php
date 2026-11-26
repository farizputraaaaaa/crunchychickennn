<?php
/* Halaman publik: Promo & Diskon */
function halaman_promo() {
    $v = q('SELECT * FROM voucher WHERE ' . sql_voucher_aktif() . ' ORDER BY id DESC')->fetchAll();
    if (!$v) echo '<p class="mut">Belum ada promo yang berlaku saat ini.</p>';
    foreach ($v as $x) echo '<div class="card row"><div><b style="font-size:18px;letter-spacing:1px">' . h($x['kode']) . '</b><div class="mut">' . h(ket_voucher($x)) . '</div></div><span class="mut">Masukkan kode di keranjang</span></div>';
}
