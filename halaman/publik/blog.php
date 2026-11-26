<?php
/* Halaman publik: Blog & Berita */
function halaman_blog() {
    $id = (int)($_GET['id'] ?? 0);
    if ($id && ($b = q('SELECT * FROM blog WHERE id=? AND publish=1', [$id])->fetch())) {
        echo '<div class="card"><h2>' . h($b['judul']) . '</h2><div class="mut">' . date('d/m/Y', strtotime($b['dibuat'])) . '</div><p style="line-height:1.7">' . nl2br(h($b['isi'])) . '</p></div><p><a href="?p=blog">← Semua artikel</a></p>'; return;
    }
    $l = q('SELECT * FROM blog WHERE publish=1 ORDER BY id DESC LIMIT 30')->fetchAll();
    if (!$l) echo '<p class="mut">Belum ada artikel.</p>';
    foreach ($l as $b) echo '<a class="card" style="display:block;text-decoration:none" href="?p=blog&id=' . $b['id'] . '"><b>' . h($b['judul']) . '</b><div class="mut">' . date('d/m/Y', strtotime($b['dibuat'])) . '</div><p style="margin:6px 0 0">' . h($b['ringkasan'] ?: mb_strimwidth($b['isi'], 0, 140, '…')) . '</p></a>';
}
