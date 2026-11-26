<?php
/* Halaman publik: Katalog menu */
function halaman_katalog() {
    $KAT = q('SELECT * FROM kategori ORDER BY urutan')->fetchAll(); $k = (int)($_GET['k'] ?? 0); $cari = trim($_GET['cari'] ?? '');
    echo '<form method=get style="display:flex;gap:6px;margin-bottom:10px"><input type=hidden name=p value=katalog><input name=cari value="' . h($cari) . '" placeholder="Cari menu..."><button>Cari</button></form>';
    echo '<div class="chips"><a class="chip' . (!$k ? ' on' : '') . '" href="?p=katalog">Semua</a>';
    foreach ($KAT as $c) echo '<a class="chip' . ($c['id'] == $k ? ' on' : '') . '" href="?p=katalog&k=' . $c['id'] . '">' . h($c['nama_kategori']) . '</a>';
    echo '</div>';
    $sql = "SELECT * FROM produk WHERE status='aktif'"; $par = [];
    if ($k) { $sql .= ' AND kategori_id=?'; $par[] = $k; }
    if ($cari !== '') { $sql .= ' AND nama_produk LIKE ?'; $par[] = '%' . $cari . '%'; }
    $l = q($sql . ' ORDER BY nama_produk', $par)->fetchAll();
    if (!$l) echo '<p class="mut">Menu tidak ditemukan.</p>';
    echo '<div class="grid">'; foreach ($l as $r) echo tile_produk($r); echo '</div>';
}
