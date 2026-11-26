<?php
/* Voucher: deteksi kolom tabel, hitung diskon. */
function vk($logis) { // nama kolom sebenarnya di tabel voucher: jenis, nilai, min, maks, sampai, aktif (null jika tidak ada)
    static $m = null;
    if ($m === null) {
        $m = []; $c = [];
        try { $c = q('SHOW COLUMNS FROM voucher')->fetchAll(PDO::FETCH_COLUMN); } catch (Throwable $e) {}
        $pola = ['jenis' => '/^(jenis|tipe)/i', 'nilai' => '/^(nilai|potongan|besar)/i', 'min' => '/^min\w*(belanja|beli|order|transaksi|pembelian|pesan)/i',
                 'maks' => '/^(maks|max)\w*(diskon|potongan)/i', 'sampai' => '/(sampai|hingga|akhir|kadaluarsa|expired?)/i', 'aktif' => '/^(aktif|status)/i'];
        $persis = ['jenis' => 'jenis', 'nilai' => 'nilai', 'min' => 'min_belanja', 'maks' => 'maks_diskon', 'sampai' => 'berlaku_sampai', 'aktif' => 'aktif'];
        foreach ($pola as $k => $re) {
            $m[$k] = in_array($persis[$k], $c) ? $persis[$k] : null;
            if (!$m[$k]) foreach ($c as $x) if (preg_match($re, $x)) { $m[$k] = $x; break; }
        }
    }
    return $m[$logis] ?? null;
}

function vv($v, $logis, $def = null) { $c = vk($logis); return ($c && is_array($v) && array_key_exists($c, $v)) ? $v[$c] : $def; }

function kol_jenis_voucher() { return vk('jenis'); }

function voucher_persen($v) { return in_array(strtolower((string)vv($v, 'jenis', '')), ['persen', 'percent', 'percentage', 'persentase', '%']); }

function sql_voucher_aktif() { $a = vk('aktif'); $s = vk('sampai'); $w = '1=1'; if ($a) $w .= " AND `$a`=1"; if ($s) $w .= " AND (`$s` IS NULL OR `$s`>=CURDATE())"; return $w; }

function ket_voucher($v) {
    $nilai = vv($v, 'nilai', 0); $maks = vv($v, 'maks'); $min = (float)vv($v, 'min', 0); $sd = vv($v, 'sampai');
    $d = voucher_persen($v) ? 'Diskon ' . (float)$nilai . '%' . ($maks !== null ? ' (maks ' . rp($maks) . ')' : '') : 'Potongan ' . rp($nilai);
    return $d . ($min > 0 ? ' · min. belanja ' . rp($min) : '') . ($sd ? ' · s/d ' . date('d/m/Y', strtotime($sd)) : '');
}

function cek_voucher($kode, $subtotal) {
    if (!$kode) return [0, null];
    $v = q('SELECT * FROM voucher WHERE kode=? AND ' . sql_voucher_aktif(), [$kode])->fetch();
    if (!$v) throw new Exception('Kode voucher "' . $kode . '" tidak ditemukan atau sudah tidak berlaku.');
    $min = (float)vv($v, 'min', 0);
    if ($subtotal < $min) throw new Exception('Voucher ' . $kode . ' butuh belanja minimal ' . rp($min) . '.');
    $nilai = (float)vv($v, 'nilai', 0);
    $diskon = voucher_persen($v) ? $subtotal * $nilai / 100 : $nilai;
    $maks = vv($v, 'maks'); if ($maks !== null) $diskon = min($diskon, $maks);
    return [min($diskon, $subtotal), $v['kode']];
}
