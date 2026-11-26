<?php
/* Dasar: konstanta & fungsi umum (pengaturan toko, redirect, izin, pelacakan, notifikasi). */
const PUBLIK = ['home', 'tentang', 'kontak', 'faq', 'syarat', 'privasi', 'testimoni', 'blog', 'promo', 'katalog', 'lacak'];
const STATUS_PESANAN = ['menunggu_pembayaran' => 'Menunggu pembayaran', 'diproses' => 'Diproses', 'dikirim' => 'Dikirim', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan', 'dikembalikan' => 'Dikembalikan'];
const HARI_RETUR = 7; // batas hari pengajuan retur sejak tanggal pesanan

function cfg($k, $def = '') {
    static $c = null;
    if ($c === null) { $c = []; try { foreach (q('SELECT kunci,nilai FROM pengaturan')->fetchAll() as $r) $c[$r['kunci']] = $r['nilai']; } catch (Throwable $e) {} }
    return (($c[$k] ?? '') !== '') ? $c[$k] : $def;
}

function login_ok() { return !empty($_SESSION['u']); }

function kembali($pesan) { $_SESSION['m'] = $pesan; header('Location: ' . $_SERVER['REQUEST_URI']); exit; }

function izin($h) { global $ACL, $me; if (!in_array($me['peran'], $ACL[$h] ?? [])) throw new Exception('Anda tidak punya akses untuk aksi ini.'); }

function wajib_pelanggan() { global $me; if ($me['peran'] != 'pelanggan') throw new Exception('Khusus akun pelanggan.'); }

function track($p) { // catat kunjungan halaman (untuk Analitik)
    if (($_SERVER['REQUEST_METHOD'] ?? '') != 'GET') return;
    try { q('INSERT INTO kunjungan(halaman,ip_hash,pengguna_id) VALUES(?,?,?)', [substr($p, 0, 30), substr(sha1(($_SERVER['REMOTE_ADDR'] ?? '') . date('Y-m-d')), 0, 16), $_SESSION['u']['id'] ?? null]); } catch (Throwable $e) {}
}

function notif($uid, $judul, $isi = '') {
    if (!$uid) return;
    try {
        $u = q('SELECT notif_pesanan FROM pengguna WHERE id=?', [$uid])->fetch();
        if ($u && !$u['notif_pesanan']) return;
        q('INSERT INTO notifikasi(pengguna_id,judul,isi) VALUES(?,?,?)', [$uid, $judul, $isi]);
    } catch (Throwable $e) {}
}
