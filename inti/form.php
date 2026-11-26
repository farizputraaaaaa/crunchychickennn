<?php
/* Helper form & tabel (m_in, m_sel, m_tabel, dst.) dan token CSRF T(). */
function T() { return '<input type=hidden name=t value="' . csrf() . '">'; }

function m_in($n, $l, $v = '', $t = 'text', $x = '') { return '<label>' . $l . '</label><input type=' . $t . ' name=' . $n . ' value="' . h((string)$v) . '" ' . $x . '>'; }

function m_ta($n, $l, $v = '', $r = 4) { return '<label>' . $l . '</label><textarea name=' . $n . ' rows=' . $r . '>' . h((string)$v) . '</textarea>'; }

function m_sel($n, $l, $opts, $cur = '') {
    $s = ($l !== '' ? '<label>' . $l . '</label>' : '') . '<select name=' . $n . '>';
    foreach ($opts as $k => $v) $s .= '<option value="' . h((string)$k) . '"' . ((string)$k === (string)$cur ? ' selected' : '') . '>' . h((string)$v) . '</option>';
    return $s . '</select>';
}

function m_cek($n, $l, $on) { return '<label class="radiorow"><input type=checkbox name=' . $n . ' value=1' . ($on ? ' checked' : '') . '> ' . $l . '</label>'; }

function m_hid($a, $x = []) { $s = T() . '<input type=hidden name=a value=' . $a . '>'; foreach ($x as $k => $v) $s .= '<input type=hidden name=' . $k . ' value="' . h((string)$v) . '">'; return $s; }

function m_hapus($a, $id, $msg = 'Hapus data ini?', $x = []) { return '<form class="i" method=post onsubmit="return confirm(\'' . $msg . '\')">' . m_hid($a, ['id' => $id] + $x) . '<button class="gh bad">Hapus</button></form>'; }

function m_badge($t, $c = '') { return '<span class="badge ' . $c . '">' . h((string)$t) . '</span>'; }

function m_tabel($head, $rows) {
    $s = '<div class="wrap"><table class="t"><tr>'; foreach ($head as $x) $s .= '<th>' . $x . '</th>'; $s .= '</tr>';
    foreach ($rows as $r) { $s .= '<tr>'; foreach ($r as $c) $s .= '<td>' . $c . '</td>'; $s .= '</tr>'; }
    return $s . '</table></div>';
}

function m_tab($p, $items, $cur) { $s = '<div class="chips">'; foreach ($items as $k => $v) $s .= '<a class="chip' . ($k == $cur ? ' on' : '') . '" href="?p=' . $p . '&tab=' . $k . '">' . $v . '</a>'; return $s . '</div>'; }

function m_bar($v, $max) { return '<div class="bar" style="width:' . ($max > 0 ? max(1, round($v / $max * 100)) : 1) . '%"></div>'; }

function warna_status($s) { return in_array($s, ['selesai', 'lunas', 'terkirim', 'disetujui', 'tampil']) ? 'ok' : (in_array($s, ['dibatalkan', 'dikembalikan', 'ditolak', 'gagal', 'belum_bayar']) ? 'bad' : ''); }

function simpan_aset($file, $nama) {
    if (empty($file['name']) || !is_uploaded_file($file['tmp_name'])) return null;
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'ico']) || $file['size'] > 1024 * 1024) throw new Exception('Logo/favicon harus jpg/png/webp/ico, maksimal 1MB.');
    $dir = __DIR__ . '/img/web'; if (!is_dir($dir)) mkdir($dir, 0755, true);
    $fn = $nama . '-' . substr(uniqid(), -6) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], "$dir/$fn")) throw new Exception('Gagal menyimpan file.');
    return "img/web/$fn";
}
