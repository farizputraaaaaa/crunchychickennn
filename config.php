<?php
// Ubah sesuai server Anda
const DB_HOST = '127.0.0.1', DB_NAME = 'db_ayam_erp', DB_USER = 'root', DB_PASS = '';

session_start();
date_default_timezone_set('Asia/Jakarta');
$pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$pdo->exec("SET time_zone = '+07:00'");

function q($sql, $p = []) { global $pdo; $s = $pdo->prepare($sql); $s->execute($p); return $s; }
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rp($n) { return ($n < 0 ? '-' : '') . 'Rp' . number_format(abs($n), 0, ',', '.'); }
function csrf() { return $_SESSION['t'] ??= bin2hex(random_bytes(16)); }
function flash($m) { $_SESSION['m'] = $m; header('Location: ' . $_SERVER['REQUEST_URI']); exit; }
function slug($s) { return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-'); }
function jurnal($no, $akun, $d, $k, $ket, $ref) {
    q('INSERT INTO jurnal_keuangan(no_jurnal,tanggal,kode_akun,debit,kredit,keterangan,nomor_referensi,pengguna_id) VALUES(?,?,?,?,?,?,?,?)',
      [$no, date('Y-m-d'), $akun, $d, $k, $ket, $ref, $_SESSION['u']['id'] ?? null]);
}