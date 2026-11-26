<?php
/* Halaman publik: FAQ */
function halaman_faq() {
    $l = q('SELECT * FROM faq WHERE aktif=1 ORDER BY urut,id')->fetchAll();
    if (!$l) echo '<p class="mut">Belum ada FAQ.</p>';
    foreach ($l as $x) echo '<details class="card"><summary><b>' . h($x['pertanyaan']) . '</b></summary><p style="margin:8px 0 0;line-height:1.5">' . nl2br(h($x['jawaban'])) . '</p></details>';
}
