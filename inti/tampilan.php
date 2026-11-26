<?php
/* Tampilan: CSS, logo, menu burger, dropdown akun, footer. */
$CSS = '<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@400;600;800&display=swap" rel="stylesheet"><style>
:root{--bg:#f6f1e7;--card:#fffdf8;--ink:#2a1a10;--mut:#7a6a5c;--acc:#d9480f;--gold:#f2b134;--ok:#2f7d3b;--bad:#b3261e;--line:#e6dccb}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:15px "Bricolage Grotesque",system-ui,sans-serif}
a{color:inherit}button,.btn{font:inherit;cursor:pointer;border:0;border-radius:8px;padding:8px 14px;background:var(--acc);color:#fff;font-weight:600;text-decoration:none;display:inline-block}
.gh{background:transparent;color:var(--ink);border:1px solid var(--line)}.bad{color:var(--bad)}.ok{color:var(--ok)}.mut{color:var(--mut);font-size:13px}
input,select{font:inherit;padding:9px;border:1px solid var(--line);border-radius:8px;background:var(--card);color:var(--ink);width:100%}
label{font-size:13px;color:var(--mut);display:block;margin:8px 0 3px}
header{background:var(--acc);color:#fff;display:flex;align-items:center;gap:14px;padding:12px 20px}header b{font-size:19px}
.burger{background:transparent;font-size:24px;padding:2px 8px}
#side{position:fixed;top:0;left:-280px;width:270px;height:100%;background:var(--card);z-index:5;padding:18px 10px;transition:left .25s;display:flex;flex-direction:column;gap:4px;border-right:1px solid var(--line)}
body.open #side{left:0}#side a{padding:12px;border-radius:8px;text-decoration:none}#side a.on{background:var(--gold)}
main{max-width:1000px;margin:auto;padding:20px}h2{margin:0 0 12px;font-weight:800}
.card{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:14px;margin-bottom:10px}
.row{display:flex;justify-content:space-between;align-items:center;gap:10px}.g{display:grid;grid-template-columns:2fr 1fr;gap:16px}
@media(max-width:800px){.g{grid-template-columns:1fr}}
.chips{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}.chip{border:1px solid var(--line);border-radius:99px;padding:6px 14px;text-decoration:none;background:var(--card)}.chip.on{background:var(--ink);color:var(--bg)}
.big{font-size:30px;font-weight:800}form.i{display:inline}
.car{overflow:hidden;border-radius:14px;margin-bottom:16px}.trk{display:flex;transition:transform .5s}
.sl{min-width:100%;height:190px;padding:24px;color:#fff;display:flex;flex-direction:column;justify-content:flex-end;font-size:26px;font-weight:800;text-shadow:0 1px 6px #0008}
.msg{background:var(--ink);color:var(--bg);padding:10px 14px;border-radius:8px;margin-bottom:12px}
.login{max-width:360px;margin:12vh auto;padding:20px}
.grid{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin-bottom:80px}
@media(min-width:680px){.grid{grid-template-columns:repeat(3,1fr)}}
.pcard{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:12px;display:flex;flex-direction:column;min-height:230px}
.pimg{width:100%;height:86px;object-fit:cover;border-radius:8px;margin-bottom:8px;display:block}
.pimg-ph{width:100%;height:86px;border-radius:8px;margin-bottom:8px;display:flex;align-items:center;justify-content:center;font-size:30px;background:linear-gradient(135deg,var(--acc),var(--gold))}
.pcard-top{display:flex;justify-content:space-between;align-items:flex-start;gap:8px}
.pcard-top b{font-size:14px;line-height:1.3}
.plus{flex-shrink:0;width:28px;height:28px;border-radius:50%;padding:0;font-size:18px;line-height:1}
.pdesc{font-size:12.5px;color:var(--mut);line-height:1.4;margin:6px 0 0}
.pfoot{margin-top:auto;display:flex;justify-content:space-between;align-items:center;padding-top:8px}
.qtybadge{background:var(--gold);color:#2a1a10;font-size:12px;font-weight:700;padding:2px 9px;border-radius:99px;white-space:nowrap}
.cartbar{position:fixed;left:16px;right:16px;bottom:16px;max-width:968px;margin:auto;background:var(--ink);color:var(--bg);border-radius:14px;padding:13px 16px;display:flex;justify-content:space-between;align-items:center;text-decoration:none;font-weight:700;box-shadow:0 6px 20px #0004;z-index:4}
fieldset{border:1px solid var(--line);border-radius:10px;margin:10px 0;padding:10px}
.radiorow{display:flex;gap:8px;align-items:center;margin:6px 0;font-size:14px;color:var(--ink)}
.radiorow input{width:auto}
.pcard{cursor:pointer;transition:transform .15s,box-shadow .15s}.pcard:hover{transform:translateY(-2px);box-shadow:0 4px 14px #0001}
.pdesc{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
dialog{border:1px solid var(--line);border-radius:14px;background:var(--card);color:var(--ink);width:92%;max-width:420px;padding:18px}dialog::backdrop{background:#0007}
.dbig{height:200px}button:disabled{opacity:.5;cursor:not-allowed}
</style>' . css_tambahan();

function css_tambahan() {
    $fav = cfg('favicon');
    return ($fav ? '<link rel="icon" href="' . h($fav) . '">' : '') . '<style>
textarea{font:inherit;padding:9px;border:1px solid var(--line);border-radius:8px;background:var(--card);color:var(--ink);width:100%}
#side{overflow-y:auto}
.pub{background:var(--acc);color:#fff;padding:10px 20px;display:flex;flex-wrap:wrap;align-items:center;gap:6px 16px}
.pub a{text-decoration:none;font-weight:600}.pub .sp{margin-left:auto}
.hero{background:linear-gradient(135deg,var(--acc),var(--gold));color:#fff;border-radius:14px;padding:34px 22px;margin-bottom:18px}
.hero h1{margin:0 0 6px;font-size:32px;font-weight:800}
table.t{width:100%;border-collapse:collapse}table.t td,table.t th{padding:7px 6px;border-bottom:1px solid var(--line);text-align:left;font-size:14px;vertical-align:top}
.wrap{overflow-x:auto}.bar{height:10px;background:var(--gold);border-radius:6px;min-width:2px}
.badge{display:inline-block;padding:2px 9px;border-radius:99px;font-size:12px;font-weight:700;background:var(--line);color:var(--ink)}
.star{color:var(--gold)}iframe.peta{width:100%;height:280px;border:0;border-radius:12px}
footer.pf{text-align:center;padding:24px;color:var(--mut);font-size:13px}
.fr{display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin-top:8px}.fr input,.fr select{width:auto;flex:1;min-width:110px}
.um{position:relative}.um summary{list-style:none;cursor:pointer;color:#fff;font-weight:600;padding:4px 8px;border-radius:8px;max-width:190px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.um summary::-webkit-details-marker{display:none}.um summary:hover,.um[open] summary{background:#ffffff26}
.umm{position:absolute;right:0;top:calc(100% + 6px);min-width:170px;background:var(--card);color:var(--ink);border:1px solid var(--line);border-radius:10px;box-shadow:0 8px 24px #0003;overflow:hidden;z-index:20}
.umm a{display:block;padding:11px 14px;text-decoration:none;color:var(--ink)}.umm a:hover{background:var(--gold)}
footer.pf a{display:inline-block;margin:2px 8px}
#side details{margin-top:6px}#side summary{list-style:none;cursor:pointer;padding:10px 12px;border-radius:8px;font-weight:800;font-size:13px;color:var(--mut);text-transform:uppercase;letter-spacing:.04em;display:flex;justify-content:space-between;align-items:center}
#side summary::-webkit-details-marker{display:none}#side summary::after{content:"▸";transition:transform .15s}#side details[open] summary::after{transform:rotate(90deg)}
#side summary:hover{background:var(--bg)}#side details a{display:block;padding:10px 12px 10px 22px;margin:1px 0}
.kr{position:relative;color:#fff;text-decoration:none;font-size:22px;line-height:1;padding:4px 8px;border-radius:8px}.kr:hover{background:#ffffff26}
.kr i{position:absolute;top:-4px;right:-2px;min-width:18px;height:18px;padding:0 5px;border-radius:99px;background:var(--gold);color:var(--ink);font:700 11px/18px Bricolage Grotesque,system-ui,sans-serif;text-align:center}
.umm .sep{border-top:1px solid var(--line)}.umm .rl{display:block;padding:9px 14px 5px;font-size:12px;color:var(--mut)}
</style>';
}

function logo_html() { $l = cfg('logo'); return ($l ? '<img src="' . h($l) . '" alt="" style="height:26px;vertical-align:middle;margin-right:6px">' : '') . h(cfg('nama_toko', 'Crunchy Chicken')); }

function ikon_keranjang() { // ikon keranjang di header (khusus pelanggan) + jumlah item
    global $me, $cart; if (($me['peran'] ?? '') != 'pelanggan') return '';
    $n = (int)array_sum($cart ?? []);
    return '<a class="kr" href="?p=keranjang" title="Keranjang" aria-label="Keranjang' . ($n ? ', ' . $n . ' item' : '') . '">🛒' . ($n ? '<i>' . ($n > 99 ? '99+' : $n) . '</i>' : '') . '</a>';
}

function notif_badge() {
    global $me; if (($me['peran'] ?? '') != 'pelanggan') return '';
    try { $n = (int)q('SELECT COUNT(*) FROM notifikasi WHERE pengguna_id=? AND dibaca=0', [$me['id']])->fetchColumn(); } catch (Throwable $e) { return ''; }
    return $n ? '<a href="?p=akun#notif" style="color:#fff;text-decoration:none">🔔 ' . $n . '</a>' : '';
}

function menu_samping($p) { // isi menu burger: pelanggan = 6 menu utama; staf = Beranda + grup yang bisa dilipat (sesuai hak akses)
    global $NAMA, $ACL, $me, $GRUP_ADMIN;
    $boleh = function ($c) use ($ACL, $me) { return isset($ACL[$c]) && in_array($me['peran'], $ACL[$c]); };
    $link = function ($c) use ($p, $NAMA) { return '<a class="' . ($c == $p ? 'on' : '') . '" href="?p=' . $c . '">' . h($NAMA[$c]) . '</a>'; };
    if ($me['peran'] == 'pelanggan') {
        $s = '';
        foreach (['belanja', 'keranjang', 'riwayat', 'wishlist', 'promo', 'lacak'] as $c) if ($boleh($c)) $s .= $link($c);
        return $s;
    }
    $s = $boleh('dash') ? $link('dash') : '';
    foreach ($GRUP_ADMIN as $judul => $daftar) {
        $isi = ''; $aktif = false;
        foreach ($daftar as $c) if ($boleh($c)) { $isi .= $link($c); if ($c == $p) $aktif = true; }
        if ($isi) $s .= '<details' . ($aktif ? ' open' : '') . '><summary>' . h($judul) . '</summary>' . $isi . '</details>';
    }
    return $s;
}

function menu_pengguna() { // nama di header: dropdown untuk semua peran (pelanggan: Akun Saya; staf: pengaturan sesuai hak akses)
    global $me, $NAMA, $ACL, $MENU_ATAS;
    if ($me['peran'] == 'pelanggan') {
        return '<details class="um"><summary>👤 ' . h($me['nama_lengkap']) . ' ▾</summary><div class="umm"><a href="?p=akun">⚙ Akun Saya</a><a href="?p=logout">⎋ Keluar</a></div></details>';
    }
    $m = '';
    foreach ($MENU_ATAS as $c) if (isset($ACL[$c]) && in_array($me['peran'], $ACL[$c])) $m .= '<a href="?p=' . $c . '">⚙ ' . h($NAMA[$c]) . '</a>';
    return '<details class="um"><summary>👤 ' . h($me['nama_lengkap']) . ' ▾</summary><div class="umm"><span class="rl">Peran: ' . h($me['peran']) . '</span>' . $m . '<a class="sep" href="?p=logout">⎋ Keluar</a></div></details>';
}

function footer_links() {
    $s = '';
    foreach (['faq' => 'FAQ', 'blog' => 'Blog & Berita', 'testimoni' => 'Testimoni', 'tentang' => 'Tentang Kami', 'kontak' => 'Kontak Kami', 'syarat' => 'Syarat & Ketentuan', 'privasi' => 'Kebijakan Privasi'] as $k => $v) $s .= '<a href="?p=' . $k . '">' . h($v) . '</a>';
    return $s;
}

function footer_app() { // footer halaman pelanggan + skrip penutup dropdown
    global $me;
    $js = '<script>document.addEventListener("click",function(e){document.querySelectorAll("details.um[open]").forEach(function(d){if(!d.contains(e.target))d.removeAttribute("open")})})</script>';
    if (($me['peran'] ?? '') != 'pelanggan') return $js;
    return '<footer class="pf"><div style="margin-bottom:6px">' . footer_links() . '</div>' . h(cfg('nama_toko', 'Crunchy Chicken')) . ' · ' . h(cfg('alamat')) . ' · ' . h(cfg('telepon')) . '</footer>' . $js;
}